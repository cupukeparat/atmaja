<script setup>
defineProps({ dir: String });
</script>

<template>
    <span class="badge" :style="dir === 'in' ? 'background:var(--accent-soft);color:var(--accent)' : 'background:var(--info-soft);color:var(--info)'">{{ dir === 'in' ? 'IN' : 'OUT' }}</span>
</template>
