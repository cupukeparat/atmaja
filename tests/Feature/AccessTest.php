<?php

namespace Tests\Feature;

use App\Models\Partner;
use App\Models\User;

class AccessTest extends FinanceTestCase
{
    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/')->assertRedirect('/login');
    }

    public function test_counselor_cannot_open_finance_or_settings(): void
    {
        $c = User::create(['name' => 'Konselor', 'email' => 'c@test', 'password' => 'rahasia123', 'role' => 'konselor']);
        $this->actingAs($c)->get('/keuangan')->assertForbidden();
        $this->actingAs($c)->get('/pengaturan')->assertForbidden();
        $this->actingAs($c)->get('/siswa')->assertOk();
    }

    public function test_inactive_user_cannot_log_in(): void
    {
        User::create(['name' => 'Lama', 'email' => 'old@test', 'password' => 'rahasia123', 'role' => 'admin', 'active' => false]);
        $this->post('/login', ['email' => 'old@test', 'password' => 'rahasia123'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_public_referral_form_creates_lead(): void
    {
        $p = Partner::create(['name' => 'Agen Uji', 'type' => 'agen', 'referral_code' => 'AGEN-UJI']);
        $this->get('/rujukan/AGEN-UJI')->assertOk();
        $this->post('/rujukan/AGEN-UJI', ['name' => 'Calon', 'phone' => '0812', 'consent' => '1'])->assertRedirect();
        $this->assertSame(1, $p->leads()->count());
        // honeypot terisi → ditolak
        $this->post('/rujukan/AGEN-UJI', ['name' => 'Bot', 'phone' => '1', 'consent' => '1', 'website' => 'spam'])->assertSessionHasErrors('website');
    }
}
