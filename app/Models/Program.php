<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Program extends Model
{
    protected $guarded = ['id'];
    protected $casts = ['price' => 'decimal:2'];

    public function partner() { return $this->belongsTo(Partner::class); }
    public function students() { return $this->hasMany(Student::class); }
}
