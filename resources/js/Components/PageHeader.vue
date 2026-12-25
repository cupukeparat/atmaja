<script setup>
import { Head } from '@inertiajs/vue3';

defineProps({ title: String, subtitle: String, crumbs: { type: Array, default: () => [] } });
</script>

<template>
    <Head :title="title" />
    <p v-if="crumbs.length" style="margin:0;font-size:13px;color:var(--ink-muted)">
        <template v-for="(c, i) in crumbs" :key="i">{{ c }} / </template>
        <span style="color:var(--ink);font-weight:600">{{ title }}</span>
    </p>
    <header style="display:flex;flex-wrap:wrap;align-items:flex-end;justify-content:space-between;gap:16px;margin-top:-12px">
        <div style="display:flex;flex-direction:column;gap:4px">
            <h1 style="margin:0;font-size:24px;line-height:32px;font-weight:700;letter-spacing:-.01em">{{ title }}</h1>
            <p v-if="subtitle" style="margin:0;font-size:14px;color:var(--ink-muted);max-width:760px">{{ subtitle }}</p>
        </div>
        <div class="no-print" style="display:flex;flex-wrap:wrap;gap:8px"><slot name="actions" /></div>
    </header>
</template>
