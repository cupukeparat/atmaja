<script setup>
defineProps({ label: String, value: [String, Number], sub: String, dark: Boolean, color: String, href: String });
</script>

<template>
    <component :is="href ? 'a' : 'div'" :href="href" class="kpi" :style="[href ? 'text-decoration:none;color:inherit' : '', dark ? 'background:var(--brand);border-color:var(--brand);color:var(--on-brand)' : '']">
        <span class="kl" :style="dark ? 'color:var(--on-brand);opacity:.8' : ''">{{ label }}</span>
        <span class="kv" :style="dark ? 'color:var(--on-brand)' : color ? { color } : ''">{{ value }}</span>
        <span v-if="sub" class="ks" :style="dark ? 'color:var(--on-brand);opacity:.8' : ''">{{ sub }}</span>
    </component>
</template>
