<?php
namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\IndonesiaRegionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(): View
    {
        $user = auth()->user();

        $badges = $user->badges;
        $logs = $user->activityLogs()->latest()->take(50)->get();

        $recentOrders = Order::with('items')
            ->where('user_id', $user->id)
            ->latest()
            ->take(5)
            ->get();

        $reviewCount = $user->reviews()->count();
        $wishlistCount = $user->wishlists()->count();
        $followCount = $user->followers()->count();
        $questionCount = $user->questions()->count();
        $ugcCount = $user->approvedUgcPhotos()->count();

        $quests = [
            [
                'name' => 'Reviewer Pertama',
                'desc' => 'Beri review pertamamu',
                'icon' => '⭐',
                'progress' => min(1, $reviewCount),
                'target' => 1,
                'points' => 25,
                'done' => $reviewCount >= 1,
            ],
            [
                'name' => 'Top Reviewer',
                'desc' => 'Beri 10 review produk',
                'icon' => '📝',
                'progress' => min(10, $reviewCount),
                'target' => 10,
                'points' => 25,
                'done' => $reviewCount >= 10,
            ],
            [
                'name' => 'Wishlist Collector',
                'desc' => 'Simpan 10 produk ke wishlist',
                'icon' => '❤️',
                'progress' => min(10, $wishlistCount),
                'target' => 10,
                'points' => 25,
                'done' => $wishlistCount >= 10,
            ],
            [
                'name' => 'Master Wishlist',
                'desc' => 'Simpan 50 produk ke wishlist',
                'icon' => '💎',
                'progress' => min(50, $wishlistCount),
                'target' => 50,
                'points' => 25,
                'done' => $wishlistCount >= 50,
            ],
            [
                'name' => 'Fashion Follower',
                'desc' => 'Ikuti 5 toko mitra',
                'icon' => '👥',
                'progress' => min(5, $followCount),
                'target' => 5,
                'points' => 25,
                'done' => $followCount >= 5,
            ],
            [
                'name' => 'Pembeli Penasaran',
                'desc' => 'Ajukan pertanyaan pertama',
                'icon' => '❓',
                'progress' => min(1, $questionCount),
                'target' => 1,
                'points' => 25,
                'done' => $questionCount >= 1,
            ],
            [
                'name' => 'Komunitas Aktif',
                'desc' => 'Ajukan 10 pertanyaan',
                'icon' => '💬',
                'progress' => min(10, $questionCount),
                'target' => 10,
                'points' => 25,
                'done' => $questionCount >= 10,
            ],
            [
                'name' => 'UGC Contributor',
                'desc' => 'Upload foto komunitas',
                'icon' => '📸',
                'progress' => min(1, $ugcCount),
                'target' => 1,
                'points' => 25,
                'done' => $ugcCount >= 1,
            ],
            [
                'name' => 'Top UGC Contributor',
                'desc' => '5 foto komunitas disetujui',
                'icon' => '🏆',
                'progress' => min(5, $ugcCount),
                'target' => 5,
                'points' => 25,
                'done' => $ugcCount >= 5,
            ],
        ];

        $totalQuests = count($quests);
        $doneQuests = count(array_filter($quests, fn($q) => $q['done']));
        $addresses = $user->addresses()->orderByDesc('is_default')->latest()->get();
        $followedPartners = $user->followers()->with('partner')->latest('created_at')->get()
            ->filter(fn($f) => $f->partner !== null)
            ->values();

        return view('member.profile', [
            'user'             => $user,
            'badges'           => $badges,
            'logs'             => $logs,
            'quests'           => $quests,
            'totalQuests'      => $totalQuests,
            'doneQuests'       => $doneQuests,
            'recentOrders'     => $recentOrders,
            'addresses'        => $addresses,
            'followedPartners' => $followedPartners,
            'provinceCityMap'  => IndonesiaRegionService::provinceCityMap(),
            'activeTab'        => request()->get('tab', 'profile'),
            'storeName'        => config('catalog.store_name'),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = auth()->user();
        $data = $request->validate([
            'name'  => ['required', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'max:20'],
            'bio'   => ['nullable', 'string', 'max:500'],
        ]);

        $user->update($data);

        return back()->with('success', 'Profil berhasil diperbarui.');
    }
}
