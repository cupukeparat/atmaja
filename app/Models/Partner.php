<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Partner extends Model
{
    protected $guarded = ['id'];
    protected $casts = ['commission_value' => 'decimal:2'];

    public const TYPES = ['kampus' => 'Kampus', 'agen' => 'Agen / perujuk', 'sekolah' => 'Sekolah', 'lembaga' => 'Lembaga'];

    public function programs() { return $this->hasMany(Program::class); }
    public function leads() { return $this->hasMany(Lead::class); }
    public function referredStudents() { return $this->hasMany(Student::class, 'referrer_id'); }
    public function students() { return $this->hasMany(Student::class); }
    public function commissions() { return $this->hasMany(Commission::class); }
}
