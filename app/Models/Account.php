<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Account extends Model
{
    protected $guarded = ['id'];
    protected $casts = ['is_cash' => 'boolean', 'active' => 'boolean'];

    public const TYPES = ['asset' => 'Aset', 'liability' => 'Liabilitas', 'equity' => 'Ekuitas', 'revenue' => 'Pendapatan', 'expense' => 'Beban'];

    public function lines() { return $this->hasMany(JournalLine::class); }

    public static function code(string $key): self
    {
        return static::query()->where('code', config('atmaja.accounts.'.$key, $key))->firstOrFail();
    }

    /** Saldo normal: aset & beban = debit - kredit; lainnya = kredit - debit */
    public function balance(?string $until = null, ?string $from = null): float
    {
        $q = $this->lines()->join('journals', 'journals.id', '=', 'journal_lines.journal_id');
        if ($from) { $q->where('journals.date', '>=', $from); }
        if ($until) { $q->where('journals.date', '<=', $until); }
        $r = $q->selectRaw('COALESCE(SUM(debit),0) d, COALESCE(SUM(credit),0) c')->first();
        $d = (float) $r->d; $c = (float) $r->c;

        return in_array($this->type, ['asset', 'expense'], true) ? $d - $c : $c - $d;
    }

    public function fxBalance(?string $until = null): float
    {
        $q = $this->lines()->join('journals', 'journals.id', '=', 'journal_lines.journal_id');
        if ($until) { $q->where('journals.date', '<=', $until); }

        return (float) $q->selectRaw('COALESCE(SUM(CASE WHEN debit > 0 THEN fx_amount ELSE -fx_amount END),0) v')->value('v');
    }
}
