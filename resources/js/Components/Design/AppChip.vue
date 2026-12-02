<script setup>
import { computed } from 'vue';
import AppIcon from './AppIcon.vue';

const props = defineProps({
    /** 'gold' | 'success' | 'warning' | 'error' | 'info' | 'neutral' */
    tone: { type: String, default: 'neutral' },
    icon: { type: String, default: '' },
    size: { type: String, default: 'md' }, // 'sm' | 'md'
    dot: { type: Boolean, default: false },
});

const defaultIconByTone = {
    gold: 'solar:stars-bold-duotone',
    success: 'solar:check-circle-bold-duotone',
    warning: 'solar:clock-circle-bold-duotone',
    error: 'solar:danger-triangle-bold-duotone',
    info: 'solar:info-circle-bold-duotone',
    neutral: 'solar:bookmark-square-bold-duotone',
};

const resolvedIcon = computed(() => props.icon || defaultIconByTone[props.tone] || '');
</script>

<template>
    <span class="af-chip" :class="[`af-chip--${tone}`, `af-chip--${size}`]">
        <span v-if="dot" class="af-chip__dot" aria-hidden="true" />
        <AppIcon
            v-else-if="resolvedIcon"
            :name="resolvedIcon"
            :size="size === 'sm' ? 14 : 16"
            class="af-chip__icon"
        />
        <span class="af-chip__label"><slot /></span>
    </span>
</template>

<style scoped>
.af-chip {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 4px 12px;
    border-radius: var(--r-pill, 9999px);
    font-family: var(--font-body);
    font-size: 0.78rem;
    font-weight: 700;
    line-height: 1.3;
    border: 1px solid transparent;
    white-space: nowrap;
}

.af-chip--sm {
    padding: 2px 9px;
    font-size: 0.72rem;
}

.af-chip__dot {
    inline-size: 7px;
    block-size: 7px;
    border-radius: 50%;
    background: currentColor;
}

.af-chip--gold {
    background: rgba(242, 189, 104, 0.15);
    border-color: rgba(242, 189, 104, 0.38);
    color: var(--af-amber-300);
}

.af-chip--success {
    background: rgba(122, 217, 166, 0.14);
    border-color: rgba(122, 217, 166, 0.36);
    color: var(--af-success, #7AD9A6);
}

.af-chip--warning {
    background: rgba(247, 211, 153, 0.14);
    border-color: rgba(247, 211, 153, 0.36);
    color: var(--af-warning, #F7D399);
}

.af-chip--error {
    background: rgba(246, 184, 181, 0.14);
    border-color: rgba(246, 184, 181, 0.38);
    color: var(--af-error, #F6B8B5);
}

.af-chip--info {
    background: rgba(123, 195, 224, 0.14);
    border-color: rgba(123, 195, 224, 0.36);
    color: var(--af-info, #7BC3E0);
}

.af-chip--neutral {
    background: var(--glass-white-6);
    border-color: var(--af-border);
    color: var(--af-text-muted);
}

.v-theme--light .af-chip--gold {
    background: rgba(200, 134, 40, 0.12);
    border-color: rgba(200, 134, 40, 0.35);
    color: var(--af-amber-300);
}
</style>
