<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VisaEvent extends Model
{
    protected $guarded = ['id'];

    public function process() { return $this->belongsTo(VisaProcess::class, 'visa_process_id'); }
    public function user() { return $this->belongsTo(User::class); }
}
