<script setup>
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import AppIcon from './AppIcon.vue';

const props = defineProps({
    variant: { type: String, default: 'gold' }, // 'gold' | 'glass' | 'tonal' | 'ghost' | 'danger'
    size: { type: String, default: 'md' }, // 'sm' | 'md' | 'lg'
    icon: { type: String, default: '' },
    appendIcon: { type: String, default: '' },
    href: { type: String, default: '' },
    type: { type: String, default: 'button' },
    loading: { type: Boolean, default: false },
    disabled: { type: Boolean, default: false },
    block: { type: Boolean, default: false },
    external: { type: Boolean, default: false },
});

const emit = defineEmits(['click']);

const tag = computed(() => {
    if (!props.href) return 'button';
    return props.external ? 'a' : Link;
});

const iconSize = computed(() => (props.size === 'sm' ? 16 : props.size === 'lg' ? 22 : 18));
</script>

<template>
    <component
        :is="tag"
        :href="href || undefined"
        :type="!href ? type : undefined"
        :disabled="!href ? disabled || loading : undefined"
        :aria-busy="loading ? 'true' : undefined"
        class="af-btn"
        :class="[
            `af-btn--${variant}`,
            `af-btn--${size}`,
            { 'af-btn--block': block, 'is-loading': loading, 'is-disabled': disabled },
        ]"
        @click="emit('click', $event)"
    >
        <span class="af-btn__sheen" aria-hidden="true" />
        <AppIcon
            v-if="loading"
            name="solar:refresh-circle-bold-duotone"
            :size="iconSize"
            animated="spin"
            class="af-btn__icon"
        />
        <AppIcon
            v-else-if="icon"
            :name="icon"
            :size="iconSize"
            class="af-btn__icon"
        />
        <span class="af-btn__label"><slot /></span>
        <AppIcon
            v-if="appendIcon && !loading"
            :name="appendIcon"
            :size="iconSize"
            class="af-btn__icon af-btn__icon--append"
        />
    </component>
</template>

<style scoped>
.af-btn {
    position: relative;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
    min-block-size: 44px;
    padding-inline: 20px;
    padding-block: 10px;
    border-radius: var(--r-md, 16px);
    font-family: var(--font-display);
    font-size: 0.9375rem;
    font-weight: 700;
    line-height: 1.25;
    text-decoration: none;
    white-space: nowrap;
    cursor: pointer;
    overflow: hidden;
    user-select: none;
    border: 1px solid transparent;
    transition: transform var(--dur-fast, 120ms) var(--ease-out),
                box-shadow var(--dur-normal, 200ms) var(--ease-out),
                background var(--dur-normal, 200ms) var(--ease-out),
                border-color var(--dur-normal, 200ms) var(--ease-out);
}

.af-btn:focus-visible {
    outline: 3px solid var(--amber-400, #F2BD68);
    outline-offset: 2px;
}

.af-btn:active:not(.is-disabled):not(:disabled) {
    transform: scale(0.97);
}

.af-btn--block {
    display: flex;
    inline-size: 100%;
}

.af-btn--sm {
    min-block-size: 44px;
    padding-inline: 14px;
    padding-block: 8px;
    font-size: 0.84rem;
    border-radius: var(--r-sm, 10px);
}

.af-btn--lg {
    min-block-size: 52px;
    padding-inline: 26px;
    padding-block: 13px;
    font-size: 1.02rem;
    border-radius: var(--r-lg, 20px);
}

/* Primary Gold Gradient */
.af-btn--gold {
    background: var(--grad-gold);
    color: var(--petrol-950, #02090D);
    box-shadow: var(--shadow-gold-btn);
}

.af-btn--gold:hover:not(.is-disabled):not(:disabled) {
    background: var(--grad-gold-hover);
    transform: translateY(-2px);
    box-shadow: var(--shadow-gold-btn-hover);
    color: var(--petrol-950, #02090D);
}

/* Animated Sheen on Primary Button */
.af-btn__sheen {
    position: absolute;
    inset-block: 0;
    inset-inline-start: -120%;
    inline-size: 65%;
    background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.35), transparent);
    transform: skewX(-20deg);
    pointer-events: none;
    transition: transform var(--dur-slow, 320ms) var(--ease-out);
}

.af-btn--gold:hover .af-btn__sheen {
    transform: translateX(340%) skewX(-20deg);
}

[dir='rtl'] .af-btn--gold:hover .af-btn__sheen {
    transform: translateX(-340%) skewX(-20deg);
}

/* Frosted Glass Secondary */
.af-btn--glass {
    background: var(--glass-white-6);
    border-color: var(--border-gold-subtle);
    color: var(--af-text);
    backdrop-filter: blur(12px);
    -webkit-backdrop-filter: blur(12px);
}

.af-btn--glass:hover:not(.is-disabled):not(:disabled) {
    background: rgba(229, 164, 68, 0.14);
    border-color: var(--border-gold-strong);
    transform: translateY(-1px);
}

/* Tonal Amber/Petrol */
.af-btn--tonal {
    background: rgba(242, 189, 104, 0.14);
    border-color: rgba(242, 189, 104, 0.28);
    color: var(--af-amber-300);
}

.v-theme--light .af-btn--tonal {
    background: rgba(20, 53, 69, 0.08);
    border-color: rgba(20, 53, 69, 0.2);
    color: var(--petrol-800);
}

.af-btn--tonal:hover:not(.is-disabled):not(:disabled) {
    background: rgba(242, 189, 104, 0.24);
    border-color: var(--border-gold-strong);
}

/* Ghost */
.af-btn--ghost {
    background: transparent;
    border-color: transparent;
    color: var(--af-text-muted);
}

.af-btn--ghost:hover:not(.is-disabled):not(:disabled) {
    background: var(--glass-white-6);
    color: var(--af-text);
}

/* Danger */
.af-btn--danger {
    background: rgba(179, 38, 30, 0.22);
    border-color: rgba(246, 184, 181, 0.38);
    color: var(--af-error);
}

.af-btn--danger:hover:not(.is-disabled):not(:disabled) {
    background: rgba(179, 38, 30, 0.35);
    border-color: var(--af-error);
}

.af-btn.is-disabled,
.af-btn:disabled {
    opacity: 0.52;
    cursor: not-allowed;
    pointer-events: none;
}

.af-btn__label {
    position: relative;
    z-index: 1;
}

.af-btn__icon {
    position: relative;
    z-index: 1;
}
</style>
