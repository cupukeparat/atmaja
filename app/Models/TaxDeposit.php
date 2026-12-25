<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TaxDeposit extends Model
{
    protected $guarded = ['id'];
    protected $casts = ['deposited_at' => 'date', 'reported_at' => 'date', 'amount' => 'decimal:2'];
}
