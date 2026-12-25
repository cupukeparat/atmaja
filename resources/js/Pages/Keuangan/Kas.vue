<script setup>
import { computed, ref, watch } from 'vue';
import { router, useForm } from '@inertiajs/vue3';
import PageHeader from '../../Components/PageHeader.vue';
import { rp, date, fx, today } from '../../lib/format';
import { Journal } from '../../lib/journalSources';

const props = defineProps({ accounts: Array, mutations: Array, selected: Number, otherAccounts: Array });
const total = computed(() => props.accounts.reduce((a, x) => a + x.balance, 0));
const pick = (id) => router.get('/keuangan/kas', { account: props.selected === id ? undefined : id }, { preserveState: true, preserveScroll: true });

const kind = ref(null);
const form = useForm({ kind: 'in', date: today(), description: '', account_id: '', counter_id: '', amount: 0, fx_amount: null, counter_amount: null, counter_fx: null });
const open = (k) => { kind.value = kind.value === k ? null : k; form.kind = k; form.clearErrors(); form.account_id = props.selected || props.accounts[0]?.id; form.counter_id = ''; };
const acc = computed(() => props.accounts.find((a) => a.id === Number(form.account_id)));
const counter = computed(() => props.accounts.find((a) => a.id === Number(form.counter_id)));
const counters = computed(() => (form.kind === 'transfer' ? props.accounts.filter((a) => a.id !== Number(form.account_id)) : props.otherAccounts));
watch(() => [form.amount, form.counter_id], () => { if (form.kind === 'transfer' && counter.value && counter.value.currency === acc.value?.currency) form.counter_amount = form.amount; });
const insufficient = computed(() => ['out', 'transfer'].includes(form.kind) && acc.value && Number(form.amount) > acc.value.balance);
const save = () => form.post('/keuangan/kas', { preserveScroll: true, onSuccess: () => { form.reset('description', 'amount', 'fx_amount', 'counter_amount', 'counter_fx'); kind.value = null; } });
const LABEL = { in: 'Kas masuk', out: 'Kas keluar', transfer: 'Transfer / konversi' };
</script>

