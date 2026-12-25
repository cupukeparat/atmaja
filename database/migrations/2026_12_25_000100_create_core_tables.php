<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $t) {
            $t->string('key')->primary();
            $t->text('value')->nullable();
            $t->timestamps();
        });

        Schema::create('sequences', function (Blueprint $t) {
            $t->string('key')->primary(); // mis. TG-2612
            $t->unsignedInteger('last')->default(0);
        });

        Schema::create('partners', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('type', 20); // kampus | agen | sekolah | lembaga
            $t->string('country', 60)->nullable();
            $t->string('city', 80)->nullable();
            $t->string('contact_name')->nullable();
            $t->string('contact_phone', 30)->nullable();
            $t->string('email')->nullable();
            $t->string('commission_type', 10)->default('percent'); // percent | flat
            $t->decimal('commission_value', 18, 2)->default(0);
            $t->string('tax_type', 10)->default('pph23'); // pph21 | pph23 | pph26 | none
            $t->string('referral_code', 40)->unique()->nullable();
            $t->string('status', 20)->default('active');
            $t->text('notes')->nullable();
            $t->timestamps();
        });

        Schema::create('programs', function (Blueprint $t) {
            $t->id();
            $t->string('code', 30)->unique();
            $t->string('name');
            $t->string('direction', 3); // out | in
            $t->string('country', 60)->nullable();
            $t->string('category', 20)->default('layanan'); // layanan | program | inbound
            $t->foreignId('partner_id')->nullable()->constrained()->nullOnDelete();
            $t->decimal('price', 18, 2)->default(0);
            $t->string('duration', 60)->nullable();
            $t->string('intake', 60)->nullable();
            $t->unsignedInteger('quota')->nullable();
            $t->string('status', 20)->default('active'); // active | draft | closed
            $t->text('description')->nullable();
            $t->timestamps();
        });

        Schema::create('students', function (Blueprint $t) {
            $t->id();
            $t->string('code', 30)->unique();
            $t->string('name');
            $t->string('gender', 1)->nullable();
            $t->date('birth_date')->nullable();
            $t->string('nationality', 60)->default('Indonesia');
            $t->string('city', 80)->nullable();
            $t->string('phone', 30)->nullable();
            $t->string('email')->nullable();
            $t->string('guardian_name')->nullable();
            $t->string('guardian_phone', 30)->nullable();
            $t->string('direction', 3); // out | in
            $t->foreignId('program_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('partner_id')->nullable()->constrained()->nullOnDelete(); // kampus tujuan
            $t->foreignId('referrer_id')->nullable()->constrained('partners')->nullOnDelete(); // agen perujuk
            $t->string('destination')->nullable();
            $t->string('intake', 30)->nullable();
            $t->string('stage', 20)->default('lead');
            $t->foreignId('counselor_id')->nullable()->constrained('users')->nullOnDelete();
            $t->string('photo_path')->nullable();
            $t->string('passport_no', 30)->nullable();
            $t->date('passport_expiry')->nullable();
            $t->text('notes')->nullable();
            $t->timestamps();
            $t->softDeletes();
            $t->index(['direction', 'stage']);
        });

        Schema::create('leads', function (Blueprint $t) {
            $t->id();
            $t->foreignId('partner_id')->nullable()->constrained()->nullOnDelete();
            $t->string('name');
            $t->string('phone', 30);
            $t->string('email')->nullable();
            $t->string('city', 80)->nullable();
            $t->foreignId('program_id')->nullable()->constrained()->nullOnDelete();
            $t->string('interest')->nullable();
            $t->string('source', 20)->default('mitra'); // mitra | rujukan | web | walkin
            $t->string('status', 20)->default('new'); // new | contacted | consult | converted | lost
            $t->foreignId('student_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $t->text('notes')->nullable();
            $t->timestamps();
        });

        Schema::create('student_documents', function (Blueprint $t) {
            $t->id();
            $t->foreignId('student_id')->constrained()->cascadeOnDelete();
            $t->string('type');
            $t->string('description')->nullable();
            $t->string('file_path')->nullable();
            $t->string('status', 20)->default('none'); // none | review | revision | verified
            $t->text('note')->nullable();
            $t->date('expires_at')->nullable();
            $t->timestamp('uploaded_at')->nullable();
            $t->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('verified_at')->nullable();
            $t->timestamps();
        });

        Schema::create('visa_processes', function (Blueprint $t) {
            $t->id();
            $t->foreignId('student_id')->constrained()->cascadeOnDelete();
            $t->string('route', 3); // my | cn | ri
            $t->unsignedSmallInteger('current_step')->default(0);
            $t->string('application_no', 60)->nullable(); // nomor aplikasi EMGS dsb.
            $t->string('target_departure', 30)->nullable();
            $t->text('notes')->nullable();
            $t->timestamps();
        });

        Schema::create('visa_events', function (Blueprint $t) {
            $t->id();
            $t->foreignId('visa_process_id')->constrained()->cascadeOnDelete();
            $t->unsignedSmallInteger('step');
            $t->string('action', 10); // done | undo
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->timestamps();
        });

        Schema::create('wa_messages', function (Blueprint $t) {
            $t->id();
            $t->foreignId('student_id')->nullable()->constrained()->nullOnDelete();
            $t->string('recipient', 20)->default('siswa'); // siswa | wali | mitra
            $t->string('to_phone', 30);
            $t->string('template', 60)->nullable();
            $t->text('body');
            $t->string('attachment')->nullable();
            $t->string('status', 20)->default('queued'); // queued | sent | failed | logged
            $t->string('provider_ref')->nullable();
            $t->text('error')->nullable();
            $t->foreignId('sent_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('sent_at')->nullable();
            $t->timestamps();
        });

        Schema::create('activities', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->nullableMorphs('subject');
            $t->string('description');
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['activities', 'wa_messages', 'visa_events', 'visa_processes', 'student_documents', 'leads', 'students', 'programs', 'partners', 'sequences', 'settings'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
