<script setup>
import { computed, useId } from 'vue';

const props = defineProps({
    /**
     * 'gold' (Sharpefy violet-to-pink gradient badge),
     * 'mono' (single-colour currentColor),
     * 'navy' (deep midnight #0E0A2E on light surfaces),
     * 'light' (frosted white on dark surfaces)
     */
    variant: { type: String, default: 'gold' },
    /** Square size in px */
    size: { type: [Number, String], default: 36 },
    /** Show text caption beside the geometric Sharpefy S monogram */
    showCaption: { type: Boolean, default: false },
    title: { type: String, default: '' },
    subtitle: { type: String, default: '' },
    animated: { type: Boolean, default: false },
});

const uid = useId();
const gradId = computed(() => `sp-logo-grad-${uid}`);
const glyphGradId = computed(() => `sp-logo-glyph-${uid}`);
const sizePx = computed(() => Number(props.size) || 36);

const bgFill = computed(() => {
    if (props.variant === 'navy') return '#0E0A2E';
    if (props.variant === 'light') return 'rgba(255, 255, 255, 0.14)';
    if (props.variant === 'mono') return 'currentColor';
    return `url(#${gradId.value})`;
});

const glyphFill = computed(() => {
    if (props.variant === 'mono') return '#05001F';
    return `url(#${glyphGradId.value})`;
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
                <defs>
                    <linearGradient :id="gradId" x1="6" y1="6" x2="58" y2="58" gradientUnits="userSpaceOnUse">
                        <stop offset="0%" stop-color="#6C63FF" />
                        <stop offset="52%" stop-color="#A855F7" />
                        <stop offset="100%" stop-color="#FF6584" />
                    </linearGradient>
                    <linearGradient :id="glyphGradId" x1="16" y1="12" x2="48" y2="52" gradientUnits="userSpaceOnUse">
                        <stop offset="0%" stop-color="#FFFFFF" />
                        <stop offset="100%" stop-color="#00F5D4" />
                    </linearGradient>
                </defs>
                <rect class="af-logo__piece af-logo__piece--1" x="4" y="4" width="56" height="56" rx="16" :fill="bgFill" />
                <rect x="5" y="5" width="54" height="54" rx="15" stroke="#FFFFFF" stroke-opacity="0.22" stroke-width="1.5" />
                <path
                    class="af-logo__piece af-logo__piece--2"
                    d="M42.5 18H25.5C21.3579 18 18 21.3579 18 25.5C18 29.05 20.47 32.02 23.79 32.79L36.7 35.78C38.05 36.09 39 37.3 39 38.68C39 40.34 37.65 41.68 36 41.68H20.5L17.5 47H37.5C41.92 47 45.5 43.42 45.5 39C45.5 35.15 42.77 31.85 39 31.08L26.2 28.1C24.92 27.8 24 26.66 24 25.35C24 23.82 25.24 22.58 26.77 22.58H40L42.5 18Z"
                    :fill="glyphFill"
                />
                <circle class="af-logo__piece af-logo__piece--3" cx="46" cy="18" r="2.75" fill="#00F5D4" />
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
    gap: 12px;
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
    filter: drop-shadow(0 6px 18px rgba(108, 99, 255, 0.34));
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
    transform: translateY(4px) scale(0.96);
    transform-origin: center;
    animation: sp-logo-reveal var(--dur-slow, 320ms) var(--ease-out, cubic-bezier(0.16, 1, 0.3, 1)) forwards;
}

.af-logo--animated .af-logo__piece--1 { animation-delay: 20ms; }
.af-logo--animated .af-logo__piece--2 { animation-delay: 110ms; }
.af-logo--animated .af-logo__piece--3 { animation-delay: 190ms; }

@keyframes sp-logo-reveal {
    to {
        opacity: 1;
        transform: translateY(0) scale(1);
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
