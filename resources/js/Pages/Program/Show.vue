<script setup>
import { Link, usePage } from '@inertiajs/vue3';
import PageHeader from '../../Components/PageHeader.vue';
import Kpi from '../../Components/Kpi.vue';
import Badge from '../../Components/Badge.vue';
import DirBadge from '../../Components/DirBadge.vue';
import { rp } from '../../lib/format';

const props = defineProps({ program: Object, stages: Object });
const canEdit = ['direktur', 'admin'].includes(usePage().props.auth.role);
const p = props.program;
const active = p.students.filter((s) => !['lead'].includes(s.stage)).length;
</script>

<template>
    <PageHeader :title="p.name" :crumbs="['Beranda', 'Program & Mitra']" :subtitle="p.description || ''">
        <template #actions><Link v-if="canEdit" :href="`/program/${p.id}/edit`" class="btnp">Ubah program</Link></template>
    </PageHeader>
    <section class="grid-kpi">
        <Kpi label="Kode · arah" :value="p.code" :sub="p.direction === 'in' ? 'Inbound ke Indonesia' : 'Outbound ke luar negeri'" />
        <Kpi label="Harga" :value="rp(p.price)" :sub="p.duration || ''" />
        <Kpi label="Siswa aktif" :value="active" :sub="p.quota ? `kuota ${p.quota}` : 'tanpa kuota'" />
        <Kpi label="Intake" :value="p.intake || '—'" :sub="p.partner ? `Mitra: ${p.partner.name}` : (p.country || '')" />
    </section>
    <section class="card" style="padding:18px 20px;display:flex;flex-direction:column;gap:10px">
        <div style="display:flex;gap:8px;align-items:center"><h2 style="margin:0;font-size:16px;font-weight:700">Siswa di program ini</h2><DirBadge :dir="p.direction" /><Badge :status="p.status" /></div>
        <div style="overflow-x:auto"><table class="tbl"><thead><tr><th class="th">Siswa</th><th class="th">Tujuan</th><th class="th">Intake</th><th class="th">Tahap</th></tr></thead>
            <tbody><tr v-for="s in p.students" :key="s.id"><td class="td"><Link :href="`/siswa/${s.id}`" style="font-weight:700;text-decoration:none">{{ s.name }}</Link><div style="font-size:12px;color:var(--ink-muted)">{{ s.code }}</div></td>
                <td class="td">{{ s.destination }}</td><td class="td">{{ s.intake }}</td><td class="td">{{ stages[s.stage] }}</td></tr>
                <tr v-if="!p.students.length"><td class="td" colspan="4" style="color:var(--ink-muted)">Belum ada siswa.</td></tr></tbody></table></div>
    </section>
</template>
