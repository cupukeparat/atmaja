<script setup>
import { computed, ref } from 'vue';
import { router } from '@inertiajs/vue3';
import PageHeader from '../../Components/PageHeader.vue';
import Kpi from '../../Components/Kpi.vue';
import Badge from '../../Components/Badge.vue';
import { rp, date, datetime } from '../../lib/format';

const props = defineProps({ pending: Array, history: Array, filters: Object, canDecide: Boolean });
const TYPES = { biaya: 'Biaya', penerusan: 'Penerusan titipan', komisi: 'Komisi agen' };
const sel = ref([]);
const total = computed(() => props.pending.reduce((a, p) => a + Number(p.amount), 0));
const allOn = computed(() => props.pending.length && sel.value.length === props.pending.length);
const toggleAll = () => (sel.value = allOn.value ? [] : props.pending.map((p) => p.id));
const approve = (ids) => router.post('/keuangan/persetujuan/setujui', { ids }, { preserveScroll: true, onSuccess: () => (sel.value = []) });
const rejecting = ref(null);
const reason = ref('');
const err = ref('');
const reject = (p) => {
    if (!reason.value.trim()) { err.value = 'Isi alasan agar pengaju tahu yang harus diperbaiki.'; return; }
    router.post(`/keuangan/persetujuan/${p.id}/tolak`, { reason: reason.value }, { preserveScroll: true, onSuccess: () => { rejecting.value = null; reason.value = ''; err.value = ''; } });
};
const filter = (type) => router.get('/keuangan/persetujuan', { type }, { preserveState: true });
const detail = (p) => {
    const a = p.approvable || {};
    if (p.type === 'biaya') return [a.number, a.vendor, date(a.date)].filter(Boolean).join(' · ');
    if (p.type === 'penerusan') return [a.number, a.currency !== 'IDR' ? `${a.currency} ${Number(a.fx_amount).toLocaleString('id-ID')} @ ${Number(a.fx_rate).toLocaleString('id-ID')}` : null, date(a.date)].filter(Boolean).join(' · ');
    if (p.type === 'komisi') return [a.number, a.tax_type !== 'none' ? `${a.tax_type?.toUpperCase()} ${rp(a.tax_amount)} · neto ${rp(a.net)}` : null].filter(Boolean).join(' · ');
    return '';
};
</script>

<template>
    <PageHeader title="Persetujuan Direktur" :crumbs="['Beranda']" subtitle="Biaya di atas ambang, penerusan dana titipan, dan komisi agen menunggu keputusan. Jurnal baru dicatat setelah disetujui." />
    <section class="grid-kpi">
        <Kpi dark label="Menunggu keputusan" :value="`${pending.length} pengajuan`" :sub="rp(total)" />
        <Kpi label="Biaya" :value="pending.filter((p) => p.type === 'biaya').length" />
        <Kpi label="Penerusan titipan" :value="pending.filter((p) => p.type === 'penerusan').length" />
        <Kpi label="Komisi agen" :value="pending.filter((p) => p.type === 'komisi').length" />
    </section>
    <p v-if="!canDecide" role="note" style="margin:0;padding:10px 12px;border-radius:10px;background:var(--warning-soft);color:var(--warning);font-size:13.5px;font-weight:600">Hanya direktur yang bisa menyetujui atau menolak. Anda bisa melihat antrean.</p>
    <section class="card" style="padding:18px 20px;display:flex;flex-direction:column;gap:12px">
        <div style="display:flex;flex-wrap:wrap;justify-content:space-between;gap:10px;align-items:center">
            <div style="display:flex;gap:6px;flex-wrap:wrap">
                <button class="chip" :class="{ on: !filters.type }" @click="filter(undefined)">Semua</button>
                <button v-for="(l, k) in TYPES" :key="k" class="chip" :class="{ on: filters.type === k }" @click="filter(k)">{{ l }}</button>
            </div>
            <div v-if="canDecide" style="display:flex;gap:8px">
                <button class="btns" @click="toggleAll">{{ allOn ? 'Batal pilih' : 'Pilih semua' }}</button>
                <button class="btnp" :disabled="!sel.length" @click="approve(sel)">Setujui yang dicentang ({{ sel.length }})</button>
            </div>
        </div>
        <article v-for="p in pending" :key="p.id" style="border:1px solid var(--border);border-radius:12px;padding:14px 16px;display:flex;flex-direction:column;gap:10px">
            <div style="display:flex;gap:12px;align-items:flex-start">
                <input v-if="canDecide" v-model="sel" type="checkbox" :value="p.id" :aria-label="`Pilih ${p.title}`" style="margin-top:4px;width:18px;height:18px">
                <div style="flex:1;min-width:0">
                    <div style="display:flex;flex-wrap:wrap;gap:8px;align-items:center"><span class="badge" style="background:var(--info-soft);color:var(--info)">{{ TYPES[p.type] }}</span><b>{{ p.title }}</b></div>
                    <div style="font-size:13px;color:var(--ink-muted);margin-top:4px">{{ detail(p) }} · diajukan {{ p.requester?.name || 'sistem' }} {{ datetime(p.created_at) }}</div>
                </div>
                <span class="num" style="font-weight:800;font-size:17px">{{ rp(p.amount) }}</span>
            </div>
            <div v-if="canDecide" style="display:flex;gap:8px;justify-content:flex-end">
                <button class="btns" @click="rejecting = rejecting === p.id ? null : p.id; err = ''">Tolak</button>
                <button class="btnp" @click="approve([p.id])">Setujui</button>
            </div>
            <div v-if="rejecting === p.id" class="panel">
                <label class="fl">Alasan penolakan (wajib)<textarea v-model="reason" rows="2" class="in" placeholder="Mis. nota tidak jelas, mohon unggah ulang" /></label>
                <span v-if="err" role="alert" class="err">{{ err }}</span>
                <div style="display:flex;justify-content:flex-end;gap:8px"><button class="btns" @click="rejecting = null">Batal</button><button class="btnd" @click="reject(p)">Tolak pengajuan</button></div>
            </div>
        </article>
        <p v-if="!pending.length" style="margin:0;padding:24px;text-align:center;color:var(--ink-muted)">Tidak ada pengajuan yang menunggu. 👍</p>
    </section>
    <section class="card" style="padding:18px 20px;display:flex;flex-direction:column;gap:10px">
        <h2 style="margin:0;font-size:16px;font-weight:700">Riwayat keputusan</h2>
        <div style="overflow-x:auto"><table class="tbl"><thead><tr><th class="th">Waktu</th><th class="th">Pengajuan</th><th class="th num">Nominal</th><th class="th">Keputusan</th><th class="th">Oleh</th></tr></thead>
            <tbody><tr v-for="h in history" :key="h.id"><td class="td" style="white-space:nowrap">{{ datetime(h.decided_at) }}</td><td class="td">{{ h.title }}<div v-if="h.reason" style="font-size:12.5px;color:var(--danger)">Alasan: {{ h.reason }}</div></td>
                <td class="td num">{{ rp(h.amount) }}</td><td class="td"><Badge :status="h.status" /></td><td class="td">{{ h.decider?.name }}</td></tr></tbody></table></div>
    </section>
</template>
