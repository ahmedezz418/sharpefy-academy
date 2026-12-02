<script setup>
import AppIcon from './AppIcon.vue';

const props = defineProps({
    modelValue: { type: [String, Number], required: true },
    /** Array of { value, label, icon?, badge?, disabled? } */
    tabs: { type: Array, required: true },
    variant: { type: String, default: 'pills' }, // 'pills' | 'underline'
    ariaLabel: { type: String, default: 'Tabs' },
});

const emit = defineEmits(['update:modelValue']);

function selectTab(tab) {
    if (tab.disabled) return;
    emit('update:modelValue', tab.value);
}

function onKeydown(e, idx) {
    const enabled = props.tabs.filter((t) => !t.disabled);
    const currentPos = enabled.findIndex((t) => t.value === props.tabs[idx]?.value);
    if (currentPos === -1) return;
    const isRtl = document.documentElement.dir === 'rtl';
    const nextDelta = e.key === 'ArrowRight' ? (isRtl ? -1 : 1) : e.key === 'ArrowLeft' ? (isRtl ? 1 : -1) : 0;
    if (!nextDelta) return;
    e.preventDefault();
    const nextTab = enabled[(currentPos + nextDelta + enabled.length) % enabled.length];
    if (nextTab) emit('update:modelValue', nextTab.value);
}
</script>

<template>
    <div
        class="af-tabs"
        :class="`af-tabs--${variant}`"
        role="tablist"
        :aria-label="ariaLabel"
    >
        <button
            v-for="(tab, idx) in tabs"
            :key="tab.value"
            type="button"
            role="tab"
            class="af-tabs__tab"
            :class="{ 'is-active': modelValue === tab.value, 'is-disabled': tab.disabled }"
            :aria-selected="modelValue === tab.value ? 'true' : 'false'"
            :tabindex="modelValue === tab.value ? 0 : -1"
            :disabled="tab.disabled"
            @click="selectTab(tab)"
            @keydown="onKeydown($event, idx)"
        >
            <AppIcon
                v-if="tab.icon"
                :name="tab.icon"
                :size="18"
                :tone="modelValue === tab.value ? 'inherit' : 'gold'"
            />
            <span class="af-tabs__label">{{ tab.label }}</span>
            <span v-if="tab.badge !== undefined && tab.badge !== null" class="af-tabs__badge">
                {{ tab.badge }}
            </span>
        </button>
    </div>
</template>

<style scoped>
.af-tabs {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 6px;
}

.af-tabs--pills {
    padding: 5px;
    border-radius: var(--r-lg, 20px);
    background: var(--glass-petrol, rgba(8, 26, 36, 0.68));
    border: 1px solid var(--af-border);
}

.v-theme--light .af-tabs--pills {
    background: var(--sand-300, #EBE6DC);
}

.af-tabs--underline {
    border-block-end: 1px solid var(--af-border);
    gap: 10px;
}

.af-tabs__tab {
    position: relative;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    min-block-size: 44px;
    padding: 8px 18px;
    border-radius: var(--r-md, 16px);
    border: 1px solid transparent;
    background: transparent;
    color: var(--af-text-muted);
    font-family: var(--font-display);
    font-size: 0.9rem;
    font-weight: 700;
    cursor: pointer;
    transition: all var(--dur-normal, 200ms) var(--ease-out);
}

.af-tabs__tab:hover:not(.is-active):not(.is-disabled) {
    color: var(--af-text);
    background: var(--glass-white-6);
}

.af-tabs--pills .af-tabs__tab.is-active {
    background: var(--grad-gold);
    color: var(--petrol-950, #02090D);
    box-shadow: var(--shadow-gold-btn);
}

.af-tabs--underline .af-tabs__tab {
    border-radius: var(--r-sm, 10px) var(--r-sm, 10px) 0 0;
}

.af-tabs--underline .af-tabs__tab.is-active {
    color: var(--af-amber-300);
    background: rgba(242, 189, 104, 0.08);
}

.af-tabs--underline .af-tabs__tab.is-active::after {
    content: '';
    position: absolute;
    inset-inline: 12px;
    inset-block-end: -1px;
    block-size: 3px;
    border-radius: 3px;
    background: var(--grad-gold);
}

.af-tabs__badge {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-inline-size: 22px;
    block-size: 20px;
    padding-inline: 6px;
    border-radius: var(--r-pill, 9999px);
    font-size: 0.72rem;
    font-weight: 800;
    background: var(--af-light-control-bg, rgba(2, 9, 13, 0.25));
    color: currentColor;
}

.af-tabs__tab:not(.is-active) .af-tabs__badge {
    background: rgba(242, 189, 104, 0.16);
    color: var(--af-amber-300);
}
</style>
