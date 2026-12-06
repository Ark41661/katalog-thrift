<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProductOffer extends Model
{
    protected $fillable = [
        'conversation_id',
        'product_id',
        'buyer_id',
        'partner_id',
        'original_price',
        'offered_price',
        'status',
        'responded_at',
    ];

    protected $casts = [
        'original_price' => 'integer',
        'offered_price'  => 'integer',
        'responded_at'   => 'datetime',
    ];

    public function conversation()
    {
        return $this->belongsTo(Conversation::class);
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function buyer()
    {
        return $this->belongsTo(User::class, 'buyer_id');
    }

    public function partner()
    {
        return $this->belongsTo(Partner::class);
    }

    /** Find active accepted offer for a buyer & product (authoritative deal price). */
    public static function activeAcceptedFor(int $buyerId, int $productId): ?self
    {
        return self::where('buyer_id', $buyerId)
            ->where('product_id', $productId)
            ->where('status', 'accepted')
            ->latest('id')
            ->first();
    }
}
