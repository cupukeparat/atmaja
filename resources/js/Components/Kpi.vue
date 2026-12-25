<script setup>
defineProps({ label: String, value: [String, Number], sub: String, dark: Boolean, gold: Boolean, color: String, href: String });
</script>

<template>
    <component :is="href ? 'a' : 'div'" :href="href" class="kpi" :class="{ 'is-dark': dark, 'is-gold': gold }" :style="href ? 'text-decoration:none' : ''">
        <span class="kl">{{ label }}</span>
        <span class="kv" :style="!dark && !gold && color ? { color } : ''">{{ value }}</span>
        <span v-if="sub" class="ks">{{ sub }}</span>
    </component>
</template>
