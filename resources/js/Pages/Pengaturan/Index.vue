<script setup>
import { computed, ref } from 'vue';
import { router, useForm, usePage } from '@inertiajs/vue3';
import PageHeader from '../../Components/PageHeader.vue';
import Tabs from '../../Components/Tabs.vue';
import Badge from '../../Components/Badge.vue';
import { rp } from '../../lib/format';

const props = defineProps({ users: Array, roles: Object, accounts: Array, accountTypes: Object, config: Object, wa: Object, tab: String });
const tab = ref(props.tab || 'users');
const tabs = [{ key: 'users', label: 'Pengguna & peran' }, { key: 'coa', label: 'Bagan akun' }, { key: 'wa', label: 'WhatsApp (Fonnte)' }, { key: 'sys', label: 'Integrasi lain' }];

// WhatsApp gateway
const page = usePage();
const device = computed(() => page.props.flash?.waDevice);
const wf = useForm({ driver: props.wa.driver, token: '' });
const saveWa = () => wf.post('/pengaturan/whatsapp', { preserveScroll: true, onSuccess: () => wf.reset('token') });
const checking = ref(false);
const checkWa = () => router.post('/pengaturan/whatsapp/cek', {}, { preserveScroll: true, onStart: () => (checking.value = true), onFinish: () => (checking.value = false) });
const tf = useForm({ phone: '' });
const testWa = () => tf.post('/pengaturan/whatsapp/tes', { preserveScroll: true });
const copied = ref(false);
const copyHook = async () => { await navigator.clipboard.writeText(props.wa.webhookUrl); copied.value = true; setTimeout(() => (copied.value = false), 2000); };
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
    <template v-if="tab === 'wa'">
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(380px,1fr));gap:20px;align-items:start">
            <form class="card" style="padding:22px 24px;display:flex;flex-direction:column;gap:16px" @submit.prevent="saveWa">
                <div style="display:flex;justify-content:space-between;align-items:center;gap:10px">
                    <h2 style="margin:0;font-size:17px">Koneksi WA gateway</h2>
                    <Badge :status="wa.driver === 'fonnte' ? 'active' : 'draft'" :label="wa.driver === 'fonnte' ? 'Fonnte aktif' : 'Mode uji'" />
                </div>
                <div role="radiogroup" aria-label="Pengiriman" style="display:flex;gap:8px;flex-wrap:wrap">
                    <button type="button" class="chip" :class="{ on: wf.driver === 'fonnte' }" :aria-pressed="wf.driver === 'fonnte'" @click="wf.driver = 'fonnte'">Kirim lewat Fonnte</button>
                    <button type="button" class="chip" :class="{ on: wf.driver === 'log' }" :aria-pressed="wf.driver === 'log'" @click="wf.driver = 'log'">Mode uji (hanya dicatat)</button>
                </div>
                <label v-if="wf.driver === 'fonnte'" class="fl">Token perangkat Fonnte
                    <input v-model="wf.token" type="password" class="in" autocomplete="off" :placeholder="wa.hasToken ? `Tersimpan (${wa.tokenHint}) — kosongkan bila tidak diganti` : 'Tempel token dari dashboard Fonnte'">
                    <span v-if="wf.errors.token" class="err">{{ wf.errors.token }}</span>
                </label>
                <p style="margin:0;font-size:13px;color:var(--ink-muted)">Token ada di <b>md.fonnte.com → Device</b> → tombol <i>Token</i> pada perangkat Anda. Token disimpan terenkripsi di database dan tidak pernah dikirim ke browser.</p>
                <div style="display:flex;justify-content:flex-end;gap:8px"><button class="btnp" :disabled="wf.processing">Simpan</button></div>
            </form>

            <section class="card" style="padding:22px 24px;display:flex;flex-direction:column;gap:14px">
                <div style="display:flex;justify-content:space-between;align-items:center;gap:10px">
                    <h2 style="margin:0;font-size:17px">Status perangkat</h2>
                    <button class="btns" :disabled="checking || !wa.hasToken" @click="checkWa">{{ checking ? 'Memeriksa…' : 'Cek koneksi' }}</button>
                </div>
                <template v-if="device && device.status">
                    <div v-for="r in [['Nomor WhatsApp', device.device], ['Nama perangkat', device.name], ['Koneksi', device.device_status === 'connect' ? 'Terhubung' : 'Terputus — scan ulang QR di Fonnte'], ['Paket', device.package], ['Sisa kuota', device.quota], ['Masa aktif', device.expired]]" :key="r[0]"
                        style="display:flex;justify-content:space-between;gap:10px;padding:8px 0;border-bottom:1px dashed var(--border);font-size:14px"><span style="color:var(--ink-muted)">{{ r[0] }}</span><b :style="r[0] === 'Koneksi' ? (device.device_status === 'connect' ? 'color:var(--success)' : 'color:var(--danger)') : ''">{{ r[1] ?? '—' }}</b></div>
                </template>
                <p v-else-if="device" class="err" style="margin:0">{{ device.reason }}</p>
                <p v-else style="margin:0;font-size:14px;color:var(--ink-muted)">Status terakhir: <b>{{ wa.deviceStatus === 'connect' ? 'Terhubung' : wa.deviceStatus === 'disconnect' ? 'Terputus' : 'belum dicek' }}</b>. Klik <i>Cek koneksi</i> untuk melihat nomor, kuota, dan masa aktif.</p>
                <form style="display:flex;gap:8px;align-items:flex-end;flex-wrap:wrap;margin-top:4px" @submit.prevent="testWa">
                    <label class="fl" style="flex:1;min-width:200px">Kirim pesan uji ke<input v-model="tf.phone" class="in" inputmode="tel" placeholder="08…" required></label>
                    <button class="btnp" :disabled="tf.processing">Kirim uji</button>
                </form>
            </section>
        </div>

        <section class="card" style="padding:22px 24px;display:flex;flex-direction:column;gap:12px">
            <h2 style="margin:0;font-size:17px">Webhook status pesan</h2>
            <p style="margin:0;font-size:14px;color:var(--ink-muted)">Supaya status <b>terkirim → diterima → dibaca</b> tampil di riwayat WhatsApp siswa, tempel URL ini di dashboard Fonnte pada perangkat Anda: kolom <b>Webhook Update Status</b> (dan boleh juga <b>Webhook Connect</b> untuk status perangkat). URL ini rahasia — jangan dibagikan.</p>
            <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap"><code style="flex:1;min-width:260px;background:var(--fill);padding:10px 16px;border-radius:999px;word-break:break-all">{{ wa.webhookUrl }}</code><button class="btns" @click="copyHook">{{ copied ? 'Tersalin ✓' : 'Salin URL' }}</button></div>
        </section>
    </template>

    <section v-if="tab === 'sys'" class="card" style="padding:18px 20px;display:flex;flex-direction:column;gap:12px;font-size:14px">
        <div style="display:flex;justify-content:space-between;gap:10px"><span>Ambang persetujuan biaya</span><b>{{ rp(config.threshold) }}</b></div>
        <div style="display:flex;justify-content:space-between;gap:10px"><span>Xendit secret key</span><Badge :status="config.xendit ? 'active' : 'inactive'" :label="config.xendit ? 'Terisi' : 'Belum diisi'" /></div>
        <div style="display:flex;justify-content:space-between;gap:10px"><span>Xendit callback token</span><Badge :status="config.xenditCallback ? 'active' : 'inactive'" :label="config.xenditCallback ? 'Terisi' : 'Belum diisi'" /></div>
        <div style="display:flex;justify-content:space-between;gap:10px;flex-wrap:wrap"><span>URL webhook untuk dashboard Xendit</span><code>{{ config.webhookUrl }}</code></div>
        <p style="margin:0;color:var(--ink-muted);font-size:13px">Nilai di atas diatur lewat file <code>.env</code> di server agar kunci rahasia tidak tersimpan di database atau terlihat di browser.</p>
    </section>
</template>
