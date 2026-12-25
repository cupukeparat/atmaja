<script setup>
import { computed, ref, watch } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';

const page = usePage();
const auth = computed(() => page.props.auth || {});
const badges = computed(() => page.props.badges || {});
const can = (...roles) => auth.value.role === 'direktur' || roles.includes(auth.value.role);

const ICON = {
    dash: '<rect x="3" y="3" width="7" height="9" rx="1.5"/><rect x="14" y="3" width="7" height="5" rx="1.5"/><rect x="14" y="12" width="7" height="9" rx="1.5"/><rect x="3" y="16" width="7" height="5" rx="1.5"/>',
    check: '<path d="M9 11l3 3 8-8"/><path d="M20 12v7a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h9"/>',
    users: '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20a6.5 6.5 0 0 1 13 0"/><path d="M16 4.5a3.5 3.5 0 0 1 0 7M21.5 20a6.5 6.5 0 0 0-4-6"/>',
    plus: '<circle cx="12" cy="12" r="9"/><path d="M12 8v8M8 12h8"/>',
    grad: '<path d="M2 9l10-5 10 5-10 5z"/><path d="M6 11v5c3 2.5 9 2.5 12 0v-5"/>',
    doc: '<path d="M14 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9z"/><path d="M14 3v6h6"/>',
    bill: '<path d="M6 3h12v18l-3-2-3 2-3-2-3 2z"/><path d="M9 8h6M9 12h6"/>',
    card: '<rect x="2.5" y="5" width="19" height="14" rx="2"/><path d="M2.5 10h19"/>',
    send: '<path d="M22 2L11 13"/><path d="M22 2l-7 20-4-9-9-4z"/>',
    home: '<path d="M3 11l9-7 9 7v9a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1z"/>',
    up: '<path d="M4 17l6-6 4 4 6-7"/><path d="M14 8h6v6"/>',
    down: '<path d="M4 7l6 6 4-4 6 7"/><path d="M14 16h6v-6"/>',
    pct: '<path d="M19 5L5 19"/><circle cx="7" cy="7" r="2.5"/><circle cx="17" cy="17" r="2.5"/>',
    bank: '<path d="M3 10l9-6 9 6"/><path d="M5 10v8M9.5 10v8M14.5 10v8M19 10v8M3 21h18"/>',
    book: '<path d="M5 4h11a3 3 0 0 1 3 3v13H8a3 3 0 0 1-3-3z"/><path d="M5 17a3 3 0 0 1 3-3h11"/>',
    chart: '<path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/>',
    safe: '<rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="12" cy="12" r="3.5"/>',
    gear: '<path d="M4 6h10M4 12h4M12 12h8M4 18h12"/><circle cx="16" cy="6" r="2"/><circle cx="10" cy="12" r="2"/><circle cx="18" cy="18" r="2"/>',
};

const menu = computed(() => [
    { group: 'Utama', items: [
        { href: '/', label: 'Dashboard', icon: 'dash', exact: true },
        can('keuangan') && { href: '/keuangan/persetujuan', label: 'Persetujuan Direktur', icon: 'check', badge: badges.value.approvals },
    ] },
    { group: 'Siswa', items: [
        { href: '/siswa', label: 'Daftar siswa', icon: 'users', not: '/siswa/baru' },
        { href: '/siswa/baru', label: 'Pendaftaran baru', icon: 'plus' },
        { href: '/dokumen', label: 'Dokumen & Visa', icon: 'doc' },
    ] },
    { group: 'Program', items: [{ href: '/program', label: 'Program & Mitra', icon: 'grad', also: ['/mitra'] }] },
    can('keuangan') && { group: 'Penagihan', items: [
        { href: '/keuangan/tagihan', label: 'Tagihan & Pembayaran', icon: 'bill', badge: badges.value.overdue, also: ['/keuangan/kwitansi'] },
        { href: '/keuangan/pembayaran-online', label: 'Pembayaran online (Xendit)', icon: 'card' },
        { href: '/keuangan/penerusan', label: 'Penerusan ke Kampus', icon: 'send' },
    ] },
    can('keuangan') && { group: 'Keuangan', items: [
        { href: '/keuangan', label: 'Beranda Keuangan', icon: 'home', exact: true },
        { href: '/keuangan/pendapatan', label: 'Pendapatan', icon: 'up' },
        { href: '/keuangan/biaya', label: 'Biaya & Anggaran', icon: 'down' },
        { href: '/keuangan/komisi', label: 'Komisi Agen & Pajak', icon: 'pct' },
        { href: '/keuangan/kas', label: 'Kas & Bank', icon: 'bank' },
        { href: '/keuangan/jurnal', label: 'Jurnal Umum', icon: 'book' },
    ] },
    can('keuangan') && { group: 'Laporan', items: [
        { href: '/keuangan/laporan', label: 'Laba Rugi · Neraca · Arus Kas', icon: 'chart' },
        { href: '/keuangan/titipan', label: 'Dana Titipan Siswa', icon: 'safe' },
    ] },
    can() && { group: 'Lainnya', items: [{ href: '/pengaturan', label: 'Pengaturan', icon: 'gear' }] },
].filter(Boolean).map((g) => ({ ...g, items: g.items.filter(Boolean) })));

