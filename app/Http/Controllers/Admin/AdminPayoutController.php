<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Partner;
use App\Models\Payout;
use App\Notifications\GenericNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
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
            'payout'    => $payout->load('partner'),
            'storeName' => config('catalog.store_name'),
        ]);
    }

    public function approve(Payout $payout): RedirectResponse
    {
        $updated = DB::transaction(function () use ($payout) {
            $locked = Payout::where('id', $payout->id)->lockForUpdate()->firstOrFail();
            if ($locked->status !== 'pending') {
                return null;
            }

            $locked->update([
                'status'      => 'approved',
                'approved_at' => now(),
            ]);

            return $locked->load('partner.user');
        });

        if (!$updated) {
            return back()->with('error', 'Pencairan sudah diproses.');
        }

        if ($updated->partner?->user) {
            $updated->partner->user->notify(new GenericNotification(
                "Pencairan dana {$updated->payout_number} disetujui dan menunggu transfer.",
                'OK',
                route('partner.payouts.show', $updated)
            ));
        }

        \App\Services\TransactionalMailService::sendPayoutStatus($updated, 'approved');

        return back()->with('success', "Pencairan {$updated->payout_number} disetujui.");
    }

    public function reject(Request $request, Payout $payout): RedirectResponse
    {
        $data = $request->validate([
            'admin_notes' => ['nullable', 'string', 'max:500'],
        ]);

        $updated = DB::transaction(function () use ($payout, $data) {
            $locked = Payout::where('id', $payout->id)->lockForUpdate()->firstOrFail();
            if (! in_array($locked->status, ['pending', 'approved'], true)) {
                return null;
            }

            $locked->update([
                'status'      => 'rejected',
                'admin_notes' => $data['admin_notes'] ?? null,
            ]);

            $lockedPartner = Partner::where('id', $locked->partner_id)->lockForUpdate()->first();
            if ($lockedPartner) {
                $lockedPartner->forceFill([
                    'pending_payout' => max(0, round(((float) $lockedPartner->pending_payout) - ((float) $locked->amount), 2)),
                ])->save();
            }

            return $locked->load('partner.user');
        });

        if (!$updated) {
            return back()->with('error', 'Pencairan sudah diproses.');
        }

        if ($updated->partner?->user) {
            $updated->partner->user->notify(new GenericNotification(
                "Pencairan dana {$updated->payout_number} ditolak. " . (($data['admin_notes'] ?? null) ? "Alasan: {$data['admin_notes']}" : ''),
                'NO',
                route('partner.payouts.index')
            ));
        }

        \App\Services\TransactionalMailService::sendPayoutStatus($updated, 'rejected');

        return back()->with('success', "Pencairan {$updated->payout_number} ditolak.");
    }

    public function markPaid(Request $request, Payout $payout): RedirectResponse
    {
        $data = $request->validate([
            'transfer_proof' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
            'admin_notes'    => ['nullable', 'string', 'max:500'],
        ]);

        $path = $data['transfer_proof']->store('transfers', 'public');

        $updated = DB::transaction(function () use ($payout, $data, $path) {
            $locked = Payout::where('id', $payout->id)->lockForUpdate()->firstOrFail();
            if ($locked->status !== 'approved') {
                return null;
            }

            $locked->update([
                'status'              => 'paid',
                'paid_at'             => now(),
                'transfer_proof_path' => $path,
                'admin_notes'         => $data['admin_notes'] ?? $locked->admin_notes,
            ]);

            $lockedPartner = Partner::where('id', $locked->partner_id)->lockForUpdate()->first();
            if ($lockedPartner) {
                $lockedPartner->forceFill([
                    'pending_payout' => max(0, round(((float) $lockedPartner->pending_payout) - ((float) $locked->amount), 2)),
                ])->save();
            }

            return $locked->load('partner.user');
        });

        if (!$updated) {
            return back()->with('error', 'Pencairan harus disetujui sebelum ditandai dibayar.');
        }

        if ($updated->partner?->user) {
            $updated->partner->user->notify(new GenericNotification(
                "Pencairan dana {$updated->payout_number} sebesar Rp " . number_format((float) $updated->net_amount, 0, ',', '.') . " telah dibayar.",
                'OK',
                route('partner.payouts.show', $updated)
            ));
        }

        \App\Services\TransactionalMailService::sendPayoutStatus($updated, 'paid');

        return back()->with('success', "Pencairan {$updated->payout_number} ditandai dibayar.");
    }
}
