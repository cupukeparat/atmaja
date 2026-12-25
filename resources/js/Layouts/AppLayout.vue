<script setup>
import { computed, ref, watch } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import {
    LayoutDashboard, ClipboardCheck, Users, UserPlus, FileText, GraduationCap, Receipt, CreditCard, Send, House,
    TrendingUp, TrendingDown, Percent, Landmark, BookOpen, ChartColumn, PiggyBank, Settings, LogOut, Menu, Search, Plus, Moon, Sun,
} from '@lucide/vue';

const page = usePage();
const auth = computed(() => page.props.auth || {});
const badges = computed(() => page.props.badges || {});
const can = (...roles) => auth.value.role === 'direktur' || roles.includes(auth.value.role);

const menu = computed(() => [
    { sec: 'Utama', items: [
        { href: '/', label: 'Dashboard', icon: LayoutDashboard, exact: true },
        can('keuangan') && { href: '/keuangan/persetujuan', label: 'Persetujuan Direktur', icon: ClipboardCheck, count: badges.value.approvals },
    ] },
    { sec: 'Siswa', items: [
        { href: '/siswa', label: 'Daftar siswa', icon: Users, not: '/siswa/baru' },
        { href: '/siswa/baru', label: 'Pendaftaran baru', icon: UserPlus },
        { href: '/dokumen', label: 'Dokumen & Visa', icon: FileText },
    ] },
    { sec: 'Program', items: [{ href: '/program', label: 'Program & Mitra', icon: GraduationCap, also: ['/mitra'] }] },
    can('keuangan') && { sec: 'Penagihan', items: [
        { href: '/keuangan/tagihan', label: 'Tagihan & Pembayaran', icon: Receipt, count: badges.value.overdue, also: ['/keuangan/kwitansi'] },
        { href: '/keuangan/pembayaran-online', label: 'Pembayaran online', icon: CreditCard },
        { href: '/keuangan/penerusan', label: 'Penerusan ke Kampus', icon: Send },
    ] },
    can('keuangan') && { sec: 'Keuangan', items: [
        { href: '/keuangan', label: 'Beranda Keuangan', icon: House, exact: true },
        { href: '/keuangan/pendapatan', label: 'Pendapatan', icon: TrendingUp },
        { href: '/keuangan/biaya', label: 'Biaya & Anggaran', icon: TrendingDown },
        { href: '/keuangan/komisi', label: 'Komisi Agen & Pajak', icon: Percent },
        { href: '/keuangan/kas', label: 'Kas & Bank', icon: Landmark },
        { href: '/keuangan/jurnal', label: 'Jurnal Umum', icon: BookOpen },
    ] },
    can('keuangan') && { sec: 'Laporan', items: [
        { href: '/keuangan/laporan', label: 'Laporan Keuangan', icon: ChartColumn },
        { href: '/keuangan/titipan', label: 'Dana Titipan Siswa', icon: PiggyBank },
    ] },
    can() && { sec: 'Lainnya', items: [{ href: '/pengaturan', label: 'Pengaturan', icon: Settings }] },
].filter(Boolean).map((g) => ({ ...g, items: g.items.filter(Boolean) })));

const path = computed(() => page.url.split('?')[0]);
const isActive = (it) => {
    const p = path.value;
    if (it.exact) return p === it.href;
    if (it.not && p.startsWith(it.not)) return false;
    return p === it.href || p.startsWith(it.href + '/') || (it.also || []).some((a) => p.startsWith(a));
};
const initials = (n) => (n || '?').split(' ').filter(Boolean).slice(0, 2).map((w) => w[0]).join('').toUpperCase();

