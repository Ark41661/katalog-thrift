<?php
namespace App\Http\Controllers\Partner;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Admin\AdminTreasuryController;
use App\Models\OrderItem;
use App\Models\Payout;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PartnerPayoutController extends Controller
{
    private function partner()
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
            'amount'       => ['required', 'numeric', 'min:50000', 'max:' . $this->availableBalance($partner->id)],
            'bank_name'    => ['required', 'string', 'max:100'],
            'bank_account' => ['required', 'string', 'max:50'],
            'bank_holder'  => ['required', 'string', 'max:100'],
            'notes'        => ['nullable', 'string', 'max:500'],
        ]);

        $number = 'PO/' . date('Ymd') . '/' . strtoupper(substr(uniqid(), -6));
        $amount = (float) $data['amount'];
        $adminFee = round($amount * AdminTreasuryController::COMMISSION_RATE, 2);
        $netAmount = $amount - $adminFee;

        Payout::create([
            'partner_id'    => $partner->id,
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

        $partner->increment('pending_payout', $data['amount']);

        return redirect()->route('partner.payouts.index')
            ->with('success', 'Permintaan pencairan dana berhasil diajukan.');
    }

    public function show(Payout $payout): View
    {
        $partner = $this->partner();
        abort_if($payout->partner_id !== $partner->id, 403);

        $payout->load('partner');

        return view('partner.payouts.show', [
            'partner'  => $partner,
            'payout'   => $payout,
            'storeName' => config('catalog.store_name'),
        ]);
    }

    private function availableBalance(int $partnerId): float
    {
        $eligibleSales = OrderItem::whereHas('product', fn(Builder $query) => $query->where('partner_id', $partnerId))
            ->whereHas('order', function (Builder $query) {
                $query->where(function (Builder $inner) {
                    $inner->whereNotNull('paid_at')
                        ->orWhereIn('status', ['paid', 'processed', 'shipped', 'delivered', 'completed']);
                });
            })
            ->sum('subtotal');

        $reserved = Payout::where('partner_id', $partnerId)
            ->whereIn('status', ['pending', 'approved', 'paid', 'completed'])
            ->sum('amount');

        return max(0, round($eligibleSales - $reserved, 2));
    }
}
