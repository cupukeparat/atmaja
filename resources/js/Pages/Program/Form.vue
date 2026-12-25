<script setup>
import { Link, useForm } from '@inertiajs/vue3';
import PageHeader from '../../Components/PageHeader.vue';

const props = defineProps({ program: Object, partners: Array });
const p = props.program || {};
const form = useForm({
    code: p.code ?? '', name: p.name ?? '', direction: p.direction ?? 'out', country: p.country ?? '', category: p.category ?? 'layanan', partner_id: p.partner_id ?? '',
    price: p.price ?? 0, duration: p.duration ?? '', intake: p.intake ?? '', quota: p.quota ?? '', status: p.status ?? 'active', description: p.description ?? '',
});
const submit = () => (props.program ? form.put(`/program/${props.program.id}`) : form.post('/program'));
</script>

<template>
    <PageHeader :title="program ? `Ubah · ${program.name}` : 'Program baru'" :crumbs="['Beranda', 'Program & Mitra']" />
    <form class="card" style="padding:18px 20px;display:flex;flex-direction:column;gap:14px" @submit.prevent="submit">
        <div class="grid-form">
            <label class="fl">Kode *<input v-model="form.code" class="in" required><span v-if="form.errors.code" class="err">{{ form.errors.code }}</span></label>
            <label class="fl">Nama program *<input v-model="form.name" class="in" required></label>
            <label class="fl">Arah *<select v-model="form.direction" class="in"><option value="out">Outbound</option><option value="in">Inbound</option></select></label>
            <label class="fl">Kategori *<select v-model="form.category" class="in"><option value="layanan">Layanan pendampingan</option><option value="program">Program/kursus</option><option value="inbound">Program inbound</option></select></label>
            <label class="fl">Negara<input v-model="form.country" class="in"></label>
            <label class="fl">Kampus mitra<select v-model="form.partner_id" class="in"><option value="">—</option><option v-for="x in partners" :key="x.id" :value="x.id">{{ x.name }}</option></select></label>
            <label class="fl">Harga (Rp) *<input v-model.number="form.price" type="number" min="0" class="in"></label>
            <label class="fl">Durasi<input v-model="form.duration" class="in"></label>
            <label class="fl">Intake<input v-model="form.intake" class="in"></label>
            <label class="fl">Kuota<input v-model="form.quota" type="number" min="0" class="in"></label>
            <label class="fl">Status *<select v-model="form.status" class="in"><option value="active">Aktif</option><option value="draft">Draf</option><option value="closed">Ditutup</option></select></label>
        </div>
        <label class="fl">Deskripsi<textarea v-model="form.description" rows="4" class="in" /></label>
        <div style="display:flex;justify-content:flex-end;gap:8px"><Link :href="program ? `/program/${program.id}` : '/program'" class="btns">Batal</Link><button class="btnp" :disabled="form.processing">Simpan</button></div>
    </form>
</template>
