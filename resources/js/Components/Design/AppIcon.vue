<script setup>
import { computed } from 'vue';
import { ICON_REGISTRY, DIRECTIONAL_ICONS } from './iconRegistry';

const props = defineProps({
    /** Iconify name (e.g. 'solar:widget-2-bold-duotone', 'lucide:search') or raw SVG path ('M...') */
    name: { type: String, required: true },
    /** Size in px or preset ('xs' | 'sm' | 'md' | 'lg' | 'xl') */
    size: { type: [Number, String], default: 20 },
    /** Semantic tone ('inherit' | 'gold' | 'primary' | 'muted' | 'success' | 'warning' | 'error' | 'info') */
    tone: { type: String, default: 'inherit' },
    /** Animated variant ('none' | 'pulse' | 'float' | 'spin' | 'pop') */
    animated: { type: String, default: 'none' },
    /** Explicitly override automatic RTL flipping */
    flipRtl: { type: Boolean, default: undefined },
});

const sizeMap = { xs: 14, sm: 18, md: 20, lg: 24, xl: 32 };
const pxSize = computed(() => sizeMap[props.size] ?? (Number(props.size) || 20));

const iconComponent = computed(() => ICON_REGISTRY[props.name] || null);
const isRawSvgPath = computed(() => !iconComponent.value && /^[Mm]\s*[\d.-]/.test(props.name));
const shouldFlipRtl = computed(() =>
    props.flipRtl !== undefined ? props.flipRtl : DIRECTIONAL_ICONS.has(props.name),
);
</script>

<template>
    <span
        class="af-icon"
        :class="[
            `af-icon--tone-${tone}`,
            animated !== 'none' ? `af-icon--anim-${animated}` : '',
            { 'flip-rtl': shouldFlipRtl },
        ]"
        :style="{ inlineSize: `${pxSize}px`, blockSize: `${pxSize}px`, fontSize: `${pxSize}px` }"
        aria-hidden="true"
    >
        <component
            :is="iconComponent"
            v-if="iconComponent"
            :width="pxSize"
            :height="pxSize"
            class="af-icon__svg"
        />
        <svg
            v-else-if="isRawSvgPath"
            xmlns="http://www.w3.org/2000/svg"
            viewBox="0 0 24 24"
            :width="pxSize"
            :height="pxSize"
            fill="currentColor"
            class="af-icon__svg"
        >
            <path :d="name" />
        </svg>
        <svg
            v-else
            xmlns="http://www.w3.org/2000/svg"
            viewBox="0 0 24 24"
            :width="pxSize"
            :height="pxSize"
            fill="none"
            stroke="currentColor"
            stroke-width="2"
            class="af-icon__svg"
        >
            <circle cx="12" cy="12" r="9" opacity="0.4" />
            <circle cx="12" cy="12" r="3" fill="currentColor" />
        </svg>
    </span>
</template>

<style scoped>
.af-icon {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    line-height: 1;
    vertical-align: middle;
    transition: transform var(--dur-fast, 120ms) var(--ease-out),
                color var(--dur-fast, 120ms) var(--ease-out);
}

.af-icon__svg {
    display: block;
    inline-size: 100%;
    block-size: 100%;
}

/* Tones */
.af-icon--tone-inherit { color: currentColor; }
.af-icon--tone-gold,
.af-icon--tone-primary { color: var(--af-amber-400); }
.af-icon--tone-muted { color: var(--af-text-muted, #B8C9D1); }
.af-icon--tone-success { color: var(--af-success, #7AD9A6); }
.af-icon--tone-warning { color: var(--af-warning, #F7D399); }
.af-icon--tone-error { color: var(--af-error, #F6B8B5); }
.af-icon--tone-info { color: var(--af-info, #7BC3E0); }

/* Animated Variants (compositor only: transform / opacity) */
.af-icon--anim-pulse {
    animation: af-icon-pulse 2.4s var(--ease-in-out) infinite;
}
.af-icon--anim-float {
    animation: af-icon-float 3s var(--ease-in-out) infinite;
}
.af-icon--anim-spin {
    animation: af-icon-spin 1.2s linear infinite;
}
.af-icon--anim-pop:hover {
    transform: scale(1.14);
}

@keyframes af-icon-pulse {
    0%, 100% { transform: scale(1); opacity: 1; }
    50% { transform: scale(1.1); opacity: 0.82; }
}

@keyframes af-icon-float {
    0%, 100% { transform: translateY(0); }
    50% { transform: translateY(-3px); }
}

@keyframes af-icon-spin {
    to { transform: rotate(360deg); }
}

@media (prefers-reduced-motion: reduce) {
    .af-icon--anim-pulse,
    .af-icon--anim-float,
    .af-icon--anim-spin {
        animation: none !important;
    }
}
</style>
