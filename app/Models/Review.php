<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Review extends Model
{
    protected $fillable = [
        'user_id',
        'product_id',
        'rating',
        'comment',
    ];

    protected $casts = [
        'rating' => 'integer',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function helpfulness()
    {
        return $this->hasMany(ReviewHelpfulness::class);
    }

    public function helpfulCount()
    {
        return $this->helpfulness()->where('vote', true)->count();
    }

    public function unhelpfulCount()
    {
        return $this->helpfulness()->where('vote', false)->count();
    }
}
