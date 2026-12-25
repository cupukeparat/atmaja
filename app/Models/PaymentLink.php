<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PaymentLink extends Model
{
    protected $guarded = ['id'];
    protected $casts = ['amount' => 'decimal:2', 'raw' => 'array', 'expires_at' => 'datetime', 'paid_at' => 'datetime'];

    public function invoice() { return $this->belongsTo(Invoice::class); }
    public function payment() { return $this->belongsTo(Payment::class); }
}
