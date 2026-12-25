<script setup>
import { computed, ref, watch } from 'vue';
import { useForm } from '@inertiajs/vue3';
import PageHeader from '../../Components/PageHeader.vue';
import Kpi from '../../Components/Kpi.vue';
import Badge from '../../Components/Badge.vue';
import { rp, date, fx, today } from '../../lib/format';

const props = defineProps({ remittances: Array, partners: Array, accounts: Array, students: Array, trustBalance: Number, kpi: Object });
const show = ref(false);
const form = useForm({ date: today(), partner_id: '', destination: '', purpose: '', from_account_id: '', currency: 'MYR', fx_amount: null, fx_rate: 3660, amount: 0, items: [] });
const accounts = computed(() => props.accounts.filter((a) => a.currency === form.currency));
watch(() => form.currency, () => { form.from_account_id = accounts.value[0]?.id || ''; if (form.currency === 'IDR') { form.fx_amount = null; form.fx_rate = null; } });
watch(() => [form.fx_amount, form.fx_rate], () => { if (form.currency !== 'IDR' && form.fx_amount && form.fx_rate) form.amount = Math.round(form.fx_amount * form.fx_rate); });
const pickPartner = () => { const p = props.partners.find((x) => x.id === Number(form.partner_id)); if (p) form.destination = p.name; };
const alloc = computed(() => form.items.reduce((a, i) => a + Number(i.amount || 0), 0));
const submit = () => form.post('/keuangan/penerusan', { preserveScroll: true, onSuccess: () => { form.reset(); show.value = false; } });
form.from_account_id = accounts.value[0]?.id || '';
</script>

<template>
    <PageHeader title="Penerusan ke Kampus" :crumbs="['Beranda', 'Penagihan']" subtitle="Dana titipan siswa diteruskan ke kampus/lembaga (EMGS, kampus Malaysia, kampus mitra Tiongkok). Setiap penerusan wajib disetujui direktur.">
        <template #actions><button class="btnp" @click="show = !show">{{ show ? 'Tutup form' : 'Ajukan penerusan' }}</button></template>
    </PageHeader>
    <section class="grid-kpi">
        <Kpi dark label="Saldo dana titipan" :value="rp(trustBalance)" sub="kewajiban ke kampus/lembaga" />
        <Kpi label="Menunggu persetujuan" :value="rp(kpi.pending)" />
        <Kpi label="Diteruskan tahun ini" :value="rp(kpi.yearSent)" />
    </section>
    <form v-if="show" class="card" style="padding:18px 20px;display:flex;flex-direction:column;gap:14px;border-color:var(--border-strong)" @submit.prevent="submit">
        <h2 style="margin:0;font-size:16px;font-weight:700">Pengajuan penerusan</h2>
        <div class="grid-form">
            <label class="fl">Tanggal<input v-model="form.date" type="date" class="in"></label>
            <label class="fl">Kampus / lembaga<select v-model="form.partner_id" class="in" @change="pickPartner"><option value="">— lainnya —</option><option v-for="p in partners" :key="p.id" :value="p.id">{{ p.name }}</option></select></label>
            <label class="fl">Nama tujuan *<input v-model="form.destination" class="in" required placeholder="Mis. EMGS"></label>
            <label class="fl">Untuk *<input v-model="form.purpose" class="in" required placeholder="Tuition semester 1 intake Feb"></label>
            <label class="fl">Mata uang<select v-model="form.currency" class="in"><option>MYR</option><option>CNY</option><option>USD</option><option>IDR</option></select></label>
            <label class="fl">Dari rekening<select v-model="form.from_account_id" class="in" required><option v-for="a in accounts" :key="a.id" :value="a.id">{{ a.name }}</option></select><span v-if="form.errors.from_account_id" class="err">{{ form.errors.from_account_id }}</span></label>
            <label v-if="form.currency !== 'IDR'" class="fl">Nominal valas<input v-model.number="form.fx_amount" type="number" min="0" step="0.01" class="in"></label>
            <label v-if="form.currency !== 'IDR'" class="fl">Kurs (Rp)<input v-model.number="form.fx_rate" type="number" min="0" step="0.01" class="in"></label>
            <label class="fl">Setara Rupiah *<input v-model.number="form.amount" type="number" min="1" class="in"><span v-if="form.errors.amount" class="err">{{ form.errors.amount }}</span></label>
        </div>
        <div class="panel">
            <div style="display:flex;justify-content:space-between;align-items:center"><span style="font-weight:700;font-size:14px">Rincian per siswa (untuk kartu titipan)</span><button type="button" class="btnx" @click="form.items.push({ student_id: '', amount: 0 })">+ Siswa</button></div>
            <div v-for="(it, n) in form.items" :key="n" style="display:flex;gap:8px;align-items:center">
                <select v-model="it.student_id" class="in" required><option value="">— siswa —</option><option v-for="s in students" :key="s.id" :value="s.id">{{ s.name }} · {{ s.destination }}</option></select>
                <input v-model.number="it.amount" type="number" min="1" class="in" style="width:180px" placeholder="Rp">
                <button type="button" class="btnx" @click="form.items.splice(n, 1)" aria-label="Hapus">✕</button>
            </div>
            <span style="font-size:13px;color:var(--ink-muted)">Teralokasi {{ rp(alloc) }} dari {{ rp(form.amount) }}<span v-if="alloc > form.amount" class="err"> · melebihi nominal</span></span>
            <span v-if="form.errors.items" class="err">{{ form.errors.items }}</span>
        </div>
        <div style="display:flex;justify-content:flex-end;gap:8px"><button type="button" class="btns" @click="show = false">Batal</button><button class="btnp" :disabled="form.processing || alloc > form.amount">Ajukan ke direktur</button></div>
    </form>
    <section class="card" style="padding:18px 20px;min-width:0"><div style="overflow-x:auto"><table class="tbl">
        <thead><tr><th class="th">Nomor</th><th class="th">Tanggal</th><th class="th">Tujuan</th><th class="th">Untuk</th><th class="th">Siswa</th><th class="th num">Valas</th><th class="th num">Rupiah</th><th class="th">Status</th></tr></thead>
        <tbody><tr v-for="r in remittances" :key="r.id"><td class="td" style="font-weight:600;white-space:nowrap">{{ r.number }}</td><td class="td" style="white-space:nowrap">{{ date(r.date) }}</td><td class="td">{{ r.destination }}</td><td class="td">{{ r.purpose }}</td>
            <td class="td" style="font-size:13px">{{ r.items.map((i) => i.student.name).join(', ') || '—' }}</td><td class="td num">{{ r.currency !== 'IDR' ? fx(r.fx_amount, r.currency) : '—' }}</td><td class="td num" style="font-weight:700">{{ rp(r.amount) }}</td><td class="td"><Badge :status="r.status" /></td></tr>
            <tr v-if="!remittances.length"><td class="td" colspan="8" style="color:var(--ink-muted)">Belum ada penerusan.</td></tr></tbody>
    </table></div></section>
</template>
