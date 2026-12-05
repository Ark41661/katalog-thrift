<?php
namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Models\Cart;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CartController extends Controller
{
    public function index(): View
    {
        $cartItems = Cart::with('product.partner', 'variant')
            ->where('user_id', auth()->id())
            ->latest()
            ->get();

        $total = $cartItems->sum(fn($item) => ($item->variant?->price ?? $item->product->price) * $item->quantity);

        return view('member.cart', [
            'cartItems' => $cartItems,
            'total'     => $total,
            'storeName' => config('catalog.store_name'),
        ]);
    }

    public function store(Request $request, string $slug): RedirectResponse
    {
        $product = Product::where('slug', $slug)->firstOrFail();

        if ($product->is_sold || !$product->is_active) {
            return back()->with('error', 'Produk tidak tersedia.');
        }

        $variantId = $request->variant_id;
        $qty = max(1, (int) $request->quantity);

        // Check stock availability
        $availableStock = $product->has_variants && $variantId
            ? ($product->variants()->where('id', $variantId)->first()?->stock ?? $product->stock)
            : $product->stock;

        $existing = Cart::where('user_id', auth()->id())
            ->where('product_id', $product->id)
            ->where('variant_id', $variantId)
            ->first();

        $currentQty = $existing ? $existing->quantity : 0;
        $totalQty = $currentQty + $qty;

        if ($totalQty > $availableStock) {
            return back()->with('error', "Stok tidak mencukupi. Tersedia hanya {$availableStock} unit.");
        }

        if ($existing) {
            $existing->increment('quantity', $qty);
        } else {
            Cart::create([
                'user_id'    => auth()->id(),
                'product_id' => $product->id,
                'variant_id' => $variantId,
                'quantity'   => $qty,
            ]);
        }

        return redirect()->route('cart.index')->with('success', 'Produk ditambahkan ke keranjang.');
    }

    public function update(Request $request, Cart $cart): RedirectResponse
    {
        abort_if($cart->user_id !== auth()->id(), 403);

        $qty = max(1, (int) $request->quantity);

        // Check stock availability
        $product = $cart->product;
        $availableStock = $product->has_variants && $cart->variant_id
            ? ($product->variants()->where('id', $cart->variant_id)->first()?->stock ?? $product->stock)
            : $product->stock;

        if ($qty > $availableStock) {
            return back()->with('error', "Stok tidak mencukupi. Tersedia hanya {$availableStock} unit.");
        }

        $cart->update(['quantity' => $qty]);

        return back()->with('success', 'Jumlah berhasil diubah.');
    }

    public function destroy(Cart $cart): RedirectResponse
    {
        abort_if($cart->user_id !== auth()->id(), 403);

        $cart->delete();

        return back()->with('success', 'Produk dihapus dari keranjang.');
    }
}
