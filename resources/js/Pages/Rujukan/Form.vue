<script setup>
import { Head, useForm } from '@inertiajs/vue3';

defineOptions({ layout: null });
const props = defineProps({ partner: Object, programs: Array, sent: Boolean });
const form = useForm({ name: '', phone: '', email: '', city: '', program_id: '', interest: '', consent: false, website: '' });
const submit = () => form.post(`/rujukan/${props.partner.referral_code}`, { onSuccess: () => form.reset() });
</script>

<template>
    <Head title="Form rujukan" />
    <div style="min-height:100vh;background:var(--surface-0);display:flex;flex-direction:column;align-items:center;padding:0 16px 40px">
        <header style="width:100%;background:var(--brand-strong);display:flex;justify-content:center;padding:18px 0;margin:0 -16px 24px"><img src="/images/atmaja-logo-white.png" alt="Atmaja Global Edu" style="height:40px"></header>
        <main class="card" style="width:100%;max-width:560px;padding:24px;display:flex;flex-direction:column;gap:14px;box-sizing:border-box">
            <h1 style="margin:0;font-size:22px;font-weight:800">Konsultasi studi gratis</h1>
            <p style="margin:0;color:var(--ink-muted);font-size:14px">Dirujuk oleh <b>{{ partner.name }}</b>. Isi data di bawah, konselor Atmaja Global Edu akan menghubungi via WhatsApp.</p>
            <p v-if="sent" role="status" style="margin:0;padding:12px;border-radius:10px;background:var(--success-soft);color:var(--success);font-weight:600">Terima kasih! Data sudah kami terima. Konselor akan menghubungi dalam 1×24 jam kerja.</p>
            <form v-else style="display:flex;flex-direction:column;gap:12px" @submit.prevent="submit">
                <label class="fl">Nama lengkap *<input v-model="form.name" class="in" required><span v-if="form.errors.name" class="err">{{ form.errors.name }}</span></label>
                <label class="fl">No. WhatsApp *<input v-model="form.phone" class="in" inputmode="tel" required placeholder="08…"><span v-if="form.errors.phone" class="err">{{ form.errors.phone }}</span></label>
                <label class="fl">Email<input v-model="form.email" type="email" class="in"></label>
                <label class="fl">Kota<input v-model="form.city" class="in"></label>
                <label class="fl">Program yang diminati<select v-model="form.program_id" class="in"><option value="">Belum tahu</option><option v-for="p in programs" :key="p.id" :value="p.id">{{ p.name }}</option></select></label>
                <label class="fl">Pertanyaan / minat<input v-model="form.interest" class="in" placeholder="Mis. kuliah teknik di Malaysia"></label>
                <input v-model="form.website" class="sr" tabindex="-1" autocomplete="off" aria-hidden="true">
                <label style="display:flex;gap:8px;align-items:flex-start;font-size:13.5px;color:var(--ink-muted)"><input v-model="form.consent" type="checkbox" style="margin-top:3px"> Saya setuju Atmaja Global Edu menghubungi saya dan menyimpan data ini untuk keperluan konsultasi.</label>
                <span v-if="form.errors.consent" class="err">{{ form.errors.consent }}</span>
                <button class="btnp" style="justify-content:center;height:44px" :disabled="form.processing">Kirim</button>
            </form>
        </main>
    </div>
</template>
