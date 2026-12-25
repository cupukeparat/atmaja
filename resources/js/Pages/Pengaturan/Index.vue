<script setup>
import { ref } from 'vue';
import { router, useForm } from '@inertiajs/vue3';
import PageHeader from '../../Components/PageHeader.vue';
import Tabs from '../../Components/Tabs.vue';
import Badge from '../../Components/Badge.vue';
import { rp } from '../../lib/format';

const props = defineProps({ users: Array, roles: Object, accounts: Array, accountTypes: Object, config: Object });
const tab = ref('users');
const tabs = [{ key: 'users', label: 'Pengguna & peran' }, { key: 'coa', label: 'Bagan akun' }, { key: 'sys', label: 'Integrasi' }];
const uf = useForm({ name: '', email: '', role: 'admin', phone: '', password: '' });
const showU = ref(false);
const saveU = () => uf.post('/pengaturan/pengguna', { preserveScroll: true, onSuccess: () => { uf.reset(); showU.value = false; } });
const updateU = (u, patch) => router.put(`/pengaturan/pengguna/${u.id}`, { role: u.role, active: u.active, ...patch }, { preserveScroll: true });
const af = useForm({ code: '', name: '', type: 'expense', category: '', is_cash: false, currency: 'IDR', bank_name: '', account_no: '' });
const showA = ref(false);
const saveA = () => af.post('/pengaturan/akun', { preserveScroll: true, onSuccess: () => { af.reset(); showA.value = false; } });
</script>