// tema = palet (sage/navy) × mode (terang/gelap), disimpan per browser
const THEMES = [
    { key: 'sage', label: 'Hijau & emas', color: 'linear-gradient(135deg,#405b57 50%,#b07d12 50%)' },
    { key: 'navy', label: 'Navy & oranye', color: 'linear-gradient(135deg,#12355b 50%,#c2410c 50%)' },
];
const root = document.documentElement;
const theme = ref(root.dataset.theme || 'sage');
const mode = ref(root.dataset.mode || 'light');
const save = (k, v) => { try { localStorage.setItem(k, v); } catch {} };
const setTheme = (t) => { theme.value = t; root.dataset.theme = t; save('atmaja.theme', t); };
const setMode = (m) => { mode.value = m; root.dataset.mode = m; save('atmaja.mode', m); };
const toggleMode = () => setMode(mode.value === 'dark' ? 'light' : 'dark');

// pencarian cepat siswa
const q = ref('');
const search = () => q.value.trim() && router.get('/siswa', { q: q.value.trim() });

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
watch(path, () => (navOpen.value = false));
const today = new Date().toLocaleDateString('id-ID', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });
const logout = () => router.post('/logout');
</script>

<template>
    <div class="shell">
        <aside class="sidebar" :class="{ open: navOpen }" aria-label="Menu utama">
            <div class="profile">
                <img class="logo" src="/images/atmaja-logo-white.png" alt="Atmaja Global Edu">
                <div class="ring" aria-hidden="true"><span>{{ initials(auth.name) }}</span></div>
                <b>{{ auth.name }}</b>
                <small>{{ auth.roleLabel }}</small>
            </div>
            <nav class="nav" aria-label="Navigasi utama">
                <template v-for="g in menu" :key="g.sec">
                    <div class="nav-sec">{{ g.sec }}</div>
                    <Link v-for="it in g.items" :key="it.href" :href="it.href" :class="{ on: isActive(it) }" :aria-current="isActive(it) ? 'page' : undefined">
                        <component :is="it.icon" :size="20" :stroke-width="1.6" aria-hidden="true" />{{ it.label }}
                        <span v-if="it.count" class="count">{{ it.count }}</span>
                    </Link>
                </template>
            </nav>
            <div class="sidebar-foot">
                <div class="themes" role="group" aria-label="Pilih warna tema">
                    <span style="margin-right:auto">Warna</span>
                    <button v-for="t in THEMES" :key="t.key" class="swatch" :style="{ background: t.color }" :aria-pressed="theme === t.key" :title="t.label" :aria-label="`Warna ${t.label}`" @click="setTheme(t.key)" />
                </div>
                <div class="mode-switch" role="group" aria-label="Mode tampilan">
                    <button :aria-pressed="mode === 'light'" @click="setMode('light')"><Sun :size="15" />Terang</button>
                    <button :aria-pressed="mode === 'dark'" @click="setMode('dark')"><Moon :size="15" />Gelap</button>
                </div>
                <button class="logout" @click="logout"><LogOut :size="18" />Keluar</button>
            </div>
        </aside>
        <div v-if="navOpen" class="no-print" style="position:fixed;inset:0;background:rgba(0,0,0,.35);z-index:25" @click="navOpen = false" />

        <div class="main">
            <header class="topbar">
                <button class="icon-btn menu-btn" :aria-expanded="navOpen" aria-label="Buka menu" @click="navOpen = !navOpen"><Menu :size="20" /></button>
                <form class="search" role="search" @submit.prevent="search">
                    <Search :size="18" aria-hidden="true" />
                    <input v-model="q" type="search" placeholder="Cari siswa (nama / nomor)…" aria-label="Cari siswa">
                </form>
                <div class="spacer" />
                <span class="date hide-md">{{ today }}</span>
                <button class="icon-btn" style="width:44px;height:44px" :aria-label="mode === 'dark' ? 'Mode terang' : 'Mode gelap'" :title="mode === 'dark' ? 'Mode terang' : 'Mode gelap'" @click="toggleMode">
                    <Sun v-if="mode === 'dark'" :size="19" /><Moon v-else :size="19" />
                </button>
                <Link href="/siswa/baru" class="btnp hide-sm" style="height:44px"><Plus :size="16" />Pendaftaran</Link>
            </header>
            <main class="content page">
                <slot />
            </main>
        </div>
        <div v-if="toast" role="status" class="toast no-print" :class="{ error: toast.error }">{{ toast.msg }}</div>
    </div>
</template>
