<script setup>
import { computed, ref } from 'vue';
import { Link, router, useForm } from '@inertiajs/vue3';
import PageHeader from '../../Components/PageHeader.vue';
import Kpi from '../../Components/Kpi.vue';
import Tabs from '../../Components/Tabs.vue';
import Badge from '../../Components/Badge.vue';
import SearchBox from '../../Components/SearchBox.vue';
import Pagination from '../../Components/Pagination.vue';
import { date } from '../../lib/format';

const props = defineProps({ docs: Object, filters: Object, counts: Object, visas: Array, routes: Object, expiring: Array, students: Array, docTypes: Array });
const tab = ref(new URLSearchParams(window.location.search).get('tab') || 'doc');
const tabs = [{ key: 'doc', label: 'Verifikasi dokumen' }, { key: 'visa', label: 'Proses visa' }, { key: 'exp', label: 'Masa berlaku' }];
const statusChips = [['act', 'Perlu tindakan'], ['review', 'Menunggu review'], ['revision', 'Perlu revisi'], ['none', 'Belum ada'], ['verified', 'Terverifikasi'], ['all', 'Semua']];
const filter = (status) => router.get('/dokumen', { status, q: props.filters.q || undefined }, { preserveState: true, preserveScroll: true });

// verifikasi
const open = ref(null);
const note = useForm({ note: '' });
const verify = (d) => router.post(`/dokumen/${d.id}/verifikasi`, {}, { preserveScroll: true, onSuccess: () => (open.value = null) });
const revise = (d) => note.post(`/dokumen/${d.id}/revisi`, { preserveScroll: true, onSuccess: () => { note.reset(); open.value = null; } });
const remind = (d) => router.post(`/dokumen/${d.id}/pengingat`, {}, { preserveScroll: true });

// unggah
const showUp = ref(false);
const up = useForm({ student_id: props.students[0]?.id, type: props.docTypes[0], file: null, description: '', expires_at: '' });
const sendUp = () => up.transform((d) => ({ ...d })).post(`/siswa/${up.student_id}/dokumen`, { forceFormData: true, preserveScroll: true, onSuccess: () => { up.reset('file', 'description', 'expires_at'); showUp.value = false; } });

// visa
const route = ref('all');
const shownVisas = computed(() => props.visas.filter((v) => route.value === 'all' || v.route === route.value));
const notify = ref(true);
const step = (v, dir) => router.post(`/visa/${v.id}/tahap`, { dir, notify: notify.value }, { preserveScroll: true });
const editVisa = ref(null);
const vf = useForm({ application_no: '', target_departure: '', notes: '' });
const startEdit = (v) => { editVisa.value = v.id; vf.application_no = v.application_no || ''; vf.target_departure = v.target || ''; vf.notes = v.notes || ''; };
const saveVisa = (v) => vf.put(`/visa/${v.id}`, { preserveScroll: true, onSuccess: () => (editVisa.value = null) });
const newVisa = useForm({ student_id: '', route: 'my', application_no: '', target_departure: '' });
const showNewVisa = ref(false);
const addVisa = () => newVisa.post('/visa', { preserveScroll: true, onSuccess: () => { newVisa.reset(); showNewVisa.value = false; } });
const routeStyle = { my: 'background:var(--info-soft);color:var(--info)', cn: 'background:var(--brand-soft);color:var(--brand)', ri: 'background:var(--accent-soft);color:var(--accent)' };

const lvl = (x) => (x.days <= 60 ? ['var(--danger-soft)', 'var(--danger)'] : x.days <= 180 ? ['var(--warning-soft)', 'var(--warning)'] : ['var(--success-soft)', 'var(--success)']);
</script>

