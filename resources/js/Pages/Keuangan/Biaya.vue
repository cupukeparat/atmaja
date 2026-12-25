<script setup>
import { computed, ref } from 'vue';
import { useForm } from '@inertiajs/vue3';
import PageHeader from '../../Components/PageHeader.vue';
import Kpi from '../../Components/Kpi.vue';
import Badge from '../../Components/Badge.vue';
import BarChart from '../../Components/BarChart.vue';
import Pagination from '../../Components/Pagination.vue';
import { rp, short, date, months, today } from '../../lib/format';

const props = defineProps({ year: Number, accounts: Array, monthly: Array, expenses: Object, cashAccounts: Array, students: Array, threshold: Number });
const actual = computed(() => props.accounts.reduce((a, x) => a + x.actual, 0));
const budget = computed(() => props.accounts.reduce((a, x) => a + x.budget, 0));
const pending = computed(() => props.expenses.data.filter((e) => e.status === 'pending'));
const series = computed(() => [
    { name: 'Biaya tetap', color: 'var(--chart-3)', values: props.monthly.map((m) => m.tetap) },
    { name: 'Biaya variabel', color: 'var(--chart-1)', values: props.monthly.map((m) => m.variabel) },
]);

const show = ref(false);
const form = useForm({ date: today(), account_id: '', description: '', vendor: '', amount: 0, charge_to: 'atmaja', student_id: '', cash_account_id: props.cashAccounts[0]?.id, attachment: null });
const needsApproval = computed(() => Number(form.amount) > props.threshold);
const save = () => form.post('/keuangan/biaya', { forceFormData: true, preserveScroll: true, onSuccess: () => { form.reset('description', 'vendor', 'amount', 'attachment', 'student_id'); show.value = false; } });

const showBudget = ref(false);
const bf = useForm({ year: props.year, budgets: Object.fromEntries(props.accounts.map((a) => [a.id, a.budget])) });
const saveBudget = () => bf.post('/keuangan/anggaran', { preserveScroll: true, onSuccess: () => (showBudget.value = false) });
</script>

