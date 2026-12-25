<script setup>
defineProps({ label: String, value: [String, Number], sub: String, dark: Boolean, color: String, href: String });
</script>

<template>
    <component :is="href ? 'a' : 'div'" :href="href" class="kpi" :style="[href ? 'text-decoration:none;color:inherit' : '', dark ? 'background:#12355B;border-color:#12355B;color:#fff' : '']">
        <span class="kl" :style="dark ? 'color:#C9D6E6' : ''">{{ label }}</span>
        <span class="kv" :style="color ? { color } : ''">{{ value }}</span>
        <span v-if="sub" class="ks" :style="dark ? 'color:#C9D6E6' : ''">{{ sub }}</span>
    </component>
</template>
