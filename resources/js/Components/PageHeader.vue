<script setup>
import { Head } from '@inertiajs/vue3';

defineProps({ title: String, subtitle: String, crumbs: { type: Array, default: () => [] } });
</script>

<template>
    <Head :title="title" />
    <p v-if="crumbs.length" style="margin:0;font-size:13px;color:#5B6678">
        <template v-for="(c, i) in crumbs" :key="i">{{ c }} / </template>
        <span style="color:#0F1B2D;font-weight:600">{{ title }}</span>
    </p>
    <header style="display:flex;flex-wrap:wrap;align-items:flex-end;justify-content:space-between;gap:16px;margin-top:-8px">
        <div style="display:flex;flex-direction:column;gap:4px">
            <h1 style="margin:0;font-size:26px;font-weight:800;letter-spacing:-.02em">{{ title }}</h1>
            <p v-if="subtitle" style="margin:0;font-size:14px;color:#5B6678;max-width:760px">{{ subtitle }}</p>
        </div>
        <div class="no-print" style="display:flex;flex-wrap:wrap;gap:8px"><slot name="actions" /></div>
    </header>
</template>
