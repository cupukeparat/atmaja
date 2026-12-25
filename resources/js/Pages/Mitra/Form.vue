<script setup>
import { Link, useForm } from '@inertiajs/vue3';
import PageHeader from '../../Components/PageHeader.vue';

const props = defineProps({ partner: Object, types: Object });
const p = props.partner || {};
const form = useForm({
    name: p.name ?? '', type: p.type ?? 'kampus', country: p.country ?? '', city: p.city ?? '', contact_name: p.contact_name ?? '', contact_phone: p.contact_phone ?? '',
    email: p.email ?? '', commission_type: p.commission_type ?? 'percent', commission_value: p.commission_value ?? 0, tax_type: p.tax_type ?? 'pph23', status: p.status ?? 'active', notes: p.notes ?? '',
});
const submit = () => (props.partner ? form.put(`/mitra/${props.partner.id}`) : form.post('/mitra'));
</script>

<template>
    <PageHeader :title="partner ? `Ubah · ${partner.name}` : 'Mitra baru'" :crumbs="['Beranda', 'Program & Mitra']" subtitle="Agen, sekolah, dan lembaga otomatis mendapat link form rujukan." />
    <form class="card" style="padding:18px 20px;display:flex;flex-direction:column;gap:14px" @submit.prevent="submit">
        <div class="grid-form">
            <label class="fl">Nama *<input v-model="form.name" class="in" required></label>
            <label class="fl">Jenis *<select v-model="form.type" class="in"><option v-for="(l, k) in types" :key="k" :value="k">{{ l }}</option></select></label>
            <label class="fl">Negara<input v-model="form.country" class="in"></label>
            <label class="fl">Kota<input v-model="form.city" class="in"></label>
            <label class="fl">Nama kontak<input v-model="form.contact_name" class="in"></label>
            <label class="fl">No. kontak<input v-model="form.contact_phone" class="in"></label>
            <label class="fl">Email<input v-model="form.email" type="email" class="in"></label>
            <label class="fl">Jenis komisi<select v-model="form.commission_type" class="in"><option value="percent">Persen</option><option value="flat">Nominal tetap</option></select></label>
            <label class="fl">Nilai komisi<input v-model.number="form.commission_value" type="number" min="0" step="0.01" class="in"></label>
            <label class="fl">Pajak atas komisi<select v-model="form.tax_type" class="in"><option value="pph21">PPh 21 (perorangan)</option><option value="pph23">PPh 23 (badan)</option><option value="pph26">PPh 26 (luar negeri)</option><option value="none">Tidak ada</option></select></label>
            <label class="fl">Status<select v-model="form.status" class="in"><option value="active">Aktif</option><option value="inactive">Nonaktif</option></select></label>
        </div>
        <label class="fl">Catatan<textarea v-model="form.notes" rows="3" class="in" /></label>
        <div style="display:flex;justify-content:flex-end;gap:8px"><Link :href="partner ? `/mitra/${partner.id}` : '/program?tab=mitra'" class="btns">Batal</Link><button class="btnp" :disabled="form.processing">Simpan</button></div>
    </form>
</template>
