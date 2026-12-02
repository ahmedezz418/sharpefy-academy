<script setup>
defineProps({
    /** 'stat' | 'card' | 'list' | 'table' | 'text' */
    variant: { type: String, default: 'card' },
    count: { type: Number, default: 1 },
    height: { type: [Number, String], default: '' },
});
</script>

<template>
    <div class="af-skeleton-group" :class="`af-skeleton-group--${variant}`" aria-busy="true" aria-live="polite">
        <div
            v-for="n in count"
            :key="n"
            class="af-skeleton"
            :class="`af-skeleton--${variant}`"
            :style="height ? { blockSize: typeof height === 'number' ? `${height}px` : height } : undefined"
        >
            <template v-if="variant === 'stat'">
                <div class="af-skeleton__row">
                    <span class="af-skeleton__box af-skeleton__box--icon" />
                    <span class="af-skeleton__box af-skeleton__box--pill" />
                </div>
                <span class="af-skeleton__box af-skeleton__box--lg" />
                <span class="af-skeleton__box af-skeleton__box--sm" />
            </template>
            <template v-else-if="variant === 'list'">
                <span class="af-skeleton__box af-skeleton__box--icon" />
                <div class="af-skeleton__col">
                    <span class="af-skeleton__box af-skeleton__box--md" />
                    <span class="af-skeleton__box af-skeleton__box--sm" />
                </div>
            </template>
            <template v-else>
                <span class="af-skeleton__box af-skeleton__box--md" />
                <span class="af-skeleton__box af-skeleton__box--lg" />
                <span class="af-skeleton__box af-skeleton__box--sm" />
            </template>
        </div>
    </div>
</template>

<style scoped>
.af-skeleton-group {
    display: grid;
    gap: 14px;
}

.af-skeleton-group--stat {
    grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
}

.af-skeleton {
    position: relative;
    display: flex;
    flex-direction: column;
    gap: 12px;
    padding: 20px;
    border-radius: var(--r-xl, 24px);
    background: var(--grad-petrol-card);
    border: 1px solid var(--af-border);
    overflow: hidden;
}

.af-skeleton--list {
    flex-direction: row;
    align-items: center;
    padding: 14px 18px;
    border-radius: var(--r-md, 16px);
}

.af-skeleton__row {
    display: flex;
    align-items: center;
    justify-content: space-between;
}

.af-skeleton__col {
    flex: 1;
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.af-skeleton__box {
    display: block;
    border-radius: 8px;
    background: rgba(255, 255, 255, 0.07);
    position: relative;
    overflow: hidden;
}

.af-skeleton__box::after {
    content: '';
    position: absolute;
    inset: 0;
    background: linear-gradient(90deg, transparent, rgba(242, 189, 104, 0.14), transparent);
    transform: translateX(-100%);
    animation: af-shimmer 1.6s infinite;
}

.af-skeleton__box--icon {
    inline-size: 42px;
    block-size: 42px;
    border-radius: 12px;
    flex-shrink: 0;
}

.af-skeleton__box--pill {
    inline-size: 56px;
    block-size: 22px;
    border-radius: 999px;
}

.af-skeleton__box--lg {
    inline-size: 62%;
    block-size: 26px;
}

.af-skeleton__box--md {
    inline-size: 78%;
    block-size: 16px;
}

.af-skeleton__box--sm {
    inline-size: 45%;
    block-size: 13px;
}

@keyframes af-shimmer {
    100% {
        transform: translateX(100%);
    }
}

@media (prefers-reduced-motion: reduce) {
    .af-skeleton__box::after {
        animation: none;
    }
}
</style>
