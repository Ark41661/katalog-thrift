<?php

namespace App\Http\Controllers\Partner;

use App\Http\Controllers\Admin\AdminTreasuryController;
use App\Http\Controllers\Controller;
use App\Models\OrderItem;
use App\Models\Partner;
use App\Models\Payout;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PartnerPayoutController extends Controller
{
    private function partner(): Partner
    {
        return auth('partner')->user()->partner;
    }

    public function index(): View
    {
        $partner = $this->partner();
        $payouts = Payout::where('partner_id', $partner->id)->latest()->paginate(20)->withQueryString();
        $availableBalance = $this->availableBalance($partner->id);

        return view('partner.payouts.index', [
            'partner'          => $partner,
            'payouts'          => $payouts,
            'availableBalance' => max(0, $availableBalance),
            'storeName'        => config('catalog.store_name'),
        ]);
    }

    public function create(): View
    {
        $partner = $this->partner();
        $availableBalance = $this->availableBalance($partner->id);

        return view('partner.payouts.create', [
            'partner'          => $partner,
            'availableBalance' => max(0, $availableBalance),
            'storeName'        => config('catalog.store_name'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $partner = $this->partner();

        $data = $request->validate([
            'amount'       => ['required', 'numeric', 'min:50000'],
            'bank_name'    => ['required', 'string', 'max:100'],
            'bank_account' => ['required', 'string', 'max:50'],
            'bank_holder'  => ['required', 'string', 'max:100'],
            'notes'        => ['nullable', 'string', 'max:500'],
        ]);

        $amount = round((float) $data['amount'], 2);

        try {
            DB::transaction(function () use ($partner, $data, $amount) {
                // Lock partner row to prevent concurrent payout race conditions / overdrafts
                $lockedPartner = Partner::where('id', $partner->id)->lockForUpdate()->firstOrFail();

                $available = $this->availableBalance($lockedPartner->id);
                if ($amount > $available) {
                    throw new \RuntimeException(
                        'Jumlah pencairan melebihi saldo tersedia (Rp ' . number_format($available, 0, ',', '.') . ').'
                    );
                }

                // Use partner's configured commission_rate consistently (fallback to platform default 5%)
                $ratePct = $lockedPartner->commission_rate !== null
                    ? (float) $lockedPartner->commission_rate
                    : (AdminTreasuryController::COMMISSION_RATE * 100);
                $rate = max(0, min(100, $ratePct)) / 100;

                $adminFee = round($amount * $rate, 2);
                $netAmount = round($amount - $adminFee, 2);
                $number = 'PO/' . date('Ymd') . '/' . strtoupper(Str::random(6));

                Payout::create([
                    'partner_id'    => $lockedPartner->id,
                    'payout_number' => $number,
                    'amount'        => $amount,
                    'admin_fee'     => $adminFee,
                    'net_amount'    => $netAmount,
                    'status'        => 'pending',
                    'bank_name'     => $data['bank_name'],
                    'bank_account'  => $data['bank_account'],
                    'bank_holder'   => $data['bank_holder'],
                    'notes'         => $data['notes'] ?? null,
                    'requested_at'  => now(),
                ]);

                $lockedPartner->increment('pending_payout', $amount);

                // Save default bank details automatically if partner hasn't set them yet
                if (empty($lockedPartner->bank_account)) {
                    $lockedPartner->update([
                        'bank_name'    => $data['bank_name'],
                        'bank_account' => $data['bank_account'],
                        'bank_holder'  => $data['bank_holder'],
                    ]);
                }
            });
        } catch (\RuntimeException $e) {
            return back()->withInput()->withErrors(['amount' => $e->getMessage()]);
        }

        return redirect()->route('partner.payouts.index')
            ->with('success', 'Permintaan pencairan dana berhasil diajukan.');
    }

    public function show(Payout $payout): View
    {
        $partner = $this->partner();
        abort_if($payout->partner_id !== $partner->id, 403);

        $payout->load('partner');

        return view('partner.payouts.show', [
            'partner'   => $partner,
            'payout'    => $payout,
            'storeName' => config('catalog.store_name'),
        ]);
    }

    private function availableBalance(int $partnerId): float
    {
        $eligibleSales = (float) OrderItem::whereHas('product', fn(Builder $query) => $query->where('partner_id', $partnerId))
            ->whereHas('order', function (Builder $query) {
                $query->whereNotIn('status', ['cancelled', 'refunded'])
                    ->where(function (Builder $inner) {
                        $inner->whereNotNull('paid_at')
                            ->orWhereIn('status', ['paid', 'processed', 'shipped', 'delivered', 'completed']);
                    });
            })
            ->sum('subtotal');

        $reserved = (float) Payout::where('partner_id', $partnerId)
            ->whereIn('status', ['pending', 'approved', 'paid', 'completed'])
            ->sum('amount');

        return max(0, round($eligibleSales - $reserved, 2));
    }
}
