<?php

namespace App\Services;

use App\Models\Account;
use App\Models\Journal;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Satu-satunya pintu untuk mencatat jurnal. Setiap transaksi keuangan
 * (tagihan, pembayaran, biaya, penerusan, komisi, pajak, kas) lewat sini
 * sehingga buku besar selalu seimbang.
 */
class JournalService
{
    /**
     * @param  array<int, array{account: string|int|Account, debit?: float, credit?: float, memo?: string, student_id?: int|null, fx_amount?: float|null}>  $lines
     */
    public function post(string $date, string $description, string $source, array $lines, ?Model $reference = null): Journal
    {
        $rows = [];
        $debit = 0.0;
        $credit = 0.0;

        foreach ($lines as $l) {
            $d = round((float) ($l['debit'] ?? 0), 2);
            $c = round((float) ($l['credit'] ?? 0), 2);
            if ($d < 0 || $c < 0) {
                throw new InvalidArgumentException('Nilai debit/kredit tidak boleh negatif.');
            }
            if ($d == 0.0 && $c == 0.0) {
                continue;
            }
            if ($d > 0 && $c > 0) {
                throw new InvalidArgumentException('Satu baris jurnal hanya boleh debit atau kredit.');
            }
            $rows[] = [
                'account_id' => $this->accountId($l['account']),
                'debit' => $d,
                'credit' => $c,
                'memo' => $l['memo'] ?? null,
                'student_id' => $l['student_id'] ?? null,
                'fx_amount' => $l['fx_amount'] ?? null,
            ];
            $debit += $d;
            $credit += $c;
        }

        if (count($rows) < 2) {
            throw new InvalidArgumentException('Jurnal minimal berisi dua baris.');
        }
        if (abs($debit - $credit) > 0.004) {
            throw new InvalidArgumentException(sprintf('Jurnal tidak seimbang: debit %s, kredit %s.', number_format($debit, 2, ',', '.'), number_format($credit, 2, ',', '.')));
        }

        return DB::transaction(function () use ($date, $description, $source, $rows, $reference) {
            $journal = Journal::create([
                'number' => Numbering::next('JU', $date),
                'date' => $date,
                'description' => $description,
                'source' => $source,
                'reference_type' => $reference?->getMorphClass(),
                'reference_id' => $reference?->getKey(),
                'created_by' => auth()->id(),
            ]);
            $journal->lines()->createMany($rows);

            return $journal->load('lines');
        });
    }

    private function accountId(string|int|Account $a): int
    {
        if ($a instanceof Account) {
            return $a->id;
        }
        if (is_int($a) || ctype_digit((string) $a)) {
            return (int) $a; // id akun (angka) — kode akun selalu berformat 1-1110
        }
        $code = config('atmaja.accounts.'.$a, $a);
        $id = Account::query()->where('code', $code)->value('id');
        if (! $id) {
            throw new InvalidArgumentException("Akun {$code} tidak ditemukan.");
        }

        return $id;
    }
}
