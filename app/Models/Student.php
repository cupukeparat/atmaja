<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

class Student extends Model
{
    use SoftDeletes;

    protected $guarded = ['id'];
    protected $casts = ['birth_date' => 'date', 'passport_expiry' => 'date'];
    protected $appends = ['photo_url', 'stage_label'];

    public function program() { return $this->belongsTo(Program::class); }
    public function partner() { return $this->belongsTo(Partner::class); }
    public function referrer() { return $this->belongsTo(Partner::class, 'referrer_id'); }
    public function counselor() { return $this->belongsTo(User::class, 'counselor_id'); }
    public function documents() { return $this->hasMany(StudentDocument::class); }
    public function invoices() { return $this->hasMany(Invoice::class); }
    public function visa() { return $this->hasOne(VisaProcess::class); }
    public function messages() { return $this->hasMany(WaMessage::class); }
    public function activities() { return $this->morphMany(Activity::class, 'subject'); }

    public function getPhotoUrlAttribute(): ?string
    {
        return $this->photo_path ? Storage::disk('public')->url($this->photo_path) : null;
    }

    public function getStageLabelAttribute(): ?string
    {
        return $this->stage ? (config('atmaja.stages')[$this->stage] ?? $this->stage) : null;
    }
}