<template>
    <PageHeader title="Dokumen & Visa" :crumbs="['Beranda', 'Siswa']" subtitle="Verifikasi berkas siswa, pantau proses visa per negara tujuan, dan masa berlaku paspor serta izin tinggal.">
        <template #actions><button class="btnp" @click="showUp = !showUp" :aria-expanded="showUp">{{ showUp ? 'Tutup form' : '+ Unggah dokumen' }}</button></template>
    </PageHeader>

    <form v-if="showUp" class="card" style="padding:18px 20px;display:flex;flex-direction:column;gap:14px;border-color:var(--border-strong)" @submit.prevent="sendUp">
        <h2 style="margin:0;font-size:16px;font-weight:700">Unggah dokumen siswa</h2>
        <div class="grid-form">
            <label class="fl">Siswa<select v-model="up.student_id" class="in"><option v-for="s in students" :key="s.id" :value="s.id">{{ s.name }} · {{ s.code }}</option></select></label>
            <label class="fl">Jenis dokumen<select v-model="up.type" class="in"><option v-for="t in docTypes" :key="t">{{ t }}</option></select></label>
            <label class="fl">Berkas (PDF/JPG, maks 5 MB)<input type="file" accept=".pdf,.jpg,.jpeg,.png" class="in" style="padding:8px 12px" @change="up.file = $event.target.files[0]"></label>
            <label class="fl">Keterangan<input v-model="up.description" class="in" placeholder="Mis. berlaku sampai Mar 2031"></label>
            <label class="fl">Berlaku sampai<input v-model="up.expires_at" type="date" class="in"></label>
        </div>
        <span v-if="up.errors.file" class="err">{{ up.errors.file }}</span>
        <div style="display:flex;gap:8px;justify-content:flex-end"><button type="button" class="btns" @click="showUp = false">Batal</button><button class="btnp" :disabled="up.processing || !up.file">Simpan & kirim ke antrian review</button></div>
    </form>

    <section class="grid-kpi" aria-label="Ringkasan">
        <Kpi label="Menunggu review" :value="`${counts.review} berkas`" sub="target diperiksa ≤ 2 hari kerja" />
        <Kpi label="Perlu revisi / belum ada" :value="`${counts.fix} berkas`" color="var(--danger)" sub="pengingat dikirim via WhatsApp" />
        <Kpi label="Visa dalam proses" :value="`${counts.visa} siswa`" sub="Malaysia, Tiongkok & inbound RI" />
        <Kpi label="Habis ≤ 60 hari" :value="`${counts.exp60} dokumen`" color="var(--accent)" sub="paspor, student pass, ITAS" />
    </section>

    <Tabs v-model="tab" :tabs="tabs" />

    <section v-if="tab === 'doc'" class="card" style="padding:18px 20px;display:flex;flex-direction:column;gap:12px;min-width:0">
        <div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:10px">
            <div role="group" aria-label="Saring status" style="display:flex;flex-wrap:wrap;gap:6px">
                <button v-for="c in statusChips" :key="c[0]" class="chip" :class="{ on: filters.status === c[0] }" :aria-pressed="filters.status === c[0]" @click="filter(c[0])">{{ c[1] }}</button>
            </div>
            <SearchBox :model-value="filters.q" placeholder="Cari siswa / dokumen…" :extra="{ status: filters.status }" />
        </div>
        <div style="overflow-x:auto"><table class="tbl">
            <thead><tr><th class="th">Siswa</th><th class="th">Dokumen</th><th class="th">Tujuan</th><th class="th">Diunggah</th><th class="th">Status</th><th class="th"><span class="sr">Aksi</span></th></tr></thead>
            <tbody><template v-for="d in docs.data" :key="d.id">
                <tr :style="open === d.id ? 'background:var(--brand-soft)' : ''">
                    <td class="td"><Link :href="`/siswa/${d.student.id}`" style="font-weight:700;text-decoration:none">{{ d.student.name }}</Link><div style="font-size:12px;color:var(--ink-muted)">{{ d.student.code }}</div></td>
                    <td class="td"><div style="font-weight:600">{{ d.type }}</div><div style="font-size:12.5px;color:var(--ink-muted)">{{ d.description || '' }}</div></td>
                    <td class="td" style="color:var(--ink-muted)">{{ d.student.destination }}</td><td class="td" style="white-space:nowrap">{{ date(d.uploaded_at) }}</td>
                    <td class="td"><Badge :status="d.status" /></td>
                    <td class="td" style="text-align:right;white-space:nowrap">
                        <button v-if="d.status === 'none'" class="btnx" @click="remind(d)">Ingatkan</button>
                        <button v-else class="btnx" @click="open = open === d.id ? null : d.id" :aria-expanded="open === d.id">{{ open === d.id ? 'Tutup' : d.status === 'review' ? 'Periksa' : 'Lihat' }}</button>
                    </td>
                </tr>
                <tr v-if="open === d.id"><td class="td" colspan="6" style="background:var(--surface-200)">
                    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:16px;align-items:start">
                        <div style="height:200px;border:1px dashed var(--border-strong);border-radius:10px;background:var(--surface-100);overflow:hidden;display:flex;align-items:center;justify-content:center">
                            <iframe v-if="d.file_path" :src="`/dokumen/${d.id}/berkas`" title="Pratinjau berkas" style="width:100%;height:100%;border:0" />
                            <span v-else style="color:var(--ink-muted);font-size:13px">Belum ada berkas</span>
                        </div>
                        <div style="display:flex;flex-direction:column;gap:10px">
                            <p v-if="d.status === 'revision' && d.note" style="margin:0;font-size:13px;color:var(--danger);font-weight:600">Catatan revisi terakhir: {{ d.note }}</p>
                            <a v-if="d.file_path" :href="`/dokumen/${d.id}/berkas`" target="_blank" style="font-size:13px">Buka berkas di tab baru</a>
                            <label class="fl">Catatan untuk siswa (wajib jika minta revisi)<textarea v-model="note.note" rows="2" class="in" placeholder="Mis. terjemahan harus dari penerjemah tersumpah" /></label>
                            <span v-if="note.errors.note" role="alert" class="err">{{ note.errors.note }}</span>
                            <div style="display:flex;flex-wrap:wrap;gap:8px">
                                <button v-if="d.status !== 'verified' && d.file_path" class="btnp" @click="verify(d)">Terima & verifikasi</button>
                                <button class="btns" @click="revise(d)">Minta revisi via WA</button>
                            </div>
                        </div>
                    </div>
                </td></tr>
            </template></tbody>
        </table></div>
        <p v-if="!docs.data.length" style="margin:0;padding:20px;text-align:center;color:var(--ink-muted)">Tidak ada berkas dengan status ini.</p>
        <Pagination :meta="docs" />
    </section>

    <template v-if="tab === 'visa'">
        <div style="display:flex;flex-wrap:wrap;gap:10px;align-items:center;justify-content:space-between">
            <div role="group" aria-label="Rute" style="display:inline-flex;gap:2px;padding:3px;background:var(--surface-200);border-radius:10px">
                <button v-for="r in [['all', 'Semua'], ['my', 'Malaysia'], ['cn', 'Tiongkok'], ['ri', 'Inbound RI']]" :key="r[0]" :aria-pressed="route === r[0]" @click="route = r[0]"
                    :style="`min-height:36px;padding:0 14px;border:0;border-radius:8px;font:inherit;font-size:13px;font-weight:600;cursor:pointer;${route === r[0] ? 'background:var(--surface-100);color:var(--brand);box-shadow:0 1px 2px rgba(15,27,45,.12)' : 'background:transparent;color:var(--ink-muted)'}`">{{ r[1] }}</button>
            </div>
            <div style="display:flex;gap:12px;align-items:center;flex-wrap:wrap">
                <label style="display:flex;gap:6px;align-items:center;font-size:13.5px"><input v-model="notify" type="checkbox"> Kirim update WA ke wali saat tahap selesai</label>
                <button class="btns" @click="showNewVisa = !showNewVisa">+ Proses visa</button>
            </div>
        </div>
        <form v-if="showNewVisa" class="panel" @submit.prevent="addVisa">
            <div class="grid-form">
                <label class="fl">Siswa<select v-model="newVisa.student_id" class="in" required><option value="">— pilih —</option><option v-for="s in students" :key="s.id" :value="s.id">{{ s.name }}</option></select><span v-if="newVisa.errors.student_id" class="err">{{ newVisa.errors.student_id }}</span></label>
                <label class="fl">Rute<select v-model="newVisa.route" class="in"><option v-for="(r, k) in routes" :key="k" :value="k">{{ r.label }}</option></select></label>
                <label class="fl">No. aplikasi (EMGS, dll.)<input v-model="newVisa.application_no" class="in"></label>
                <label class="fl">Target berangkat<input v-model="newVisa.target_departure" class="in" placeholder="Feb 2027"></label>
            </div>
            <div style="display:flex;justify-content:flex-end"><button class="btnp" :disabled="newVisa.processing">Tambah</button></div>
        </form>
        <p style="margin:0;font-size:13px;color:var(--ink-muted)">Urutan tahap adalah contoh; sesuaikan dengan ketentuan terbaru tiap negara di <code>config/atmaja.php</code>. Status EMGS bisa dicek di tracker EMGS memakai nomor paspor.</p>
        <section style="display:grid;grid-template-columns:repeat(auto-fit,minmax(400px,1fr));gap:14px">
            <article v-for="v in shownVisas" :key="v.id" class="card" style="padding:16px 18px;display:flex;flex-direction:column;gap:12px">
                <div style="display:flex;justify-content:space-between;gap:10px;align-items:flex-start">
                    <div><Link :href="`/siswa/${v.student.id}`" style="font-weight:700;font-size:15px;text-decoration:none">{{ v.student.name }}</Link><div style="font-size:12.5px;color:var(--ink-muted)">{{ v.student.destination }} · berangkat {{ v.target || v.student.intake || '—' }}</div></div>
                    <span class="badge" :style="routeStyle[v.route]">{{ v.routeLabel }}</span>
                </div>
                <ol aria-label="Tahap visa" style="list-style:none;margin:0;padding:0;display:flex;flex-direction:column;gap:6px">
                    <li v-for="(l, k) in v.steps" :key="k" style="display:flex;align-items:center;gap:10px;font-size:13.5px">
                        <span aria-hidden="true" :style="`width:20px;height:20px;flex:none;border-radius:10px;display:inline-flex;align-items:center;justify-content:center;font-size:12px;font-weight:800;box-sizing:border-box;${k < v.current ? 'background:var(--success);color:#fff' : k === v.current ? 'background:var(--accent);color:#fff' : 'background:var(--surface-100);border:1.5px solid var(--border-strong)'}`">{{ k < v.current ? '✓' : k === v.current ? '•' : '' }}</span>
                        <span :style="k === v.current ? 'font-weight:700;color:var(--accent)' : k < v.current ? 'color:var(--ink-muted)' : 'color:var(--ink-subtle)'">{{ l }}</span>
                        <span class="sr">{{ k < v.current ? '(selesai)' : k === v.current ? '(tahap sekarang)' : '(belum)' }}</span>
                    </li>
                </ol>
                <p style="margin:0;font-size:13px;color:var(--ink-muted);background:var(--surface-0);border-radius:8px;padding:8px 10px">
                    <template v-if="v.application_no">No. aplikasi <b>{{ v.application_no }}</b> · </template>{{ v.done ? 'Semua tahap selesai.' : (v.notes || 'Belum ada catatan.') }}
                </p>
                <div v-if="editVisa === v.id" class="panel">
                    <div class="grid-form"><label class="fl">No. aplikasi<input v-model="vf.application_no" class="in"></label><label class="fl">Target berangkat<input v-model="vf.target_departure" class="in"></label></div>
                    <label class="fl">Catatan<textarea v-model="vf.notes" rows="2" class="in" /></label>
                    <div style="display:flex;gap:8px;justify-content:flex-end"><button class="btns" @click="editVisa = null">Batal</button><button class="btnp" @click="saveVisa(v)">Simpan</button></div>
                </div>
                <div style="display:flex;flex-wrap:wrap;gap:8px">
                    <button v-if="!v.done" class="btnp" style="height:36px" @click="step(v, 'next')">Tandai "{{ v.steps[v.current] }}" selesai</button>
                    <button v-if="v.current > 0" class="btns" style="height:36px" @click="step(v, 'back')">Mundurkan</button>
                    <button class="btns" style="height:36px" @click="startEdit(v)">Ubah data</button>
                </div>
            </article>
        </section>
        <p v-if="!shownVisas.length" style="margin:0;color:var(--ink-muted)">Belum ada proses visa untuk rute ini.</p>
    </template>

    <section v-if="tab === 'exp'" class="card" style="padding:18px 20px;display:flex;flex-direction:column;gap:12px;min-width:0">
        <p style="margin:0;font-size:13px;color:var(--ink-muted)">Merah: habis ≤ 60 hari. Kuning: ≤ 180 hari. Paspor sebaiknya masih berlaku minimal 6 bulan saat berangkat (cek ketentuan negara tujuan).</p>
        <div style="overflow-x:auto"><table class="tbl">
            <thead><tr><th class="th">Siswa</th><th class="th">Dokumen</th><th class="th">Berlaku sampai</th><th class="th num">Sisa</th><th class="th">Intake</th></tr></thead>
            <tbody><tr v-for="x in expiring" :key="x.key">
                <td class="td"><Link :href="`/siswa/${x.student.id}`" style="font-weight:700;text-decoration:none">{{ x.student.name }}</Link></td><td class="td">{{ x.doc }}</td>
                <td class="td" style="white-space:nowrap">{{ date(x.until) }}</td><td class="td num"><span class="badge" :style="`background:${lvl(x)[0]};color:${lvl(x)[1]}`">{{ Math.round(x.days) }} hari</span></td><td class="td">{{ x.intake || '—' }}</td>
            </tr><tr v-if="!expiring.length"><td class="td" colspan="5" style="color:var(--ink-muted)">Tidak ada dokumen yang habis dalam 180 hari.</td></tr></tbody>
        </table></div>
    </section>
</template>
