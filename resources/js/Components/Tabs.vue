<script setup>
/** Tab dengan penanda aktif oranye (sesuai mockup). */
defineProps({ tabs: Array, modelValue: String, label: { type: String, default: 'Tampilan' } });
defineEmits(['update:modelValue']);
</script>

<template>
    <div role="tablist" :aria-label="label" style="display:flex;flex-wrap:wrap;gap:4px;border-bottom:1px solid var(--border)">
        <button v-for="t in tabs" :key="t.key" role="tab" :aria-selected="modelValue === t.key" @click="$emit('update:modelValue', t.key)"
            :style="`min-height:46px;padding:0 16px;border:0;background:transparent;font:inherit;font-size:14px;font-weight:600;cursor:pointer;margin-bottom:-1px;border-bottom:3px solid ${modelValue === t.key ? 'var(--accent);color:var(--accent)' : 'transparent;color:var(--ink-muted)'}`">
            {{ t.label }}<span v-if="t.count !== undefined" style="margin-left:6px;font-size:12px;color:var(--ink-subtle)">({{ t.count }})</span>
        </button>
    </div>
</template>
