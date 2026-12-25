<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Bagan akun. Rekening kas/bank adalah akun dengan is_cash = true.
        Schema::create('accounts', function (Blueprint $t) {
            $t->id();
            $t->string('code', 20)->unique();
            $t->string('name');
            $t->string('type', 10); // asset | liability | equity | revenue | expense
            $t->string('category', 40)->nullable(); // mis. "Biaya tetap", "Biaya variabel", "Layanan"
            $t->boolean('is_cash')->default(false);
            $t->string('currency', 3)->default('IDR');
            $t->string('bank_name')->nullable();
            $t->string('account_no', 40)->nullable();
            $t->boolean('active')->default(true);
            $t->timestamps();
        });

        Schema::create('journals', function (Blueprint $t) {
            $t->id();
            $t->string('number', 30)->unique();
            $t->date('date');
            $t->string('description');
            $t->string('source', 20)->default('manual'); // tagihan | pembayaran | biaya | penerusan | komisi | pajak | kas | manual
            $t->nullableMorphs('reference');
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
            $t->index('date');
        });

        Schema::create('journal_lines', function (Blueprint $t) {
            $t->id();
            $t->foreignId('journal_id')->constrained()->cascadeOnDelete();
            $t->foreignId('account_id')->constrained();
            $t->decimal('debit', 18, 2)->default(0);
            $t->decimal('credit', 18, 2)->default(0);
            $t->string('memo')->nullable();
            $t->foreignId('student_id')->nullable()->constrained()->nullOnDelete();
            $t->decimal('fx_amount', 18, 2)->nullable(); // nominal valas utk akun MYR/CNY
            $t->index(['account_id', 'journal_id']);
        });

        Schema::create('invoices', function (Blueprint $t) {
            $t->id();
            $t->string('number', 30)->unique();
            $t->foreignId('student_id')->constrained();
            $t->date('date');
            $t->date('due_date');
            $t->string('kind', 10); // layanan (pendapatan Atmaja) | titipan (dana kampus)
            $t->string('description');
            $t->decimal('total', 18, 2);
            $t->decimal('paid', 18, 2)->default(0);
            $t->string('status', 10)->default('unpaid'); // unpaid | partial | paid | void
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
        });

        Schema::create('invoice_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('invoice_id')->constrained()->cascadeOnDelete();
            $t->string('description');
            $t->foreignId('account_id')->constrained(); // akun pendapatan atau utang titipan
            $t->string('currency', 3)->default('IDR');
            $t->decimal('fx_amount', 18, 2)->nullable();
            $t->decimal('fx_rate', 18, 6)->nullable();
            $t->decimal('amount', 18, 2); // dalam Rupiah
        });

        Schema::create('payments', function (Blueprint $t) {
            $t->id();
            $t->string('number', 30)->unique(); // nomor kwitansi
            $t->foreignId('invoice_id')->constrained();
            $t->date('date');
            $t->decimal('amount', 18, 2);
            $t->decimal('fee', 18, 2)->default(0); // biaya payment gateway
            $t->string('method', 20); // transfer | tunai | xendit
            $t->foreignId('cash_account_id')->constrained('accounts');
            $t->string('reference')->nullable();
            $t->text('notes')->nullable();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
        });

        Schema::create('payment_links', function (Blueprint $t) {
            $t->id();
            $t->foreignId('invoice_id')->constrained()->cascadeOnDelete();
            $t->string('token', 40)->unique(); // utk halaman bayar publik
            $t->string('channel', 10)->default('invoice'); // invoice | va | qris
            $t->string('external_id', 80)->unique();
            $t->string('xendit_id', 80)->nullable();
            $t->decimal('amount', 18, 2);
            $t->string('url')->nullable();
            $t->string('bank_code', 20)->nullable();
            $t->string('va_number', 40)->nullable();
            $t->text('qr_string')->nullable();
            $t->string('status', 10)->default('pending'); // pending | paid | expired | failed
            $t->timestamp('expires_at')->nullable();
            $t->timestamp('paid_at')->nullable();
            $t->foreignId('payment_id')->nullable()->constrained()->nullOnDelete();
            $t->json('raw')->nullable();
            $t->timestamps();
        });

        Schema::create('approvals', function (Blueprint $t) {
            $t->id();
            $t->morphs('approvable');
            $t->string('type', 20); // biaya | penerusan | komisi
            $t->string('title');
            $t->decimal('amount', 18, 2);
            $t->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $t->string('status', 10)->default('pending'); // pending | approved | rejected
            $t->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('decided_at')->nullable();
            $t->text('reason')->nullable();
            $t->timestamps();
        });

        Schema::create('expenses', function (Blueprint $t) {
            $t->id();
            $t->string('number', 30)->unique();
            $t->date('date');
            $t->foreignId('account_id')->constrained(); // akun beban
            $t->string('description');
            $t->string('vendor')->nullable();
            $t->decimal('amount', 18, 2);
            $t->string('charge_to', 10)->default('atmaja'); // atmaja | titipan | siswa
            $t->foreignId('student_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('cash_account_id')->constrained('accounts');
            $t->string('attachment_path')->nullable();
            $t->string('status', 10)->default('pending'); // pending | approved | rejected
            $t->foreignId('journal_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
        });

        Schema::create('budgets', function (Blueprint $t) {
            $t->id();
            $t->unsignedSmallInteger('year');
            $t->foreignId('account_id')->constrained();
            $t->decimal('amount', 18, 2);
            $t->unique(['year', 'account_id']);
            $t->timestamps();
        });

        Schema::create('revenue_targets', function (Blueprint $t) {
            $t->id();
            $t->unsignedSmallInteger('year');
            $t->foreignId('account_id')->constrained();
            $t->decimal('amount', 18, 2);
            $t->unique(['year', 'account_id']);
            $t->timestamps();
        });

        // Penerusan dana titipan ke kampus / lembaga
        Schema::create('remittances', function (Blueprint $t) {
            $t->id();
            $t->string('number', 30)->unique();
            $t->date('date');
            $t->foreignId('partner_id')->nullable()->constrained()->nullOnDelete();
            $t->string('destination');
            $t->string('purpose');
            $t->foreignId('from_account_id')->constrained('accounts');
            $t->string('currency', 3)->default('IDR');
            $t->decimal('fx_amount', 18, 2)->nullable();
            $t->decimal('fx_rate', 18, 6)->nullable();
            $t->decimal('amount', 18, 2); // Rupiah
            $t->string('status', 10)->default('pending'); // pending | approved | rejected
            $t->foreignId('journal_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
        });

        Schema::create('remittance_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('remittance_id')->constrained()->cascadeOnDelete();
            $t->foreignId('student_id')->constrained();
            $t->decimal('amount', 18, 2);
        });

        Schema::create('commissions', function (Blueprint $t) {
            $t->id();
            $t->string('number', 30)->unique();
            $t->string('kind', 10); // agen (kita bayar) | kampus (kita terima)
            $t->foreignId('partner_id')->constrained();
            $t->foreignId('student_id')->nullable()->constrained()->nullOnDelete();
            $t->date('date');
            $t->string('description');
            $t->decimal('gross', 18, 2);
            $t->string('tax_type', 10)->default('none'); // pph21 | pph23 | pph26 | none
            $t->decimal('tax_rate', 6, 3)->default(0);
            $t->decimal('tax_amount', 18, 2)->default(0);
            $t->decimal('net', 18, 2);
            $t->string('status', 12)->default('pending'); // agen: pending|approved|paid|rejected ; kampus: recognized|received
            $t->foreignId('cash_account_id')->nullable()->constrained('accounts');
            $t->timestamps();
        });

        Schema::create('tax_deposits', function (Blueprint $t) {
            $t->id();
            $t->string('period', 7); // YYYY-MM
            $t->string('tax_type', 10);
            $t->decimal('amount', 18, 2);
            $t->date('deposited_at');
            $t->string('ntpn', 40)->nullable();
            $t->date('reported_at')->nullable();
            $t->foreignId('journal_id')->nullable()->constrained()->nullOnDelete();
            $t->timestamps();
            $t->unique(['period', 'tax_type']);
        });
    }

    public function down(): void
    {
        foreach (['tax_deposits', 'commissions', 'remittance_items', 'remittances', 'revenue_targets', 'budgets', 'expenses', 'approvals', 'payment_links', 'payments', 'invoice_items', 'invoices', 'journal_lines', 'journals', 'accounts'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
