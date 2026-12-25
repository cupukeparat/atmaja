<script setup>
import { Link } from '@inertiajs/vue3';
import PageHeader from '../Components/PageHeader.vue';
import Kpi from '../Components/Kpi.vue';
import DirBadge from '../Components/DirBadge.vue';
import { rp, short, date, datetime } from '../lib/format';

const props = defineProps({ kpi: Object, stages: Array, recent: Array, dueSoon: Array });
const maxStage = Math.max(1, ...props.stages.map((s) => s.out + s.in));
</script>

<template>
    <PageHeader title="Dashboard" subtitle="Ringkasan siswa outbound & inbound, dokumen, visa, dan piutang.">
        <template #actions><Link href="/siswa/baru" class="btnp">+ Pendaftaran baru</Link></template>
    </PageHeader>

    <section class="grid-kpi" aria-label="Ringkasan">
        <Kpi dark label="Siswa aktif" :value="kpi.students" :sub="`${kpi.outbound} outbound · ${kpi.inbound} inbound`" href="/siswa" />
        <Kpi label="Leads berjalan" :value="kpi.leads" sub="dari mitra & form rujukan" href="/program?tab=leads" />
        <Kpi label="Dokumen menunggu review" :value="kpi.docsReview" :sub="`${kpi.visa} siswa sedang proses visa`" href="/dokumen" />
        <Kpi label="Piutang terbuka" :value="short(kpi.receivable)" :sub="`lewat tempo ${short(kpi.overdue)}`" :color="kpi.overdue > 0 ? 'var(--danger)' : ''" />
    </section>

    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(420px,1fr));gap:16px">
        <section class="card" style="padding:18px 20px;display:flex;flex-direction:column;gap:12px">
            <h2 style="margin:0;font-size:16px;font-weight:700">Siswa per tahap</h2>
            <div v-for="s in stages" :key="s.key" style="display:grid;grid-template-columns:130px 1fr 60px;gap:10px;align-items:center;font-size:13.5px">
                <Link :href="`/siswa?stage=${s.key}`" style="text-decoration:none;color:var(--ink)">{{ s.label }}</Link>
                <div style="display:flex;height:12px;border-radius:6px;background:var(--surface-200);overflow:hidden">
                    <div :style="`width:${(s.out / maxStage) * 100}%;background:#2C6BB5`" :title="`Outbound ${s.out}`" />
                    <div :style="`width:${(s.in / maxStage) * 100}%;background:var(--accent);margin-left:${s.out && s.in ? 2 : 0}px`" :title="`Inbound ${s.in}`" />
                </div>
                <span class="num" style="font-weight:700">{{ s.out + s.in }}</span>
            </div>
            <div style="display:flex;gap:14px;font-size:12.5px;color:var(--ink-muted)"><span><span style="display:inline-block;width:10px;height:10px;border-radius:3px;background:#2C6BB5" /> Outbound</span><span><span style="display:inline-block;width:10px;height:10px;border-radius:3px;background:var(--accent)" /> Inbound</span></div>
        </section>

        <section class="card" style="padding:18px 20px;display:flex;flex-direction:column;gap:10px">
            <div style="display:flex;justify-content:space-between;align-items:center"><h2 style="margin:0;font-size:16px;font-weight:700">Tagihan terdekat</h2><Link href="/keuangan/tagihan" style="font-size:13px">Semua tagihan</Link></div>
            <table class="tbl"><thead><tr><th class="th">Siswa</th><th class="th">Jatuh tempo</th><th class="th num">Sisa</th></tr></thead>
                <tbody><tr v-for="i in dueSoon" :key="i.id"><td class="td"><div style="font-weight:600">{{ i.student?.name }}</div><div style="font-size:12px;color:var(--ink-muted)">{{ i.number }} · {{ i.description }}</div></td>
                    <td class="td" :style="new Date(i.due_date) < new Date() ? 'color:var(--danger);font-weight:700' : ''">{{ date(i.due_date) }}</td><td class="td num" style="font-weight:700">{{ rp(i.total - i.paid) }}</td></tr>
                    <tr v-if="!dueSoon.length"><td class="td" colspan="3" style="color:var(--ink-muted)">Tidak ada tagihan terbuka.</td></tr></tbody></table>
        </section>
    </div>

    <section class="card" style="padding:18px 20px;display:flex;flex-direction:column;gap:10px">
        <h2 style="margin:0;font-size:16px;font-weight:700">Siswa terakhir diperbarui</h2>
        <div style="overflow-x:auto"><table class="tbl"><thead><tr><th class="th">Siswa</th><th class="th">Arah</th><th class="th">Program</th><th class="th">Tujuan</th><th class="th">Tahap</th><th class="th">Diperbarui</th></tr></thead>
            <tbody><tr v-for="s in recent" :key="s.id"><td class="td"><Link :href="`/siswa/${s.id}`" style="font-weight:700;text-decoration:none">{{ s.name }}</Link><div style="font-size:12px;color:var(--ink-muted)">{{ s.code }}</div></td>
                <td class="td"><DirBadge :dir="s.direction" /></td><td class="td">{{ s.program?.name }}</td><td class="td" style="color:var(--ink-muted)">{{ s.destination }}</td><td class="td">{{ s.stage_label }}</td><td class="td" style="white-space:nowrap">{{ datetime(s.updated_at) }}</td></tr></tbody></table></div>
    </section>
</template>
