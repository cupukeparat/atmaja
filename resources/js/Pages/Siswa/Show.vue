<script setup>
import { computed, ref } from 'vue';
import { Link, router, useForm, usePage } from '@inertiajs/vue3';
import PageHeader from '../../Components/PageHeader.vue';
import Tabs from '../../Components/Tabs.vue';
import Badge from '../../Components/Badge.vue';
import DirBadge from '../../Components/DirBadge.vue';
import { rp, date, datetime } from '../../lib/format';

const props = defineProps({ student: Object, templates: Array, docTypes: Array, visaSteps: Array, cashAccounts: Array });
const s = computed(() => props.student);
const isFinance = computed(() => ['direktur', 'keuangan'].includes(usePage().props.auth.role));
const tab = ref('docs');
const okDocs = computed(() => s.value.documents.filter((d) => d.status === 'verified').length);
const billed = computed(() => s.value.invoices.filter((i) => i.status !== 'void').reduce((a, i) => a + Number(i.total), 0));
const paid = computed(() => s.value.invoices.filter((i) => i.status !== 'void').reduce((a, i) => a + Number(i.paid), 0));
const tabs = computed(() => [
    { key: 'docs', label: 'Dokumen', count: `${okDocs.value}/${s.value.documents.length}` },
    { key: 'pay', label: 'Pembayaran' },
    { key: 'wa', label: 'WhatsApp' },
    { key: 'log', label: 'Aktivitas' },
]);

// foto
const photoInput = ref(null);
const uploadPhoto = (e) => {
    const f = e.target.files[0];
    if (f) router.post(`/siswa/${s.value.id}/foto`, { photo: f }, { forceFormData: true, preserveScroll: true });
};

// dokumen
const up = useForm({ type: props.docTypes[0], file: null, description: '', expires_at: '' });
const showUp = ref(false);
const sendUp = () => up.post(`/siswa/${s.value.id}/dokumen`, { forceFormData: true, preserveScroll: true, onSuccess: () => { up.reset(); showUp.value = false; } });
const openDoc = ref(null);
const note = useForm({ note: '' });
const verify = (d) => router.post(`/dokumen/${d.id}/verifikasi`, {}, { preserveScroll: true, onSuccess: () => (openDoc.value = null) });
const revise = (d) => note.post(`/dokumen/${d.id}/revisi`, { preserveScroll: true, onSuccess: () => { note.reset(); openDoc.value = null; } });
const remind = (d) => router.post(`/dokumen/${d.id}/pengingat`, {}, { preserveScroll: true });

// WhatsApp
const wa = useForm({ recipient: 'wali', template: 'bebas', body: '' });
const pickTpl = () => {
    const t = props.templates.find((x) => x.key === wa.template);
    const unpaid = s.value.invoices.find((i) => ['unpaid', 'partial'].includes(i.status));
    const link = unpaid?.links?.find((l) => l.status === 'pending');
    const vars = {
        sapaan: wa.recipient === 'siswa' ? s.value.name.split(' ')[0] : (s.value.guardian_name || 'Bapak/Ibu'),
        nama_siswa: s.value.name, nomor: unpaid?.number || '[nomor tagihan]', jumlah: unpaid ? rp(unpaid.total - unpaid.paid) : '[jumlah]',
        tenggat: unpaid ? date(unpaid.due_date) : '[tanggal]', link: link ? `${window.location.origin}/bayar/${link.token}` : '[link pembayaran]',
        dokumen: s.value.documents.find((d) => d.status !== 'verified')?.type || '[dokumen]', tahap: '[tahap]',
    };
    wa.body = (t?.body || '').replace(/\{(\w+)\}/g, (m, k) => vars[k] ?? m);
};
const sendWa = () => wa.post(`/siswa/${s.value.id}/wa`, { preserveScroll: true, onSuccess: () => wa.reset('body') });

// pembayaran cepat
const payFor = ref(null);
const pay = useForm({ date: new Date().toISOString().slice(0, 10), amount: 0, method: 'transfer', cash_account_id: '', reference: '' });
const openPay = (i) => { payFor.value = i.id; pay.amount = Number(i.total) - Number(i.paid); pay.cash_account_id = props.cashAccounts[0]?.id; };
const doPay = (i) => pay.post(`/keuangan/tagihan/${i.id}/bayar`, { preserveScroll: true, onSuccess: () => (payFor.value = null) });
</script>

