<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Remittance extends Model
{
    protected $guarded = ['id'];
    protected $casts = ['date' => 'date', 'amount' => 'decimal:2', 'fx_amount' => 'decimal:2', 'fx_rate' => 'decimal:6'];

    public function partner() { return $this->belongsTo(Partner::class); }
    public function fromAccount() { return $this->belongsTo(Account::class, 'from_account_id'); }
    public function items() { return $this->hasMany(RemittanceItem::class); }
    public function approval() { return $this->morphOne(Approval::class, 'approvable'); }
}
