<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RestockAlert extends Model
{
    protected $fillable = ['user_id', 'product_id', 'variant_id', 'is_sent', 'sent_at'];

    protected $casts = [
        'is_sent' => 'boolean',
        'sent_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }
}
