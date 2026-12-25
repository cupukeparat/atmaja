<?php

namespace App\Services;

use App\Models\Student;
use App\Models\WaMessage;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Pengiriman WhatsApp. Driver:
 *  - log    : hanya dicatat (untuk uji coba, tidak benar-benar terkirim)
 *  - fonnte : lewat api.fonnte.com (isi FONNTE_TOKEN di .env)
 * Driver lain (WA Cloud API resmi, Wablas, dll.) bisa ditambahkan di method send().
 */
class WhatsAppService
{
    public const TEMPLATES = [
        'reminder_bayar' => ['Pengingat pembayaran', "Halo {sapaan}, ini dari Atmaja Global Edu.\n\nKami mengingatkan tagihan {nomor} sebesar {jumlah} jatuh tempo {tenggat}. Pembayaran bisa melalui link berikut:\n{link}\n\nTerima kasih."],
        'dokumen' => ['Pengingat dokumen', "Halo {sapaan}, ini dari Atmaja Global Edu.\n\nMohon lengkapi dokumen {dokumen} untuk {nama_siswa} paling lambat {tenggat}.\n\nTerima kasih."],
        'visa' => ['Update visa', "Halo {sapaan}, update proses visa {nama_siswa}: tahap \"{tahap}\" sudah selesai. Kami kabari lagi untuk tahap berikutnya."],
        'bebas' => ['Pesan bebas', ''],
    ];

    public function render(string $template, array $vars): string
    {
        $body = self::TEMPLATES[$template][1] ?? '';

        return preg_replace_callback('/\{(\w+)\}/', fn ($m) => $vars[$m[1]] ?? $m[0], $body);
    }

    public function sendToStudent(Student $student, string $recipient, string $body, ?string $template = null): WaMessage
    {
        $phone = $recipient === 'wali' ? $student->guardian_phone : $student->phone;

        return $this->send((string) $phone, $body, $student, $recipient, $template);
    }

    public function send(string $phone, string $body, ?Student $student = null, string $recipient = 'siswa', ?string $template = null): WaMessage
    {
        $msg = WaMessage::create([
            'student_id' => $student?->id,
            'recipient' => $recipient,
            'to_phone' => self::normalize($phone),
            'template' => $template,
            'body' => $body,
            'sent_by' => auth()->id(),
        ]);

        if ($msg->to_phone === '') {
            $msg->update(['status' => 'failed', 'error' => 'Nomor WhatsApp kosong.']);

            return $msg;
        }

        try {
            match (config('services.whatsapp.driver')) {
                'fonnte' => $this->viaFonnte($msg),
                default => $this->viaLog($msg),
            };
        } catch (Throwable $e) {
            $msg->update(['status' => 'failed', 'error' => $e->getMessage()]);
        }

        return $msg->fresh();
    }

    private function viaLog(WaMessage $msg): void
    {
        Log::info('[WA] ke '.$msg->to_phone.': '.$msg->body);
        $msg->update(['status' => 'logged', 'sent_at' => now()]);
    }

    private function viaFonnte(WaMessage $msg): void
    {
        $res = Http::withHeaders(['Authorization' => config('services.whatsapp.fonnte_token')])
            ->asForm()->timeout(20)
            ->post('https://api.fonnte.com/send', ['target' => $msg->to_phone, 'message' => $msg->body, 'countryCode' => '62'])
            ->json();
        $ok = (bool) ($res['status'] ?? false);
        $msg->update(['status' => $ok ? 'sent' : 'failed', 'sent_at' => $ok ? now() : null, 'provider_ref' => isset($res['id']) ? json_encode($res['id']) : null, 'error' => $ok ? null : ($res['reason'] ?? 'Gagal kirim')]);
    }

    public static function normalize(string $phone): string
    {
        $d = preg_replace('/\D/', '', $phone);

        return str_starts_with($d, '0') ? '62'.substr($d, 1) : $d;
    }
}
