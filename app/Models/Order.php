<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class Order extends Model
{
    protected $fillable = [
        'user_id', 'order_number', 'status', 'total_amount',
        'recipient', 'phone', 'address', 'city', 'province', 'postal_code',
        'notes', 'shipping_method', 'distance_km', 'shipping_cost',
        'delivery_zone', 'cod_enabled', 'courier_type', 'expedition_courier', 'expedition_cost',
        'expedition_service', 'expedition_etd',
        'payment_method', 'delivery_lat', 'delivery_lng',
        'paid_at',
        'payment_proof_path', 'payment_proof_uploaded_at',
        'tracking_number', 'shipped_at', 'delivered_at',
        'cancelled_at', 'cancel_reason',
        'payment_gateway', 'payment_snap_token', 'payment_redirect_url',
        'payment_transaction_id', 'payment_gateway_status',
        'voucher_code', 'discount_amount',
    ];

    protected $casts = [
        'total_amount'              => 'integer',
        'discount_amount'           => 'integer',
        'shipping_cost'             => 'integer',
        'distance_km'               => 'integer',
        'cod_enabled'               => 'boolean',
        'expedition_cost'           => 'integer',
        'delivery_lat'              => 'float',
        'delivery_lng'              => 'float',
        'paid_at'                   => 'datetime',
        'payment_proof_uploaded_at' => 'datetime',
        'shipped_at'                => 'datetime',
        'delivered_at'              => 'datetime',
        'cancelled_at'              => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function items()
    {
        return $this->hasMany(OrderItem::class);
    }

    public function dispute()
    {
        return $this->hasOne(OrderDispute::class)->latestOfMany();
    }

    public function scopeForUser($query, $userId)
    {
        return $query->where('user_id', $userId);
    }

    public function getPaymentProofUrlAttribute(): ?string
    {
        if (!$this->payment_proof_path) {
            return null;
        }
        return Storage::url($this->payment_proof_path);
    }

    /**
     * Atomically restore product & variant stock when an order is cancelled.
     * Caller should invoke inside a DB::transaction with locked order row.
     */
    public function restoreStock(): void
    {
        $this->load('items');

        foreach ($this->items as $item) {
            if ($item->variant_id) {
                $variant = ProductVariant::where('id', $item->variant_id)->lockForUpdate()->first();
                if ($variant) {
                    $variant->increment('stock', $item->quantity);
                    $variant->update(['is_sold' => false]);
                }
            }

            if ($item->product_id) {
                $product = Product::where('id', $item->product_id)->lockForUpdate()->first();
                if ($product) {
                    $product->increment('stock', $item->quantity);
                    $product->update(['is_sold' => false]);
                }
            }
        }
    }
}
