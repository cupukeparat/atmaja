<script setup>
import { Head, Link } from '@inertiajs/vue3';
import { rp, date } from '../../lib/format';

defineOptions({ layout: null });
const props = defineProps({ payment: Object, company: Object });
const p = props.payment;
const terbilang = (n) => {
    const s = ['', 'satu', 'dua', 'tiga', 'empat', 'lima', 'enam', 'tujuh', 'delapan', 'sembilan', 'sepuluh', 'sebelas'];
    n = Math.floor(n);
    if (n < 12) return s[n];
    if (n < 20) return terbilang(n - 10) + ' belas';
    if (n < 100) return terbilang(Math.floor(n / 10)) + ' puluh ' + terbilang(n % 10);
    if (n < 200) return 'seratus ' + terbilang(n - 100);
    if (n < 1000) return terbilang(Math.floor(n / 100)) + ' ratus ' + terbilang(n % 100);
    if (n < 2000) return 'seribu ' + terbilang(n - 1000);
    if (n < 1e6) return terbilang(Math.floor(n / 1000)) + ' ribu ' + terbilang(n % 1000);
    if (n < 1e9) return terbilang(Math.floor(n / 1e6)) + ' juta ' + terbilang(n % 1e6);
    return terbilang(Math.floor(n / 1e9)) + ' miliar ' + terbilang(n % 1e9);
};
</script>

<template>
    <Head :title="`Kwitansi ${p.number}`" />
    <div style="background:var(--surface-0);min-height:100vh;padding:24px;box-sizing:border-box">
        <div class="no-print" style="max-width:760px;margin:0 auto 12px;display:flex;justify-content:space-between"><Link href="/keuangan/tagihan" class="btns">← Kembali</Link><button class="btnp" onclick="window.print()">Cetak / simpan PDF</button></div>
        <article data-theme="sage" data-mode="light" class="card" style="max-width:760px;margin:0 auto;padding:32px;display:flex;flex-direction:column;gap:18px">
            <header style="display:flex;justify-content:space-between;align-items:flex-start;border-bottom:2px solid var(--brand);padding-bottom:14px">
                <div><div style="font-size:20px;font-weight:800;color:var(--brand)">{{ company.name }}</div><div style="font-size:13px;color:var(--ink-muted)">{{ company.legal }} · {{ company.city }}</div></div>
                <div style="text-align:right"><div style="font-size:22px;font-weight:800;letter-spacing:.04em">KWITANSI</div><div style="font-size:13px">{{ p.number }}</div></div>
            </header>
            <table style="font-size:14.5px;border-collapse:collapse;width:100%">
                <tr><td style="padding:6px 0;width:200px;color:var(--ink-muted)">Telah terima dari</td><td style="font-weight:700">{{ p.invoice.student.name }} ({{ p.invoice.student.code }})</td></tr>
                <tr><td style="padding:6px 0;color:var(--ink-muted)">Uang sejumlah</td><td style="font-style:italic;text-transform:capitalize">{{ terbilang(Number(p.amount)).replace(/\s+/g, ' ').trim() }} rupiah</td></tr>
                <tr><td style="padding:6px 0;color:var(--ink-muted)">Untuk pembayaran</td><td>{{ p.invoice.description }} — tagihan {{ p.invoice.number }}</td></tr>
                <tr><td style="padding:6px 0;color:var(--ink-muted)">Metode</td><td>{{ p.method }} · {{ p.cash_account.name }}{{ p.reference ? ' · ref ' + p.reference : '' }}</td></tr>
                <tr v-if="p.invoice.kind === 'titipan'"><td style="padding:6px 0;color:var(--ink-muted)">Catatan</td><td>Dana titipan untuk diteruskan ke kampus/lembaga tujuan.</td></tr>
            </table>
            <div style="display:flex;justify-content:space-between;align-items:flex-end;gap:20px">
                <div style="font-size:26px;font-weight:800;border:2px solid var(--brand);border-radius:10px;padding:8px 16px">{{ rp(p.amount) }}</div>
                <div style="text-align:center;font-size:14px">{{ company.city }}, {{ date(p.date) }}<div style="height:64px" /><div style="border-top:1px solid var(--ink);padding-top:4px;min-width:180px">Bagian Keuangan</div></div>
            </div>
            <p style="margin:0;font-size:12px;color:var(--ink-muted)">Sisa tagihan setelah pembayaran ini: {{ rp(Number(p.invoice.total) - Number(p.invoice.paid)) }}. Kwitansi ini sah tanpa tanda tangan basah bila dicetak dari sistem.</p>
        </article>
    </div>
</template>
