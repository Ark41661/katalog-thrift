<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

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
    ];

    protected $casts = [
        'total_amount' => 'integer',
        'shipping_cost' => 'integer',
        'distance_km' => 'integer',
        'cod_enabled' => 'boolean',
        'expedition_cost' => 'integer',
        'delivery_lat' => 'float',
        'delivery_lng' => 'float',
        'paid_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function items()
    {
        return $this->hasMany(OrderItem::class);
    }

    public function scopeForUser($query, $userId)
    {
        return $query->where('user_id', $userId);
    }
}
