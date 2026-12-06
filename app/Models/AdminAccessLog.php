<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class AdminAccessLog extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'actor_name',
        'actor_role',
        'action',
        'summary',
        'method',
        'path',
        'ip_address',
        'user_agent',
        'details',
        'created_at',
    ];

    protected $casts = [
        'details'    => 'array',
        'created_at' => 'datetime',
    ];

    public static function record(array $attributes): void
    {
        try {
            if (!Schema::hasTable('admin_access_logs')) {
                return;
            }
            $attributes['created_at'] = $attributes['created_at'] ?? now();
            self::create($attributes);
        } catch (\Throwable $e) {
            // Never disrupt user traffic if logging fails
        }
    }
}