const path = computed(() => page.url.split('?')[0]);
const isActive = (it) => {
    const p = path.value;
    if (it.exact) return p === it.href;
    if (it.not && p.startsWith(it.not)) return false;
    return p === it.href || p.startsWith(it.href + '/') || (it.also || []).some((a) => p.startsWith(a));
};

const toast = ref(null);
let timer;
watch(() => page.props.flash, (f) => {
    const msg = f?.success || f?.error;
    if (!msg) return;
    toast.value = { msg, error: !!f.error };
    clearTimeout(timer);
    timer = setTimeout(() => (toast.value = null), 3500);
}, { immediate: true, deep: true });

const navOpen = ref(false);
const logout = () => router.post('/logout');
</script>

<template>
    <div style="min-height:100vh;display:flex;flex-wrap:wrap;background:#F4F6F9">
        <button class="no-print lg:hidden" @click="navOpen = !navOpen" :aria-expanded="navOpen" style="position:fixed;top:12px;left:12px;z-index:30;height:40px;padding:0 12px;border-radius:10px;border:0;background:#0F2A47;color:#fff;font:inherit;font-weight:700">Menu</button>
        <nav aria-label="Menu utama" :class="navOpen ? '' : 'max-lg:hidden'"
            style="flex:1 1 248px;max-width:280px;background:#0F2A47;padding:20px 14px;display:flex;flex-direction:column;gap:2px;box-sizing:border-box;min-height:100vh">
            <div style="display:flex;flex-direction:column;gap:8px;padding:4px 10px 8px">
                <img src="/images/atmaja-logo-white.png" alt="Atmaja Global Edu" style="width:168px;height:auto;display:block">
                <span style="color:#A9BBD0;font-size:12px">Sistem Manajemen</span>
            </div>
            <template v-for="g in menu" :key="g.group">
                <span style="display:block;padding:14px 12px 4px;font-size:11px;font-weight:700;letter-spacing:.06em;color:#8FA3BC">{{ g.group.toUpperCase() }}</span>
                <Link v-for="it in g.items" :key="it.href" :href="it.href" :aria-current="isActive(it) ? 'page' : undefined" class="navlink" :class="{ on: isActive(it) }" @click="navOpen = false">
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true" v-html="ICON[it.icon]" />
                    {{ it.label }}
                    <span v-if="it.badge" style="margin-left:auto;min-width:20px;height:20px;padding:0 6px;box-sizing:border-box;border-radius:10px;background:#EA580C;color:#fff;font-size:11px;font-weight:800;display:inline-flex;align-items:center;justify-content:center">{{ it.badge }}</span>
                </Link>
            </template>
            <div style="margin-top:auto;padding:16px 8px 0;border-top:1px solid rgba(255,255,255,.12);display:flex;align-items:center;gap:10px">
                <span aria-hidden="true" style="width:36px;height:36px;border-radius:18px;background:#EA580C;color:#fff;display:inline-flex;align-items:center;justify-content:center;font-weight:800">{{ (auth.name || '?').slice(0, 1) }}</span>
                <div style="display:flex;flex-direction:column;min-width:0;flex:1">
                    <span style="color:#fff;font-size:13.5px;font-weight:700;overflow:hidden;text-overflow:ellipsis;white-space:nowrap">{{ auth.name }}</span>
                    <span style="color:#A9BBD0;font-size:12px">{{ auth.roleLabel }}</span>
                </div>
                <button @click="logout" style="border:0;background:transparent;color:#C9D6E6;font:inherit;font-size:12.5px;font-weight:600;cursor:pointer;text-decoration:underline">Keluar</button>
            </div>
        </nav>
        <main style="flex:999 1 560px;min-width:0;padding:24px 32px 48px;box-sizing:border-box" class="page max-lg:pt-16">
            <slot />
        </main>
        <div v-if="toast" role="status" class="no-print" :style="`position:fixed;right:24px;bottom:24px;z-index:40;background:${toast.error ? '#A3261B' : '#0F1B2D'};color:#fff;padding:12px 16px;border-radius:10px;font-size:14px;font-weight:600;box-shadow:0 6px 20px rgba(15,27,45,.25);max-width:420px`">{{ toast.msg }}</div>
    </div>
</template>

<style>
.navlink { display: flex; align-items: center; gap: 10px; min-height: 38px; padding: 0 12px; border-radius: 9px; color: #C9D6E6; text-decoration: none; font-size: 13.5px; font-weight: 500; }
.navlink:hover { background: rgba(255, 255, 255, .08); color: #fff; }
.navlink.on { background: rgba(255, 255, 255, .12); color: #fff; }
</style>
