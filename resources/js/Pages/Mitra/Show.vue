<script setup>
import { ref } from 'vue';
import { Link, router, useForm, usePage } from '@inertiajs/vue3';
import PageHeader from '../../Components/PageHeader.vue';
import Kpi from '../../Components/Kpi.vue';
import Badge from '../../Components/Badge.vue';
import { rp, date } from '../../lib/format';

const props = defineProps({ partner: Object, referralUrl: String, programs: Array, leadStatuses: Object, types: Object, stages: Object });
const m = props.partner;
const canEdit = ['direktur', 'admin'].includes(usePage().props.auth.role);
const show = ref(false);
const form = useForm({ partner_id: m.id, name: '', phone: '', email: '', city: '', program_id: '', interest: '', notes: '' });
const save = () => form.post('/leads', { preserveScroll: true, onSuccess: () => { form.reset('name', 'phone', 'email', 'city', 'program_id', 'interest', 'notes'); show.value = false; } });
const copied = ref(false);
const copy = async () => { await navigator.clipboard.writeText(props.referralUrl); copied.value = true; setTimeout(() => (copied.value = false), 2000); };
const students = m.type === 'kampus' ? m.students : m.referred_students;
</script>

<template>
    <PageHeader :title="m.name" :crumbs="['Beranda', 'Program & Mitra']" :subtitle="`${types[m.type]} · ${[m.city, m.country].filter(Boolean).join(', ')}`">
        <template #actions>
            <Link v-if="canEdit" :href="`/mitra/${m.id}/edit`" class="btns">Ubah mitra</Link>
            <button class="btnp" @click="show = !show">+ Input lead</button>
        </template>
    </PageHeader>
    <section class="grid-kpi">
        <Kpi label="Komisi" :value="m.commission_type === 'percent' ? `${Number(m.commission_value)}%` : rp(m.commission_value)" :sub="m.tax_type === 'none' ? 'tanpa potongan pajak' : `dipotong ${m.tax_type.toUpperCase()}`" />
        <Kpi :label="m.type === 'kampus' ? 'Siswa ke kampus ini' : 'Siswa dirujuk'" :value="students.length" />
        <Kpi label="Leads" :value="m.leads.length" :sub="`${m.leads.filter((l) => l.status === 'converted').length} jadi siswa`" />
        <Kpi label="Kontak" :value="m.contact_name || '—'" :sub="[m.contact_phone, m.email].filter(Boolean).join(' · ')" />
    </section>

    <section v-if="referralUrl" class="card" style="padding:16px 20px;display:flex;flex-wrap:wrap;gap:10px;align-items:center;justify-content:space-between">
        <div><div class="kl">Link form rujukan (bagikan ke mitra)</div><code style="font-size:13.5px">{{ referralUrl }}</code></div>
        <div style="display:flex;gap:8px"><button class="btns" @click="copy">{{ copied ? 'Tersalin ✓' : 'Salin link' }}</button><a :href="referralUrl" target="_blank" class="btns">Buka</a></div>
    </section>

    <form v-if="show" class="panel" @submit.prevent="save">
        <h2 style="margin:0;font-size:16px;font-weight:700">Lead baru dari {{ m.name }}</h2>
        <div class="grid-form">
            <label class="fl">Nama *<input v-model="form.name" class="in" required></label>
            <label class="fl">No. WhatsApp *<input v-model="form.phone" class="in" required><span v-if="form.errors.phone" class="err">{{ form.errors.phone }}</span></label>
            <label class="fl">Email<input v-model="form.email" type="email" class="in"></label>
            <label class="fl">Kota<input v-model="form.city" class="in"></label>
            <label class="fl">Program diminati<select v-model="form.program_id" class="in"><option value="">—</option><option v-for="p in programs" :key="p.id" :value="p.id">{{ p.name }}</option></select></label>
            <label class="fl">Minat lain<input v-model="form.interest" class="in"></label>
        </div>
        <label class="fl">Catatan<textarea v-model="form.notes" rows="2" class="in" /></label>
        <div style="display:flex;justify-content:flex-end;gap:8px"><button type="button" class="btns" @click="show = false">Batal</button><button class="btnp" :disabled="form.processing">Simpan lead</button></div>
    </form>

    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(420px,1fr));gap:16px">
        <section class="card" style="padding:18px 20px;display:flex;flex-direction:column;gap:10px;min-width:0">
            <h2 style="margin:0;font-size:16px;font-weight:700">Leads</h2>
            <div style="overflow-x:auto"><table class="tbl"><thead><tr><th class="th">Nama</th><th class="th">Minat</th><th class="th">Masuk</th><th class="th">Status</th></tr></thead>
                <tbody><tr v-for="l in m.leads" :key="l.id"><td class="td" style="font-weight:600">{{ l.name }}<div style="font-size:12px;color:var(--ink-muted);font-weight:400">{{ l.phone }}</div></td>
                    <td class="td">{{ l.program?.name || l.interest || '—' }}</td><td class="td" style="white-space:nowrap">{{ date(l.created_at) }}</td><td class="td"><Badge :status="l.status" /></td></tr>
                    <tr v-if="!m.leads.length"><td class="td" colspan="4" style="color:var(--ink-muted)">Belum ada lead.</td></tr></tbody></table></div>
        </section>
        <section class="card" style="padding:18px 20px;display:flex;flex-direction:column;gap:10px;min-width:0">
            <h2 style="margin:0;font-size:16px;font-weight:700">{{ m.type === 'kampus' ? 'Siswa' : 'Siswa dirujuk' }}</h2>
            <div style="overflow-x:auto"><table class="tbl"><thead><tr><th class="th">Siswa</th><th class="th">Tahap</th></tr></thead>
                <tbody><tr v-for="s in students" :key="s.id"><td class="td"><Link :href="`/siswa/${s.id}`" style="font-weight:700;text-decoration:none">{{ s.name }}</Link><div style="font-size:12px;color:var(--ink-muted)">{{ s.code }}</div></td><td class="td">{{ stages[s.stage] }}</td></tr>
                    <tr v-if="!students.length"><td class="td" colspan="2" style="color:var(--ink-muted)">Belum ada siswa.</td></tr></tbody></table></div>
        </section>
    </div>
</template>
