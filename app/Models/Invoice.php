<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Invoice extends Model
{
    protected $guarded = ['id'];
    protected $casts = ['date' => 'date', 'due_date' => 'date', 'total' => 'decimal:2', 'paid' => 'decimal:2'];
    protected $appends = ['balance'];

    public function student() { return $this->belongsTo(Student::class); }
    public function items() { return $this->hasMany(InvoiceItem::class); }
    public function payments() { return $this->hasMany(Payment::class); }
    public function links() { return $this->hasMany(PaymentLink::class); }

    public function getBalanceAttribute(): float
    {
        return round((float) $this->total - (float) $this->paid, 2);
    }

    public function scopeOpen($q) { return $q->whereIn('status', ['unpaid', 'partial']); }
}
