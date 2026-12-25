<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RemittanceItem extends Model
{
    public $timestamps = false;
    protected $guarded = ['id'];

    public function remittance() { return $this->belongsTo(Remittance::class); }
    public function student() { return $this->belongsTo(Student::class); }
}
