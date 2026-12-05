<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Payout extends Model
{
    protected $fillable = [
        'partner_id', 'payout_number', 'amount', 'admin_fee', 'net_amount', 'status',
        'bank_name', 'bank_account', 'bank_holder',
        'period_start', 'period_end', 'notes', 'admin_notes',
        'requested_at', 'approved_at', 'paid_at', 'transfer_proof_path',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'admin_fee' => 'decimal:2',
        'net_amount' => 'decimal:2',
        'period_start' => 'date',
        'period_end' => 'date',
        'requested_at' => 'datetime',
        'approved_at' => 'datetime',
        'paid_at' => 'datetime',
    ];

    public function partner()
    {
        return $this->belongsTo(Partner::class);
    }
}
