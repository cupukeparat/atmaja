<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    protected $guarded = ['id'];
    protected $casts = ['date' => 'date', 'amount' => 'decimal:2', 'fee' => 'decimal:2'];

    public function invoice() { return $this->belongsTo(Invoice::class); }
    public function cashAccount() { return $this->belongsTo(Account::class, 'cash_account_id'); }
}
