<script setup>
import { computed, onMounted, ref, useId, watch } from 'vue';
import { Link } from '@inertiajs/vue3';
import AppIcon from './Design/AppIcon.vue';

const props = defineProps({
    label: { type: String, required: true },
    value: { type: [Number, String], required: true },
    icon: { type: String, default: 'solar:widget-2-bold-duotone' },
    href: { type: String, default: '' },
    /** 'primary' | 'gold' | 'secondary' | 'success' | 'warning' | 'error' | 'info' */
    tone: { type: String, default: 'gold' },
    delta: { type: String, default: '' },
    /** 'up' | 'down' | 'neutral' */
    deltaTone: { type: String, default: 'up' },
    /** Array of numbers for inline SVG sparkline */
    sparkline: { type: Array, default: () => [] },
    subtitle: { type: String, default: '' },
});

const uid = useId();
const sparkGradId = computed(() => `af-spark-${uid}`);

// Count-up animation for pure numeric values (respects prefers-reduced-motion)
const displayNumeric = ref(0);
const isNumeric = computed(() => typeof props.value === 'number' && Number.isFinite(props.value));

function animateValue(target) {
    if (!isNumeric.value) return;
    if (typeof window !== 'undefined' && window.matchMedia?.('(prefers-reduced-motion: reduce)').matches) {
        displayNumeric.value = target;
        return;
    }
    const start = displayNumeric.value || 0;
    const diff = target - start;
    if (diff === 0) {
        displayNumeric.value = target;
        return;
    }
    const duration = 320;
    const t0 = performance.now();
    const step = (now) => {
        const p = Math.min(1, (now - t0) / duration);
        const eased = 1 - Math.pow(1 - p, 3);
        displayNumeric.value = Math.round(start + diff * eased);
        if (p < 1) requestAnimationFrame(step);
    };
    requestAnimationFrame(step);
}

onMounted(() => {
    if (isNumeric.value) animateValue(props.value);
});
watch(() => props.value, (v) => {
    if (typeof v === 'number') animateValue(v);
});

const formattedValue = computed(() => (isNumeric.value ? displayNumeric.value.toLocaleString('en-US') : props.value));

// Compute SVG polyline + area path for sparkline
const sparkGeometry = computed(() => {
    const pts = (props.sparkline || []).map((n) => Number(n) || 0);
    if (pts.length < 2) return null;
    const w = 136;
    const h = 40;
    const min = Math.min(...pts);
    const max = Math.max(...pts);
    const range = max - min || 1;
    const coords = pts.map((v, i) => {
        const x = (i / (pts.length - 1)) * w;
        const y = h - 4 - ((v - min) / range) * (h - 8);
        return [Number(x.toFixed(1)), Number(y.toFixed(1))];
    });
    const line = coords.map(([x, y], i) => `${i === 0 ? 'M' : 'L'}${x} ${y}`).join(' ');
    const area = `${line} L${w} ${h} L0 ${h} Z`;
    return { line, area, w, h, last: coords[coords.length - 1] };
});

const iconTone = computed(() => {
    if (props.tone === 'primary' || props.tone === 'gold' || props.tone === 'secondary') return 'gold';
    if (['success', 'warning', 'error', 'info'].includes(props.tone)) return props.tone;
    return 'gold';
});
</script>

<template>
    <component
        :is="href ? Link : 'article'"
        :href="href || undefined"
        class="af-stat-card"
        :class="[`af-stat-card--${tone}`, { 'af-stat-card--link': !!href }]"
    >
        <div class="af-stat-card__top">
            <div class="af-stat-card__icon-box">
                <AppIcon :name="icon || 'solar:widget-2-bold-duotone'" :size="22" :tone="iconTone" />
            </div>
            <span v-if="delta" class="af-stat-card__delta" :class="`af-stat-card__delta--${deltaTone}`">
                <AppIcon
                    :name="deltaTone === 'down' ? 'solar:alt-arrow-down-bold-duotone' : 'solar:graph-up-bold-duotone'"
                    :size="14"
                />
                <span>{{ delta }}</span>
            </span>
        </div>

        <div class="af-stat-card__main">
            <div class="af-stat-card__info">
                <div class="af-stat-card__value numeric">{{ formattedValue }}</div>
                <div class="af-stat-card__label">{{ label }}</div>
                <div v-if="subtitle" class="af-stat-card__subtitle">{{ subtitle }}</div>
            </div>

            <div v-if="sparkGeometry" class="af-stat-card__spark" aria-hidden="true">
                <svg :viewBox="`0 0 ${sparkGeometry.w} ${sparkGeometry.h}`" fill="none">
                    <defs>
                        <linearGradient :id="sparkGradId" x1="0" y1="0" x2="0" y2="1">
                            <stop offset="0%" stop-color="#F2BD68" stop-opacity="0.34" />
                            <stop offset="100%" stop-color="#F2BD68" stop-opacity="0.0" />
                        </linearGradient>
                    </defs>
                    <path :d="sparkGeometry.area" :fill="`url(#${sparkGradId})`" />
                    <path
                        :d="sparkGeometry.line"
                        stroke="#F2BD68"
                        stroke-width="2.2"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                    />
                    <circle
                        v-if="sparkGeometry.last"
                        :cx="sparkGeometry.last[0]"
                        :cy="sparkGeometry.last[1]"
                        r="3"
                        fill="#F7D399"
                    />
                </svg>
            </div>
        </div>
    </component>
