<script setup>
import { computed } from 'vue';
import { Link, useForm } from '@inertiajs/vue3';
import PageHeader from '../../Components/PageHeader.vue';

const props = defineProps({ student: Object, prefill: Object, programs: Array, campuses: Array, referrers: Array, counselors: Array, stages: Object });
const s = props.student || {};
const p = props.prefill || {};
const form = useForm({
    name: s.name ?? p.name ?? '', gender: s.gender ?? '', birth_date: s.birth_date?.slice(0, 10) ?? '', nationality: s.nationality ?? 'Indonesia',
    city: s.city ?? p.city ?? '', phone: s.phone ?? p.phone ?? '', email: s.email ?? p.email ?? '', guardian_name: s.guardian_name ?? '', guardian_phone: s.guardian_phone ?? '',
    direction: s.direction ?? 'out', program_id: s.program_id ?? p.program_id ?? '', partner_id: s.partner_id ?? '', referrer_id: s.referrer_id ?? p.referrer_id ?? '',
    destination: s.destination ?? '', intake: s.intake ?? '', stage: s.stage ?? p.stage ?? 'lead', counselor_id: s.counselor_id ?? '',
    passport_no: s.passport_no ?? '', passport_expiry: s.passport_expiry?.slice(0, 10) ?? '', notes: s.notes ?? '', lead_id: p.lead_id ?? null,
});
const programs = computed(() => props.programs.filter((x) => x.direction === form.direction));
const pickCampus = () => {
    const c = props.campuses.find((x) => x.id === Number(form.partner_id));
    if (c) form.destination = c.name;
};
const submit = () => (props.student ? form.put(`/siswa/${props.student.id}`) : form.post('/siswa'));
</script>

<template>
    <PageHeader :title="student ? `Ubah data · ${student.name}` : 'Pendaftaran Siswa Baru'" :crumbs="['Beranda', 'Siswa']" subtitle="Kolom bertanda * wajib diisi. Daftar dokumen dibuat otomatis sesuai tujuan." />
    <form @submit.prevent="submit" style="display:flex;flex-direction:column;gap:16px">
        <section class="card" style="padding:18px 20px;display:flex;flex-direction:column;gap:14px">
            <h2 style="margin:0;font-size:16px;font-weight:700">Arah & program</h2>
            <div role="radiogroup" aria-label="Arah" style="display:flex;gap:8px">
                <button type="button" class="chip" :class="{ on: form.direction === 'out' }" @click="form.direction = 'out'; form.program_id = ''">Outbound · Indonesia → luar negeri</button>
                <button type="button" class="chip" :class="{ on: form.direction === 'in' }" @click="form.direction = 'in'; form.program_id = ''; form.nationality = form.nationality === 'Indonesia' ? '' : form.nationality">Inbound · luar negeri → Indonesia</button>
            </div>
            <div class="grid-form">
                <label class="fl">Program<select v-model="form.program_id" class="in"><option value="">— pilih —</option><option v-for="x in programs" :key="x.id" :value="x.id">{{ x.name }}</option></select></label>
                <label class="fl">Kampus tujuan<select v-model="form.partner_id" class="in" @change="pickCampus"><option value="">— belum dipilih —</option><option v-for="x in campuses" :key="x.id" :value="x.id">{{ x.name }} · {{ x.country }}</option></select></label>
                <label class="fl">Tujuan (teks)<input v-model="form.destination" class="in" placeholder="Mis. Universiti Malaya"></label>
                <label class="fl">Intake<input v-model="form.intake" class="in" placeholder="Feb 2027"></label>
                <label class="fl">Tahap *<select v-model="form.stage" class="in"><option v-for="(l, k) in stages" :key="k" :value="k">{{ l }}</option></select></label>
                <label class="fl">Konselor<select v-model="form.counselor_id" class="in"><option value="">—</option><option v-for="x in counselors" :key="x.id" :value="x.id">{{ x.name }}</option></select></label>
                <label class="fl">Dirujuk oleh (mitra)<select v-model="form.referrer_id" class="in"><option value="">— tidak ada —</option><option v-for="x in referrers" :key="x.id" :value="x.id">{{ x.name }}</option></select></label>
            </div>
        </section>
        <section class="card" style="padding:18px 20px;display:flex;flex-direction:column;gap:14px">
            <h2 style="margin:0;font-size:16px;font-weight:700">Data siswa</h2>
            <div class="grid-form">
                <label class="fl">Nama lengkap *<input v-model="form.name" class="in" required><span v-if="form.errors.name" class="err">{{ form.errors.name }}</span></label>
                <label class="fl">Jenis kelamin<select v-model="form.gender" class="in"><option value="">—</option><option value="L">Laki-laki</option><option value="P">Perempuan</option></select></label>
                <label class="fl">Tanggal lahir<input v-model="form.birth_date" type="date" class="in"></label>
                <label class="fl">Kewarganegaraan *<input v-model="form.nationality" class="in" required></label>
                <label class="fl">Kota asal<input v-model="form.city" class="in"></label>
                <label class="fl">No. WhatsApp siswa<input v-model="form.phone" class="in" inputmode="tel" placeholder="08…"></label>
                <label class="fl">Email<input v-model="form.email" type="email" class="in"><span v-if="form.errors.email" class="err">{{ form.errors.email }}</span></label>
                <label class="fl">No. paspor<input v-model="form.passport_no" class="in"></label>
                <label class="fl">Paspor berlaku sampai<input v-model="form.passport_expiry" type="date" class="in"></label>
            </div>
        </section>
        <section class="card" style="padding:18px 20px;display:flex;flex-direction:column;gap:14px">
            <h2 style="margin:0;font-size:16px;font-weight:700">Wali / penanggung jawab</h2>
            <div class="grid-form">
                <label class="fl">Nama wali<input v-model="form.guardian_name" class="in"></label>
                <label class="fl">No. WhatsApp wali<input v-model="form.guardian_phone" class="in" inputmode="tel"></label>
            </div>
            <label class="fl">Catatan<textarea v-model="form.notes" rows="3" class="in" /></label>
        </section>
        <div style="display:flex;justify-content:flex-end;gap:8px">
            <Link :href="student ? `/siswa/${student.id}` : '/siswa'" class="btns">Batal</Link>
            <button class="btnp" :disabled="form.processing">{{ student ? 'Simpan perubahan' : 'Daftarkan siswa' }}</button>
        </div>
    </form>
</template>
