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
                'store_name'        => config('catalog.store_name'),
                'store_tagline'     => config('catalog.store_tagline'),
                'store_about'       => config('catalog.store_about'),
                'whatsapp_number'   => config('catalog.whatsapp_number'),
                'bank_name'         => config('catalog.bank_name'),
                'bank_account'      => config('catalog.bank_account'),
                'bank_holder'       => config('catalog.bank_holder'),
                'store_city'        => config('catalog.store_city'),
                'store_lat'         => config('catalog.store_lat'),
                'store_lng'         => config('catalog.store_lng'),
                'item_weight_grams' => config('catalog.item_weight_grams', 500),
            ],
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'store_name'        => ['required', 'string', 'max:100'],
            'store_tagline'     => ['required', 'string', 'max:255'],
            'store_about'       => ['nullable', 'string', 'max:1000'],
            'whatsapp_number'   => ['required', 'string', 'max:25'],
            'bank_name'         => ['required', 'string', 'max:60'],
            'bank_account'      => ['required', 'string', 'max:60'],
            'bank_holder'       => ['required', 'string', 'max:120'],
            'store_city'        => ['required', 'string', 'max:120'],
            'store_lat'         => ['required', 'numeric', 'between:-90,90'],
            'store_lng'         => ['required', 'numeric', 'between:-180,180'],
            'item_weight_grams' => ['required', 'integer', 'min:100', 'max:10000'],
        ]);

        // Normalize WhatsApp digits only
        $data['whatsapp_number'] = preg_replace('/[^0-9]/', '', $data['whatsapp_number']) ?: $data['whatsapp_number'];

        Setting::setMany($data);

        return redirect()->route('admin.settings.edit')
            ->with('success', 'Pengaturan toko, rekening pembayaran, dan lokasi berhasil disimpan.');
    }
}
