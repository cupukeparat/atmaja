<script setup>
defineProps({ dir: String });
</script>

<template>
    <span class="badge" :style="dir === 'in' ? 'background:#FDF0E1;color:#9A4A08' : 'background:#E8F0FB;color:#1F4F8A'">{{ dir === 'in' ? 'IN' : 'OUT' }}</span>
</template>