<template>
    <PageHeader title="Kas & Bank" :crumbs="['Beranda', 'Keuangan']" subtitle="Saldo dan mutasi semua rekening. Klik kartu rekening untuk menyaring mutasi.">
        <template #actions><button v-for="(l, k) in LABEL" :key="k" :class="k === 'transfer' ? 'btnp' : 'btns'" @click="open(k)">{{ l }}</button></template>
    </PageHeader>
    <section style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:14px">
        <button v-for="a in accounts" :key="a.id" class="kpi" :aria-pressed="selected === a.id" @click="pick(a.id)" :style="`text-align:left;cursor:pointer;font:inherit;${selected === a.id ? 'border-color:var(--brand);box-shadow:0 0 0 2px var(--brand) inset' : ''}`">
            <span class="kl">{{ a.name }}</span><span class="kv" style="font-size:20px">{{ rp(a.balance) }}</span>
            <span class="ks">{{ a.fx !== null ? fx(a.fx, a.currency) + ' · ' : '' }}{{ a.code }}{{ a.no ? ' · ' + a.no : '' }}</span>
        </button>
        <div class="kpi" style="background:var(--brand);border-color:var(--brand);color:var(--on-brand)"><span class="kl" style="color:var(--on-brand);opacity:.8">Total setara Rupiah</span><span class="kv" style="font-size:20px;color:var(--on-brand)">{{ rp(total) }}</span><span class="ks" style="color:var(--on-brand);opacity:.8">termasuk rekening penampung titipan</span></div>
    </section>
    <form v-if="kind" class="card" style="padding:18px 20px;display:flex;flex-direction:column;gap:14px;border-color:var(--border-strong)" @submit.prevent="save">
        <h2 style="margin:0;font-size:16px;font-weight:700">{{ LABEL[kind] }}</h2>
        <div class="grid-form">
            <label class="fl">Tanggal<input v-model="form.date" type="date" class="in"></label>
            <label class="fl">{{ kind === 'transfer' ? 'Dari rekening' : 'Rekening' }}<select v-model="form.account_id" class="in"><option v-for="a in accounts" :key="a.id" :value="a.id">{{ a.name }} · {{ rp(a.balance) }}</option></select></label>
            <label class="fl">{{ kind === 'transfer' ? 'Ke rekening' : kind === 'in' ? 'Sumber (akun lawan)' : 'Untuk (akun lawan)' }}<select v-model="form.counter_id" class="in" required><option value="">—</option><option v-for="a in counters" :key="a.id" :value="a.id">{{ a.code }} {{ a.name }}</option></select><span v-if="form.errors.counter_id" class="err">{{ form.errors.counter_id }}</span></label>
            <label class="fl">Nominal Rupiah<input v-model.number="form.amount" type="number" min="1" class="in"><span v-if="insufficient" role="alert" class="err">Saldo tidak cukup.</span><span v-else-if="form.errors.amount" class="err">{{ form.errors.amount }}</span></label>
            <label v-if="acc && acc.currency !== 'IDR'" class="fl">Nominal {{ acc.currency }}<input v-model.number="form.fx_amount" type="number" min="0" step="0.01" class="in"></label>
            <template v-if="kind === 'transfer' && counter">
                <label class="fl">Diterima (Rupiah)<input v-model.number="form.counter_amount" type="number" min="0" class="in"></label>
                <label v-if="counter.currency !== 'IDR'" class="fl">Diterima {{ counter.currency }}<input v-model.number="form.counter_fx" type="number" min="0" step="0.01" class="in"></label>
            </template>
        </div>
        <label class="fl">Keterangan *<input v-model="form.description" class="in" required placeholder="Mis. Pindah dana Xendit ke penampung"></label>
        <p v-if="kind === 'transfer' && form.counter_amount && form.counter_amount !== form.amount" style="margin:0;font-size:13px;color:var(--ink-muted)">Selisih {{ rp(form.counter_amount - form.amount) }} dicatat sebagai {{ form.counter_amount > form.amount ? 'laba' : 'rugi' }} selisih kurs.</p>
        <div style="display:flex;justify-content:flex-end;gap:8px"><button type="button" class="btns" @click="kind = null">Batal</button><button class="btnp" :disabled="form.processing || insufficient">Simpan</button></div>
    </form>
    <section class="card" style="padding:18px 20px;min-width:0"><h2 style="margin:0 0 10px;font-size:16px;font-weight:700">Mutasi {{ selected ? '· ' + accounts.find((a) => a.id === selected)?.name : 'semua rekening' }}</h2><div style="overflow-x:auto"><table class="tbl">
        <thead><tr><th class="th">Tanggal</th><th class="th">Jurnal</th><th class="th">Keterangan</th><th class="th">Sumber</th><th class="th">Rekening</th><th class="th num">Masuk</th><th class="th num">Keluar</th></tr></thead>
        <tbody><tr v-for="(m, i) in mutations" :key="i"><td class="td" style="white-space:nowrap">{{ date(m.date) }}</td><td class="td" style="white-space:nowrap">{{ m.number }}</td><td class="td">{{ m.description }}</td><td class="td">{{ Journal[m.source] || m.source }}</td><td class="td">{{ m.account }}</td>
            <td class="td num" style="color:var(--success)">{{ Number(m.debit) ? rp(m.debit) : '' }}</td><td class="td num" style="color:var(--danger)">{{ Number(m.credit) ? rp(m.credit) : '' }}</td></tr>
            <tr v-if="!mutations.length"><td class="td" colspan="7" style="color:var(--ink-muted)">Belum ada mutasi.</td></tr></tbody>
    </table></div></section>
</template>
