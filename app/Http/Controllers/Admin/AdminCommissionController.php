<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminCommissionRequest;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminCommissionController extends Controller
{
    /**
     * Show admin commission dashboard.
     */
    public function index(): View
    {
        $totalPending = Order::where('commission_requested', false)->sum('admin_commission');
        $requests = AdminCommissionRequest::where('admin_id', auth()->id())
            ->orderByDesc('created_at')
            ->paginate(10)->withQueryString();

        return view('admin.commission.index', compact('totalPending', 'requests'));
    }

    /**
     * Create a new payout request for all pending commissions.
     */
    public function createRequest(Request $request)
    {
        $amount = Order::where('commission_requested', false)->sum('admin_commission');
        if ($amount <= 0) {
            return back()->with('error', 'Tidak ada komisi yang belum diajukan.');
        }
        // create request
        AdminCommissionRequest::create([
            'admin_id' => auth()->id(),
            'amount'   => $amount,
            'status'   => 'pending',
        ]);
        // mark orders as requested
        Order::where('commission_requested', false)->update(['commission_requested' => true]);
        return back()->with('success', 'Pengajuan pencairan dana berhasil diajukan.');
    }
}
?>
