<?php
namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function index(): View
    {
        $orders = Order::with('items')
            ->where('user_id', auth()->id())
            ->latest()
            ->paginate(10)->withQueryString();

        return view('member.orders', [
            'orders'    => $orders,
            'storeName' => config('catalog.store_name'),
        ]);
    }

    public function show(Order $order): View
    {
        abort_if($order->user_id !== auth()->id(), 403);

        $order->load('items.product.partner');

        return view('member.order-detail', [
            'order'     => $order,
            'storeName' => config('catalog.store_name'),
        ]);
    }
}
