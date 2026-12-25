<script setup>
import { computed, ref, watch } from 'vue';
import { useForm } from '@inertiajs/vue3';
import PageHeader from '../../Components/PageHeader.vue';
import Kpi from '../../Components/Kpi.vue';
import Tabs from '../../Components/Tabs.vue';
import Badge from '../../Components/Badge.vue';
import { rp, date, today } from '../../lib/format';

const props = defineProps({ tab: String, agent: Array, campus: Array, campusKpi: Object, taxes: Array, deposits: Array, agents: Array, campuses: Array, students: Array, cashAccounts: Array, rates: Object });
const tab = ref(props.tab);
const tabs = [{ key: 'agen', label: 'Komisi agen (dibayar)' }, { key: 'kampus', label: 'Komisi kampus (diterima)' }, { key: 'pajak', label: 'Rekap & setor pajak' }];
const TAX = { pph21: 'PPh 21', pph23: 'PPh 23', pph26: 'PPh 26', none: '—' };

const af = useForm({ partner_id: '', student_id: '', date: today(), description: '', gross: 0, tax_type: 'pph23', tax_rate: props.rates.pph23, cash_account_id: props.cashAccounts[0]?.id });
const showA = ref(false);
watch(() => af.partner_id, (id) => { const a = props.agents.find((x) => x.id === Number(id)); if (a) { af.tax_type = a.tax_type; af.tax_rate = props.rates[a.tax_type]; if (a.commission_type === 'flat') af.gross = Number(a.commission_value); } });
watch(() => af.tax_type, (t) => (af.tax_rate = props.rates[t]));
const tax = computed(() => Math.round(af.gross * af.tax_rate / 100));
const saveA = () => af.post('/keuangan/komisi/agen', { preserveScroll: true, onSuccess: () => { af.reset('partner_id', 'student_id', 'description', 'gross'); showA.value = false; } });

const cf = useForm({ partner_id: '', student_id: '', date: today(), description: 'Komisi penerimaan siswa', gross: 0 });
const showC = ref(false);
const saveC = () => cf.post('/keuangan/komisi/kampus', { preserveScroll: true, onSuccess: () => { cf.reset('partner_id', 'student_id', 'gross'); showC.value = false; } });
const rf = useForm({ date: today(), cash_account_id: props.cashAccounts[0]?.id });
const receiving = ref(null);
const receive = (c) => rf.post(`/keuangan/komisi/${c.id}/terima`, { preserveScroll: true, onSuccess: () => (receiving.value = null) });

