<script setup>
import { onMounted, ref } from 'vue';
import { Head } from '@inertiajs/vue3';
import QRCode from 'qrcode';
import { rp, datetime } from '../../lib/format';

defineOptions({ layout: null });
const props = defineProps({ link: Object, invoice: Object, company: Object });
// QR dibuat di browser (string QRIS tidak dikirim ke layanan pihak ketiga)
const qr = ref(null);
onMounted(async () => { if (props.link.qr_string) qr.value = await QRCode.toDataURL(props.link.qr_string, { width: 240, margin: 1 }); });
</script>

<template>
    <Head title="Pembayaran" />
    <div style="min-height:100vh;background:var(--surface-0);display:flex;flex-direction:column;align-items:center;padding:0 16px 40px">
        <header style="width:100%;background:var(--brand-strong);display:flex;justify-content:center;padding:18px 0;margin:0 -16px 24px"><img src="/images/atmaja-logo-white.png" :alt="company.name" style="height:40px"></header>
        <main class="card" style="width:100%;max-width:480px;padding:24px;display:flex;flex-direction:column;gap:14px;box-sizing:border-box;text-align:center">
            <div style="font-size:13px;color:var(--ink-muted)">{{ invoice.number }} · {{ invoice.student }}</div>
            <h1 style="margin:0;font-size:16px;font-weight:600">{{ invoice.description }}</h1>
            <div style="font-size:30px;font-weight:800;letter-spacing:-.02em">{{ rp(link.amount) }}</div>
            <div v-if="link.status === 'paid'" role="status" style="padding:14px;border-radius:12px;background:var(--success-soft);color:var(--success);font-weight:700">✓ Pembayaran diterima {{ datetime(link.paid_at) }}. Terima kasih!</div>
            <div v-else-if="link.status === 'expired'" style="padding:14px;border-radius:12px;background:var(--surface-200);color:var(--ink-muted);font-weight:600">Link ini sudah kedaluwarsa. Hubungi Atmaja Global Edu untuk link baru.</div>
            <template v-else>
                <a v-if="link.channel === 'invoice' && link.url" :href="link.url" class="btnp" style="justify-content:center;height:48px;font-size:15px">Bayar sekarang (VA / QRIS)</a>
                <div v-if="link.channel === 'va'" style="border:1px solid var(--border);border-radius:12px;padding:16px;display:flex;flex-direction:column;gap:6px">
                    <span class="kl">Virtual Account {{ link.bank_code }}</span><span style="font-size:24px;font-weight:800;letter-spacing:.06em;font-variant-numeric:tabular-nums">{{ link.va_number }}</span>
                    <span style="font-size:12.5px;color:var(--ink-muted)">Transfer tepat {{ rp(link.amount) }} dari m-banking / ATM.</span>
                </div>
                <div v-if="link.channel === 'qris' && qr" style="display:flex;flex-direction:column;align-items:center;gap:8px"><img :src="qr" alt="Kode QRIS" width="240" height="240"><span style="font-size:12.5px;color:var(--ink-muted)">Pindai dengan aplikasi bank atau e-wallet apa pun.</span></div>
                <span v-if="link.expires_at" style="font-size:12.5px;color:var(--ink-muted)">Berlaku sampai {{ datetime(link.expires_at) }}</span>
            </template>
            <span style="font-size:12px;color:var(--ink-subtle)">Pembayaran diproses oleh Xendit untuk {{ company.legal }}.</span>
        </main>
    </div>
</template>
