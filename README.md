# Sistem Manajemen Atmaja Global Edu

Aplikasi web untuk Atmaja Global Edu (PT Atmaja Perkasa International): siswa outbound & inbound, dokumen & visa,
program & mitra (termasuk form rujukan publik), serta modul keuangan lengkap (tagihan, pembayaran Xendit VA/QRIS,
dana titipan, penerusan ke kampus, biaya & anggaran, komisi & pajak, kas & bank, jurnal, laporan).

**Teknologi:** Laravel 13 · Inertia.js 3 · Vue 3 · Tailwind CSS 4 · PostgreSQL

---

## 1. Kebutuhan

| Perangkat | Versi |
|---|---|
| PHP | 8.3 atau lebih baru, dengan ekstensi `pdo_pgsql`, `mbstring`, `intl`, `fileinfo`, `gd` |
| Composer | 2.x |
| PostgreSQL | 14 atau lebih baru |
| Node.js | 20.19+ atau 22 (untuk build tampilan) |

Di Windows paling mudah memakai **Laragon** (sudah termasuk PHP, Composer, Node) lalu memasang PostgreSQL,
atau aktifkan `extension=pdo_pgsql` dan `extension=pgsql` di `php.ini`.

## 2. Instalasi pertama

```bash
cd Projects/atmaja
composer install
copy .env.example .env          # Linux/Mac: cp .env.example .env
php artisan key:generate
```

Buat database di PostgreSQL (pgAdmin atau `psql`):

```sql
CREATE DATABASE atmaja;
```

Isi koneksi di `.env` (`DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`), lalu:

```bash
php artisan migrate --seed      # tabel + bagan akun + data contoh
php artisan storage:link        # agar foto siswa bisa tampil
npm install
npm run build                   # atau: npm run dev (saat mengembangkan)
php artisan serve
```

Buka http://localhost:8000

### Akun contoh (kata sandi semua: `atmaja123` — **ganti segera**)

| Email | Peran | Akses |
|---|---|---|
| direktur@atmaja.test | Direktur | Semua menu + memutuskan persetujuan |
| keuangan@atmaja.test | Keuangan | Menu keuangan, siswa, dokumen |
| admin@atmaja.test | Admin | Siswa, dokumen, program & mitra |
| dewi@atmaja.test, arif@…, rina@… | Konselor | Siswa, dokumen, leads |

Data transaksi contoh hanya diisi bila `APP_ENV` bukan `production`. Untuk mulai dari bersih:
`php artisan migrate:fresh --seed --seeder=Database\\Seeders\\AccountSeeder` lalu buat pengguna lewat menu Pengaturan
(atau `php artisan tinker`).

## 3. Menu & aturan penting

- **Dana titipan siswa** (tuition, eVAL, deposit asrama) dicatat sebagai **kewajiban** (akun 2-1100), bukan pendapatan.
  Pembayarannya wajib masuk rekening penampung (sistem menolak bila diarahkan ke rekening operasional).
- **Persetujuan direktur:** biaya di atas `ATMAJA_APPROVAL_THRESHOLD` (bawaan Rp 2.000.000), semua penerusan titipan,
  dan komisi agen masuk antrean. Jurnal baru dibuat setelah disetujui. Menolak wajib disertai alasan.
- **Jurnal berpasangan:** semua transaksi lewat `App\Services\JournalService` yang menolak jurnal tidak seimbang,
  sehingga Laba Rugi, Neraca, dan Arus Kas disusun langsung dari jurnal.
- **Pembayaran lebih** dari sisa tagihan ditolak. Tagihan yang belum dibayar bisa dibatalkan (jurnal dibalik).
- **Dokumen & visa:** tahap visa per rute (Malaysia/EMGS, Tiongkok, inbound RI) diatur di `config/atmaja.php`
  — urutannya contoh, sesuaikan dengan ketentuan terbaru. Nomor aplikasi EMGS dicatat manual
  (EMGS tidak menyediakan API publik untuk agen).

## 4. Xendit (VA, QRIS, link tagihan)

1. Daftar/masuk dashboard Xendit, ambil **Secret Key mode Test** dan **Callback Verification Token**.
2. Isi di `.env`:
   ```
   XENDIT_SECRET_KEY=xnd_development_...
   XENDIT_CALLBACK_TOKEN=...
   ```
