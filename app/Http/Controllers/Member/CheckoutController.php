<?php
namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Models\Cart;
use App\Models\Order;
use App\Models\OrderItem;
use App\Services\DistanceService;
use App\Services\RajaOngkirService;
use App\Services\ShippingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CheckoutController extends Controller
{
    public function index(): View
    {
        $cartItems = Cart::with('product.partner', 'variant')
            ->where('user_id', auth()->id())
            ->latest()
            ->get();

        if ($cartItems->isEmpty()) {
            abort(404, 'Keranjang kosong.');
        }

        $addresses = auth()->user()->addresses;
        $subtotal = $cartItems->sum(fn($item) => ($item->variant?->price ?? $item->product->price) * $item->quantity);

        return view('member.checkout', [
            'cartItems'    => $cartItems,
            'addresses'    => $addresses,
            'subtotal'     => $subtotal,
            'storeName'    => config('catalog.store_name'),
            'shipping'     => ShippingService::calculate(0),
            'storeLat'     => config('catalog.store_lat', DistanceService::STORE_LAT),
            'storeLng'     => config('catalog.store_lng', DistanceService::STORE_LNG),
            'storeCity'    => config('catalog.store_city', DistanceService::STORE_CITY),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $cartItems = Cart::with('product.partner', 'variant')
            ->where('user_id', auth()->id())
            ->get();

        if ($cartItems->isEmpty()) {
            return back()->with('error', 'Keranjang kosong.');
        }

        // Validate stock availability before checkout
        foreach ($cartItems as $item) {
            $product = $item->product;
            $availableStock = $product->has_variants && $item->variant_id
                ? ($product->variants()->where('id', $item->variant_id)->first()?->stock ?? $product->stock)
                : $product->stock;

            if ($item->quantity > $availableStock) {
                return back()->with('error', "Stok {$product->name} tidak mencukupi. Tersedia hanya {$availableStock} unit.");
            }
        }

        $data = $request->validate([
            'recipient'           => ['required', 'string', 'max:100'],
            'phone'               => ['required', 'string', 'max:20'],
            'address'             => ['required', 'string', 'max:500'],
            'city'                => ['required', 'string', 'max:100'],
            'province'            => ['required', 'string', 'max:100'],
            'postal_code'         => ['required', 'string', 'max:10'],
            'notes'               => ['nullable', 'string', 'max:500'],
            'distance_km'         => ['required', 'integer', 'min:0', 'max:500'],
            'cod_enabled'         => ['nullable', 'boolean'],
            'courier_type'        => ['nullable', 'string', 'in:toko,ekspedisi'],
            'expedition_courier'  => ['nullable', 'string', 'max:50'],
            'expedition_cost'     => ['nullable', 'integer', 'min:0'],
            'expedition_service'  => ['nullable', 'string', 'max:20'],
            'expedition_etd'      => ['nullable', 'string', 'max:20'],
            'payment_method'      => ['required', 'string', 'in:cod,transfer'],
            'delivery_lat'        => ['nullable', 'numeric', 'between:-90,90'],
            'delivery_lng'        => ['nullable', 'numeric', 'between:-180,180'],
        ]);

        $subtotal = $cartItems->sum(fn($item) => ($item->variant?->price ?? $item->product->price) * $item->quantity);

        $zone = ShippingService::getZone($data['city']);
        $distanceKm = (int) $data['distance_km'];
        $codEnabled = $data['payment_method'] === 'cod' && $distanceKm > 0 && $distanceKm <= 20;
        $courierType = $data['courier_type'] ?? $zone['courier_type'];
        $expeditionCourier = $data['expedition_courier'] ?? null;

        $shipping = ShippingService::calculate((int) $data['distance_km']);
        $shippingCost = $shipping['cost'];
        $expeditionCost = 0;

        if ($courierType === 'ekspedisi') {
            $shippingCost = 0;
            $expeditionCost = (int) ($data['expedition_cost'] ?? 0);
        }

        $totalAmount = $subtotal + $shippingCost + $expeditionCost;

        $orderNumber = 'INV/' . date('Ymd') . '/' . strtoupper(substr(uniqid(), -6));

        $order = Order::create([
            'user_id'           => auth()->id(),
            'order_number'      => $orderNumber,
            'status'            => 'pending',
            'total_amount'      => $totalAmount,
            'recipient'         => $data['recipient'],
            'phone'             => $data['phone'],
            'address'           => $data['address'],
            'city'              => $data['city'],
            'province'          => $data['province'],
            'postal_code'       => $data['postal_code'],
            'notes'             => $data['notes'],
            'shipping_method'   => $courierType === 'ekspedisi' ? 'ekspedisi' : 'motor',
            'distance_km'       => $shipping['distance_km'],
            'shipping_cost'     => $shippingCost,
            'delivery_zone'     => $zone['zone'],
            'cod_enabled'       => $codEnabled,
            'courier_type'      => $courierType,
            'expedition_courier'=> $expeditionCourier,
            'expedition_cost'   => $expeditionCost,
            'expedition_service'=> $data['expedition_service'] ?? null,
            'expedition_etd'    => $data['expedition_etd'] ?? null,
            'payment_method'    => $data['payment_method'],
            'delivery_lat'      => $data['delivery_lat'] ?? null,
            'delivery_lng'      => $data['delivery_lng'] ?? null,
        ]);

        foreach ($cartItems as $item) {
            $price = $item->variant?->price ?? $item->product->price;
            OrderItem::create([
                'order_id'      => $order->id,
                'product_id'    => $item->product_id,
                'variant_id'    => $item->variant_id,
                'product_name'  => $item->product->name,
                'product_price' => $price,
                'product_image' => $item->product->image,
                'size'          => $item->variant?->size ?? $item->product->size,
                'quantity'      => $item->quantity,
                'subtotal'      => $price * $item->quantity,
            ]);
        }

        Cart::where('user_id', auth()->id())->delete();

        return redirect()->route('orders.show', $order)
            ->with('success', 'Pesanan berhasil dibuat! Silakan lakukan pembayaran.');
    }

    public function checkZone(Request $request): JsonResponse
    {
        $data = $request->validate(['city' => ['required', 'string', 'max:100']]);
        $result = DistanceService::getDistanceAndZone($data['city']);
        $result['cod_available'] = $result['distance_km'] > 0 && $result['distance_km'] <= 20;
        return response()->json($result);
    }

    public function searchLocation(Request $request): JsonResponse
    {
        $data = $request->validate(['q' => ['required', 'string', 'max:200']]);
        $result = DistanceService::geocode($data['q']);
        return response()->json($result);
    }

    public function reverseGeocode(Request $request): JsonResponse
    {
        $data = $request->validate([
            'lat' => ['required', 'numeric', 'between:-90,90'],
            'lng' => ['required', 'numeric', 'between:-180,180'],
        ]);

        $result = DistanceService::reverseGeocode($data['lat'], $data['lng']);
        return response()->json($result);
    }

    public function checkShippingCost(Request $request): JsonResponse
    {
        if (!RajaOngkirService::isConfigured()) {
            return response()->json([
                'success' => false,
                'message' => 'RajaOngkir API key belum dikonfigurasi',
            ], 503);
        }

        $data = $request->validate([
            'city'   => ['required', 'string', 'max:100'],
            'weight' => ['nullable', 'integer', 'min:1', 'max:30000'],
        ]);

        $destCityId = RajaOngkirService::findCityId($data['city']);
        if (!$destCityId) {
            return response()->json([
                'success' => false,
                'message' => 'Kota tidak ditemukan di database RajaOngkir',
            ], 404);
        }

        $couriers = ['jne', 'tiki', 'pos']; // Starter plan couriers
        $weight = $data['weight'] ?? RajaOngkirService::DEFAULT_WEIGHT_GRAMS;
        $services = RajaOngkirService::getCostsForCouriers($destCityId, $couriers, $weight);

        return response()->json([
            'success'     => true,
            'city_id'     => $destCityId,
            'weight_grams'=> $weight,
            'services'    => $services,
        ]);
    }
}
