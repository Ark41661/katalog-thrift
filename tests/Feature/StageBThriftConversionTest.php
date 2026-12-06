<?php

namespace Tests\Feature;

use App\Models\Cart;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Partner;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class StageBThriftConversionTest extends TestCase
{
    use RefreshDatabase;

    private function createPartner(string $name = 'Bandung Thrift'): array
    {
        $user = User::factory()->create(['role' => 'partner']);
        $partner = Partner::create([
            'user_id'    => $user->id,
            'store_name' => $name,
            'store_slug' => Str::slug($name) . '-' . uniqid(),
            'status'     => 'approved',
        ]);
        return [$user, $partner];
    }

    public function test_partner_can_upload_multi_photo_gallery_and_thrift_details_and_delete_gallery_image(): void
    {
        Storage::fake('public');

        [$partnerUser, $partner] = $this->createPartner('Gallery Vault');

        $this->actingAs($partnerUser, 'partner')
            ->post(route('partner.products.store'), [
                'name'           => 'Carhartt Detroit Vintage',
                'brand'          => 'Carhartt',
                'product_type'   => 'jacket',
                'price'          => 450000,
                'size'           => 'L',
                'condition'      => '9/10',
                'description'    => 'Jaket kanvas tebal original.',
                'image'          => 'https://example.com/main.jpg',
                'is_active'      => 1,
                'is_washed'      => 1,
                'chest_cm'       => 58,
                'length_cm'      => 72,
                'defect_notes'   => 'Sedikit fading natural di lengan kiri',
                'gallery_images' => [
                    UploadedFile::fake()->create('back.jpg', 80, 'image/jpeg'),
                    UploadedFile::fake()->create('tag.png', 60, 'image/png'),
                ],
            ])
            ->assertRedirect(route('partner.products.index'));

        $product = Product::where('name', 'Carhartt Detroit Vintage')->with('images')->firstOrFail();
        $this->assertTrue($product->is_washed);
        $this->assertSame(58, $product->chest_cm);
        $this->assertSame(72, $product->length_cm);
        $this->assertSame('Sedikit fading natural di lengan kiri', $product->defect_notes);
        $this->assertCount(2, $product->images);
        $this->assertCount(3, $product->gallery_urls);

        // Catalog detail renders gallery count, laundry badge, LD x P, and defect note
        $this->get(route('catalog.show', $product->slug))
            ->assertOk()
            ->assertSee('3 foto')
            ->assertSee('Sudah Laundry')
            ->assertSee('LD 58cm × P 72cm')
            ->assertSee('Sedikit fading natural di lengan kiri');

        // Delete 1 gallery image on edit
        $imgToDelete = $product->images->first();
        Storage::disk('public')->assertExists($imgToDelete->image_path);

        $this->actingAs($partnerUser, 'partner')
            ->put(route('partner.products.update', $product), [
                'name'             => 'Carhartt Detroit Vintage',
                'brand'            => 'Carhartt',
                'product_type'     => 'jacket',
                'price'            => 450000,
                'size'             => 'L',
                'condition'        => '9/10',
                'description'      => 'Jaket kanvas tebal original.',
                'image'            => 'https://example.com/main.jpg',
                'is_active'        => 1,
                'is_washed'        => 1,
                'chest_cm'         => 58,
                'length_cm'        => 72,
                'delete_image_ids' => [$imgToDelete->id],
            ])
            ->assertRedirect(route('partner.products.index'));

        $this->assertSame(1, ProductImage::where('product_id', $product->id)->count());
        Storage::disk('public')->assertMissing($imgToDelete->image_path);
    }

    public function test_expire_pending_orders_command_only_cancels_unpaid_expired_transfer_orders(): void
    {
        $buyer = User::factory()->create(['role' => 'member']);
        [, $partner] = $this->createPartner('Expire Store');

        $makeOrder = function (string $name, int $hoursAgo, string $payMethod = 'transfer', ?string $proof = null) use ($buyer, $partner) {
            $prod = Product::create([
                'partner_id'  => $partner->id,
                'slug'        => 'p-' . uniqid(),
                'name'        => $name,
                'brand'       => 'Nike',
                'price'       => 200000,
                'size'        => 'M',
                'condition'   => '9/10',
                'description' => 'Item.',
                'image'       => 'https://example.com/p.jpg',
                'is_active'   => true,
                'is_sold'     => true,
                'stock'       => 0,
            ]);
            $order = Order::create([
                'user_id'            => $buyer->id,
                'order_number'       => 'INV/20261205/' . strtoupper(Str::random(6)),
                'status'             => 'pending',
                'total_amount'       => 214000,
                'recipient'          => 'Buyer',
                'phone'              => '08123456789',
                'address'            => 'Jl. Test',
                'city'               => 'Kota Bandung',
                'province'           => 'Jawa Barat',
                'postal_code'        => '40111',
                'payment_method'     => $payMethod,
                'payment_proof_path' => $proof,
            ]);
            Order::where('id', $order->id)->update(['created_at' => now()->subHours($hoursAgo)]);
            OrderItem::create([
                'order_id' => $order->id, 'product_id' => $prod->id,
                'product_name' => $prod->name, 'product_price' => 200000, 'quantity' => 1, 'subtotal' => 200000,
            ]);
            return [$order, $prod];
        };

        [$expiredUnpaid, $prodExpired] = $makeOrder('Expired Unpaid', 26, 'transfer', null);
        [$oldWithProof, $prodProof]    = $makeOrder('Old With Proof', 30, 'transfer', 'payment-proofs/ok.jpg');
        [$oldCod, $prodCod]            = $makeOrder('Old COD', 30, 'cod', null);
        [$freshUnpaid, $prodFresh]     = $makeOrder('Fresh Unpaid', 2, 'transfer', null);

        Artisan::call('orders:expire-pending', ['--hours' => 24]);

        // Only expired unpaid transfer order is cancelled and restocked
        $this->assertSame('cancelled', $expiredUnpaid->fresh()->status);
        $this->assertSame(1, $prodExpired->fresh()->stock);
        $this->assertFalse($prodExpired->fresh()->is_sold);

        // Others remain pending
        $this->assertSame('pending', $oldWithProof->fresh()->status);
        $this->assertSame(0, $prodProof->fresh()->stock);
        $this->assertSame('pending', $oldCod->fresh()->status);
        $this->assertSame(0, $prodCod->fresh()->stock);
        $this->assertSame('pending', $freshUnpaid->fresh()->status);
        $this->assertSame(0, $prodFresh->fresh()->stock);
    }

    public function test_partner_origin_city_drives_intra_city_and_intra_province_shipping_rates(): void
    {
        Http::fake(['*' => Http::response([], 200)]);

        $buyer = User::factory()->create(['role' => 'member']);
        [$partnerUser, $partner] = $this->createPartner('Bandung Origin Store');

        // Partner saves origin_province & origin_city in profile
        $this->actingAs($partnerUser, 'partner')
            ->put(route('partner.profile.update'), [
                'store_name'      => 'Bandung Origin Store',
                'origin_province' => 'Jawa Barat',
                'origin_city'     => 'Kota Bandung',
            ])
            ->assertRedirect();

        $partner->refresh();
        $this->assertSame('Jawa Barat', $partner->origin_province);
        $this->assertSame('Kota Bandung', $partner->origin_city);

        $product = Product::create([
            'partner_id'  => $partner->id,
            'slug'        => 'bdg-' . uniqid(),
            'name'        => 'Bandung Hoodie',
            'brand'       => 'Stussy',
            'price'       => 300000,
            'size'        => 'L',
            'condition'   => '9/10',
            'description' => 'Hoodie Bandung.',
            'image'       => 'https://example.com/h.jpg',
            'is_active'   => true,
            'is_sold'     => false,
            'stock'       => 3,
        ]);

        // 1. Buyer in Kota Bandung (same city as partner!) => JNE REG intra-city Rp 9.000
        Cart::create(['user_id' => $buyer->id, 'product_id' => $product->id, 'quantity' => 1]);
        $this->actingAs($buyer)->post(route('checkout.store'), [
            'recipient'          => 'Rina BDG',
            'phone'              => '08123456789',
            'address'            => 'Jl. Dago No. 5',
            'city'               => 'Kota Bandung',
            'province'           => 'Jawa Barat',
            'postal_code'        => '40135',
            'courier_type'       => 'ekspedisi',
            'expedition_courier' => 'jne',
            'expedition_service' => 'REG',
            'payment_method'     => 'transfer',
        ])->assertRedirect();

        $orderSameCity = Order::latest('id')->first();
        $this->assertSame(9000, $orderSameCity->expedition_cost);

        // 2. Buyer in Kota Cirebon (same province Jawa Barat!) => JNE REG intra-province Rp 10.000
        Cart::create(['user_id' => $buyer->id, 'product_id' => $product->id, 'quantity' => 1]);
        $this->actingAs($buyer)->post(route('checkout.store'), [
            'recipient'          => 'Budi CRB',
            'phone'              => '08123456780',
            'address'            => 'Jl. Siliwangi 1',
            'city'               => 'Kota Cirebon',
            'province'           => 'Jawa Barat',
            'postal_code'        => '45124',
            'courier_type'       => 'ekspedisi',
            'expedition_courier' => 'jne',
            'expedition_service' => 'REG',
            'payment_method'     => 'transfer',
        ])->assertRedirect();

        $orderSameProv = Order::latest('id')->first();
        $this->assertSame(10000, $orderSameProv->expedition_cost);
    }
}
