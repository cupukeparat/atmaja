<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Activity extends Model
{
    protected $guarded = ['id'];

    public function subject() { return $this->morphTo(); }
    public function user() { return $this->belongsTo(User::class); }

    public static function log(Model $subject, string $description): self
    {
        return static::create(['subject_type' => $subject->getMorphClass(), 'subject_id' => $subject->getKey(), 'description' => $description, 'user_id' => auth()->id()]);
    }
}
