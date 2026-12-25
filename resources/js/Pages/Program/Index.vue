<script setup>
import { computed, ref } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import PageHeader from '../../Components/PageHeader.vue';
import Tabs from '../../Components/Tabs.vue';
import Badge from '../../Components/Badge.vue';
import DirBadge from '../../Components/DirBadge.vue';
import { rp, date } from '../../lib/format';

const props = defineProps({ tab: String, programs: Array, partners: Array, leads: Array, leadStatuses: Object, partnerTypes: Object });
const tab = ref(props.tab);
const canEdit = computed(() => ['direktur', 'admin'].includes(usePage().props.auth.role));
const tabs = computed(() => [
    { key: 'program', label: 'Program', count: props.programs.length },
    { key: 'mitra', label: 'Mitra', count: props.partners.length },
    { key: 'leads', label: 'Leads', count: props.leads.filter((l) => !['converted', 'lost'].includes(l.status)).length },
]);
const leadFilter = ref('open');
const leads = computed(() => props.leads.filter((l) => leadFilter.value === 'all' || (leadFilter.value === 'open' ? !['converted', 'lost'].includes(l.status) : l.status === leadFilter.value)));
const setStatus = (l, status) => router.put(`/leads/${l.id}`, { status }, { preserveScroll: true });
const convert = (l) => router.post(`/leads/${l.id}/konversi`);
</script>

<template>
    <PageHeader title="Program & Mitra" :crumbs="['Beranda']" subtitle="Program outbound & inbound, kampus mitra, agen perujuk, dan leads.">
        <template #actions>
            <Link v-if="canEdit" href="/mitra/baru" class="btns">+ Mitra</Link>
            <Link v-if="canEdit" href="/program/baru" class="btnp">+ Program</Link>
        </template>
    </PageHeader>
    <Tabs v-model="tab" :tabs="tabs" />

    <section v-if="tab === 'program'" class="card" style="padding:18px 20px;min-width:0"><div style="overflow-x:auto"><table class="tbl">
        <thead><tr><th class="th">Program</th><th class="th">Arah</th><th class="th">Negara</th><th class="th">Mitra</th><th class="th num">Harga</th><th class="th">Intake</th><th class="th num">Siswa</th><th class="th">Status</th></tr></thead>
        <tbody><tr v-for="p in programs" :key="p.id">
            <td class="td"><Link :href="`/program/${p.id}`" style="font-weight:700;text-decoration:none">{{ p.name }}</Link><div style="font-size:12px;color:var(--ink-muted)">{{ p.code }}</div></td>
            <td class="td"><DirBadge :dir="p.direction" /></td><td class="td">{{ p.country || '—' }}</td><td class="td">{{ p.partner?.name || '—' }}</td>
            <td class="td num">{{ rp(p.price) }}</td><td class="td">{{ p.intake || '—' }}</td><td class="td num">{{ p.students_count }}</td><td class="td"><Badge :status="p.status" /></td>
        </tr></tbody></table></div></section>

    <section v-if="tab === 'mitra'" class="card" style="padding:18px 20px;min-width:0"><div style="overflow-x:auto"><table class="tbl">
        <thead><tr><th class="th">Mitra</th><th class="th">Jenis</th><th class="th">Lokasi</th><th class="th">Komisi</th><th class="th num">Siswa</th><th class="th num">Leads</th><th class="th">Status</th></tr></thead>
        <tbody><tr v-for="m in partners" :key="m.id">
            <td class="td"><Link :href="`/mitra/${m.id}`" style="font-weight:700;text-decoration:none">{{ m.name }}</Link></td>
            <td class="td">{{ partnerTypes[m.type] }}</td><td class="td">{{ [m.city, m.country].filter(Boolean).join(', ') }}</td>
            <td class="td">{{ m.commission_type === 'percent' ? `${Number(m.commission_value)}%` : rp(m.commission_value) }}</td>
            <td class="td num">{{ m.type === 'kampus' ? m.students_count : m.referred_students_count }}</td><td class="td num">{{ m.leads_count }}</td><td class="td"><Badge :status="m.status" /></td>
        </tr></tbody></table></div></section>

    <section v-if="tab === 'leads'" class="card" style="padding:18px 20px;display:flex;flex-direction:column;gap:12px;min-width:0">
        <div role="group" aria-label="Saring" style="display:flex;flex-wrap:wrap;gap:6px">
            <button v-for="c in [['open', 'Berjalan'], ...Object.entries(leadStatuses), ['all', 'Semua']]" :key="c[0]" class="chip" :class="{ on: leadFilter === c[0] }" @click="leadFilter = c[0]">{{ c[1] }}</button>
        </div>
        <div style="overflow-x:auto"><table class="tbl">
            <thead><tr><th class="th">Nama</th><th class="th">Kontak</th><th class="th">Minat</th><th class="th">Mitra / sumber</th><th class="th">Masuk</th><th class="th">Status</th><th class="th"><span class="sr">Aksi</span></th></tr></thead>
            <tbody><tr v-for="l in leads" :key="l.id">
                <td class="td" style="font-weight:700">{{ l.name }}<div style="font-size:12px;color:var(--ink-muted);font-weight:400">{{ l.city }}</div></td>
                <td class="td"><a :href="`https://wa.me/${l.phone.replace(/\D/g, '').replace(/^0/, '62')}`" target="_blank" rel="noopener">{{ l.phone }}</a></td>
                <td class="td">{{ l.program?.name || l.interest || '—' }}</td><td class="td">{{ l.partner?.name || l.source }}</td><td class="td" style="white-space:nowrap">{{ date(l.created_at) }}</td>
                <td class="td"><select v-if="!['converted'].includes(l.status)" :value="l.status" class="in" style="height:34px;width:140px" @change="setStatus(l, $event.target.value)" aria-label="Status lead">
                    <option v-for="(lab, k) in leadStatuses" :key="k" :value="k" :disabled="k === 'converted'">{{ lab }}</option></select><Badge v-else status="converted" /></td>
                <td class="td" style="text-align:right"><Link v-if="l.student" :href="`/siswa/${l.student.id}`" class="btnx">Lihat siswa</Link><button v-else-if="l.status !== 'lost'" class="btnx" @click="convert(l)">Jadikan siswa</button></td>
            </tr><tr v-if="!leads.length"><td class="td" colspan="7" style="color:var(--ink-muted)">Tidak ada lead.</td></tr></tbody></table></div>
    </section>
</template>
