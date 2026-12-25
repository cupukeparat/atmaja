<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\WaMessage;
use App\Services\WhatsAppService;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

class FonnteTest extends FinanceTestCase
{
    private function useFonnte(): void
    {
        $this->actingAs($this->director)->post('/pengaturan/whatsapp', ['driver' => 'fonnte', 'token' => 'tok-rahasia-1234'])->assertRedirect('/pengaturan?tab=wa');
    }

    public function test_token_is_stored_encrypted_and_never_sent_to_browser(): void
    {
        $this->useFonnte();
        $this->assertNotSame('tok-rahasia-1234', Setting::get('wa.fonnte_token'));
        $this->assertSame('tok-rahasia-1234', app(WhatsAppService::class)->token());
        $this->actingAs($this->director)->get('/pengaturan?tab=wa')->assertOk()->assertDontSee('tok-rahasia-1234')->assertSee('1234');
    }

    public function test_message_is_sent_through_fonnte_with_token_header(): void
    {
        $this->useFonnte();
        Http::fake(['api.fonnte.com/send' => Http::response(['status' => true, 'detail' => 'success! message in queue', 'id' => ['80367170'], 'process' => 'pending', 'target' => ['6281234567890']])]);

        $msg = app(WhatsAppService::class)->send('081234567890', 'Halo');

        Http::assertSent(fn (Request $r) => $r->url() === 'https://api.fonnte.com/send' && $r->header('Authorization')[0] === 'tok-rahasia-1234' && $r['target'] === '6281234567890');
        $this->assertSame('sent', $msg->status);
        $this->assertSame('80367170', $msg->provider_ref);
    }

    public function test_fonnte_failure_reason_is_saved_in_indonesian(): void
    {
        $this->useFonnte();
        Http::fake(['api.fonnte.com/send' => Http::response(['status' => false, 'reason' => 'insufficient quota'])]);
        $msg = app(WhatsAppService::class)->send('081234567890', 'Halo');
        $this->assertSame('failed', $msg->status);
        $this->assertSame('Kuota Fonnte habis.', $msg->error);
    }

    public function test_device_check_shows_status(): void
    {
        $this->useFonnte();
        Http::fake(['api.fonnte.com/device' => Http::response(['device' => '6282227097005', 'device_status' => 'connect', 'expired' => '18 November 2029', 'name' => 'Atmaja', 'package' => 'Reguler', 'quota' => '78', 'status' => true])]);
        $this->actingAs($this->director)->post('/pengaturan/whatsapp/cek')->assertSessionHas('waDevice.device', '6282227097005');
        $this->assertSame('connect', Setting::get('wa.device_status'));
    }

    public function test_webhook_updates_message_status_and_rejects_wrong_secret(): void
    {
        $msg = WaMessage::create(['to_phone' => '6281', 'body' => 'x', 'status' => 'sent', 'provider_ref' => '80367170']);
        $this->postJson('/webhooks/fonnte/salah', ['id' => '80367170', 'status' => 'read'])->assertNotFound();

        $url = '/webhooks/fonnte/'.WhatsAppService::webhookSecret();
        $this->postJson($url, ['id' => '80367170', 'stateid' => 'abc', 'status' => 'sent', 'state' => 'delivered'])->assertOk();
        $this->assertSame('delivered', $msg->fresh()->status);
        $this->postJson($url, ['id' => '80367170', 'state' => 'read'])->assertOk();
        $this->assertSame('read', $msg->fresh()->status);
        // status tidak mundur
        $this->postJson($url, ['id' => '80367170', 'state' => 'sent'])->assertOk();
        $this->assertSame('read', $msg->fresh()->status);
        // status perangkat
        $this->postJson($url, ['device' => '6282227097005', 'status' => 'disconnect'])->assertOk();
        $this->assertSame('disconnect', Setting::get('wa.device_status'));
    }

    public function test_fonnte_without_token_is_refused(): void
    {
        $this->actingAs($this->director)->post('/pengaturan/whatsapp', ['driver' => 'fonnte', 'token' => ''])->assertSessionHasErrors('token');
    }
}
