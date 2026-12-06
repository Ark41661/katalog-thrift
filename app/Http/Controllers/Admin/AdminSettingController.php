<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminSettingController extends Controller
{
    public function edit(): View
    {
        Setting::applyToConfig();

        return view('admin.settings.edit', [
            'storeName' => config('catalog.store_name'),
            'settings'  => [
                'store_name'      => config('catalog.store_name'),
                'store_tagline'   => config('catalog.store_tagline'),
                'whatsapp_number' => config('catalog.whatsapp_number'),
                'store_city'      => config('catalog.store_city'),
                'bank_name'       => config('catalog.bank_name'),
                'bank_account'    => config('catalog.bank_account'),
                'bank_holder'     => config('catalog.bank_holder'),
            ],
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'store_name'      => ['required', 'string', 'max:100'],
            'store_tagline'   => ['required', 'string', 'max:255'],
            'whatsapp_number' => ['required', 'string', 'max:25'],
            'store_city'      => ['required', 'string', 'max:120'],
            'bank_name'       => ['required', 'string', 'max:60'],
            'bank_account'    => ['required', 'string', 'max:60'],
            'bank_holder'     => ['required', 'string', 'max:120'],
        ]);

        $data['whatsapp_number'] = preg_replace('/[^0-9]/', '', $data['whatsapp_number']) ?: $data['whatsapp_number'];

        Setting::setMany($data);

        return redirect()->route('admin.settings.edit')
            ->with('success', 'Pengaturan toko berhasil disimpan.');
    }
}