<template>
    <PageHeader title="Biaya & Anggaran" :crumbs="['Beranda', 'Keuangan']" :subtitle="`Biaya di atas ${rp(threshold)} otomatis masuk antrean persetujuan direktur sebelum dijurnal.`">
        <template #actions><button class="btns" @click="showBudget = !showBudget">Atur anggaran</button><button class="btnp" @click="show = !show">+ Catat biaya</button></template>
    </PageHeader>
    <section class="grid-kpi">
        <Kpi dark :label="`Biaya ${year}`" :value="short(actual)" :sub="budget ? `${((actual / budget) * 100).toFixed(1).replace('.', ',')}% dari anggaran` : 'anggaran belum diatur'" />
        <Kpi label="Anggaran" :value="short(budget)" :sub="`sisa ${short(budget - actual)}`" />
        <Kpi label="Biaya tetap" :value="short(accounts.filter((a) => a.category === 'Biaya tetap').reduce((s, a) => s + a.actual, 0))" />
        <Kpi label="Menunggu persetujuan" :value="`${pending.length} pengajuan`" :sub="rp(pending.reduce((s, e) => s + Number(e.amount), 0))" />
    </section>
    <form v-if="show" class="card" aria-label="Catat biaya baru" style="padding:18px 20px;display:flex;flex-direction:column;gap:14px;border-color:var(--border-strong)" @submit.prevent="save">
        <h2 style="margin:0;font-size:16px;font-weight:700">Catat biaya</h2>
        <div class="grid-form">
            <label class="fl">Tanggal<input v-model="form.date" type="date" class="in"></label>
            <label class="fl">Akun biaya *<select v-model="form.account_id" class="in" required><option value="">— pilih —</option><option v-for="a in accounts" :key="a.id" :value="a.id">{{ a.code }} {{ a.name }}</option></select><span v-if="form.errors.account_id" class="err">{{ form.errors.account_id }}</span></label>
            <label class="fl">Nominal *<input v-model.number="form.amount" type="number" min="1" class="in"><span v-if="form.errors.amount" class="err">{{ form.errors.amount }}</span></label>
            <label class="fl">Dibayar dari<select v-model="form.cash_account_id" class="in"><option v-for="a in cashAccounts" :key="a.id" :value="a.id">{{ a.name }}</option></select></label>
            <label class="fl">Vendor / penerima<input v-model="form.vendor" class="in"></label>
            <label class="fl">Dibebankan ke<select v-model="form.charge_to" class="in"><option value="atmaja">Atmaja (beban perusahaan)</option><option value="titipan">Dana titipan siswa</option><option value="siswa">Ditagihkan ke siswa</option></select></label>
            <label v-if="form.charge_to !== 'atmaja'" class="fl">Siswa *<select v-model="form.student_id" class="in" required><option value="">—</option><option v-for="s in students" :key="s.id" :value="s.id">{{ s.name }}</option></select></label>
            <label class="fl">Nota / bukti (PDF/JPG)<input type="file" accept=".pdf,.jpg,.jpeg,.png" class="in" style="padding:8px 12px" @change="form.attachment = $event.target.files[0]"></label>
        </div>
        <label class="fl">Keterangan *<input v-model="form.description" class="in" required placeholder="Mis. Biaya cetak brosur expo"></label>
        <div style="display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap">
            <span class="badge" :style="needsApproval ? 'background:var(--warning-soft);color:var(--warning)' : 'background:var(--success-soft);color:var(--success)'">{{ needsApproval ? 'Perlu persetujuan direktur' : 'Langsung dijurnal' }}</span>
            <div style="display:flex;gap:8px"><button type="button" class="btns" @click="show = false">Batal</button><button class="btnp" :disabled="form.processing">{{ needsApproval ? 'Simpan & ajukan' : 'Simpan' }}</button></div>
        </div>
    </form>
    <form v-if="showBudget" class="panel" aria-label="Atur anggaran" @submit.prevent="saveBudget">
        <h2 style="margin:0;font-size:16px;font-weight:700">Anggaran {{ year }}</h2>
        <div class="grid-form"><label v-for="a in accounts" :key="a.id" class="fl">{{ a.code }} {{ a.name }}<input v-model.number="bf.budgets[a.id]" type="number" min="0" class="in"></label></div>
        <div style="display:flex;justify-content:flex-end;gap:8px"><button type="button" class="btns" @click="showBudget = false">Batal</button><button class="btnp" :disabled="bf.processing">Simpan anggaran</button></div>
    </form>
    <section class="card" style="padding:18px 20px;display:flex;flex-direction:column;gap:10px">
        <h2 style="margin:0;font-size:16px;font-weight:700">Biaya per bulan {{ year }}</h2>
        <BarChart :labels="months" :series="series" stacked />
    </section>
    <section class="card" style="padding:18px 20px;min-width:0"><h2 style="margin:0 0 10px;font-size:16px;font-weight:700">Realisasi vs anggaran per akun</h2><div style="overflow-x:auto"><table class="tbl">
        <thead><tr><th class="th">Akun</th><th class="th">Kelompok</th><th class="th num">Anggaran</th><th class="th num">Realisasi</th><th class="th num">Sisa</th><th class="th">Pemakaian</th></tr></thead>
        <tbody><tr v-for="a in accounts" :key="a.id"><td class="td">{{ a.code }} {{ a.name }}</td><td class="td" style="color:var(--ink-muted)">{{ a.category }}</td><td class="td num">{{ rp(a.budget) }}</td><td class="td num" style="font-weight:700">{{ rp(a.actual) }}</td>
            <td class="td num" :style="a.budget && a.actual > a.budget ? 'color:var(--danger);font-weight:700' : ''">{{ a.budget ? rp(a.budget - a.actual) : '—' }}</td>
            <td class="td" style="min-width:140px"><div style="height:8px;border-radius:4px;background:var(--surface-200);overflow:hidden"><div :style="`height:8px;width:${a.budget ? Math.min(100, (a.actual / a.budget) * 100) : 0}%;background:${a.budget && a.actual > a.budget ? 'var(--danger)' : a.budget && a.actual / a.budget > 0.85 ? 'var(--warning)' : 'var(--chart-3)'}`" /></div></td></tr></tbody>
    </table></div></section>
    <section class="card" style="padding:18px 20px;display:flex;flex-direction:column;gap:12px;min-width:0"><h2 style="margin:0;font-size:16px;font-weight:700">Daftar biaya</h2><div style="overflow-x:auto"><table class="tbl">
        <thead><tr><th class="th">Nomor</th><th class="th">Tanggal</th><th class="th">Keterangan</th><th class="th">Akun</th><th class="th">Beban ke</th><th class="th num">Nominal</th><th class="th">Status</th></tr></thead>
        <tbody><tr v-for="e in expenses.data" :key="e.id"><td class="td" style="white-space:nowrap;font-weight:600">{{ e.number }}</td><td class="td" style="white-space:nowrap">{{ date(e.date) }}</td>
            <td class="td">{{ e.description }}<div v-if="e.vendor" style="font-size:12px;color:var(--ink-muted)">{{ e.vendor }}</div><div v-if="e.approval?.reason" class="err">Ditolak: {{ e.approval.reason }}</div></td>
            <td class="td">{{ e.account.name }}</td><td class="td">{{ { atmaja: 'Atmaja', titipan: 'Titipan', siswa: 'Siswa' }[e.charge_to] }}{{ e.student ? ` · ${e.student.name}` : '' }}</td>
            <td class="td num" style="font-weight:700">{{ rp(e.amount) }}</td><td class="td"><Badge :status="e.status" /></td></tr></tbody>
    </table></div><Pagination :meta="expenses" /></section>
</template>
