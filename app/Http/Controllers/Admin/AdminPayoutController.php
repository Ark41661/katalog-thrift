<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Payout;
use App\Notifications\GenericNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminPayoutController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->get('status', 'pending');
        $payouts = Payout::with('partner')
            ->when($status !== 'all', fn($q) => $q->where('status', $status))
            ->latest()
            ->paginate(30)->withQueryString();

        return view('admin.payouts.index', [
            'payouts'      => $payouts,
            'activeStatus' => $status,
            'storeName'    => config('catalog.store_name'),
            'pendingCount' => Payout::whereIn('status', ['pending', 'approved'])->count(),
        ]);
    }

    public function show(Payout $payout): View
    {
        return view('admin.payouts.show', [
            'payout'   => $payout->load('partner'),
            'storeName'=> config('catalog.store_name'),
        ]);
    }

    public function approve(Payout $payout): RedirectResponse
    {
        if ($payout->status !== 'pending') {
            return back()->with('error', 'Pencairan sudah diproses.');
        }

        $payout->update([
            'status'      => 'approved',
            'approved_at' => now(),
        ]);

        if ($payout->partner->user) {
            $payout->partner->user->notify(new GenericNotification(
                "Pencairan dana {$payout->payout_number} disetujui dan menunggu transfer.",
                'OK',
                route('partner.payouts.show', $payout)
            ));
        }

        return back()->with('success', "Pencairan {$payout->payout_number} disetujui.");
    }

    public function reject(Request $request, Payout $payout): RedirectResponse
    {
        if (! in_array($payout->status, ['pending', 'approved'], true)) {
            return back()->with('error', 'Pencairan sudah diproses.');
        }

        $data = $request->validate([
            'admin_notes' => ['nullable', 'string', 'max:500'],
        ]);

        $payout->update([
            'status'      => 'rejected',
            'admin_notes' => $data['admin_notes'] ?? null,
        ]);

        $partner = $payout->partner;
        $partner->decrement('pending_payout', $payout->amount);

        if ($partner->user) {
            $partner->user->notify(new GenericNotification(
                "Pencairan dana {$payout->payout_number} ditolak. " . (($data['admin_notes'] ?? null) ? "Alasan: {$data['admin_notes']}" : ''),
                'NO',
                route('partner.payouts.index')
            ));
        }

        return back()->with('success', "Pencairan {$payout->payout_number} ditolak.");
    }

    public function markPaid(Request $request, Payout $payout): RedirectResponse
    {
        if ($payout->status !== 'approved') {
            return back()->with('error', 'Pencairan harus disetujui sebelum ditandai dibayar.');
        }

        $data = $request->validate([
            'transfer_proof' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
            'admin_notes' => ['nullable', 'string', 'max:500'],
        ]);

        $path = $data['transfer_proof']->store('transfers', 'public');

        $payout->update([
            'status' => 'paid',
            'paid_at' => now(),
            'transfer_proof_path' => $path,
            'admin_notes' => $data['admin_notes'] ?? $payout->admin_notes,
        ]);

        $partner = $payout->partner;
        $partner->decrement('pending_payout', $payout->amount);

        if ($partner->user) {
            $partner->user->notify(new GenericNotification(
                "Pencairan dana {$payout->payout_number} sebesar Rp " . number_format($payout->net_amount, 0, ',', '.') . " telah dibayar.",
                'OK',
                route('partner.payouts.show', $payout)
            ));
        }

        return back()->with('success', "Pencairan {$payout->payout_number} ditandai dibayar.");
    }
}