<template>
    <PageHeader :title="s.name" :crumbs="['Beranda', 'Siswa']">
        <template #actions>
            <Link :href="`/siswa/${s.id}/edit`" class="btns">Ubah data</Link>
            <button class="btnp" @click="tab = 'wa'">Kirim WhatsApp</button>
        </template>
    </PageHeader>

    <section class="card" style="padding:18px 20px;display:flex;flex-wrap:wrap;gap:20px;align-items:flex-start">
        <div style="display:flex;flex-direction:column;gap:8px;align-items:center">
            <img v-if="s.photo_url" :src="s.photo_url" :alt="`Foto ${s.name}`" style="width:112px;height:140px;object-fit:cover;border-radius:12px;border:1px solid var(--border)">
            <div v-else style="width:112px;height:140px;border:1px dashed var(--border-strong);border-radius:12px;display:flex;align-items:center;justify-content:center;text-align:center;color:var(--ink-muted);font-size:12px;padding:8px;box-sizing:border-box">Belum ada foto<br>(3×4, latar polos)</div>
            <input ref="photoInput" type="file" accept="image/png,image/jpeg" class="sr" @change="uploadPhoto">
            <button class="btnx" @click="photoInput.click()">{{ s.photo_url ? 'Ganti foto' : 'Unggah foto' }}</button>
        </div>
        <div style="flex:1;min-width:260px;display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:12px 20px;font-size:14px">
            <div><div class="kl">Nomor siswa</div><div style="font-weight:700">{{ s.code }} <DirBadge :dir="s.direction" /></div></div>
            <div><div class="kl">Tahap</div><div style="font-weight:700">{{ s.stage_label }}</div></div>
            <div><div class="kl">Program</div><Link v-if="s.program" :href="`/program/${s.program.id}`">{{ s.program.name }}</Link><span v-else>—</span></div>
            <div><div class="kl">Tujuan · intake</div><div>{{ s.destination || '—' }} · {{ s.intake || '—' }}</div></div>
            <div><div class="kl">Konselor</div><div>{{ s.counselor?.name || '—' }}</div></div>
            <div><div class="kl">Dirujuk oleh</div><Link v-if="s.referrer" :href="`/mitra/${s.referrer.id}`">{{ s.referrer.name }}</Link><span v-else>—</span></div>
            <div><div class="kl">WhatsApp siswa</div><div>{{ s.phone || '—' }}</div></div>
            <div><div class="kl">Wali</div><div>{{ s.guardian_name || '—' }} · {{ s.guardian_phone || '—' }}</div></div>
            <div><div class="kl">Paspor</div><div>{{ s.passport_no || '—' }} · s.d. {{ date(s.passport_expiry) }}</div></div>
            <div><div class="kl">Tagihan / dibayar</div><div style="font-weight:700">{{ rp(billed) }} / <span style="color:var(--success)">{{ rp(paid) }}</span></div></div>
        </div>
    </section>

    <section v-if="s.visa" class="card" style="padding:16px 20px;display:flex;flex-direction:column;gap:10px">
        <div style="display:flex;justify-content:space-between;flex-wrap:wrap;gap:8px"><h2 style="margin:0;font-size:16px;font-weight:700">Proses visa</h2><Link href="/dokumen?tab=visa" style="font-size:13px">Kelola di Dokumen & Visa</Link></div>
        <ol style="list-style:none;margin:0;padding:0;display:flex;flex-wrap:wrap;gap:8px">
            <li v-for="(l, k) in visaSteps" :key="k" :style="`padding:6px 10px;border-radius:8px;font-size:12.5px;font-weight:600;${k < s.visa.current_step ? 'background:var(--success-soft);color:var(--success)' : k === s.visa.current_step ? 'background:var(--accent-soft);color:var(--accent)' : 'background:var(--surface-200);color:var(--ink-muted)'}`">{{ k < s.visa.current_step ? '✓ ' : '' }}{{ l }}</li>
        </ol>
        <p v-if="s.visa.application_no" style="margin:0;font-size:13px;color:var(--ink-muted)">No. aplikasi: <b>{{ s.visa.application_no }}</b></p>
    </section>

    <Tabs v-model="tab" :tabs="tabs" />

    <section v-if="tab === 'docs'" class="card" style="padding:18px 20px;display:flex;flex-direction:column;gap:12px;min-width:0">
        <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px">
            <span style="font-size:14px;font-weight:600">Kelengkapan dokumen · {{ okDocs }} dari {{ s.documents.length }} terverifikasi</span>
            <button class="btns" @click="showUp = !showUp" :aria-expanded="showUp">Unggah dokumen</button>
        </div>
        <form v-if="showUp" class="panel" @submit.prevent="sendUp">
            <div class="grid-form">
                <label class="fl">Jenis dokumen<select v-model="up.type" class="in"><option v-for="t in docTypes" :key="t">{{ t }}</option></select></label>
                <label class="fl">Berkas (PDF/JPG, maks 5 MB)<input type="file" accept=".pdf,.jpg,.jpeg,.png" class="in" style="padding:8px 12px" @change="up.file = $event.target.files[0]"><span v-if="up.errors.file" class="err">{{ up.errors.file }}</span></label>
                <label class="fl">Keterangan<input v-model="up.description" class="in"></label>
                <label class="fl">Berlaku sampai (jika ada)<input v-model="up.expires_at" type="date" class="in"></label>
            </div>
            <div style="display:flex;justify-content:flex-end"><button class="btnp" :disabled="up.processing || !up.file">Simpan & kirim ke review</button></div>
        </form>
        <div style="overflow-x:auto"><table class="tbl">
            <thead><tr><th class="th">Dokumen</th><th class="th">Keterangan</th><th class="th">Diperbarui</th><th class="th">Status</th><th class="th"><span class="sr">Aksi</span></th></tr></thead>
            <tbody><template v-for="d in s.documents" :key="d.id">
                <tr><td class="td" style="font-weight:600">{{ d.type }}</td><td class="td" style="color:var(--ink-muted)">{{ d.description || '—' }}<div v-if="d.status === 'revision' && d.note" style="color:var(--danger);font-size:12.5px">Revisi: {{ d.note }}</div></td>
                    <td class="td" style="white-space:nowrap">{{ date(d.uploaded_at) }}</td><td class="td"><Badge :status="d.status" /></td>
                    <td class="td" style="text-align:right;white-space:nowrap">
                        <a v-if="d.file_path" :href="`/dokumen/${d.id}/berkas`" target="_blank" class="btnx">Lihat</a>
                        <button v-if="d.status === 'review'" class="btnx" style="margin-left:6px" @click="openDoc = openDoc === d.id ? null : d.id">Periksa</button>
                        <button v-if="d.status === 'none' || d.status === 'revision'" class="btnx" style="margin-left:6px" @click="remind(d)">Ingatkan</button>
                    </td></tr>
                <tr v-if="openDoc === d.id"><td class="td" colspan="5" style="background:var(--surface-200)"><div style="display:flex;flex-wrap:wrap;gap:10px;align-items:flex-end">
                    <label class="fl" style="flex:1;min-width:260px">Catatan revisi (wajib jika minta revisi)<input v-model="note.note" class="in" placeholder="Mis. terjemahan harus dari penerjemah tersumpah"><span v-if="note.errors.note" class="err">{{ note.errors.note }}</span></label>
                    <button class="btnp" @click="verify(d)">Terima & verifikasi</button><button class="btns" @click="revise(d)">Minta revisi via WA</button></div></td></tr>
            </template></tbody>
        </table></div>
    </section>

    <section v-if="tab === 'pay'" class="card" style="padding:18px 20px;display:flex;flex-direction:column;gap:12px;min-width:0">
        <div style="display:flex;justify-content:space-between;flex-wrap:wrap;gap:8px"><span style="font-size:14px;font-weight:600">Tagihan siswa</span><Link v-if="isFinance" href="/keuangan/tagihan" class="btns">Buat tagihan</Link></div>
        <div style="overflow-x:auto"><table class="tbl">
            <thead><tr><th class="th">Nomor</th><th class="th">Keterangan</th><th class="th">Jenis</th><th class="th">Jatuh tempo</th><th class="th num">Total</th><th class="th num">Sisa</th><th class="th">Status</th><th class="th"><span class="sr">Aksi</span></th></tr></thead>
            <tbody><template v-for="i in s.invoices" :key="i.id">
                <tr><td class="td" style="font-weight:600;white-space:nowrap">{{ i.number }}</td><td class="td">{{ i.description }}</td>
                    <td class="td"><span class="badge" :style="i.kind === 'titipan' ? 'background:var(--warning-soft);color:var(--warning)' : 'background:var(--info-soft);color:var(--info)'">{{ i.kind === 'titipan' ? 'Titipan' : 'Layanan' }}</span></td>
                    <td class="td" style="white-space:nowrap">{{ date(i.due_date) }}</td><td class="td num">{{ rp(i.total) }}</td><td class="td num" style="font-weight:700">{{ rp(i.balance) }}</td><td class="td"><Badge :status="i.status" /></td>
                    <td class="td" style="text-align:right"><button v-if="isFinance && ['unpaid', 'partial'].includes(i.status)" class="btnx" @click="openPay(i)">Terima bayar</button></td></tr>
                <tr v-for="p in i.payments" :key="'p' + p.id"><td class="td" /><td class="td" colspan="4" style="font-size:13px;color:var(--ink-muted)">↳ {{ date(p.date) }} · {{ p.method }} · {{ p.reference || '' }}</td><td class="td num" style="color:var(--success)">{{ rp(p.amount) }}</td><td class="td" colspan="2"><Link v-if="isFinance" :href="`/keuangan/kwitansi/${p.id}`" class="btnx">Kwitansi {{ p.number }}</Link></td></tr>
                <tr v-if="payFor === i.id"><td class="td" colspan="8" style="background:var(--surface-200)"><div class="grid-form">
                    <label class="fl">Tanggal<input v-model="pay.date" type="date" class="in"></label>
                    <label class="fl">Nominal<input v-model.number="pay.amount" type="number" min="1" :max="i.balance" class="in"><span v-if="pay.errors.amount" class="err">{{ pay.errors.amount }}</span></label>
                    <label class="fl">Metode<select v-model="pay.method" class="in"><option value="transfer">Transfer</option><option value="tunai">Tunai</option></select></label>
                    <label class="fl">Masuk ke<select v-model="pay.cash_account_id" class="in"><option v-for="a in cashAccounts" :key="a.id" :value="a.id">{{ a.name }}</option></select><span v-if="pay.errors.cash_account_id" class="err">{{ pay.errors.cash_account_id }}</span></label>
                    <label class="fl">Referensi<input v-model="pay.reference" class="in"></label>
                    <div style="display:flex;align-items:flex-end;gap:8px"><button class="btns" @click="payFor = null">Batal</button><button class="btnp" @click="doPay(i)" :disabled="pay.processing">Simpan</button></div>
                </div></td></tr>
            </template>
                <tr v-if="!s.invoices.length"><td class="td" colspan="8" style="color:var(--ink-muted)">Belum ada tagihan.</td></tr></tbody>
        </table></div>
    </section>

    <section v-if="tab === 'wa'" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(380px,1fr));gap:16px">
        <form class="card" style="padding:18px 20px;display:flex;flex-direction:column;gap:12px" @submit.prevent="sendWa">
            <h2 style="margin:0;font-size:16px;font-weight:700">Kirim WhatsApp</h2>
            <div class="grid-form">
                <label class="fl">Kepada<select v-model="wa.recipient" class="in" @change="pickTpl"><option value="wali">Wali ({{ s.guardian_phone || 'belum ada nomor' }})</option><option value="siswa">Siswa ({{ s.phone || 'belum ada nomor' }})</option><option value="keduanya">Siswa & wali</option></select></label>
                <label class="fl">Templat<select v-model="wa.template" class="in" @change="pickTpl"><option v-for="t in templates" :key="t.key" :value="t.key">{{ t.label }}</option></select></label>
            </div>
            <label class="fl">Pesan<textarea v-model="wa.body" rows="8" class="in" required /><span v-if="wa.errors.body" class="err">{{ wa.errors.body }}</span></label>
            <span style="font-size:12.5px;color:var(--ink-muted)">{{ wa.body.length }} karakter · bagian dalam [kurung] perlu diisi manual.</span>
            <div style="display:flex;justify-content:flex-end"><button class="btnp" :disabled="wa.processing || !wa.body">Kirim</button></div>
        </form>
        <section class="card" style="padding:18px 20px;display:flex;flex-direction:column;gap:10px">
            <h2 style="margin:0;font-size:16px;font-weight:700">Riwayat</h2>
            <div v-for="m in s.messages" :key="m.id" style="border:1px solid var(--surface-200);border-radius:10px;padding:10px 12px;display:flex;flex-direction:column;gap:4px">
                <div style="display:flex;justify-content:space-between;gap:8px;font-size:12.5px;color:var(--ink-muted)"><span>{{ datetime(m.created_at) }} · ke {{ m.recipient }} ({{ m.to_phone }})</span><Badge :status="m.status" /></div>
                <div style="font-size:13.5px;white-space:pre-line">{{ m.body }}</div>
                <div v-if="m.error" class="err">{{ m.error }}</div>
            </div>
            <p v-if="!s.messages.length" style="margin:0;color:var(--ink-muted);font-size:14px">Belum ada pesan.</p>
        </section>
    </section>

    <section v-if="tab === 'log'" class="card" style="padding:18px 20px;display:flex;flex-direction:column;gap:8px">
        <div v-for="a in s.activities" :key="a.id" style="display:flex;gap:12px;font-size:14px;border-bottom:1px solid var(--surface-200);padding:8px 0">
            <span style="color:var(--ink-muted);white-space:nowrap;min-width:150px">{{ datetime(a.created_at) }}</span><span style="flex:1">{{ a.description }}</span><span style="color:var(--ink-muted)">{{ a.user?.name || 'Sistem' }}</span>
        </div>
        <p v-if="!s.activities.length" style="margin:0;color:var(--ink-muted)">Belum ada aktivitas.</p>
    </section>
</template>
