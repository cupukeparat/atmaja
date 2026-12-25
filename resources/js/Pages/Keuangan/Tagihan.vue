<script setup>
import { computed, ref, watch } from 'vue';
import { Link, router, useForm } from '@inertiajs/vue3';
import PageHeader from '../../Components/PageHeader.vue';
import Kpi from '../../Components/Kpi.vue';
import Tabs from '../../Components/Tabs.vue';
import Badge from '../../Components/Badge.vue';
import SearchBox from '../../Components/SearchBox.vue';
import Pagination from '../../Components/Pagination.vue';
import { rp, date, today } from '../../lib/format';

const props = defineProps({ invoices: Object, filters: Object, aging: Object, kpi: Object, payments: Array, students: Array, revenueAccounts: Array, trustAccount: Object, cashAccounts: Array, penampungId: Number, opsId: Number });
const tab = ref('bills');
const tabs = computed(() => [{ key: 'bills', label: 'Tagihan' }, { key: 'paid', label: 'Pembayaran diterima', count: props.payments.length }]);
const go = (f) => router.get('/keuangan/tagihan', { f, q: props.filters.q || undefined }, { preserveState: true, preserveScroll: true });
const agingTotal = computed(() => Object.values(props.aging).reduce((a, b) => a + b, 0) || 1);

// buat tagihan
const showNew = ref(false);
const blank = () => ({ description: '', account_id: '', currency: 'IDR', fx_amount: null, fx_rate: null, amount: 0 });
const nf = useForm({ student_id: '', date: today(), due_date: today(), kind: 'layanan', description: '', items: [blank()] });
watch(() => nf.kind, (k) => nf.items.forEach((i) => (i.account_id = k === 'titipan' ? props.trustAccount.id : '')));
const calc = (it) => { if (it.currency !== 'IDR' && it.fx_amount && it.fx_rate) it.amount = Math.round(it.fx_amount * it.fx_rate); };
const nfTotal = computed(() => nf.items.reduce((a, i) => a + Number(i.amount || 0), 0));
const saveNew = () => nf.post('/keuangan/tagihan', { preserveScroll: true, onSuccess: () => { nf.reset(); nf.items = [blank()]; showNew.value = false; } });

// terima bayar
const payFor = ref(null);
const pf = useForm({ date: today(), amount: 0, method: 'transfer', cash_account_id: '', reference: '', notes: '' });
const openPay = (i) => { payFor.value = i; pf.clearErrors(); pf.amount = i.balance; pf.cash_account_id = i.kind === 'titipan' ? props.penampungId : props.opsId; };
const over = computed(() => payFor.value && Number(pf.amount) > payFor.value.balance);
const savePay = () => pf.post(`/keuangan/tagihan/${payFor.value.id}/bayar`, { preserveScroll: true, onSuccess: () => (payFor.value = null) });
const voidInv = (i) => { if (confirm(`Batalkan tagihan ${i.number}? Jurnalnya akan dibalik.`)) router.post(`/keuangan/tagihan/${i.id}/batal`, {}, { preserveScroll: true }); };
</script>

