<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderDispute;
use App\Notifications\GenericNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AdminDisputeController extends Controller
{
    public function index(Request $request): View
    {
        $status = (string) $request->get('status', 'open');

        $disputes = OrderDispute::with(['order.items.product.partner', 'user'])
            ->when($status !== 'all', fn($q) => $q->where('status', $status))
            ->latest()
            ->paginate(20)->withQueryString();

        return view('admin.disputes.index', [
            'disputes'     => $disputes,
            'activeStatus' => $status,
            'openCount'    => OrderDispute::where('status', 'open')->count(),
            'storeName'    => config('catalog.store_name'),
        ]);
    }

    public function resolve(Request $request, OrderDispute $dispute): RedirectResponse
    {
        $data = $request->validate([
            'decision'    => ['required', 'string', 'in:resolved_refund,rejected'],
            'admin_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $resolved = DB::transaction(function () use ($dispute, $data) {
            $locked = OrderDispute::where('id', $dispute->id)->lockForUpdate()->firstOrFail();
            if ($locked->status !== 'open') {
                return null;
            }

            $locked->update([
                'status'      => $data['decision'],
                'admin_notes' => $data['admin_notes'] ?? null,
                'resolved_at' => now(),
            ]);

            $order = Order::where('id', $locked->order_id)->lockForUpdate()->first();
            if ($order && $data['decision'] === 'resolved_refund') {
                $order->update(['status' => 'refunded']);
            }

            return $locked->load(['order', 'user']);
        });

        if (!$resolved) {
            return back()->with('error', 'Komplain ini sudah diputuskan sebelumnya.');
        }

        if ($resolved->user) {
            $msg = $data['decision'] === 'resolved_refund'
                ? "Komplain pesanan #{$resolved->order->order_number} disetujui untuk refund/retur."
                : "Komplain pesanan #{$resolved->order->order_number} ditolak admin.";
            $resolved->user->notify(new GenericNotification($msg, '⚖️', route('orders.show', $resolved->order)));
        }

        return back()->with('success', 'Keputusan komplain berhasil disimpan.');
    }
}
