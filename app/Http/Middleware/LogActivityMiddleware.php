<?php

namespace App\Http\Middleware;

use App\Models\AdminAccessLog;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

class LogActivityMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        // Capture pre-request actor in case request is a logout
        [$preName, $preRole] = $this->resolveActor($request);

        $response = $next($request);

        // Skip health checks, AJAX quote/search polls, and viewing the log page itself
        $path = '/' . ltrim($request->path(), '/');
        if (
            $path === '/up'
            || $path === '/sitemap.xml'
            || str_contains($path, '/log-aktivitas')
            || str_starts_with($path, '/checkout/quote')
            || str_starts_with($path, '/checkout/cari-lokasi')
            || str_starts_with($path, '/checkout/reverse-geocode')
            || str_starts_with($path, '/cari/ajax')
        ) {
            return $response;
        }

        $method = strtoupper($request->method());
        $isWrite = in_array($method, ['POST', 'PUT', 'PATCH', 'DELETE'], true);
        $adminPrefix = '/' . trim((string) config('admin.entry_path', 'portal-admin-thrifthub'), '/');
        $isAdminPath = $path === $adminPrefix || str_starts_with($path, $adminPrefix . '/');
        $isPartnerPath = str_starts_with($path, '/mitra/');

        // Only log: (a) all write actions (login/logout/CRUD/checkout), or (b) Admin/Partner GET page access
        if (!$isWrite && !$isAdminPath && !$isPartnerPath) {
            return $response;
        }

        // Resolve actor after request (picks up freshly logged-in user) or fall back to pre-request actor (logout)
        [$actorName, $actorRole] = $this->resolveActor($request);
        if ($actorRole === 'guest' && $preRole !== 'guest') {
            $actorName = $preName;
            $actorRole = $preRole;
        }

        // Deduplicate repeated GET visits to the same page by the same actor within 5 minutes
        if (!$isWrite) {
            $dedupeKey = 'access_log_get_' . md5("{$actorRole}:{$actorName}:{$path}");
            if (!Cache::add($dedupeKey, 1, 300)) {
                return $response;
            }
        }

        $routeName = (string) ($request->route()?->getName() ?? '');
        [$action, $summary] = $this->describeAction($routeName, $method, $path, $actorName, $response->getStatusCode());

        // Sanitize payload for Details view (strip secrets & files)
        $cleanInput = collect($request->except([
            '_token', '_method', 'password', 'password_confirmation', 'current_password',
        ]))->map(function ($val) {
            if ($val instanceof \Illuminate\Http\UploadedFile) {
                return '[File: ' . $val->getClientOriginalName() . ']';
            }
            if (is_array($val)) {
                return count($val) > 10 ? '[Array: ' . count($val) . ' items]' : $val;
            }
            return is_string($val) ? mb_substr($val, 0, 200) : $val;
        })->all();

        AdminAccessLog::record([
            'actor_name' => mb_substr($actorName, 0, 120),
            'actor_role' => $actorRole,
            'action'     => $action,
            'summary'    => mb_substr($summary, 0, 255),
            'method'     => $method,
            'path'       => mb_substr($path, 0, 255),
            'ip_address' => $request->ip(),
            'user_agent' => mb_substr((string) $request->userAgent(), 0, 255),
            'details'    => [
                'route'       => $routeName ?: '-',
                'http_status' => $response->getStatusCode(),
                'query'       => $request->query() ?: null,
                'input'       => $isWrite && !empty($cleanInput) ? $cleanInput : null,
            ],
        ]);

        return $response;
    }

    private function resolveActor(Request $request): array
    {
        if ($request->hasSession() && $request->session()->get('is_admin_authenticated')) {
            $adminName = (string) ($request->session()->get('admin_display_name') ?: config('admin.username', 'admin'));
            return [$adminName, 'admin'];
        }

        if ($partnerUser = auth('partner')->user()) {
            $label = $partnerUser->partner?->store_name
                ? "{$partnerUser->partner->store_name} ({$partnerUser->email})"
                : $partnerUser->email;
            return [$label, 'partner'];
        }

        if ($user = auth()->user()) {
            return ["{$user->name} ({$user->email})", $user->role ?: 'member'];
        }

        return ['Tamu', 'guest'];
    }

    private function describeAction(string $routeName, string $method, string $path, string $actor, int $status): array
    {
        $map = [
            'admin.login.submit'        => ['Login Admin', 'Percobaan / login ke panel Admin'],
            'admin.logout'              => ['Logout Admin', 'Keluar dari panel Admin'],
            'admin.dashboard'           => ['Akses Dashboard Admin', 'Membuka halaman Dashboard Admin'],
            'admin.settings.update'     => ['Ubah Pengaturan Toko', 'Memperbarui konfigurasi toko & rekening'],
            'admin.orders.update-status'=> ['Ubah Status Pesanan', 'Admin mengubah status pesanan'],
            'admin.payouts.approve'     => ['Setujui Pencairan', 'Admin menyetujui pencairan dana mitra'],
            'admin.payouts.reject'      => ['Tolak Pencairan', 'Admin menolak pencairan dana mitra'],
            'admin.payouts.mark-paid'   => ['Bayar Pencairan', 'Admin menandai pencairan dana dibayar'],
            'admin.vouchers.store'      => ['Buat Voucher Promo', 'Admin membuat kode voucher baru'],
            'admin.vouchers.destroy'    => ['Hapus Voucher', 'Admin menghapus kode voucher'],
            'admin.disputes.resolve'    => ['Keputusan Komplain', 'Admin memutus komplain/retur pesanan'],
            'partner.login.submit'      => ['Login Mitra', 'Login ke portal Mitra'],
            'partner.logout'            => ['Logout Mitra', 'Keluar dari portal Mitra'],
            'partner.dashboard'         => ['Akses Dashboard Mitra', 'Membuka Dashboard Mitra'],
            'partner.products.store'    => ['Tambah Produk', 'Mitra menambahkan produk baru'],
            'partner.products.update'   => ['Edit Produk', 'Mitra memperbarui data produk'],
            'partner.orders.update-status' => ['Update Pesanan', 'Mitra memperbarui status / resi pesanan'],
            'partner.payouts.store'     => ['Ajukan Pencairan', 'Mitra mengajukan pencairan dana'],
            'member.login.submit'       => ['Login Member', 'Pembeli login ke storefront'],
            'member.register.submit'    => ['Daftar Member', 'Pendaftaran akun pembeli baru'],
            'member.logout'             => ['Logout Member', 'Pembeli keluar dari akun'],
            'checkout.store'            => ['Buat Pesanan', 'Pembeli melakukan checkout pesanan'],
            'orders.payment-proof'      => ['Upload Bukti Bayar', 'Pembeli mengunggah bukti transfer'],
            'orders.cancel'             => ['Batalkan Pesanan', 'Pembeli membatalkan pesanan pending'],
            'orders.dispute'            => ['Ajukan Komplain', 'Pembeli mengajukan komplain/retur'],
            'webhooks.midtrans'         => ['Webhook Midtrans', 'Notifikasi pembayaran dari Midtrans'],
        ];

        if (isset($map[$routeName])) {
            return $map[$routeName];
        }

        if ($method === 'GET') {
            return ['Akses Halaman', "Mengakses {$path}"];
        }

        return ["Aksi {$method}", "{$method} {$path} (HTTP {$status})"];
    }
}