const lastMonth = (() => { const d = new Date(); d.setMonth(d.getMonth() - 1); return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}`; })();
const df = useForm({ period: lastMonth, tax_type: 'pph23', amount: 0, deposited_at: today(), ntpn: '', cash_account_id: props.cashAccounts[0]?.id });
const depositing = ref(null);
const openDeposit = (t) => { depositing.value = t.type; df.tax_type = t.type; df.amount = t.payable; };
const saveD = () => df.post('/keuangan/pajak/setor', { preserveScroll: true, onSuccess: () => (depositing.value = null) });
</script>

<template>
    <PageHeader title="Komisi Agen & Pajak" :crumbs="['Beranda', 'Keuangan']" subtitle="Komisi ke agen perujuk (dipotong PPh), komisi dari kampus mitra, dan setoran pajak potong-pungut." />
    <section class="grid-kpi">
        <Kpi label="Komisi agen menunggu" :value="rp(agent.filter((c) => c.status === 'pending').reduce((s, c) => s + Number(c.gross), 0))" />
        <Kpi label="Komisi kampus diakui" :value="rp(campusKpi.recognized)" :sub="`diterima ${rp(campusKpi.received)}`" />
        <Kpi label="Sisa piutang komisi" :value="rp(campusKpi.recognized - campusKpi.received)" />
        <Kpi dark label="Utang PPh belum disetor" :value="rp(taxes.reduce((s, t) => s + t.payable, 0))" sub="setor tgl 15, lapor tgl 20 bulan berikutnya" />
    </section>
    <Tabs v-model="tab" :tabs="tabs" />

    <template v-if="tab === 'agen'">
        <div><button class="btnp" @click="showA = !showA">+ Ajukan komisi agen</button></div>
        <form v-if="showA" class="panel" @submit.prevent="saveA">
            <div class="grid-form">
                <label class="fl">Agen *<select v-model="af.partner_id" class="in" required><option value="">—</option><option v-for="a in agents" :key="a.id" :value="a.id">{{ a.name }}</option></select></label>
                <label class="fl">Siswa<select v-model="af.student_id" class="in"><option value="">—</option><option v-for="s in students.filter((x) => !af.partner_id || x.referrer_id === Number(af.partner_id))" :key="s.id" :value="s.id">{{ s.name }}</option></select></label>
                <label class="fl">Tanggal<input v-model="af.date" type="date" class="in"></label>
                <label class="fl">Komisi bruto *<input v-model.number="af.gross" type="number" min="1" class="in"></label>
                <label class="fl">Pajak<select v-model="af.tax_type" class="in"><option v-for="(l, k) in TAX" :key="k" :value="k">{{ k === 'none' ? 'Tidak dipotong' : l }}</option></select></label>
                <label class="fl">Tarif efektif (%)<input v-model.number="af.tax_rate" type="number" min="0" max="50" step="0.01" class="in"></label>
                <label class="fl">Dibayar dari<select v-model="af.cash_account_id" class="in"><option v-for="a in cashAccounts" :key="a.id" :value="a.id">{{ a.name }}</option></select></label>
            </div>
            <label class="fl">Keterangan *<input v-model="af.description" class="in" required></label>
            <p style="margin:0;font-size:13px;color:var(--ink-muted)">Potongan {{ TAX[af.tax_type] }} {{ rp(tax) }} · dibayar ke agen <b>{{ rp(af.gross - tax) }}</b>. Tarif contoh — cek aturan pajak terbaru (PPh 21 bukan pegawai dihitung dari 50% bruto).</p>
            <div style="display:flex;justify-content:flex-end;gap:8px"><button type="button" class="btns" @click="showA = false">Batal</button><button class="btnp" :disabled="af.processing">Ajukan ke direktur</button></div>
        </form>
        <section class="card" style="padding:18px 20px;min-width:0"><div style="overflow-x:auto"><table class="tbl">
            <thead><tr><th class="th">Nomor</th><th class="th">Tanggal</th><th class="th">Agen</th><th class="th">Siswa</th><th class="th num">Bruto</th><th class="th">Pajak</th><th class="th num">Neto</th><th class="th">Status</th></tr></thead>
            <tbody><tr v-for="c in agent" :key="c.id"><td class="td" style="font-weight:600">{{ c.number }}</td><td class="td">{{ date(c.date) }}</td><td class="td">{{ c.partner.name }}</td><td class="td">{{ c.student?.name || '—' }}</td>
                <td class="td num">{{ rp(c.gross) }}</td><td class="td">{{ TAX[c.tax_type] }} {{ c.tax_type !== 'none' ? rp(c.tax_amount) : '' }}</td><td class="td num" style="font-weight:700">{{ rp(c.net) }}</td><td class="td"><Badge :status="c.status" :label="c.status === 'paid' ? 'Dibayar' : undefined" /></td></tr></tbody>
        </table></div></section>
    </template>

    <template v-if="tab === 'kampus'">
        <div><button class="btnp" @click="showC = !showC">+ Akui komisi kampus</button></div>
        <form v-if="showC" class="panel" @submit.prevent="saveC">
            <div class="grid-form">
                <label class="fl">Kampus *<select v-model="cf.partner_id" class="in" required><option value="">—</option><option v-for="a in campuses" :key="a.id" :value="a.id">{{ a.name }}</option></select></label>
                <label class="fl">Siswa<select v-model="cf.student_id" class="in"><option value="">—</option><option v-for="s in students.filter((x) => !cf.partner_id || x.partner_id === Number(cf.partner_id))" :key="s.id" :value="s.id">{{ s.name }}</option></select></label>
                <label class="fl">Tanggal<input v-model="cf.date" type="date" class="in"></label>
                <label class="fl">Nominal (Rp) *<input v-model.number="cf.gross" type="number" min="1" class="in"></label>
            </div>
            <label class="fl">Keterangan<input v-model="cf.description" class="in"></label>
            <div style="display:flex;justify-content:flex-end;gap:8px"><button type="button" class="btns" @click="showC = false">Batal</button><button class="btnp" :disabled="cf.processing">Simpan (diakui sebagai piutang)</button></div>
        </form>
        <section class="card" style="padding:18px 20px;min-width:0"><div style="overflow-x:auto"><table class="tbl">
            <thead><tr><th class="th">Nomor</th><th class="th">Tanggal</th><th class="th">Kampus</th><th class="th">Siswa</th><th class="th num">Nominal</th><th class="th">Status</th><th class="th" /></tr></thead>
            <tbody><template v-for="c in campus" :key="c.id"><tr><td class="td" style="font-weight:600">{{ c.number }}</td><td class="td">{{ date(c.date) }}</td><td class="td">{{ c.partner.name }}</td><td class="td">{{ c.student?.name || '—' }}</td>
                <td class="td num" style="font-weight:700">{{ rp(c.gross) }}</td><td class="td"><Badge :status="c.status" /></td><td class="td" style="text-align:right"><button v-if="c.status === 'recognized'" class="btnx" @click="receiving = c.id">Catat diterima</button></td></tr>
                <tr v-if="receiving === c.id"><td class="td" colspan="7" style="background:var(--surface-200)"><div style="display:flex;gap:10px;align-items:flex-end;flex-wrap:wrap">
                    <label class="fl">Tanggal<input v-model="rf.date" type="date" class="in"></label><label class="fl">Masuk ke<select v-model="rf.cash_account_id" class="in"><option v-for="a in cashAccounts" :key="a.id" :value="a.id">{{ a.name }}</option></select></label>
                    <button class="btns" @click="receiving = null">Batal</button><button class="btnp" @click="receive(c)">Simpan</button></div></td></tr></template></tbody>
        </table></div></section>
    </template>

    <template v-if="tab === 'pajak'">
        <section class="card" style="padding:18px 20px;display:flex;flex-direction:column;gap:10px">
            <h2 style="margin:0;font-size:16px;font-weight:700">Utang pajak potong-pungut</h2>
            <div v-for="t in taxes" :key="t.type" style="display:flex;flex-direction:column;gap:8px;border-bottom:1px solid var(--surface-200);padding:8px 0">
                <div style="display:flex;justify-content:space-between;align-items:center;gap:10px"><span style="font-weight:600">{{ TAX[t.type] }}</span><span style="display:flex;gap:12px;align-items:center"><b class="num">{{ rp(t.payable) }}</b><button v-if="t.payable > 0" class="btnx" @click="openDeposit(t)">Catat setor</button></span></div>
                <form v-if="depositing === t.type" class="panel" @submit.prevent="saveD">
                    <div class="grid-form">
                        <label class="fl">Masa pajak<input v-model="df.period" type="month" class="in"><span v-if="df.errors.period" class="err">{{ df.errors.period }}</span></label>
                        <label class="fl">Nominal<input v-model.number="df.amount" type="number" min="1" class="in"><span v-if="df.errors.amount" class="err">{{ df.errors.amount }}</span></label>
                        <label class="fl">Tanggal setor<input v-model="df.deposited_at" type="date" class="in"></label>
                        <label class="fl">NTPN<input v-model="df.ntpn" class="in"></label>
                        <label class="fl">Dari rekening<select v-model="df.cash_account_id" class="in"><option v-for="a in cashAccounts" :key="a.id" :value="a.id">{{ a.name }}</option></select></label>
                    </div>
                    <div style="display:flex;justify-content:flex-end;gap:8px"><button type="button" class="btns" @click="depositing = null">Batal</button><button class="btnp" :disabled="df.processing">Simpan setoran</button></div>
                </form>
            </div>
        </section>
        <section class="card" style="padding:18px 20px;min-width:0"><h2 style="margin:0 0 10px;font-size:16px;font-weight:700">Riwayat setoran</h2><div style="overflow-x:auto"><table class="tbl">
            <thead><tr><th class="th">Masa</th><th class="th">Jenis</th><th class="th num">Nominal</th><th class="th">Tanggal setor</th><th class="th">NTPN</th></tr></thead>
            <tbody><tr v-for="d in deposits" :key="d.id"><td class="td">{{ d.period }}</td><td class="td">{{ TAX[d.tax_type] }}</td><td class="td num">{{ rp(d.amount) }}</td><td class="td">{{ date(d.deposited_at) }}</td><td class="td">{{ d.ntpn || '—' }}</td></tr>
                <tr v-if="!deposits.length"><td class="td" colspan="5" style="color:var(--ink-muted)">Belum ada setoran.</td></tr></tbody>
        </table></div></section>
    </template>
</template>
