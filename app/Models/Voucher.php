<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Voucher extends Model
{
    protected $fillable = [
        'code',
        'name',
        'type',
        'value',
        'max_discount',
        'min_order',
        'usage_limit',
        'used_count',
        'expires_at',
        'is_active',
    ];

    protected $casts = [
        'value'        => 'integer',
        'max_discount' => 'integer',
        'min_order'    => 'integer',
        'usage_limit'  => 'integer',
        'used_count'   => 'integer',
        'expires_at'   => 'datetime',
        'is_active'    => 'boolean',
    ];

    public static function findByCode(?string $code): ?self
    {
        $clean = strtoupper(trim((string) $code));
        if ($clean === '') {
            return null;
        }
        return self::where('code', $clean)->first();
    }

    public function validateFor(int $subtotal, int $shippingTotal = 0): array
    {
        if (!$this->is_active) {
            return ['valid' => false, 'message' => 'Voucher sudah tidak aktif.', 'discount' => 0];
        }

        if ($this->expires_at && $this->expires_at->isPast()) {
            return ['valid' => false, 'message' => 'Voucher sudah kedaluwarsa.', 'discount' => 0];
        }

        if ($this->usage_limit !== null && $this->used_count >= $this->usage_limit) {
            return ['valid' => false, 'message' => 'Kuota voucher sudah habis.', 'discount' => 0];
        }

        if ($subtotal < $this->min_order) {
            return [
                'valid'    => false,
                'message'  => 'Minimal belanja Rp ' . number_format($this->min_order, 0, ',', '.') . ' untuk memakai voucher ini.',
                'discount' => 0,
            ];
        }

        $discount = $this->calculateDiscount($subtotal, $shippingTotal);

        return [
            'valid'    => true,
            'message'  => "Voucher {$this->code} diterapkan!",
            'discount' => $discount,
        ];
    }

    public function calculateDiscount(int $subtotal, int $shippingTotal = 0): int
    {
        if ($this->type === 'percent') {
            $raw = (int) round($subtotal * ($this->value / 100));
            if ($this->max_discount !== null && $this->max_discount > 0) {
                $raw = min($raw, $this->max_discount);
            }
            return min($raw, $subtotal);
        }

        if ($this->type === 'free_shipping') {
            $cap = $this->value > 0 ? $this->value : $shippingTotal;
            return min($shippingTotal, $cap);
        }

        // fixed
        return min($this->value, $subtotal);
    }
}