<template>
    <PageHeader title="Pengaturan" :crumbs="['Beranda']" subtitle="Pengguna, peran, bagan akun, dan status integrasi Xendit & WhatsApp." />
    <Tabs v-model="tab" :tabs="tabs" />
    <template v-if="tab === 'users'">
        <div><button class="btnp" @click="showU = !showU">+ Pengguna</button></div>
        <form v-if="showU" class="panel" @submit.prevent="saveU">
            <div class="grid-form">
                <label class="fl">Nama<input v-model="uf.name" class="in" required></label>
                <label class="fl">Email<input v-model="uf.email" type="email" class="in" required><span v-if="uf.errors.email" class="err">{{ uf.errors.email }}</span></label>
                <label class="fl">Peran<select v-model="uf.role" class="in"><option v-for="(l, k) in roles" :key="k" :value="k">{{ l }}</option></select></label>
                <label class="fl">No. HP<input v-model="uf.phone" class="in"></label>
                <label class="fl">Kata sandi awal (min. 8)<input v-model="uf.password" type="password" class="in" required minlength="8"></label>
            </div>
            <div style="display:flex;justify-content:flex-end;gap:8px"><button type="button" class="btns" @click="showU = false">Batal</button><button class="btnp" :disabled="uf.processing">Simpan</button></div>
        </form>
        <section class="card" style="padding:18px 20px;min-width:0"><div style="overflow-x:auto"><table class="tbl">
            <thead><tr><th class="th">Nama</th><th class="th">Email</th><th class="th">Peran</th><th class="th">Status</th><th class="th" /></tr></thead>
            <tbody><tr v-for="u in users" :key="u.id"><td class="td" style="font-weight:600">{{ u.name }}</td><td class="td">{{ u.email }}</td>
                <td class="td"><select :value="u.role" class="in" style="height:34px;width:150px" @change="updateU(u, { role: $event.target.value })"><option v-for="(l, k) in roles" :key="k" :value="k">{{ l }}</option></select></td>
                <td class="td"><Badge :status="u.active ? 'active' : 'inactive'" /></td>
                <td class="td" style="text-align:right"><button class="btnx" @click="updateU(u, { active: !u.active })">{{ u.active ? 'Nonaktifkan' : 'Aktifkan' }}</button></td></tr></tbody>
        </table></div>
        <p style="margin:12px 0 0;font-size:13px;color:var(--ink-muted)">Direktur: semua menu + memutuskan persetujuan. Keuangan: menu keuangan. Admin: siswa, dokumen, program & mitra. Konselor: siswa, dokumen, leads.</p></section>
    </template>
    <template v-if="tab === 'coa'">
        <div><button class="btnp" @click="showA = !showA">+ Akun</button></div>
        <form v-if="showA" class="panel" @submit.prevent="saveA">
            <div class="grid-form">
                <label class="fl">Kode<input v-model="af.code" class="in" required placeholder="5-1950"><span v-if="af.errors.code" class="err">{{ af.errors.code }}</span></label>
                <label class="fl">Nama<input v-model="af.name" class="in" required></label>
                <label class="fl">Jenis<select v-model="af.type" class="in"><option v-for="(l, k) in accountTypes" :key="k" :value="k">{{ l }}</option></select></label>
                <label class="fl">Kelompok<input v-model="af.category" class="in" placeholder="Biaya tetap / Biaya variabel / Layanan…"></label>
                <label class="fl">Mata uang<select v-model="af.currency" class="in"><option>IDR</option><option>MYR</option><option>CNY</option><option>USD</option></select></label>
                <label class="fl" style="flex-direction:row;align-items:center;gap:8px;margin-top:24px"><input v-model="af.is_cash" type="checkbox"> Rekening kas/bank</label>
                <label v-if="af.is_cash" class="fl">Bank<input v-model="af.bank_name" class="in"></label>
                <label v-if="af.is_cash" class="fl">No. rekening<input v-model="af.account_no" class="in"></label>
            </div>
            <div style="display:flex;justify-content:flex-end;gap:8px"><button type="button" class="btns" @click="showA = false">Batal</button><button class="btnp" :disabled="af.processing">Simpan</button></div>
        </form>
        <section class="card" style="padding:18px 20px;min-width:0"><div style="overflow-x:auto"><table class="tbl">
            <thead><tr><th class="th">Kode</th><th class="th">Nama</th><th class="th">Jenis</th><th class="th">Kelompok</th><th class="th">Mata uang</th></tr></thead>
            <tbody><tr v-for="a in accounts" :key="a.id"><td class="td" style="font-weight:600">{{ a.code }}</td><td class="td">{{ a.name }}</td><td class="td">{{ accountTypes[a.type] }}</td><td class="td">{{ a.category }}</td><td class="td">{{ a.currency }}</td></tr></tbody>
        </table></div></section>
    </template>
    <section v-if="tab === 'sys'" class="card" style="padding:18px 20px;display:flex;flex-direction:column;gap:12px;font-size:14px">
        <div style="display:flex;justify-content:space-between;gap:10px"><span>Ambang persetujuan biaya</span><b>{{ rp(config.threshold) }}</b></div>
        <div style="display:flex;justify-content:space-between;gap:10px"><span>Xendit secret key</span><Badge :status="config.xendit ? 'active' : 'inactive'" :label="config.xendit ? 'Terisi' : 'Belum diisi'" /></div>
        <div style="display:flex;justify-content:space-between;gap:10px"><span>Xendit callback token</span><Badge :status="config.xenditCallback ? 'active' : 'inactive'" :label="config.xenditCallback ? 'Terisi' : 'Belum diisi'" /></div>
        <div style="display:flex;justify-content:space-between;gap:10px;flex-wrap:wrap"><span>URL webhook untuk dashboard Xendit</span><code>{{ config.webhookUrl }}</code></div>
        <div style="display:flex;justify-content:space-between;gap:10px"><span>Pengiriman WhatsApp</span><b>{{ config.waDriver === 'log' ? 'Mode uji (hanya dicatat)' : config.waDriver }}</b></div>
        <p style="margin:0;color:var(--ink-muted);font-size:13px">Nilai di atas diatur lewat file <code>.env</code> di server agar kunci rahasia tidak tersimpan di database atau terlihat di browser.</p>
    </section>
</template>
