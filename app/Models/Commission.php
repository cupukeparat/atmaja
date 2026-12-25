<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Commission extends Model
{
    protected $guarded = ['id'];
    protected $casts = ['date' => 'date', 'gross' => 'decimal:2', 'tax_amount' => 'decimal:2', 'net' => 'decimal:2'];

    public function partner() { return $this->belongsTo(Partner::class); }
    public function student() { return $this->belongsTo(Student::class); }
    public function approval() { return $this->morphOne(Approval::class, 'approvable'); }
}
