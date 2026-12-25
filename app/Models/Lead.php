<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Lead extends Model
{
    protected $guarded = ['id'];

    public const STATUSES = ['new' => 'Baru', 'contacted' => 'Dihubungi', 'consult' => 'Konsultasi', 'converted' => 'Jadi siswa', 'lost' => 'Batal'];

    public function partner() { return $this->belongsTo(Partner::class); }
    public function program() { return $this->belongsTo(Program::class); }
    public function student() { return $this->belongsTo(Student::class); }
    public function assignee() { return $this->belongsTo(User::class, 'assigned_to'); }
}
