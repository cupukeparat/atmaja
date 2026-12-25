<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class JournalLine extends Model
{
    public $timestamps = false;
    protected $guarded = ['id'];
    protected $casts = ['debit' => 'decimal:2', 'credit' => 'decimal:2', 'fx_amount' => 'decimal:2'];

    public function journal() { return $this->belongsTo(Journal::class); }
    public function account() { return $this->belongsTo(Account::class); }
    public function student() { return $this->belongsTo(Student::class); }
}
