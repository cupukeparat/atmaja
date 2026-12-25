<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Journal extends Model
{
    protected $guarded = ['id'];
    protected $casts = ['date' => 'date'];

    public const SOURCES = ['tagihan' => 'Tagihan', 'pembayaran' => 'Pembayaran', 'biaya' => 'Biaya', 'penerusan' => 'Penerusan', 'komisi' => 'Komisi', 'pajak' => 'Pajak', 'kas' => 'Kas & Bank', 'manual' => 'Manual'];

    public function lines() { return $this->hasMany(JournalLine::class); }
    public function reference() { return $this->morphTo(); }
    public function creator() { return $this->belongsTo(User::class, 'created_by'); }
}