</template>

<style scoped>
.af-stat-card {
    position: relative;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    gap: 14px;
    padding: 20px 22px;
    border-radius: var(--r-xl, 24px);
    background: radial-gradient(120% 100% at 100% 0%, rgba(229, 164, 68, 0.12) 0%, transparent 58%),
                var(--grad-petrol-card);
    border: 1px solid var(--af-border);
    box-shadow: var(--shadow-card);
    color: var(--af-text);
    text-decoration: none;
    overflow: hidden;
    min-inline-size: 0;
    transition: transform var(--dur-normal, 200ms) var(--ease-out),
                border-color var(--dur-normal, 200ms) var(--ease-out),
                box-shadow var(--dur-normal, 200ms) var(--ease-out);
}

.v-theme--light .af-stat-card {
    background: radial-gradient(120% 100% at 100% 0%, rgba(229, 164, 68, 0.10) 0%, transparent 58%),
                #FFFFFF;
}

.af-stat-card--link:hover {
    transform: translateY(-3px);
    border-color: var(--border-gold-strong);
    box-shadow: var(--shadow-card-hover);
}

.af-stat-card__top {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
}

.af-stat-card__icon-box {
    display: grid;
    place-items: center;
    inline-size: 44px;
    block-size: 44px;
    border-radius: 14px;
    background: rgba(242, 189, 104, 0.13);
    border: 1px solid rgba(242, 189, 104, 0.28);
    flex-shrink: 0;
}

.af-stat-card__delta {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    padding: 4px 10px;
    border-radius: var(--r-pill, 9999px);
    font-size: 0.75rem;
    font-weight: 700;
}

.af-stat-card__delta--up {
    background: rgba(122, 217, 166, 0.14);
    border: 1px solid rgba(122, 217, 166, 0.34);
    color: var(--af-success);
}

.af-stat-card__delta--down {
    background: rgba(246, 184, 181, 0.14);
    border: 1px solid rgba(246, 184, 181, 0.34);
    color: var(--af-error);
}

.af-stat-card__delta--neutral {
    background: rgba(242, 189, 104, 0.14);
    border: 1px solid rgba(242, 189, 104, 0.3);
    color: var(--af-amber-300);
}

.af-stat-card__main {
    display: flex;
    align-items: flex-end;
    justify-content: space-between;
    gap: 12px;
    min-inline-size: 0;
}

.af-stat-card__info {
    min-inline-size: 0;
}

.af-stat-card__value {
    font-family: var(--font-display);
    font-size: clamp(1.5rem, 2vw, 1.95rem);
    font-weight: 800;
    line-height: 1.15;
    color: var(--af-text);
    letter-spacing: -0.01em;
    white-space: nowrap;
}

.af-stat-card__label {
    margin-block-start: 4px;
    font-size: 0.875rem;
    font-weight: 600;
    color: var(--af-text-muted);
}

.af-stat-card__subtitle {
    margin-block-start: 2px;
    font-size: 0.76rem;
    font-weight: 500;
    color: var(--af-text-subtle);
}

.af-stat-card__spark {
    inline-size: 112px;
    block-size: 38px;
    flex-shrink: 0;
}

.af-stat-card__spark svg {
    display: block;
    inline-size: 100%;
    block-size: 100%;
    overflow: visible;
}
</style>
