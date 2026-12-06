<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Models\Address;
use App\Models\Cart;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductOffer;
use App\Models\ProductVariant;
use App\Models\Voucher;
use App\Services\DistanceService;
use App\Services\IndonesiaRegionService;
use App\Services\ShippingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class CheckoutController extends Controller
{
    public function index(): View|RedirectResponse
    {
        $cartItems = Cart::with('product.partner', 'variant')
            ->where('user_id', auth()->id())
            ->latest()
            ->get()
            ->filter(fn($item) => $item->product !== null)
            ->values();

        if ($cartItems->isEmpty()) {
            return redirect()->route('cart.index')
                ->with('error', 'Keranjang belanja kamu masih kosong.');
        }

        $addresses = auth()->user()->addresses()->orderByDesc('is_default')->latest()->get();
        $userId = auth()->id();
        $acceptedOffers = ProductOffer::where('buyer_id', $userId)
            ->where('status', 'accepted')
            ->get()
            ->keyBy('product_id');

        $subtotal = (int) $cartItems->sum(function ($item) use ($acceptedOffers) {
            $offer = $acceptedOffers->get($item->product_id);
            $unit = $offer ? (int) $offer->offered_price : (int) ($item->variant?->price ?? $item->product->price);
            return $unit * $item->quantity;
        });
        $itemWeight = (int) config('catalog.item_weight_grams', 500);
        $totalWeightGrams = max(500, (int) $cartItems->sum('quantity') * $itemWeight);
        $partnerGroups = $cartItems->groupBy(fn($item) => $item->product->partner_id ?? 0);

        return view('member.checkout', [
            'cartItems'       => $cartItems,
            'acceptedOffers'  => $acceptedOffers,
            'partnerGroups'   => $partnerGroups,
            'partnerCount'    => $partnerGroups->count(),
            'addresses'       => $addresses,
            'subtotal'        => $subtotal,
            'totalWeightGrams'=> $totalWeightGrams,
            'provinceCityMap' => IndonesiaRegionService::provinceCityMap(),
            'storeName'       => config('catalog.store_name'),
            'shipping'        => ShippingService::calculate(0),
            'storeLat'        => DistanceService::storeLat(),
            'storeLng'        => DistanceService::storeLng(),
            'storeCity'       => config('catalog.store_city', DistanceService::STORE_CITY),
            'bankInfo'        => [
                'name'    => config('catalog.bank_name', 'BCA'),
                'account' => config('catalog.bank_account', '1234567890'),
                'holder'  => config('catalog.bank_holder', 'Katalog Thrift'),
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'recipient'          => ['required', 'string', 'max:100'],
            'phone'              => ['required', 'string', 'max:25'],
            'address'            => ['required', 'string', 'max:500'],
            'city'               => ['required', 'string', 'max:100'],
            'province'           => ['required', 'string', 'max:100'],
            'postal_code'        => ['required', 'string', 'max:10'],
            'notes'              => ['nullable', 'string', 'max:500'],
            'courier_type'       => ['nullable', 'string', 'in:toko,ekspedisi'],
            'expedition_courier' => ['nullable', 'string', 'max:50'],
            'expedition_service' => ['nullable', 'string', 'max:30'],
            'payment_method'     => ['required', 'string', 'in:cod,transfer'],
            'delivery_lat'       => ['nullable', 'numeric', 'between:-90,90'],
            'delivery_lng'       => ['nullable', 'numeric', 'between:-180,180'],
            'save_address'       => ['nullable', 'boolean'],
            'voucher_code'       => ['nullable', 'string', 'max:40'],
        ]);

        $userId = auth()->id();
        $normalizedProvince = IndonesiaRegionService::normalizeProvince($data['province']) ?? $data['province'];
        $lat = isset($data['delivery_lat']) && $data['delivery_lat'] !== '' ? (float) $data['delivery_lat'] : null;
        $lng = isset($data['delivery_lng']) && $data['delivery_lng'] !== '' ? (float) $data['delivery_lng'] : null;
        $itemWeight = (int) config('catalog.item_weight_grams', 500);

        try {
            $createdOrders = DB::transaction(function () use ($userId, $data, $normalizedProvince, $lat, $lng, $itemWeight) {
                $cartItems = Cart::with('product.partner', 'variant')
                    ->where('user_id', $userId)
                    ->lockForUpdate()
                    ->get();

                if ($cartItems->isEmpty()) {
                    throw new \RuntimeException('Keranjang belanja kamu kosong.');
                }

                // 1. Atomic stock lock & validation
                $lockedProducts = [];
                $lockedVariants = [];

                foreach ($cartItems as $item) {
                    $product = $lockedProducts[$item->product_id]
                        ??= Product::where('id', $item->product_id)->lockForUpdate()->first();

                    if (!$product || !$product->is_active || $product->is_sold) {
                        $name = $product?->name ?? 'Produk';
                        throw new \RuntimeException("{$name} sudah terjual atau tidak tersedia.");
                    }

                    if ($product->has_variants && $item->variant_id) {
                        $variant = $lockedVariants[$item->variant_id]
                            ??= ProductVariant::where('id', $item->variant_id)
                                ->where('product_id', $product->id)
                                ->lockForUpdate()
                                ->first();

                        if (!$variant || !$variant->is_active || $variant->is_sold || $item->quantity > $variant->stock) {
                            $avail = $variant?->stock ?? 0;
                            throw new \RuntimeException("Stok {$product->name} ({$variant?->size}) tidak mencukupi. Tersedia {$avail} unit.");
                        }
                    } else {
                        if ($item->quantity > $product->stock) {
                            throw new \RuntimeException("Stok {$product->name} tidak mencukupi. Tersedia hanya {$product->stock} unit.");
                        }
                    }
                }

                // 2. Group items by partner so multi-partner carts generate independent orders
                $groups = $cartItems->groupBy(fn($item) => $lockedProducts[$item->product_id]->partner_id ?? 0);

                // Lock accepted Make-an-Offer deals for this buyer so deal prices apply once
                $lockedOffers = ProductOffer::where('buyer_id', $userId)
                    ->where('status', 'accepted')
                    ->whereIn('product_id', $cartItems->pluck('product_id')->unique())
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('product_id');

                // Lock & validate optional voucher strictly on server
                $voucher = null;
                $voucherApplied = false;
                $requestedVoucherCode = strtoupper(trim((string) ($data['voucher_code'] ?? '')));
                if ($requestedVoucherCode !== '') {
                    $voucher = Voucher::where('code', $requestedVoucherCode)->lockForUpdate()->first();
                    if (!$voucher) {
                        throw new \RuntimeException("Kode voucher \"{$requestedVoucherCode}\" tidak ditemukan.");
                    }
                }

                $orders = [];

                foreach ($groups as $groupItems) {
                    $groupSubtotal = 0;
                    $groupQty = 0;

                    foreach ($groupItems as $item) {
                        $product = $lockedProducts[$item->product_id];
                        $variant = $item->variant_id ? ($lockedVariants[$item->variant_id] ?? null) : null;
                        $offer = $lockedOffers->get($product->id);
                        $unitPrice = $offer ? (int) $offer->offered_price : (int) ($variant?->price ?? $product->price);
                        $groupSubtotal += $unitPrice * $item->quantity;
                        $groupQty += $item->quantity;
                    }

                    $groupWeightGrams = max(500, $groupQty * $itemWeight);
                    $groupPartner = $groupItems->first()?->product?->partner;

                    // 3. Authoritative server-side shipping & payment resolution (origin-aware & anti-tampering)
                    $resolved = ShippingService::resolveForCheckout(
                        city: $data['city'],
                        province: $normalizedProvince,
                        weightGrams: $groupWeightGrams,
                        requestedCourierType: $data['courier_type'] ?? null,
                        requestedExpeditionCourier: $data['expedition_courier'] ?? null,
                        requestedExpeditionService: $data['expedition_service'] ?? null,
                        requestedPaymentMethod: $data['payment_method'],
                        lat: $lat,
                        lng: $lng,
                        originCity: $groupPartner?->origin_city,
                        originProvince: $groupPartner?->origin_province,
                    );

                    $groupShippingTotal = (int) $resolved['shipping_cost'] + (int) $resolved['expedition_cost'];
                    $discountAmount = 0;
                    $appliedCode = null;

                    if ($voucher && !$voucherApplied) {
                        $check = $voucher->validateFor($groupSubtotal, $groupShippingTotal);
                        if (!$check['valid']) {
                            throw new \RuntimeException($check['message']);
                        }
                        $discountAmount = (int) $check['discount'];
                        $appliedCode = $voucher->code;
                        $voucher->increment('used_count');
                        $voucherApplied = true;
                    }

                    $totalAmount = max(0, $groupSubtotal + $groupShippingTotal - $discountAmount);
                    $orderNumber = 'INV/' . date('Ymd') . '/' . strtoupper(Str::random(6));

                    $order = Order::create([
                        'user_id'            => $userId,
                        'order_number'       => $orderNumber,
                        'status'             => 'pending',
                        'total_amount'       => $totalAmount,
                        'voucher_code'       => $appliedCode,
                        'discount_amount'    => $discountAmount,
                        'recipient'          => $data['recipient'],
                        'phone'              => $data['phone'],
                        'address'            => $data['address'],
                        'city'               => $data['city'],
                        'province'           => $normalizedProvince,
                        'postal_code'        => $data['postal_code'],
                        'notes'              => $data['notes'] ?? null,
                        'shipping_method'    => $resolved['shipping_method'],
                        'distance_km'        => $resolved['distance_km'],
                        'shipping_cost'      => $resolved['shipping_cost'],
                        'delivery_zone'      => $resolved['zone'],
                        'cod_enabled'        => $resolved['cod_enabled'],
                        'courier_type'       => $resolved['courier_type'],
                        'expedition_courier' => $resolved['expedition_courier'],
                        'expedition_cost'    => $resolved['expedition_cost'],
                        'expedition_service' => $resolved['expedition_service'],
                        'expedition_etd'     => $resolved['expedition_etd'],
                        'payment_method'     => $resolved['payment_method'],
                        'delivery_lat'       => $lat ?? $resolved['lat'],
                        'delivery_lng'       => $lng ?? $resolved['lng'],
                    ]);

                    // 4. Create OrderItems & deduct stock atomically
                    foreach ($groupItems as $item) {
                        $product = $lockedProducts[$item->product_id];
                        $variant = $item->variant_id ? ($lockedVariants[$item->variant_id] ?? null) : null;
                        $offer = $lockedOffers->get($product->id);
                        $unitPrice = $offer ? (int) $offer->offered_price : (int) ($variant?->price ?? $product->price);

                        if ($offer && $offer->status === 'accepted') {
                            $offer->update(['status' => 'used']);
                            $offer->status = 'used';
                        }

                        OrderItem::create([
                            'order_id'      => $order->id,
                            'product_id'    => $product->id,
                            'variant_id'    => $variant?->id,
                            'product_name'  => $product->name,
                            'product_price' => $unitPrice,
                            'product_image' => $product->image_path ?: $product->image,
                            'size'          => $variant?->size ?? $product->size,
                            'quantity'      => $item->quantity,
                            'subtotal'      => $unitPrice * $item->quantity,
                        ]);

                        if ($variant) {
                            $newVariantStock = max(0, $variant->stock - $item->quantity);
                            $variant->update([
                                'stock'   => $newVariantStock,
                                'is_sold' => $newVariantStock <= 0,
                            ]);
                            $variant->stock = $newVariantStock;

                            $remainingTotal = (int) ProductVariant::where('product_id', $product->id)
                                ->where('is_active', true)
                                ->sum('stock');
                            $product->update([
                                'stock'   => $remainingTotal,
                                'is_sold' => $remainingTotal <= 0,
                            ]);
                        } else {
                            $newStock = max(0, $product->stock - $item->quantity);
                            $product->update([
                                'stock'   => $newStock,
                                'is_sold' => $newStock <= 0,
                            ]);
                            $product->stock = $newStock;
                        }
                    }

                    $orders[] = $order;
                }

                // 5. Optional save address to member address book
                if (!empty($data['save_address'])) {
                    $exists = Address::where('user_id', $userId)
                        ->where('street', $data['address'])
                        ->where('city', $data['city'])
                        ->exists();

                    if (!$exists) {
                        Address::create([
                            'user_id'     => $userId,
                            'label'       => 'Alamat Pengiriman',
                            'recipient'   => $data['recipient'],
                            'phone'       => $data['phone'],
                            'street'      => $data['address'],
                            'city'        => $data['city'],
                            'province'    => $normalizedProvince,
                            'postal_code' => $data['postal_code'],
                            'is_default'  => !Address::where('user_id', $userId)->exists(),
                        ]);
                    }
                }

                // 6. Clear cart
                Cart::where('user_id', $userId)->delete();

                return $orders;
            });
        } catch (\RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        if (count($createdOrders) === 1) {
            $order = $createdOrders[0];
            \App\Services\TransactionalMailService::sendOrderStatus($order, 'created');
            $msg = $order->payment_method === 'cod'
                ? 'Pesanan COD berhasil dibuat! Siapkan pembayaran tunai saat kurir tiba.'
                : 'Pesanan berhasil dibuat! Silakan lakukan transfer & konfirmasi pembayaran.';

            return redirect()->route('orders.show', $order)->with('success', $msg);
        }

        foreach ($createdOrders as $ord) {
            \App\Services\TransactionalMailService::sendOrderStatus($ord, 'created');
        }

        $numbers = collect($createdOrders)->pluck('order_number')->implode(', ');
        return redirect()->route('orders.index')
            ->with('success', count($createdOrders) . " pesanan berhasil dibuat terpisah per toko ({$numbers}).");
    }

    /**
     * Unified shipping quote endpoint (replaces separate flaky calls with one authoritative payload).
     */
    public function quote(Request $request): JsonResponse
    {
        $data = $request->validate([
            'city'     => ['required', 'string', 'max:100'],
            'province' => ['nullable', 'string', 'max:100'],
            'lat'      => ['nullable', 'numeric', 'between:-90,90'],
            'lng'      => ['nullable', 'numeric', 'between:-180,180'],
        ]);

        $cartItems = Cart::with('product.partner')->where('user_id', auth()->id())->get();
        $itemWeight = (int) config('catalog.item_weight_grams', 500);
        $partnerGroups = $cartItems->groupBy(fn($item) => $item->product?->partner_id ?? 0);
        $partnerCount = max(1, $partnerGroups->count());
        $primaryPartner = $cartItems->first()?->product?->partner;

        // Quote per primary package weight (origin-aware from partner's origin city/province)
        $lat = isset($data['lat']) ? (float) $data['lat'] : null;
        $lng = isset($data['lng']) ? (float) $data['lng'] : null;

        $totalQty = max(1, (int) $cartItems->sum('quantity'));
        $totalWeightGrams = max(500, $totalQty * $itemWeight);

        $quote = ShippingService::buildQuote(
            city: $data['city'],
            province: $data['province'] ?? null,
            weightGrams: $totalWeightGrams,
            lat: $lat,
            lng: $lng,
            originCity: $primaryPartner?->origin_city,
            originProvince: $primaryPartner?->origin_province,
        );

        return response()->json([
            'success'       => true,
            'partner_count' => $partnerCount,
            'quote'         => $quote,
        ]);
    }

    /**
     * Validate a voucher code against current user's cart subtotal + shipping estimate.
     */
    public function applyVoucher(Request $request): JsonResponse
    {
        $data = $request->validate([
            'code'          => ['required', 'string', 'max:40'],
            'shipping_cost' => ['nullable', 'integer', 'min:0'],
        ]);

        $voucher = Voucher::findByCode($data['code']);
        if (!$voucher) {
            return response()->json(['valid' => false, 'message' => 'Kode voucher tidak ditemukan.'], 404);
        }

        $userId = auth()->id();
        $cartItems = Cart::with('product', 'variant')->where('user_id', $userId)->get();
        $offers = ProductOffer::where('buyer_id', $userId)->where('status', 'accepted')->get()->keyBy('product_id');

        $subtotal = (int) $cartItems->sum(function ($item) use ($offers) {
            if (!$item->product) return 0;
            $offer = $offers->get($item->product_id);
            $unit = $offer ? (int) $offer->offered_price : (int) ($item->variant?->price ?? $item->product->price);
            return $unit * $item->quantity;
        });

        $check = $voucher->validateFor($subtotal, (int) ($data['shipping_cost'] ?? 0));

        return response()->json([
            'valid'           => $check['valid'],
            'code'            => $voucher->code,
            'name'            => $voucher->name,
            'discount_amount' => $check['discount'],
            'message'         => $check['message'],
        ], $check['valid'] ? 200 : 422);
    }

    public function checkZone(Request $request): JsonResponse
    {
        $data = $request->validate([
            'city'     => ['required', 'string', 'max:100'],
            'province' => ['nullable', 'string', 'max:100'],
            'lat'      => ['nullable', 'numeric', 'between:-90,90'],
            'lng'      => ['nullable', 'numeric', 'between:-180,180'],
        ]);

        $result = DistanceService::getDistanceAndZone(
            $data['city'],
            $data['province'] ?? null,
            isset($data['lat']) ? (float) $data['lat'] : null,
            isset($data['lng']) ? (float) $data['lng'] : null,
        );

        return response()->json($result);
    }

    public function searchLocation(Request $request): JsonResponse
    {
        $data = $request->validate(['q' => ['required', 'string', 'max:200']]);
        $results = DistanceService::searchAddresses($data['q'], 5);
        $first = $results[0] ?? null;

        return response()->json([
            'lat'          => $first['lat'] ?? null,
            'lng'          => $first['lng'] ?? null,
            'display_name' => $first['display_name'] ?? null,
            'city'         => $first['city'] ?? null,
            'province'     => $first['province'] ?? null,
            'postal_code'  => $first['postal_code'] ?? null,
            'results'      => $results,
        ]);
    }

    public function reverseGeocode(Request $request): JsonResponse
    {
        $data = $request->validate([
            'lat' => ['required', 'numeric', 'between:-90,90'],
            'lng' => ['required', 'numeric', 'between:-180,180'],
        ]);

        $result = DistanceService::reverseGeocode((float) $data['lat'], (float) $data['lng']);
        return response()->json($result);
    }

    public function checkShippingCost(Request $request): JsonResponse
    {
        $data = $request->validate([
            'city'     => ['required', 'string', 'max:100'],
            'province' => ['nullable', 'string', 'max:100'],
            'weight'   => ['nullable', 'integer', 'min:100', 'max:30000'],
        ]);

        $weight = (int) ($data['weight'] ?? config('catalog.item_weight_grams', 500));
        $exp = ShippingService::getExpeditionOptions($data['city'], $data['province'] ?? null, $weight);

        return response()->json([
            'success'      => true,
            'source'       => $exp['source'],
            'weight_grams' => $exp['weight_grams'],
            'billable_kg'  => $exp['billable_kg'],
            'services'     => $exp['services'],
        ]);
    }
}