<template>
    <PageHeader title="Tagihan & Pembayaran" :crumbs="['Beranda', 'Penagihan']" subtitle="Tagihan layanan (pendapatan Atmaja) dan tagihan titipan (dana kampus, masuk rekening penampung).">
        <template #actions><Link href="/keuangan/pembayaran-online" class="btns">Link bayar Xendit</Link><button class="btnp" @click="showNew = !showNew">+ Buat tagihan</button></template>
    </PageHeader>

    <section class="grid-kpi">
        <Kpi dark label="Piutang terbuka" :value="rp(kpi.open)" :sub="`${kpi.count} tagihan`" />
        <Kpi label="Lewat tempo" :value="rp(aging.d30 + aging.d60 + aging.d90)" color="var(--danger)" @click="go('overdue')" />
        <Kpi label="Diterima bulan ini" :value="rp(kpi.paidMonth)" />
        <div class="kpi"><span class="kl">Umur piutang</span>
            <div style="display:flex;height:12px;border-radius:6px;overflow:hidden;background:var(--surface-200)">
                <div v-for="(c, k) in { current: 'var(--chart-3)', d30: 'var(--warning)', d60: 'var(--accent)', d90: 'var(--danger)' }" :key="k" :style="`width:${(aging[k] / agingTotal) * 100}%;background:${c}`" :title="k" />
            </div>
            <span class="ks">Belum jatuh tempo {{ rp(aging.current) }} · 1–30 hr {{ rp(aging.d30) }} · 31–60 hr {{ rp(aging.d60) }} · &gt;60 hr {{ rp(aging.d90) }}</span>
        </div>
    </section>

    <form v-if="showNew" class="card" aria-label="Buat tagihan" style="padding:18px 20px;display:flex;flex-direction:column;gap:14px;border-color:var(--border-strong)" @submit.prevent="saveNew">
        <h2 style="margin:0;font-size:16px;font-weight:700">Tagihan baru</h2>
        <div class="grid-form">
            <label class="fl">Siswa *<select v-model="nf.student_id" class="in" required><option value="">— pilih —</option><option v-for="s in students" :key="s.id" :value="s.id">{{ s.name }} · {{ s.code }}</option></select></label>
            <label class="fl">Jenis *<select v-model="nf.kind" class="in"><option value="layanan">Layanan Atmaja (pendapatan)</option><option value="titipan">Titipan untuk kampus/lembaga</option></select></label>
            <label class="fl">Tanggal *<input v-model="nf.date" type="date" class="in"></label>
            <label class="fl">Jatuh tempo *<input v-model="nf.due_date" type="date" class="in"><span v-if="nf.errors.due_date" class="err">{{ nf.errors.due_date }}</span></label>
        </div>
        <label class="fl">Keterangan *<input v-model="nf.description" class="in" required placeholder="Mis. Biaya layanan Global Edu Malaysia"></label>
        <p v-if="nf.kind === 'titipan'" style="margin:0;font-size:13px;color:var(--warning);background:var(--warning-soft);padding:8px 10px;border-radius:8px">Tagihan titipan dicatat sebagai <b>utang dana titipan</b>, bukan pendapatan. Pembayarannya wajib masuk rekening penampung.</p>
        <div style="overflow-x:auto"><table class="tbl">
            <thead><tr><th class="th">Rincian</th><th class="th">Akun</th><th class="th">Mata uang</th><th class="th num">Valas</th><th class="th num">Kurs</th><th class="th num">Rupiah</th><th class="th" /></tr></thead>
            <tbody><tr v-for="(it, n) in nf.items" :key="n">
                <td class="td"><input v-model="it.description" class="in" required></td>
                <td class="td"><select v-model="it.account_id" class="in" required :disabled="nf.kind === 'titipan'">
                    <option v-if="nf.kind === 'titipan'" :value="trustAccount.id">{{ trustAccount.code }} {{ trustAccount.name }}</option>
                    <template v-else><option value="">—</option><option v-for="a in revenueAccounts" :key="a.id" :value="a.id">{{ a.code }} {{ a.name }}</option></template></select>
                    <span v-if="nf.errors[`items.${n}.account_id`]" class="err">{{ nf.errors[`items.${n}.account_id`] }}</span></td>
                <td class="td"><select v-model="it.currency" class="in" style="width:90px"><option>IDR</option><option>MYR</option><option>CNY</option><option>USD</option></select></td>
                <td class="td"><input v-model.number="it.fx_amount" type="number" min="0" step="0.01" class="in" style="width:110px" :disabled="it.currency === 'IDR'" @input="calc(it)"></td>
                <td class="td"><input v-model.number="it.fx_rate" type="number" min="0" step="0.01" class="in" style="width:100px" :disabled="it.currency === 'IDR'" @input="calc(it)"></td>
                <td class="td"><input v-model.number="it.amount" type="number" min="1" class="in" style="width:140px" required></td>
                <td class="td"><button v-if="nf.items.length > 1" type="button" class="btnx" @click="nf.items.splice(n, 1)" aria-label="Hapus baris">✕</button></td>
            </tr></tbody>
            <tfoot><tr><td class="td" colspan="5"><button type="button" class="btnx" @click="nf.items.push({ ...blank(), account_id: nf.kind === 'titipan' ? trustAccount.id : '' })">+ Baris</button></td><td class="td num" style="font-weight:800">{{ rp(nfTotal) }}</td><td class="td" /></tr></tfoot>
        </table></div>
        <span v-if="nf.errors.items" class="err">{{ nf.errors.items }}</span>
        <div style="display:flex;justify-content:flex-end;gap:8px"><button type="button" class="btns" @click="showNew = false">Batal</button><button class="btnp" :disabled="nf.processing">Buat tagihan</button></div>
    </form>

    <form v-if="payFor" class="card" aria-label="Terima pembayaran" style="padding:18px 20px;display:flex;flex-direction:column;gap:14px;border-color:var(--border-strong)" @submit.prevent="savePay">
        <h2 style="margin:0;font-size:16px;font-weight:700">Terima pembayaran · {{ payFor.number }} · {{ payFor.student.name }}</h2>
        <p style="margin:0;font-size:13.5px;color:var(--ink-muted)">Sisa tagihan <b>{{ rp(payFor.balance) }}</b>{{ payFor.kind === 'titipan' ? ' · dana titipan → rekening penampung' : '' }}</p>
        <div class="grid-form">
            <label class="fl">Tanggal<input v-model="pf.date" type="date" class="in"></label>
            <label class="fl">Nominal<input v-model.number="pf.amount" type="number" min="1" class="in"><span v-if="over" role="alert" class="err">Nominal melebihi sisa tagihan.</span><span v-else-if="pf.errors.amount" class="err">{{ pf.errors.amount }}</span></label>
            <label class="fl">Metode<select v-model="pf.method" class="in"><option value="transfer">Transfer bank</option><option value="tunai">Tunai</option></select></label>
            <label class="fl">Masuk ke rekening<select v-model="pf.cash_account_id" class="in"><option v-for="a in cashAccounts" :key="a.id" :value="a.id">{{ a.name }}</option></select><span v-if="pf.errors.cash_account_id" class="err">{{ pf.errors.cash_account_id }}</span></label>
            <label class="fl">No. referensi / bukti<input v-model="pf.reference" class="in"></label>
        </div>
        <div style="display:flex;justify-content:flex-end;gap:8px"><button type="button" class="btns" @click="payFor = null">Batal</button><button class="btnp" :disabled="pf.processing || over">Simpan & buat kwitansi</button></div>
    </form>

    <Tabs v-model="tab" :tabs="tabs" />

    <section v-if="tab === 'bills'" class="card" style="padding:18px 20px;display:flex;flex-direction:column;gap:12px;min-width:0">
        <div style="display:flex;flex-wrap:wrap;justify-content:space-between;gap:10px;align-items:center">
            <div role="group" aria-label="Saring" style="display:flex;flex-wrap:wrap;gap:6px">
                <button v-for="c in [['open', 'Terbuka'], ['overdue', 'Lewat tempo'], ['layanan', 'Layanan'], ['titipan', 'Titipan'], ['paid', 'Lunas'], ['all', 'Semua']]" :key="c[0]" class="chip" :class="{ on: filters.f === c[0] }" @click="go(c[0])">{{ c[1] }}</button>
            </div>
            <SearchBox :model-value="filters.q" placeholder="Cari nomor / siswa…" :extra="{ f: filters.f }" />
        </div>
        <div style="overflow-x:auto"><table class="tbl">
            <thead><tr><th class="th">Nomor</th><th class="th">Siswa</th><th class="th">Keterangan</th><th class="th">Jenis</th><th class="th">Jatuh tempo</th><th class="th num">Total</th><th class="th num">Sisa</th><th class="th">Status</th><th class="th"><span class="sr">Aksi</span></th></tr></thead>
            <tbody><tr v-for="i in invoices.data" :key="i.id">
                <td class="td" style="font-weight:600;white-space:nowrap">{{ i.number }}</td><td class="td"><Link :href="`/siswa/${i.student.id}`" style="text-decoration:none;font-weight:600">{{ i.student.name }}</Link></td>
                <td class="td">{{ i.description }}</td><td class="td"><span class="badge" :style="i.kind === 'titipan' ? 'background:var(--warning-soft);color:var(--warning)' : 'background:var(--info-soft);color:var(--info)'">{{ i.kind === 'titipan' ? 'Titipan' : 'Layanan' }}</span></td>
                <td class="td" style="white-space:nowrap" :style="['unpaid', 'partial'].includes(i.status) && new Date(i.due_date) < new Date(today()) ? 'color:var(--danger);font-weight:700' : ''">{{ date(i.due_date) }}</td>
                <td class="td num">{{ rp(i.total) }}</td><td class="td num" style="font-weight:700">{{ rp(i.balance) }}</td><td class="td"><Badge :status="i.status" /></td>
                <td class="td" style="white-space:nowrap;text-align:right">
                    <button v-if="['unpaid', 'partial'].includes(i.status)" class="btnx" @click="openPay(i)">Terima</button>
                    <button v-if="i.status === 'unpaid'" class="btnx" style="margin-left:6px" @click="voidInv(i)">Batalkan</button>
                </td>
            </tr><tr v-if="!invoices.data.length"><td class="td" colspan="9" style="text-align:center;color:var(--ink-muted);padding:24px">Tidak ada tagihan.</td></tr></tbody>
        </table></div>
        <Pagination :meta="invoices" />
    </section>

    <section v-if="tab === 'paid'" class="card" style="padding:18px 20px;min-width:0"><div style="overflow-x:auto"><table class="tbl">
        <thead><tr><th class="th">Kwitansi</th><th class="th">Tanggal</th><th class="th">Siswa</th><th class="th">Tagihan</th><th class="th">Metode</th><th class="th">Rekening</th><th class="th num">Nominal</th><th class="th" /></tr></thead>
        <tbody><tr v-for="p in payments" :key="p.id"><td class="td" style="font-weight:600">{{ p.number }}</td><td class="td">{{ date(p.date) }}</td><td class="td">{{ p.invoice.student.name }}</td><td class="td">{{ p.invoice.number }}</td>
            <td class="td">{{ p.method }}</td><td class="td">{{ p.cash_account.name }}</td><td class="td num" style="font-weight:700">{{ rp(p.amount) }}</td><td class="td"><Link :href="`/keuangan/kwitansi/${p.id}`" class="btnx">Kwitansi</Link></td></tr></tbody>
    </table></div></section>
</template>
