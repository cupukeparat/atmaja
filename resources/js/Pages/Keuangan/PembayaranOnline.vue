<script setup>
import { computed, ref } from 'vue';
import { useForm } from '@inertiajs/vue3';
import PageHeader from '../../Components/PageHeader.vue';
import Kpi from '../../Components/Kpi.vue';
import Badge from '../../Components/Badge.vue';
import Pagination from '../../Components/Pagination.vue';
import { rp, date, datetime } from '../../lib/format';

const props = defineProps({ links: Object, openInvoices: Array, configured: Boolean, kpi: Object });
const form = useForm({ invoice_id: '', channel: 'invoice', amount: 0, bank_code: 'BCA', send_wa: true });
const inv = computed(() => props.openInvoices.find((i) => i.id === Number(form.invoice_id)));
const pick = () => { if (inv.value) form.amount = Number(inv.value.total) - Number(inv.value.paid); };
const fee = computed(() => (form.channel === 'qris' ? Math.round(form.amount * 0.007) : form.channel === 'va' ? 4440 : null));
const qrisOver = computed(() => form.channel === 'qris' && form.amount > 10000000);
const submit = () => form.post(`/keuangan/tagihan/${form.invoice_id}/link`, { preserveScroll: true, onSuccess: () => form.reset('invoice_id', 'amount') });
const copied = ref(null);
const copy = async (l) => { await navigator.clipboard.writeText(`${window.location.origin}/bayar/${l.token}`); copied.value = l.id; setTimeout(() => (copied.value = null), 2000); };
const CH = { invoice: 'Link tagihan (VA/QRIS)', va: 'Virtual Account', qris: 'QRIS' };
</script>

<template>
    <PageHeader title="Pembayaran online (Xendit)" :crumbs="['Beranda', 'Penagihan']" subtitle="Buat link tagihan, nomor Virtual Account, atau QRIS. Pembayaran otomatis tercatat lewat webhook Xendit." />
    <p v-if="!configured" role="alert" style="margin:0;padding:12px 14px;border-radius:10px;background:var(--warning-soft);color:var(--warning);font-size:13.5px;font-weight:600">
        Xendit belum dikonfigurasi. Isi <code>XENDIT_SECRET_KEY</code> dan <code>XENDIT_CALLBACK_TOKEN</code> di file <code>.env</code> (pakai kunci mode <i>test</i> dulu), lalu daftarkan URL webhook di dashboard Xendit.
    </p>
    <section class="grid-kpi">
        <Kpi label="Link menunggu dibayar" :value="rp(kpi.pending)" :sub="`${kpi.count} link`" />
        <Kpi label="Dibayar online bulan ini" :value="rp(kpi.paidMonth)" />
        <Kpi label="Biaya Xendit (perkiraan)" value="VA Rp 4.440 · QRIS 0,7%" sub="cek tarif terbaru di dashboard Xendit" />
    </section>
    <form class="card" style="padding:18px 20px;display:flex;flex-direction:column;gap:14px" @submit.prevent="submit">
        <h2 style="margin:0;font-size:16px;font-weight:700">Buat link pembayaran</h2>
        <div class="grid-form">
            <label class="fl">Tagihan *<select v-model="form.invoice_id" class="in" required @change="pick"><option value="">— pilih tagihan terbuka —</option>
                <option v-for="i in openInvoices" :key="i.id" :value="i.id">{{ i.number }} · {{ i.student.name }} · sisa {{ rp(i.total - i.paid) }}</option></select></label>
            <label class="fl">Kanal<select v-model="form.channel" class="in"><option v-for="(l, k) in CH" :key="k" :value="k">{{ l }}</option></select></label>
            <label v-if="form.channel === 'va'" class="fl">Bank<select v-model="form.bank_code" class="in"><option v-for="b in ['BCA', 'BNI', 'BRI', 'MANDIRI', 'PERMATA', 'BSI']" :key="b">{{ b }}</option></select></label>
            <label class="fl">Nominal<input v-model.number="form.amount" type="number" min="1" class="in"><span v-if="qrisOver" class="err">QRIS maksimal Rp 10.000.000 per transaksi.</span></label>
        </div>
        <p v-if="inv && inv.kind === 'titipan'" style="margin:0;font-size:13px;color:var(--warning)">Tagihan titipan: dana masuk saldo Xendit lalu perlu dipindah ke rekening penampung (menu Kas & Bank).</p>
        <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px">
            <label style="display:flex;gap:6px;align-items:center;font-size:13.5px"><input v-model="form.send_wa" type="checkbox"> Kirim link ke WhatsApp wali</label>
            <div style="display:flex;gap:12px;align-items:center"><span v-if="fee" style="font-size:13px;color:var(--ink-muted)">Perkiraan biaya: {{ rp(fee) }}</span><button class="btnp" :disabled="form.processing || !form.invoice_id || qrisOver || !configured">Buat link</button></div>
        </div>
    </form>
    <section class="card" style="padding:18px 20px;display:flex;flex-direction:column;gap:12px;min-width:0">
        <div style="overflow-x:auto"><table class="tbl">
            <thead><tr><th class="th">Dibuat</th><th class="th">Tagihan</th><th class="th">Kanal</th><th class="th">Detail</th><th class="th num">Nominal</th><th class="th">Status</th><th class="th"><span class="sr">Aksi</span></th></tr></thead>
            <tbody><tr v-for="l in links.data" :key="l.id">
                <td class="td" style="white-space:nowrap">{{ datetime(l.created_at) }}</td><td class="td"><b>{{ l.invoice.number }}</b><div style="font-size:12px;color:var(--ink-muted)">{{ l.invoice.student.name }}</div></td>
                <td class="td">{{ CH[l.channel] }}</td><td class="td" style="font-size:13px">{{ l.channel === 'va' ? `${l.bank_code} ${l.va_number || ''}` : l.channel === 'qris' ? 'QR dinamis' : (l.url ? 'Halaman Xendit' : '—') }}<div v-if="l.expires_at" style="color:var(--ink-muted)">s.d. {{ datetime(l.expires_at) }}</div></td>
                <td class="td num" style="font-weight:700">{{ rp(l.amount) }}</td><td class="td"><Badge :status="l.status" /></td>
                <td class="td" style="text-align:right;white-space:nowrap"><button class="btnx" @click="copy(l)">{{ copied === l.id ? 'Tersalin ✓' : 'Salin link' }}</button><a :href="`/bayar/${l.token}`" target="_blank" class="btnx" style="margin-left:6px">Buka</a></td>
            </tr><tr v-if="!links.data.length"><td class="td" colspan="7" style="color:var(--ink-muted);text-align:center;padding:24px">Belum ada link pembayaran.</td></tr></tbody>
        </table></div>
        <Pagination :meta="links" />
    </section>
</template>
