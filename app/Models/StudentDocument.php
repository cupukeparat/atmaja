<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StudentDocument extends Model
{
    protected $guarded = ['id'];
    protected $casts = ['expires_at' => 'date', 'uploaded_at' => 'datetime', 'verified_at' => 'datetime'];

    public const STATUSES = ['none' => 'Belum ada', 'review' => 'Menunggu review', 'revision' => 'Perlu revisi', 'verified' => 'Terverifikasi'];

    public function student() { return $this->belongsTo(Student::class); }
    public function verifier() { return $this->belongsTo(User::class, 'verified_by'); }
}
