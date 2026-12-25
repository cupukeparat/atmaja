<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WaMessage extends Model
{
    protected $guarded = ['id'];
    protected $casts = ['sent_at' => 'datetime'];

    public function student() { return $this->belongsTo(Student::class); }
    public function sender() { return $this->belongsTo(User::class, 'sent_by'); }
}
