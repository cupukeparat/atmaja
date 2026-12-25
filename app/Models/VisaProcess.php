<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VisaProcess extends Model
{
    protected $guarded = ['id'];

    public function student() { return $this->belongsTo(Student::class); }
    public function events() { return $this->hasMany(VisaEvent::class); }

    public function steps(): array
    {
        return config('atmaja.visa_routes')[$this->route]['steps'] ?? [];
    }

    public function isDone(): bool
    {
        return $this->current_step >= count($this->steps());
    }
}
