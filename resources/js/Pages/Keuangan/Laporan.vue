<script setup>
import { computed, ref } from 'vue';
import { router } from '@inertiajs/vue3';
import PageHeader from '../../Components/PageHeader.vue';
import Tabs from '../../Components/Tabs.vue';
import { rp, date } from '../../lib/format';

const props = defineProps({ tab: String, period: String, from: String, until: String, asOf: String, income: Object, balance: Object, cashflow: Object, company: Object });
const tab = ref(props.tab);
const tabs = [{ key: 'lr', label: 'Laba Rugi' }, { key: 'nr', label: 'Neraca' }, { key: 'ak', label: 'Arus Kas' }];
const reload = (p) => router.get('/keuangan/laporan', { tab: tab.value, period: props.period, as_of: props.asOf, ...p }, { preserveState: true, preserveScroll: true });
const GROUPS = { operasi: 'Arus kas operasional', titipan: 'Arus dana titipan', lain: 'Investasi & pendanaan' };
const groupSum = (g) => (props.cashflow.groups[g] || []).reduce((a, r) => a + r.amount, 0);
const byGroup = (rows) => Object.entries(rows.reduce((acc, r) => ((acc[r.category || 'Lainnya'] ||= []).push(r), acc), {}));
</script>

<template>
    <PageHeader title="Laporan Keuangan" :crumbs="['Beranda', 'Laporan']" subtitle="Disusun otomatis dari jurnal. Dana titipan siswa tampil sebagai kewajiban, bukan pendapatan.">
        <template #actions><button class="btns" onclick="window.print()">Cetak / PDF</button></template>
    </PageHeader>
    <Tabs v-model="tab" :tabs="tabs" />
    <div class="no-print" style="display:flex;flex-wrap:wrap;gap:10px;align-items:center">
        <template v-if="tab !== 'nr'">
            <div role="group" aria-label="Periode" style="display:inline-flex;gap:2px;padding:3px;background:var(--surface-200);border-radius:10px">
                <button v-for="p in [['month', 'Bulan ini'], ['q1', 'Q1'], ['q2', 'Q2'], ['q3', 'Q3'], ['q4', 'Q4'], ['ytd', 'Tahun berjalan']]" :key="p[0]" :aria-pressed="period === p[0]" @click="reload({ period: p[0] })"
                    :style="`min-height:36px;padding:0 14px;border:0;border-radius:8px;font:inherit;font-size:13px;font-weight:600;cursor:pointer;${period === p[0] ? 'background:var(--surface-100);color:var(--brand);box-shadow:0 1px 2px rgba(15,27,45,.12)' : 'background:transparent;color:var(--ink-muted)'}`">{{ p[1] }}</button>
            </div>
            <span style="font-size:13px;color:var(--ink-muted)">{{ date(from) }} – {{ date(until) }}</span>
        </template>
        <label v-else class="fl" style="flex-direction:row;align-items:center;gap:8px">Per tanggal <input type="date" class="in" style="width:170px" :value="asOf" @change="reload({ as_of: $event.target.value })"></label>
    </div>

    <section v-if="tab === 'lr'" class="card" style="padding:22px 26px;display:flex;flex-direction:column;gap:6px;max-width:900px">
        <h2 style="margin:0;font-size:17px;font-weight:800">{{ company.legal }} · Laporan Laba Rugi</h2>
        <p style="margin:0 0 8px;color:var(--ink-muted);font-size:13px">Periode {{ date(from) }} – {{ date(until) }}</p>
        <h3 style="margin:8px 0 0;font-size:14px">Pendapatan</h3>
        <div v-for="r in income.revenue" :key="r.code" style="display:flex;justify-content:space-between;padding:4px 0 4px 16px;font-size:14px"><span>{{ r.code }} {{ r.name }}</span><span class="num">{{ rp(r.amount) }}</span></div>
        <div style="display:flex;justify-content:space-between;padding:6px 0;border-top:1px solid var(--border);font-weight:700"><span>Total pendapatan</span><span class="num">{{ rp(income.total_revenue) }}</span></div>
        <h3 style="margin:12px 0 0;font-size:14px">Beban</h3>
        <template v-for="[g, rows] in byGroup(income.expense)" :key="g">
            <div style="padding:4px 0 0 16px;font-size:12.5px;color:var(--ink-muted);font-weight:700">{{ g }}</div>
            <div v-for="r in rows" :key="r.code" style="display:flex;justify-content:space-between;padding:4px 0 4px 28px;font-size:14px"><span>{{ r.code }} {{ r.name }}</span><span class="num">{{ rp(r.amount) }}</span></div>
        </template>
        <div style="display:flex;justify-content:space-between;padding:6px 0;border-top:1px solid var(--border);font-weight:700"><span>Total beban</span><span class="num">{{ rp(income.total_expense) }}</span></div>
        <div style="display:flex;justify-content:space-between;padding:10px 12px;margin-top:6px;border-radius:10px;font-weight:800;font-size:16px" :style="income.profit >= 0 ? 'background:var(--success-soft);color:var(--success)' : 'background:var(--danger-soft);color:var(--danger)'"><span>{{ income.profit >= 0 ? 'Laba' : 'Rugi' }} bersih (sebelum pajak penghasilan)</span><span class="num">{{ rp(income.profit) }}</span></div>
    </section>

    <section v-if="tab === 'nr'" class="card" style="padding:22px 26px;display:flex;flex-direction:column;gap:6px;max-width:900px">
        <h2 style="margin:0;font-size:17px;font-weight:800">{{ company.legal }} · Neraca</h2>
        <p style="margin:0 0 8px;color:var(--ink-muted);font-size:13px">Per {{ date(asOf) }} · <span :style="balance.balanced ? 'color:var(--success);font-weight:700' : 'color:var(--danger);font-weight:700'">{{ balance.balanced ? '✓ Neraca seimbang' : '✕ Neraca tidak seimbang' }}</span></p>
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(320px,1fr));gap:24px">
            <div><h3 style="margin:0 0 6px;font-size:14px">Aset</h3>
                <div v-for="r in balance.assets" :key="r.code" style="display:flex;justify-content:space-between;padding:4px 0;font-size:14px"><span>{{ r.name }}</span><span class="num">{{ rp(r.amount) }}</span></div>
                <div style="display:flex;justify-content:space-between;padding:6px 0;border-top:2px solid var(--ink);font-weight:800"><span>Total aset</span><span class="num">{{ rp(balance.total_assets) }}</span></div></div>
            <div><h3 style="margin:0 0 6px;font-size:14px">Liabilitas</h3>
                <div v-for="r in balance.liabilities" :key="r.code" style="display:flex;justify-content:space-between;padding:4px 0;font-size:14px"><span>{{ r.name }}</span><span class="num">{{ rp(r.amount) }}</span></div>
                <div style="display:flex;justify-content:space-between;padding:6px 0;border-top:1px solid var(--border);font-weight:700"><span>Total liabilitas</span><span class="num">{{ rp(balance.total_liabilities) }}</span></div>
                <h3 style="margin:12px 0 6px;font-size:14px">Ekuitas</h3>
                <div v-for="r in balance.equity" :key="r.name" style="display:flex;justify-content:space-between;padding:4px 0;font-size:14px"><span>{{ r.name }}</span><span class="num">{{ rp(r.amount) }}</span></div>
                <div style="display:flex;justify-content:space-between;padding:6px 0;border-top:1px solid var(--border);font-weight:700"><span>Total ekuitas</span><span class="num">{{ rp(balance.total_equity) }}</span></div>
                <div style="display:flex;justify-content:space-between;padding:6px 0;border-top:2px solid var(--ink);font-weight:800"><span>Total liabilitas & ekuitas</span><span class="num">{{ rp(balance.total_liabilities + balance.total_equity) }}</span></div></div>
        </div>
    </section>

    <section v-if="tab === 'ak'" class="card" style="padding:22px 26px;display:flex;flex-direction:column;gap:6px;max-width:900px">
        <h2 style="margin:0;font-size:17px;font-weight:800">{{ company.legal }} · Arus Kas (metode langsung)</h2>
        <p style="margin:0 0 8px;color:var(--ink-muted);font-size:13px">Periode {{ date(from) }} – {{ date(until) }}</p>
        <div style="display:flex;justify-content:space-between;padding:6px 0;font-weight:700"><span>Saldo kas & bank awal periode</span><span class="num">{{ rp(cashflow.opening) }}</span></div>
        <template v-for="(label, g) in GROUPS" :key="g">
            <template v-if="cashflow.groups[g]">
                <h3 style="margin:10px 0 0;font-size:14px">{{ label }}</h3>
                <div v-for="r in cashflow.groups[g]" :key="r.label" style="display:flex;justify-content:space-between;padding:4px 0 4px 16px;font-size:14px"><span>{{ r.label }}</span><span class="num">{{ rp(r.amount) }}</span></div>
                <div style="display:flex;justify-content:space-between;padding:4px 0;border-top:1px solid var(--border);font-weight:700;font-size:14px"><span>Bersih</span><span class="num">{{ rp(groupSum(g)) }}</span></div>
            </template>
        </template>
        <div style="display:flex;justify-content:space-between;padding:6px 0;border-top:1px solid var(--border);font-weight:700"><span>Kenaikan (penurunan) kas</span><span class="num">{{ rp(cashflow.net) }}</span></div>
        <div style="display:flex;justify-content:space-between;padding:6px 0;border-top:2px solid var(--ink);font-weight:800"><span>Saldo kas & bank akhir periode</span><span class="num">{{ rp(cashflow.closing) }}</span></div>
    </section>
</template>
