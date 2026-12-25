<script setup>
import { computed, ref } from 'vue';
import { router, useForm } from '@inertiajs/vue3';
import PageHeader from '../../Components/PageHeader.vue';
import Kpi from '../../Components/Kpi.vue';
import BarChart from '../../Components/BarChart.vue';
import { rp, short, date, months, today } from '../../lib/format';

const props = defineProps({ period: String, accounts: Array, transactions: Array, cashAccounts: Array, year: Number });
const PAL = ['var(--chart-1)', 'var(--chart-2)', 'var(--chart-3)', 'var(--chart-4)', 'var(--ink-subtle)', 'var(--border-strong)'];
const actual = computed(() => props.accounts.reduce((a, x) => a + x.actual, 0));
const target = computed(() => props.accounts.reduce((a, x) => a + x.target, 0));
const series = computed(() => props.accounts.filter((a) => a.monthly.some((v) => v)).map((a, i) => ({ name: a.name, color: PAL[i % PAL.length], values: a.monthly })));
const setPeriod = (p) => router.get('/keuangan/pendapatan', { period: p }, { preserveState: true, preserveScroll: true });

const showOther = ref(false);
const other = useForm({ date: today(), account_id: props.accounts.find((a) => a.code === '4-9100')?.id || '', cash_account_id: props.cashAccounts[0]?.id, amount: 0, description: '' });
const saveOther = () => other.post('/keuangan/pendapatan/lain', { preserveScroll: true, onSuccess: () => { other.reset('amount', 'description'); showOther.value = false; } });

const showTarget = ref(false);
const tf = useForm({ year: props.year, targets: Object.fromEntries(props.accounts.map((a) => [a.id, a.target])) });
const saveTarget = () => tf.post('/keuangan/pendapatan/target', { preserveScroll: true, onSuccess: () => (showTarget.value = false) });
</script>

<template>
    <PageHeader title="Pendapatan" :crumbs="['Beranda', 'Keuangan']" subtitle="Pendapatan Atmaja per lini layanan. Dana titipan siswa tidak termasuk pendapatan.">
        <template #actions><button class="btns" @click="showTarget = !showTarget">Atur target</button><button class="btnp" @click="showOther = !showOther">+ Pendapatan lain-lain</button></template>
    </PageHeader>
    <div role="group" aria-label="Periode" style="display:inline-flex;gap:2px;padding:3px;background:var(--surface-200);border-radius:10px;align-self:flex-start">
        <button v-for="p in [['month', 'Bulan ini'], ['q1', 'Q1'], ['q2', 'Q2'], ['q3', 'Q3'], ['q4', 'Q4'], ['ytd', 'Tahun berjalan']]" :key="p[0]" :aria-pressed="period === p[0]" @click="setPeriod(p[0])"
            :style="`min-height:36px;padding:0 14px;border:0;border-radius:8px;font:inherit;font-size:13px;font-weight:600;cursor:pointer;${period === p[0] ? 'background:var(--surface-100);color:var(--brand);box-shadow:0 1px 2px rgba(15,27,45,.12)' : 'background:transparent;color:var(--ink-muted)'}`">{{ p[1] }}</button>
    </div>
    <section class="grid-kpi">
        <Kpi dark label="Realisasi periode" :value="short(actual)" />
        <Kpi :label="`Target ${year}`" :value="short(target)" :sub="target ? `${((actual / target) * 100).toFixed(1).replace('.', ',')}% tercapai` : 'target belum diatur'" />
        <Kpi v-for="a in accounts.slice(0, 2)" :key="a.id" :label="a.name" :value="short(a.actual)" />
    </section>
    <form v-if="showOther" class="panel" @submit.prevent="saveOther">
        <h2 style="margin:0;font-size:16px;font-weight:700">Pendapatan lain-lain (langsung masuk kas)</h2>
        <div class="grid-form">
            <label class="fl">Tanggal<input v-model="other.date" type="date" class="in"></label>
            <label class="fl">Akun<select v-model="other.account_id" class="in"><option v-for="a in accounts" :key="a.id" :value="a.id">{{ a.code }} {{ a.name }}</option></select></label>
            <label class="fl">Masuk ke<select v-model="other.cash_account_id" class="in"><option v-for="a in cashAccounts" :key="a.id" :value="a.id">{{ a.name }}</option></select></label>
            <label class="fl">Nominal<input v-model.number="other.amount" type="number" min="1" class="in"></label>
        </div>
        <label class="fl">Keterangan *<input v-model="other.description" class="in" required></label>
        <div style="display:flex;justify-content:flex-end;gap:8px"><button type="button" class="btns" @click="showOther = false">Batal</button><button class="btnp" :disabled="other.processing">Simpan</button></div>
    </form>
    <form v-if="showTarget" class="panel" @submit.prevent="saveTarget">
        <h2 style="margin:0;font-size:16px;font-weight:700">Target pendapatan {{ year }}</h2>
        <div class="grid-form"><label v-for="a in accounts" :key="a.id" class="fl">{{ a.name }}<input v-model.number="tf.targets[a.id]" type="number" min="0" class="in"></label></div>
        <div style="display:flex;justify-content:flex-end;gap:8px"><button type="button" class="btns" @click="showTarget = false">Batal</button><button class="btnp" :disabled="tf.processing">Simpan target</button></div>
    </form>
    <section class="card" style="padding:18px 20px;display:flex;flex-direction:column;gap:10px">
        <h2 style="margin:0;font-size:16px;font-weight:700">Pendapatan per bulan {{ year }}</h2>
        <BarChart :labels="months" :series="series" stacked :line="target ? target / 12 : null" line-label="Target rata-rata/bulan" />
    </section>
    <section class="card" style="padding:18px 20px;display:flex;flex-direction:column;gap:12px">
        <h2 style="margin:0;font-size:16px;font-weight:700">Target vs realisasi per lini</h2>
        <div v-for="a in accounts" :key="a.id" style="display:grid;grid-template-columns:minmax(180px,260px) 1fr 220px;gap:12px;align-items:center;font-size:14px">
            <span>{{ a.name }}</span>
            <div style="height:10px;border-radius:5px;background:var(--surface-200);overflow:hidden"><div :style="`height:10px;background:var(--chart-3);width:${a.target ? Math.min(100, (a.actual / a.target) * 100) : 0}%`" /></div>
            <span class="num">{{ rp(a.actual) }} / {{ a.target ? rp(a.target) : '—' }}</span>
        </div>
    </section>
    <section class="card" style="padding:18px 20px;min-width:0"><h2 style="margin:0 0 10px;font-size:16px;font-weight:700">Transaksi pendapatan</h2><div style="overflow-x:auto"><table class="tbl">
        <thead><tr><th class="th">Tanggal</th><th class="th">Jurnal</th><th class="th">Keterangan</th><th class="th">Akun</th><th class="th">Siswa</th><th class="th num">Nominal</th></tr></thead>
        <tbody><tr v-for="(t, i) in transactions" :key="i"><td class="td" style="white-space:nowrap">{{ date(t.date) }}</td><td class="td" style="white-space:nowrap">{{ t.number }}</td><td class="td">{{ t.description }}</td><td class="td">{{ t.account }}</td><td class="td">{{ t.student || '—' }}</td><td class="td num" style="font-weight:700">{{ rp(t.amount) }}</td></tr></tbody>
    </table></div></section>
</template>
