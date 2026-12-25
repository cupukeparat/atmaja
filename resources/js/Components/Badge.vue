<script setup>
import { computed } from 'vue';
import { STATUS } from '../lib/format';

const props = defineProps({ status: String, label: String, bg: String, fg: String });
const s = computed(() => STATUS[props.status] || [props.status, '#EEF1F5', '#3D4757']);
</script>

<template>
    <span class="badge" :style="{ background: bg || s[1], color: fg || s[2] }">{{ label || s[0] }}</span>
</template>
