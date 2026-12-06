<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Voucher;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminVoucherController extends Controller
{
    public function index(): View
    {
        $vouchers = Voucher::latest()->paginate(20)->withQueryString();

        return view('admin.vouchers.index', [
            'vouchers'  => $vouchers,
            'storeName' => config('catalog.store_name'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'code'         => ['required', 'string', 'max:40', 'regex:/^[A-Za-z0-9_-]+$/'],
            'name'         => ['required', 'string', 'max:120'],
            'type'         => ['required', 'string', 'in:fixed,percent,free_shipping'],
            'value'        => ['required', 'integer', 'min:1'],
            'max_discount' => ['nullable', 'integer', 'min:0'],
            'min_order'    => ['nullable', 'integer', 'min:0'],
            'usage_limit'  => ['nullable', 'integer', 'min:1'],
            'expires_at'   => ['nullable', 'date'],
        ]);

        $code = strtoupper(trim($data['code']));
        if (Voucher::where('code', $code)->exists()) {
            return back()->withInput()->withErrors(['code' => "Kode voucher {$code} sudah terdaftar."]);
        }

        if ($data['type'] === 'percent' && $data['value'] > 90) {
            return back()->withInput()->withErrors(['value' => 'Diskon persentase maksimal 90%.']);
        }

        Voucher::create([
            'code'         => $code,
            'name'         => $data['name'],
            'type'         => $data['type'],
            'value'        => $data['value'],
            'max_discount' => $data['max_discount'] ?? null,
            'min_order'    => $data['min_order'] ?? 0,
            'usage_limit'  => $data['usage_limit'] ?? null,
            'expires_at'   => $data['expires_at'] ?? null,
            'is_active'    => true,
        ]);

        return back()->with('success', "Voucher {$code} berhasil dibuat.");
    }

    public function toggle(Voucher $voucher): RedirectResponse
    {
        $voucher->update(['is_active' => !$voucher->is_active]);
        return back()->with('success', "Status voucher {$voucher->code} diperbarui.");
    }

    public function destroy(Voucher $voucher): RedirectResponse
    {
        $code = $voucher->code;
        $voucher->delete();
        return back()->with('success', "Voucher {$code} dihapus.");
    }
}
