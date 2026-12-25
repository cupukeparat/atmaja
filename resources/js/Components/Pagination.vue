<script setup>
import { Link } from '@inertiajs/vue3';

defineProps({ meta: Object });
</script>

<template>
    <nav v-if="meta && meta.last_page > 1" aria-label="Halaman" style="display:flex;flex-wrap:wrap;gap:6px;align-items:center;justify-content:space-between">
        <span style="font-size:13px;color:#5B6678">{{ meta.from }}–{{ meta.to }} dari {{ meta.total }}</span>
        <div style="display:flex;gap:4px;flex-wrap:wrap">
            <template v-for="(l, i) in meta.links" :key="i">
                <Link v-if="l.url" :href="l.url" preserve-scroll class="btnx" :style="l.active ? 'background:#12355B;color:#fff;border-color:#12355B' : ''"><span v-html="l.label" /></Link>
                <span v-else class="btnx" style="opacity:.45" v-html="l.label" />
            </template>
        </div>
    </nav>
</template>
