<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\View\View;

class AdminNotificationController extends Controller
{
    private function resolveAdminUser(): ?User
    {
        $current = auth()->user();
        if ($current && $current->isAdmin()) {
            return $current;
        }

        return User::where('role', 'admin')->orderBy('id')->first();
    }

    public function index(): View
    {
        $adminUser = $this->resolveAdminUser();

        $notifications = $adminUser
            ? $adminUser->notifications()->latest()->paginate(20)->withQueryString()
            : new LengthAwarePaginator([], 0, 20, 1, ['path' => request()->url()]);

        return view('admin.notifications', [
            'storeName'     => config('catalog.store_name'),
            'notifications' => $notifications,
        ]);
    }

    public function markRead(string $id): RedirectResponse
    {
        $adminUser = $this->resolveAdminUser();
        $adminUser?->notifications()->where('id', $id)->first()?->markAsRead();

        return back()->with('success', 'Notifikasi ditandai sudah dibaca.');
    }

    public function markAllRead(): RedirectResponse
    {
        $adminUser = $this->resolveAdminUser();
        $adminUser?->unreadNotifications->markAsRead();

        return back()->with('success', 'Semua notifikasi ditandai sudah dibaca.');
    }
}
