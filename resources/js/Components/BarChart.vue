<script setup>
/**
 * Grafik batang sederhana (SVG, tanpa library).
 * series: [{ name, color, values: number[] }] ; labels: string[] ; stacked: boolean ; line: number (garis target)
 * Selalu disertai tombol "Tabel" untuk aksesibilitas.
 */
import { computed, ref } from 'vue';
import { short, rp } from '../lib/format';

const props = defineProps({ labels: Array, series: Array, stacked: Boolean, height: { type: Number, default: 220 }, line: Number, lineLabel: String, title: String });
const view = ref('chart');
const hover = ref(null);
const W = 720, P = { l: 56, r: 12, t: 12, b: 28 };
const max = computed(() => {
    const vals = props.labels.map((_, i) => props.stacked
        ? props.series.reduce((a, s) => a + Math.max(0, s.values[i] || 0), 0)
        : Math.max(...props.series.map((s) => s.values[i] || 0)));
    return Math.max(1, ...vals, props.line || 0) * 1.1;
});
const ih = computed(() => props.height - P.t - P.b);
const slot = computed(() => (W - P.l - P.r) / props.labels.length);
const y = (v) => P.t + ih.value - (v / max.value) * ih.value;
const bars = computed(() => {
    const out = [];
    const n = props.series.length;
    props.labels.forEach((_, i) => {
        let acc = 0;
        props.series.forEach((s, k) => {
            const v = Math.max(0, s.values[i] || 0);
            const bw = props.stacked ? slot.value * 0.56 : (slot.value * 0.7) / n;
            const x = P.l + i * slot.value + (props.stacked ? slot.value * 0.22 : slot.value * 0.15 + k * bw);
            const top = props.stacked ? y(acc + v) : y(v);
            const bottom = props.stacked ? y(acc) : y(0);
            out.push({ x, w: Math.max(2, bw - 2), y: top, h: Math.max(0, bottom - top), color: s.color, i, k, v });
            acc += v;
        });
    });
    return out;
});
const ticks = computed(() => [0, 0.25, 0.5, 0.75, 1].map((f) => max.value * f / 1.1));
</script>

<template>
    <div style="display:flex;flex-direction:column;gap:10px">
        <div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:8px">
            <div style="display:flex;flex-wrap:wrap;gap:14px;font-size:12.5px;color:var(--ink-muted)">
                <span v-for="s in series" :key="s.name" style="display:inline-flex;align-items:center;gap:6px"><span :style="`width:10px;height:10px;border-radius:3px;background:${s.color}`" />{{ s.name }}</span>
                <span v-if="line" style="display:inline-flex;align-items:center;gap:6px"><span style="width:14px;border-top:2px dashed var(--ink)" />{{ lineLabel || 'Target' }}</span>
            </div>
            <div role="group" aria-label="Tampilan grafik" style="display:inline-flex;gap:2px;padding:3px;background:var(--surface-200);border-radius:10px">
                <button v-for="v in [['chart', 'Grafik'], ['table', 'Tabel']]" :key="v[0]" :aria-pressed="view === v[0]" @click="view = v[0]"
                    :style="`min-height:30px;padding:0 12px;border:0;border-radius:8px;font:inherit;font-size:12.5px;font-weight:600;cursor:pointer;${view === v[0] ? 'background:var(--surface-100);color:var(--brand)' : 'background:transparent;color:var(--ink-muted)'}`">{{ v[1] }}</button>
            </div>
        </div>
        <div v-if="view === 'chart'" style="position:relative">
            <svg :viewBox="`0 0 ${W} ${height}`" width="100%" role="img" :aria-label="title || 'Grafik'">
                <g v-for="t in ticks" :key="t">
                    <line :x1="P.l" :x2="W - P.r" :y1="y(t)" :y2="y(t)" stroke="var(--surface-200)" />
                    <text :x="P.l - 6" :y="y(t) + 4" text-anchor="end" font-size="10.5" fill="var(--ink-muted)">{{ short(t).replace('Rp ', '') }}</text>
                </g>
                <rect v-for="(b, n) in bars" :key="n" :x="b.x" :y="b.y" :width="b.w" :height="b.h" :style="{ fill: b.color }" rx="4"
                    @mouseenter="hover = b" @mouseleave="hover = null" :opacity="hover && hover.i !== b.i ? 0.55 : 1" />
                <line v-if="line" :x1="P.l" :x2="W - P.r" :y1="y(line)" :y2="y(line)" stroke="var(--ink)" stroke-dasharray="5 4" stroke-width="1.5" />
                <text v-for="(l, i) in labels" :key="l" :x="P.l + i * slot + slot / 2" :y="height - 8" text-anchor="middle" font-size="11" fill="var(--ink-muted)">{{ l }}</text>
            </svg>
            <div v-if="hover" style="position:absolute;top:4px;right:8px;background:var(--ink);color:var(--surface-100);border-radius:8px;padding:6px 10px;font-size:12.5px;pointer-events:none">
                {{ labels[hover.i] }} · {{ series[hover.k].name }}: <b>{{ rp(hover.v) }}</b>
            </div>
        </div>
        <div v-else style="overflow-x:auto">
            <table class="tbl"><thead><tr><th class="th">Periode</th><th v-for="s in series" :key="s.name" class="th num">{{ s.name }}</th></tr></thead>
                <tbody><tr v-for="(l, i) in labels" :key="l"><td class="td">{{ l }}</td><td v-for="s in series" :key="s.name" class="td num">{{ rp(s.values[i] || 0) }}</td></tr></tbody></table>
        </div>
    </div>
</template>
