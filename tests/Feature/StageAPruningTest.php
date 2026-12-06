<?php

namespace Tests\Feature;

use App\Models\Follower;
use App\Models\Outfit;
use App\Models\OutfitSave;
use App\Models\Partner;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class StageAPruningTest extends TestCase
{
    use RefreshDatabase;

    public function test_removed_duplicate_finance_and_restock_routes_return_404(): void
    {
        $member = User::factory()->create(['role' => 'member']);
        $adminPrefix = '/' . config('admin.entry_path');

        $this->withSession(['is_admin_authenticated' => true])
            ->get("{$adminPrefix}/rekening-admin")
            ->assertNotFound();

        $this->actingAs($member)
            ->get('/restock-alerts')
            ->assertNotFound();
    }

    public function test_legacy_member_routes_redirect_to_consolidated_editorial_tabs(): void
    {
        $member = User::factory()->create(['role' => 'member']);

        $this->actingAs($member)
            ->get(route('member.badges'))
            ->assertRedirect(route('member.profile', ['tab' => 'quests']));

        $this->actingAs($member)
            ->get(route('outfit.saved'))
            ->assertRedirect(route('wishlist.index', ['tab' => 'outfits']));

        $this->actingAs($member)
            ->get(route('member.following'))
            ->assertRedirect(route('member.profile', ['tab' => 'following']));
    }

    public function test_consolidated_wishlist_outfits_and_profile_following_tabs_render(): void
    {
        $member = User::factory()->create(['role' => 'member']);
        $partnerUser = User::factory()->create(['role' => 'partner']);
        $partner = Partner::create([
            'user_id'    => $partnerUser->id,
            'store_name' => 'Pruned Clean Store',
            'store_slug' => 'pruned-clean-' . uniqid(),
            'status'     => 'approved',
        ]);

        Follower::create(['user_id' => $member->id, 'partner_id' => $partner->id]);

        $outfit = Outfit::create([
            'title'           => 'Clean Street Look',
            'description'     => 'Curated outfit',
            'created_by_type' => 'admin',
            'created_by_id'   => 1,
            'is_active'       => true,
        ]);
        OutfitSave::create(['user_id' => $member->id, 'outfit_id' => $outfit->id]);

        // Saved outfits tab inside Wishlist
        $this->actingAs($member)
            ->get(route('wishlist.index', ['tab' => 'outfits']))
            ->assertOk()
            ->assertSee('Clean Street Look');

        // Followed stores tab inside Profile
        $this->actingAs($member)
            ->get(route('member.profile', ['tab' => 'following']))
            ->assertOk()
            ->assertSee('Pruned Clean Store');
    }
}
