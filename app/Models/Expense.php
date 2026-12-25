<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Expense extends Model
{
    protected $guarded = ['id'];
    protected $casts = ['date' => 'date', 'amount' => 'decimal:2'];

    public function account() { return $this->belongsTo(Account::class); }
    public function cashAccount() { return $this->belongsTo(Account::class, 'cash_account_id'); }
    public function student() { return $this->belongsTo(Student::class); }
    public function approval() { return $this->morphOne(Approval::class, 'approvable'); }
}
