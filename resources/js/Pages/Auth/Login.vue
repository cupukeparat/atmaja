<script setup>
import { Head, useForm } from '@inertiajs/vue3';

defineOptions({ layout: null });
defineProps({ loggedOut: Boolean });
const form = useForm({ email: '', password: '', remember: true });
const submit = () => form.post('/login', { onFinish: () => form.reset('password') });
</script>

<template>
    <Head title="Masuk" />
    <div style="min-height:100vh;display:flex;flex-wrap:wrap;background:#F4F6F9">
        <section style="flex:1 1 420px;background:var(--sidebar);color:#fff;padding:48px;border-radius:0 32px 32px 0;display:flex;flex-direction:column;justify-content:space-between;gap:32px;box-sizing:border-box">
            <img src="/images/atmaja-logo-white.png" alt="Atmaja Global Edu" style="width:200px;height:auto">
            <div style="display:flex;flex-direction:column;gap:12px;max-width:440px">
                <h1 style="margin:0;font-size:32px;font-weight:800;letter-spacing:-.02em;line-height:1.2;color:#fff">Sistem Manajemen Outbound &amp; Inbound</h1>
                <p style="margin:0;color:#C9D6E6;font-size:15px;line-height:1.6">Siswa, dokumen &amp; visa, program &amp; mitra, tagihan, dana titipan, dan laporan keuangan dalam satu tempat.</p>
            </div>
            <span style="color:#8FA3BC;font-size:12.5px">PT Atmaja Perkasa International · Jakarta</span>
        </section>
        <section style="flex:1 1 420px;display:flex;align-items:center;justify-content:center;padding:32px;box-sizing:border-box">
            <form @submit.prevent="submit" class="card" style="width:100%;max-width:400px;padding:28px;display:flex;flex-direction:column;gap:16px">
                <h2 style="margin:0;font-size:22px;font-weight:800">Masuk</h2>
                <p v-if="loggedOut" role="status" style="margin:0;padding:10px 12px;border-radius:10px;background:var(--success-soft);color:var(--success);font-size:13.5px;font-weight:600">Anda sudah keluar dengan aman.</p>
                <label class="fl">Email<input v-model="form.email" type="email" class="in" autocomplete="username" required autofocus></label>
                <label class="fl">Kata sandi<input v-model="form.password" type="password" class="in" autocomplete="current-password" required></label>
                <span v-if="form.errors.email" role="alert" class="err">{{ form.errors.email }}</span>
                <label style="display:flex;align-items:center;gap:8px;font-size:13.5px;color:var(--ink-muted)"><input v-model="form.remember" type="checkbox"> Ingat saya di perangkat ini</label>
                <button class="btnp" style="justify-content:center;height:44px" :disabled="form.processing">{{ form.processing ? 'Memeriksa…' : 'Masuk' }}</button>
            </form>
        </section>
    </div>
</template>