3. Di dashboard Xendit → Callbacks, isi URL untuk Invoice, Virtual Account (paid), dan QR code:
   `https://domain-anda/webhooks/xendit` (lihat juga menu Pengaturan → Integrasi).
   Saat uji di laptop, Xendit butuh URL publik — pakai tunnel seperti ngrok/Cloudflare Tunnel.
4. Webhook diverifikasi dengan header `x-callback-token`; pembayaran yang sama tidak dicatat dua kali.
   Uang masuk ke akun "Saldo Xendit" (1-1160) dan biaya gateway dibukukan ke 5-1900.

Kunci rahasia **hanya** di `.env` server — tidak pernah dikirim ke browser. Perkiraan biaya (VA Rp 4.000 + PPN,
QRIS 0,7%) dan batas QRIS Rp 10 juta/transaksi ada di `app/Services/XenditService.php`; cek tarif terbaru di dashboard Xendit.

## 5. WhatsApp (WA gateway Fonnte)

Atur dari aplikasi: **Pengaturan → WhatsApp (Fonnte)**.
1. Di md.fonnte.com, hubungkan nomor WhatsApp kantor (scan QR) dan salin **token perangkat**.
2. Pilih *Kirim lewat Fonnte*, tempel token, **Simpan** (token disimpan terenkripsi), lalu **Cek koneksi**
   untuk melihat nomor, status, kuota, dan masa aktif. Coba **Kirim uji** ke nomor Anda.
3. Salin **URL webhook** di halaman itu ke kolom *Webhook Update Status* (dan *Webhook Connect*) perangkat di Fonnte,
   supaya status terkirim → diterima → dibaca tampil di riwayat WhatsApp siswa.

Tanpa token, sistem memakai mode uji (pesan hanya dicatat). Alternatif lewat `.env`: `WA_DRIVER=fonnte`, `FONNTE_TOKEN=...`
(pengaturan dari aplikasi lebih diutamakan). Catatan: token terenkripsi memakai `APP_KEY`; bila `APP_KEY` diganti, isi ulang token.

## 6. Tes otomatis

```sql
CREATE DATABASE atmaja_test;
```

Sesuaikan `DB_USERNAME`/`DB_PASSWORD` di `phpunit.xml` bila perlu, lalu `php artisan test`.
Tes mencakup jurnal seimbang, alur tagihan & pembayaran, persetujuan direktur, webhook Xendit,
hak akses per peran, form rujukan, neraca seimbang, dan semua halaman bisa dibuka.

## 7. Struktur singkat

```
app/Services/          JournalService, InvoiceService, ApprovalService, XenditService, WhatsAppService, ReportService
app/Http/Controllers/  Siswa, Dokumen, Program, Mitra, Lead (+ Finance/*)
config/atmaja.php      ambang persetujuan, kode akun otomatis, tahap siswa, jenis dokumen, tahap visa
database/seeders/      AccountSeeder (bagan akun), MasterSeeder (data master), DemoFinanceSeeder (transaksi contoh)
resources/js/Pages/    halaman Vue (Inertia)
resources/js/Layouts/  AppLayout (sidebar)
```

## 8. Pasang di VPS (Ubuntu 22.04/24.04)

1. Arahkan domain: buat **A record** `app.atmajaku.my.id → IP VPS`.
2. Login SSH ke VPS, lalu:
   ```bash
   apt-get update && apt-get install -y git
   cd /root && git clone https://github.com/cupukeparat/atmaja.git
   bash atmaja/deploy.sh app.atmajaku.my.id email@anda.com
   cd /var/www/atmaja && php artisan atmaja:direktur email@anda.com "Nama Anda"
   ```
   Pembaruan berikutnya: `cd /root/atmaja && git pull && bash deploy.sh app.atmajaku.my.id email@anda.com`
Skrip memasang PHP 8.3, PostgreSQL, Node, Nginx, HTTPS Let's Encrypt, firewall, dan backup harian.
Di produksi tidak ada data contoh; tambahkan `--demo` di akhir perintah deploy bila ingin mencoba dengan data contoh.

## 9. Sebelum dipakai sungguhan

- Ganti semua kata sandi contoh dan nonaktifkan akun yang tidak dipakai.
- Cocokkan bagan akun (`AccountSeeder`) dan tarif PPh (`CommissionController::DEFAULT_RATES`) dengan konsultan pajak.
- Isi saldo awal rekening lewat **Jurnal manual** (Dr rekening / Cr modal atau laba ditahan).
- Produksi: `APP_ENV=production`, `APP_DEBUG=false`, HTTPS, backup database harian.
