<script setup>
import { Link, router } from '@inertiajs/vue3';
import PageHeader from '../../Components/PageHeader.vue';
import Kpi from '../../Components/Kpi.vue';
import SearchBox from '../../Components/SearchBox.vue';
import { rp, date } from '../../lib/format';

const props = defineProps({ balance: Number, received: Number, forwarded: Number, covering: Number, perStudent: Array, card: Array, cardStudent: Number, filters: Object });
const openCard = (id) => router.get('/keuangan/titipan', { student: props.cardStudent === id ? undefined : id, q: props.filters.q || undefined }, { preserveState: true, preserveScroll: true });
let run = 0;
const rows = (props.card || []).map((r) => { run += Number(r.in) - Number(r.out); return { ...r, saldo: run }; });
</script>

<template>
    <PageHeader title="Dana Titipan Siswa" :crumbs="['Beranda', 'Laporan']" subtitle="Uang siswa yang dititipkan untuk kampus/lembaga (tuition, eVAL, deposit asrama, asuransi). Bukan milik Atmaja.">
        <template #actions><Link href="/keuangan/penerusan" class="btnp">Penerusan ke kampus</Link></template>
    </PageHeader>
    <section class="grid-kpi">
        <Kpi dark label="Saldo titipan" :value="rp(balance)" :sub="`${perStudent.filter((s) => Number(s.balance) > 0).length} siswa dengan saldo`" />
        <Kpi label="Diterima tahun ini" :value="rp(received)" />
        <Kpi label="Diteruskan ke kampus tahun ini" :value="rp(forwarded)" />
        <Kpi label="Dana yang menutup titipan" :value="rp(covering)" :color="covering >= balance ? 'var(--success)' : 'var(--danger)'" :sub="covering >= balance ? '✓ cukup (penampung + valas + Xendit)' : '✕ kurang — periksa rekening'" />
    </section>
    <section class="card" style="padding:18px 20px;display:flex;flex-direction:column;gap:12px;min-width:0">
        <div style="display:flex;justify-content:space-between;flex-wrap:wrap;gap:10px;align-items:center"><h2 style="margin:0;font-size:16px;font-weight:700">Per siswa</h2><SearchBox :model-value="filters.q" placeholder="Cari siswa / tujuan…" /></div>
        <div style="overflow-x:auto"><table class="tbl">
            <thead><tr><th class="th">Siswa</th><th class="th">Tujuan</th><th class="th num">Diterima</th><th class="th num">Diteruskan / dipakai</th><th class="th num">Saldo</th><th class="th" /></tr></thead>
            <tbody><template v-for="s in perStudent" :key="s.id">
                <tr :style="cardStudent === s.id ? 'background:var(--brand-soft)' : ''"><td class="td"><Link :href="`/siswa/${s.id}`" style="font-weight:700;text-decoration:none">{{ s.name }}</Link><div style="font-size:12px;color:var(--ink-muted)">{{ s.code }}</div></td>
                    <td class="td">{{ s.destination }}</td><td class="td num">{{ rp(s.received) }}</td><td class="td num">{{ rp(s.used) }}</td><td class="td num" style="font-weight:800">{{ rp(s.balance) }}</td>
                    <td class="td" style="text-align:right"><button class="btnx" :aria-expanded="cardStudent === s.id" @click="openCard(s.id)">{{ cardStudent === s.id ? 'Tutup kartu' : 'Kartu titipan' }}</button></td></tr>
                <tr v-if="cardStudent === s.id"><td class="td" colspan="6" style="background:var(--surface-200)"><table class="tbl">
                    <thead><tr><th class="th">Tanggal</th><th class="th">Jurnal</th><th class="th">Keterangan</th><th class="th num">Masuk</th><th class="th num">Keluar</th><th class="th num">Saldo</th></tr></thead>
                    <tbody><tr v-for="r in rows" :key="r.number + r.description"><td class="td">{{ date(r.date) }}</td><td class="td">{{ r.number }}</td><td class="td">{{ r.description }}</td>
                        <td class="td num" style="color:var(--success)">{{ Number(r.in) ? rp(r.in) : '' }}</td><td class="td num" style="color:var(--danger)">{{ Number(r.out) ? rp(r.out) : '' }}</td><td class="td num" style="font-weight:700">{{ rp(r.saldo) }}</td></tr></tbody></table></td></tr>
            </template>
                <tr v-if="!perStudent.length"><td class="td" colspan="6" style="color:var(--ink-muted)">Belum ada dana titipan per siswa.</td></tr></tbody>
        </table></div>
        <p style="margin:0;font-size:12.5px;color:var(--ink-muted)">Saldo awal tanpa rincian siswa tidak muncul di tabel ini, tetapi termasuk di total saldo titipan.</p>
    </section>
</template>
