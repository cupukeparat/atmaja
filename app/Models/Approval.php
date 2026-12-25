<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Approval extends Model
{
    protected $guarded = ['id'];
    protected $casts = ['amount' => 'decimal:2', 'decided_at' => 'datetime'];

    public function approvable() { return $this->morphTo(); }
    public function requester() { return $this->belongsTo(User::class, 'requested_by'); }
    public function decider() { return $this->belongsTo(User::class, 'decided_by'); }
}
