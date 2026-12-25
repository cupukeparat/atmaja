<script setup>
import { Link, router } from '@inertiajs/vue3';
import PageHeader from '../../Components/PageHeader.vue';
import SearchBox from '../../Components/SearchBox.vue';
import Pagination from '../../Components/Pagination.vue';
import DirBadge from '../../Components/DirBadge.vue';
import { date } from '../../lib/format';

const props = defineProps({ students: Object, filters: Object, stages: Object, counts: Object });
const go = (patch) => router.get('/siswa', { ...props.filters, ...patch }, { preserveState: true, preserveScroll: true, replace: true });
const payStatus = (s) => {
    const billed = Number(s.billed || 0), paid = Number(s.paid_sum || 0);
    if (!billed) return ['Belum ditagih', 'var(--surface-200)', 'var(--ink-muted)'];
    if (paid >= billed) return ['Lunas', 'var(--success-soft)', 'var(--success)'];
    return paid > 0 ? ['Cicilan', 'var(--warning-soft)', 'var(--warning)'] : ['Menunggu', 'var(--danger-soft)', 'var(--danger)'];
};
</script>

<template>
    <PageHeader title="Daftar Siswa" :crumbs="['Beranda']" subtitle="Semua siswa outbound (ke luar negeri) dan inbound (ke Indonesia).">
        <template #actions><Link href="/siswa/baru" class="btnp">+ Pendaftaran baru</Link></template>
    </PageHeader>

    <section class="card" style="padding:18px 20px;display:flex;flex-direction:column;gap:14px;min-width:0">
        <div style="display:flex;flex-wrap:wrap;gap:10px;justify-content:space-between;align-items:center">
            <div role="group" aria-label="Arah" style="display:flex;gap:6px;flex-wrap:wrap">
                <button class="chip" :class="{ on: !filters.direction }" @click="go({ direction: undefined, page: undefined })">Semua ({{ counts.all }})</button>
                <button class="chip" :class="{ on: filters.direction === 'out' }" @click="go({ direction: 'out', page: undefined })">Outbound ({{ counts.out }})</button>
                <button class="chip" :class="{ on: filters.direction === 'in' }" @click="go({ direction: 'in', page: undefined })">Inbound ({{ counts.in }})</button>
                <button class="chip" :class="{ on: filters.pay === 'overdue' }" @click="go({ pay: filters.pay === 'overdue' ? undefined : 'overdue', page: undefined })">Lewat tempo</button>
            </div>
            <div style="display:flex;gap:8px;flex-wrap:wrap">
                <select class="in" style="width:180px;height:38px" :value="filters.stage || ''" @change="go({ stage: $event.target.value || undefined, page: undefined })" aria-label="Tahap">
                    <option value="">Semua tahap</option><option v-for="(l, k) in stages" :key="k" :value="k">{{ l }}</option>
                </select>
                <SearchBox :model-value="filters.q" placeholder="Cari nama / nomor / tujuan…" :extra="{ ...filters, q: undefined, page: undefined }" />
            </div>
        </div>
        <div style="overflow-x:auto"><table class="tbl">
            <thead><tr><th class="th">Siswa</th><th class="th">Arah</th><th class="th">Program · tujuan</th><th class="th">Intake</th><th class="th">Tahap</th><th class="th">Dokumen</th><th class="th">Pembayaran</th><th class="th">Konselor</th></tr></thead>
            <tbody>
                <tr v-for="s in students.data" :key="s.id">
                    <td class="td"><div style="display:flex;gap:10px;align-items:center">
                        <img v-if="s.photo_url" :src="s.photo_url" alt="" style="width:34px;height:34px;border-radius:17px;object-fit:cover">
                        <span v-else aria-hidden="true" style="width:34px;height:34px;border-radius:17px;background:var(--info-soft);color:var(--info);display:inline-flex;align-items:center;justify-content:center;font-weight:800;font-size:12px">{{ s.name.split(' ').slice(0, 2).map((w) => w[0]).join('') }}</span>
                        <div><Link :href="`/siswa/${s.id}`" style="font-weight:700;text-decoration:none">{{ s.name }}</Link><div style="font-size:12px;color:var(--ink-muted)">{{ s.code }} · {{ s.city }}</div></div></div></td>
                    <td class="td"><DirBadge :dir="s.direction" /></td>
                    <td class="td"><div>{{ s.program?.name || '—' }}</div><div style="font-size:12.5px;color:var(--ink-muted)">{{ s.destination }}</div></td>
                    <td class="td" style="white-space:nowrap">{{ s.intake || '—' }}</td>
                    <td class="td">{{ s.stage_label }}</td>
                    <td class="td" style="min-width:110px"><div style="font-size:12.5px;margin-bottom:4px">{{ s.docs_ok_count }}/{{ s.documents_count }}</div>
                        <div style="height:6px;border-radius:3px;background:var(--surface-200)"><div :style="`height:6px;border-radius:3px;background:${s.docs_ok_count === s.documents_count && s.documents_count ? 'var(--success)' : 'var(--chart-3)'};width:${s.documents_count ? (s.docs_ok_count / s.documents_count) * 100 : 0}%`" /></div></td>
                    <td class="td"><span class="badge" :style="`background:${payStatus(s)[1]};color:${payStatus(s)[2]}`">{{ payStatus(s)[0] }}</span></td>
                    <td class="td" style="white-space:nowrap">{{ s.counselor?.name || '—' }}</td>
                </tr>
                <tr v-if="!students.data.length"><td class="td" colspan="8" style="text-align:center;color:var(--ink-muted);padding:28px">Tidak ada siswa yang cocok dengan filter.</td></tr>
            </tbody>
        </table></div>
        <Pagination :meta="students" />
    </section>
</template>
