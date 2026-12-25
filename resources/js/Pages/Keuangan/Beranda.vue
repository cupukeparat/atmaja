<script setup>
import { computed } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import PageHeader from '../../Components/PageHeader.vue';
import Kpi from '../../Components/Kpi.vue';
import BarChart from '../../Components/BarChart.vue';
import { rp, short, fx, months } from '../../lib/format';

const props = defineProps({ kpi: Object, accounts: Array, months: Array, tasks: Array, year: Number });
const name = usePage().props.auth.name;
const hour = new Date().getHours();
const greet = hour < 11 ? 'Selamat pagi' : hour < 15 ? 'Selamat siang' : hour < 18 ? 'Selamat sore' : 'Selamat malam';
const total = computed(() => props.accounts.reduce((a, x) => a + x.balance, 0));
const series = computed(() => [
    { name: 'Pendapatan', color: '#2C6BB5', values: props.months.map((m) => m.revenue) },
    { name: 'Biaya', color: '#B23A6F', values: props.months.map((m) => m.expense) },
]);
</script>

<template>
    <PageHeader :title="`${greet}, ${name}`" :crumbs="['Beranda', 'Keuangan']" subtitle="Ringkasan keuangan hari ini: yang perlu ditindak, saldo rekening, dan kinerja tahun berjalan.">
        <template #actions><Link href="/keuangan/tagihan" class="btns">Buat tagihan</Link><Link href="/keuangan/biaya" class="btnp">+ Catat biaya</Link></template>
    </PageHeader>
    <section class="grid-kpi">
        <Kpi label="Piutang lewat tempo" :value="rp(kpi.overdue)" :sub="`${kpi.overdueCount} tagihan`" :color="kpi.overdue ? '#A3261B' : ''" href="/keuangan/tagihan?f=overdue" />
        <Kpi label="Menunggu persetujuan" :value="rp(kpi.approvals)" :sub="`${kpi.approvalCount} pengajuan`" href="/keuangan/persetujuan" />
        <Kpi label="Dana titipan siswa" :value="rp(kpi.trust)" sub="kewajiban, bukan pendapatan" href="/keuangan/titipan" />
        <Kpi dark :label="`Laba berjalan ${year}`" :value="short(kpi.profit)" :sub="`pendapatan ${short(kpi.revenue)}`" href="/keuangan/laporan" />
    </section>
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(380px,1fr));gap:16px">
        <section class="card" style="padding:18px 20px;display:flex;flex-direction:column;gap:10px">
            <h2 style="margin:0;font-size:16px;font-weight:700">Perlu ditindak</h2>
            <Link v-for="t in tasks" :key="t.label" :href="t.href" style="display:flex;justify-content:space-between;align-items:center;padding:10px 12px;border:1px solid #EEF1F5;border-radius:10px;text-decoration:none;color:#0F1B2D">
                <span>{{ t.label }}</span><span class="badge" :style="t.count ? 'background:#FDF0E1;color:#C2410C' : 'background:#E5F4EC;color:#17633D'">{{ t.count || '✓' }}</span>
            </Link>
        </section>
        <section class="card" style="padding:18px 20px;display:flex;flex-direction:column;gap:8px">
            <div style="display:flex;justify-content:space-between;align-items:baseline"><h2 style="margin:0;font-size:16px;font-weight:700">Saldo rekening</h2><span style="font-weight:800">{{ rp(total) }}</span></div>
            <Link v-for="a in accounts" :key="a.id" :href="`/keuangan/kas?account=${a.id}`" style="display:flex;justify-content:space-between;gap:10px;padding:8px 0;border-bottom:1px solid #EEF1F5;text-decoration:none;color:#0F1B2D;font-size:14px">
                <span>{{ a.name }}<span v-if="a.fx !== null" style="color:#5B6678"> · {{ fx(a.fx, a.currency) }}</span></span><span class="num" style="font-weight:700">{{ rp(a.balance) }}</span>
            </Link>
        </section>
    </div>
    <section class="card" style="padding:18px 20px;display:flex;flex-direction:column;gap:10px">
        <h2 style="margin:0;font-size:16px;font-weight:700">Pendapatan vs biaya {{ year }}</h2>
        <BarChart :labels="months" :series="series" title="Pendapatan vs biaya per bulan" />
    </section>
</template>
