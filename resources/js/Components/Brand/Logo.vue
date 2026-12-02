<script setup>
import { computed } from 'vue';

const props = defineProps({
    /**
     * 'gold' | 'auto' (official Sharpefy electric violet + theme-aware stem),
     * 'mono' (single-colour currentColor),
     * 'navy' (official deep midnight #090524 stem on light surfaces),
     * 'light' (crisp white stem on dark surfaces)
     */
    variant: { type: String, default: 'gold' },
    /** Square size in px */
    size: { type: [Number, String], default: 36 },
    /** Show text caption beside the geometric Sharpefy mark */
    showCaption: { type: Boolean, default: false },
    title: { type: String, default: '' },
    subtitle: { type: String, default: '' },
    animated: { type: Boolean, default: false },
});

const sizePx = computed(() => Number(props.size) || 36);

const stemFill = computed(() => {
    if (props.variant === 'navy') return '#090524';
    if (props.variant === 'light') return '#FFFFFF';
    if (props.variant === 'mono') return 'currentColor';
    return 'var(--af-text, #FFFFFF)';
});

const violetFill = computed(() => {
    if (props.variant === 'mono') return 'currentColor';
    return '#6C63FF';
});
</script>

<template>
    <span class="af-logo" :class="[`af-logo--${variant}`, { 'af-logo--animated': animated }]">
        <span class="af-logo__mark-wrap" :style="{ inlineSize: `${sizePx}px`, blockSize: `${sizePx}px` }">
            <svg
                xmlns="http://www.w3.org/2000/svg"
                viewBox="0 0 64 64"
                :width="sizePx"
                :height="sizePx"
                fill="none"
                class="af-logo__svg"
                aria-hidden="true"
                focusable="false"
            >
                <!-- Top electric-violet bar -->
                <path class="af-logo__piece af-logo__piece--1" d="M16 18.5L48 4V11.5L16 26V18.5Z" :fill="violetFill" />
                <!-- Core stem -->
                <path class="af-logo__piece af-logo__piece--2" d="M16 29L48 14.5V22L24 33V55.5L16 60V29Z" :fill="stemFill" />
                <!-- Bottom-right electric-violet play chevron -->
                <path class="af-logo__piece af-logo__piece--3" d="M27.5 34.8L34 31.8L48 39.8V47.3L26.5 58V50.4L39.6 43.7L27.5 36.8V34.8Z" :fill="violetFill" />
            </svg>
        </span>
        <span v-if="showCaption && (title || subtitle)" class="af-logo__caption">
            <span v-if="title" class="af-logo__title">{{ title }}</span>
            <span v-if="subtitle" class="af-logo__subtitle">{{ subtitle }}</span>
        </span>
    </span>
</template>

<style scoped>
.af-logo {
    display: inline-flex;
    align-items: center;
    gap: 10px;
    user-select: none;
    text-decoration: none;
}

.af-logo__mark-wrap {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}

.af-logo__svg {
    display: block;
    inline-size: 100%;
    block-size: 100%;
    overflow: visible;
    filter: drop-shadow(0 6px 16px rgba(108, 99, 255, 0.30));
}

.af-logo__caption {
    display: flex;
    flex-direction: column;
    min-inline-size: 0;
}

.af-logo__title {
    font-family: var(--font-display);
    font-size: 1.05rem;
    font-weight: 800;
    line-height: 1.25;
    color: var(--af-text, #F4F3FF);
    white-space: nowrap;
}

.af-logo__subtitle {
    font-family: var(--font-body);
    font-size: 0.72rem;
    font-weight: 600;
    line-height: 1.3;
    color: var(--sp-cyan, #00F5D4);
    white-space: nowrap;
}

[data-theme='light'] .af-logo__subtitle,
.v-theme--light .af-logo__subtitle {
    color: var(--af-primary, #554AE8);
}

.af-logo--animated .af-logo__piece {
    opacity: 0;
    transform: translateY(5px);
    animation: sp-logo-reveal var(--dur-slow, 320ms) var(--ease-out, cubic-bezier(0.16, 1, 0.3, 1)) forwards;
}

.af-logo--animated .af-logo__piece--1 { animation-delay: 30ms; }
.af-logo--animated .af-logo__piece--2 { animation-delay: 110ms; }
.af-logo--animated .af-logo__piece--3 { animation-delay: 190ms; }

@keyframes sp-logo-reveal {
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

@media (prefers-reduced-motion: reduce) {
    .af-logo--animated .af-logo__piece {
        animation: none;
        opacity: 1;
        transform: none;
    }
}
</style>
