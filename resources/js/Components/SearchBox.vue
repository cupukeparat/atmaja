<script setup>
import { ref, watch } from 'vue';
import { router } from '@inertiajs/vue3';

const props = defineProps({ modelValue: String, placeholder: { type: String, default: 'Cari…' }, param: { type: String, default: 'q' }, extra: { type: Object, default: () => ({}) } });
const q = ref(props.modelValue || '');
let t;
watch(q, (v) => {
    clearTimeout(t);
    t = setTimeout(() => router.get(window.location.pathname, { ...props.extra, [props.param]: v || undefined }, { preserveState: true, preserveScroll: true, replace: true }), 350);
});
</script>

<template>
    <label style="display:flex;align-items:center;gap:8px;height:38px;padding:0 12px;border:1px solid var(--border-strong);border-radius:10px;color:var(--ink-muted);min-width:240px;background:var(--surface-100)">
        <span class="sr">{{ placeholder }}</span>
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="11" cy="11" r="7" /><path d="m20 20-3.5-3.5" /></svg>
        <input v-model="q" type="search" :placeholder="placeholder" style="border:0;outline:none;font:inherit;font-size:14px;flex:1;min-width:0;background:transparent">
    </label>
</template>
