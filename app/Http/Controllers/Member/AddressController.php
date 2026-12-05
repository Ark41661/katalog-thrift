<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Models\Address;
use App\Services\IndonesiaRegionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AddressController extends Controller
{
    private function validateAddress(Request $request): array
    {
        $data = $request->validate([
            'label'       => ['required', 'string', 'max:50'],
            'recipient'   => ['required', 'string', 'max:100'],
            'phone'       => ['required', 'string', 'max:25'],
            'street'      => ['required', 'string', 'max:500'],
            'city'        => ['required', 'string', 'max:100'],
            'province'    => ['required', 'string', 'max:100'],
            'postal_code' => ['required', 'string', 'max:10'],
            'is_default'  => ['nullable', 'boolean'],
        ]);

        $data['province'] = IndonesiaRegionService::normalizeProvince($data['province']) ?? $data['province'];
        return $data;
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateAddress($request);
        $userId = auth()->id();

        DB::transaction(function () use ($userId, $data, $request) {
            $hasAny = Address::where('user_id', $userId)->exists();
            $makeDefault = $request->boolean('is_default') || !$hasAny;

            if ($makeDefault) {
                Address::where('user_id', $userId)->update(['is_default' => false]);
            }

            Address::create([
                'user_id'     => $userId,
                'label'       => $data['label'],
                'recipient'   => $data['recipient'],
                'phone'       => $data['phone'],
                'street'      => $data['street'],
                'city'        => $data['city'],
                'province'    => $data['province'],
                'postal_code' => $data['postal_code'],
                'is_default'  => $makeDefault,
            ]);
        });

        return redirect()->route('member.profile', ['tab' => 'addresses'])
            ->with('success', 'Alamat baru berhasil disimpan.');
    }

    public function update(Request $request, Address $address): RedirectResponse
    {
        abort_if($address->user_id !== auth()->id(), 403);

        $data = $this->validateAddress($request);
        $userId = auth()->id();

        DB::transaction(function () use ($userId, $address, $data, $request) {
            $makeDefault = $request->boolean('is_default') || $address->is_default;

            if ($makeDefault) {
                Address::where('user_id', $userId)->where('id', '!=', $address->id)->update(['is_default' => false]);
            }

            $address->update([
                'label'       => $data['label'],
                'recipient'   => $data['recipient'],
                'phone'       => $data['phone'],
                'street'      => $data['street'],
                'city'        => $data['city'],
                'province'    => $data['province'],
                'postal_code' => $data['postal_code'],
                'is_default'  => $makeDefault,
            ]);
        });

        return redirect()->route('member.profile', ['tab' => 'addresses'])
            ->with('success', 'Alamat berhasil diperbarui.');
    }

    public function setDefault(Address $address): RedirectResponse
    {
        abort_if($address->user_id !== auth()->id(), 403);

        DB::transaction(function () use ($address) {
            Address::where('user_id', $address->user_id)->update(['is_default' => false]);
            $address->update(['is_default' => true]);
        });

        return redirect()->route('member.profile', ['tab' => 'addresses'])
            ->with('success', "Alamat \"{$address->label}\" dijadikan alamat utama.");
    }

    public function destroy(Address $address): RedirectResponse
    {
        abort_if($address->user_id !== auth()->id(), 403);

        $userId = $address->user_id;
        $wasDefault = $address->is_default;

        DB::transaction(function () use ($address, $userId, $wasDefault) {
            $address->delete();

            if ($wasDefault) {
                $next = Address::where('user_id', $userId)->latest()->first();
                $next?->update(['is_default' => true]);
            }
        });

        return redirect()->route('member.profile', ['tab' => 'addresses'])
            ->with('success', 'Alamat berhasil dihapus.');
    }
}
