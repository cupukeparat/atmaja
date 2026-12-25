<script setup>
import { computed, ref } from 'vue';
import { router, useForm } from '@inertiajs/vue3';
import PageHeader from '../../Components/PageHeader.vue';
import Tabs from '../../Components/Tabs.vue';
import SearchBox from '../../Components/SearchBox.vue';
import Pagination from '../../Components/Pagination.vue';
import { rp, date, today } from '../../lib/format';

const props = defineProps({ journals: Object, accounts: Array, sources: Object, filters: Object });
const tab = ref('ju');
const tabs = [{ key: 'ju', label: 'Jurnal' }, { key: 'coa', label: 'Bagan akun' }];
const TYPES = { asset: 'Aset', liability: 'Liabilitas', equity: 'Ekuitas', revenue: 'Pendapatan', expense: 'Beban' };
const filter = (source) => router.get('/keuangan/jurnal', { source, q: props.filters.q || undefined }, { preserveState: true, preserveScroll: true });

const show = ref(false);
const line = () => ({ account_id: '', debit: 0, credit: 0, memo: '' });
const form = useForm({ date: today(), description: '', lines: [line(), line()] });
const td = computed(() => form.lines.reduce((a, l) => a + Number(l.debit || 0), 0));
const tc = computed(() => form.lines.reduce((a, l) => a + Number(l.credit || 0), 0));
const balanced = computed(() => td.value > 0 && Math.abs(td.value - tc.value) < 0.005);
const save = () => form.post('/keuangan/jurnal', { preserveScroll: true, onSuccess: () => { form.reset(); form.lines = [line(), line()]; show.value = false; } });
</script>

<template>
    <PageHeader title="Jurnal Umum" :crumbs="['Beranda', 'Keuangan']" subtitle="Semua transaksi tercatat berpasangan (debit = kredit). Jurnal otomatis dibuat dari tagihan, pembayaran, biaya, penerusan, komisi, pajak, dan kas.">
        <template #actions><button class="btnp" @click="show = !show">+ Jurnal manual</button></template>
    </PageHeader>
    <form v-if="show" class="card" aria-label="Jurnal manual" style="padding:18px 20px;display:flex;flex-direction:column;gap:14px;border-color:var(--border-strong)" @submit.prevent="save">
        <div class="grid-form"><label class="fl">Tanggal<input v-model="form.date" type="date" class="in"></label><label class="fl" style="grid-column:span 2">Keterangan *<input v-model="form.description" class="in" required></label></div>
        <div style="overflow-x:auto"><table class="tbl">
            <thead><tr><th class="th">Akun</th><th class="th">Memo</th><th class="th num">Debit</th><th class="th num">Kredit</th><th class="th" /></tr></thead>
            <tbody><tr v-for="(l, n) in form.lines" :key="n">
                <td class="td"><select v-model="l.account_id" class="in" required><option value="">—</option><option v-for="a in accounts" :key="a.id" :value="a.id">{{ a.code }} {{ a.name }}</option></select></td>
                <td class="td"><input v-model="l.memo" class="in"></td>
                <td class="td"><input v-model.number="l.debit" type="number" min="0" class="in" style="width:150px" @input="l.debit && (l.credit = 0)"></td>
                <td class="td"><input v-model.number="l.credit" type="number" min="0" class="in" style="width:150px" @input="l.credit && (l.debit = 0)"></td>
                <td class="td"><button v-if="form.lines.length > 2" type="button" class="btnx" @click="form.lines.splice(n, 1)" aria-label="Hapus baris">✕</button></td>
            </tr></tbody>
            <tfoot><tr><td class="td"><button type="button" class="btnx" @click="form.lines.push(line())">+ Baris</button></td><td class="td" style="text-align:right;font-weight:700">Total</td><td class="td num" style="font-weight:800">{{ rp(td) }}</td><td class="td num" style="font-weight:800">{{ rp(tc) }}</td><td class="td" /></tr></tfoot>
        </table></div>
        <div style="display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap">
            <span class="badge" :style="balanced ? 'background:var(--success-soft);color:var(--success)' : 'background:var(--danger-soft);color:var(--danger)'">{{ balanced ? '✓ Seimbang' : `Belum seimbang · selisih ${rp(td - tc)}` }}</span>
            <span v-if="form.errors.lines" class="err">{{ form.errors.lines }}</span>
            <div style="display:flex;gap:8px"><button type="button" class="btns" @click="show = false">Batal</button><button class="btnp" :disabled="form.processing || !balanced">Simpan jurnal</button></div>
        </div>
    </form>
    <Tabs v-model="tab" :tabs="tabs" />
    <section v-if="tab === 'ju'" class="card" style="padding:18px 20px;display:flex;flex-direction:column;gap:12px;min-width:0">
        <div style="display:flex;flex-wrap:wrap;justify-content:space-between;gap:10px">
            <div style="display:flex;flex-wrap:wrap;gap:6px"><button class="chip" :class="{ on: !filters.source }" @click="filter(undefined)">Semua</button><button v-for="(l, k) in sources" :key="k" class="chip" :class="{ on: filters.source === k }" @click="filter(k)">{{ l }}</button></div>
            <SearchBox :model-value="filters.q" placeholder="Cari nomor / keterangan…" :extra="{ source: filters.source }" />
        </div>
        <article v-for="j in journals.data" :key="j.id" style="border:1px solid var(--border);border-radius:12px;overflow:hidden">
            <div style="display:flex;flex-wrap:wrap;justify-content:space-between;gap:8px;padding:10px 14px;background:var(--surface-200)">
                <span><b>{{ j.number }}</b> · {{ date(j.date) }} · {{ j.description }}</span>
                <span style="font-size:12.5px;color:var(--ink-muted)"><span class="badge" style="background:var(--info-soft);color:var(--info)">{{ sources[j.source] }}</span> {{ j.creator?.name || 'Sistem' }}</span>
            </div>
            <table class="tbl"><tbody><tr v-for="l in j.lines" :key="l.id">
                <td class="td" :style="Number(l.credit) ? 'padding-left:36px' : ''">{{ l.account.code }} {{ l.account.name }}<span v-if="l.memo" style="color:var(--ink-muted)"> · {{ l.memo }}</span></td>
                <td class="td num" style="width:160px">{{ Number(l.debit) ? rp(l.debit) : '' }}</td><td class="td num" style="width:160px">{{ Number(l.credit) ? rp(l.credit) : '' }}</td>
            </tr></tbody></table>
        </article>
        <p v-if="!journals.data.length" style="margin:0;color:var(--ink-muted)">Belum ada jurnal.</p>
        <Pagination :meta="journals" />
    </section>
    <section v-if="tab === 'coa'" class="card" style="padding:18px 20px;min-width:0"><div style="overflow-x:auto"><table class="tbl">
        <thead><tr><th class="th">Kode</th><th class="th">Nama akun</th><th class="th">Jenis</th><th class="th">Kelompok</th><th class="th">Mata uang</th></tr></thead>
        <tbody><tr v-for="a in accounts" :key="a.id"><td class="td" style="font-weight:600">{{ a.code }}</td><td class="td">{{ a.name }}<span v-if="a.is_cash" class="badge" style="margin-left:6px;background:var(--success-soft);color:var(--success)">kas/bank</span></td><td class="td">{{ TYPES[a.type] }}</td><td class="td" style="color:var(--ink-muted)">{{ a.category }}</td><td class="td">{{ a.currency }}</td></tr></tbody>
    </table></div></section>
</template>
