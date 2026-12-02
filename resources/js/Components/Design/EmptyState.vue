<script setup>
import AppIcon from './AppIcon.vue';
import AppButton from './AppButton.vue';

defineProps({
    title: { type: String, required: true },
    description: { type: String, default: '' },
    icon: { type: String, default: 'solar:stars-bold-duotone' },
    actionLabel: { type: String, default: '' },
    actionHref: { type: String, default: '' },
    actionIcon: { type: String, default: '' },
    compact: { type: Boolean, default: false },
});

const emit = defineEmits(['action']);
</script>

<template>
    <div class="af-empty" :class="{ 'af-empty--compact': compact }">
        <div class="af-empty__art" aria-hidden="true">
            <!-- Geometric Islamic Mihrab + Kufic Star Illustration -->
            <svg viewBox="0 0 120 120" class="af-empty__svg" fill="none">
                <circle cx="60" cy="60" r="52" stroke="#E5A444" stroke-opacity="0.18" stroke-dasharray="4 4" />
                <path
                    d="M60 12 L108 60 L60 108 L12 60 Z"
                    stroke="#F2BD68"
                    stroke-opacity="0.28"
                    stroke-width="1.2"
                />
                <path
                    d="M36 36 H84 V84 H36 Z"
                    stroke="#F2BD68"
                    stroke-opacity="0.22"
                    stroke-width="1.2"
                />
                <circle cx="60" cy="60" r="28" fill="#E5A444" fill-opacity="0.12" stroke="#F2BD68" stroke-opacity="0.4" />
            </svg>
            <div class="af-empty__icon-center">
                <AppIcon :name="icon" :size="compact ? 26 : 32" tone="gold" animated="float" />
            </div>
        </div>

        <h3 class="af-empty__title">{{ title }}</h3>
        <p v-if="description" class="af-empty__desc">{{ description }}</p>

        <div v-if="actionLabel || $slots.actions" class="af-empty__actions">
            <slot name="actions">
                <AppButton
                    v-if="actionLabel"
                    variant="gold"
                    :href="actionHref"
                    :icon="actionIcon"
                    @click="emit('action')"
                >
                    {{ actionLabel }}
                </AppButton>
            </slot>
        </div>
    </div>
</template>

<style scoped>
.af-empty {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    text-align: center;
    padding: 36px 24px;
    border-radius: var(--r-xl, 24px);
    background: radial-gradient(80% 80% at 50% 0%, rgba(229, 164, 68, 0.09) 0%, transparent 70%),
                rgba(255, 255, 255, 0.02);
    border: 1px dashed var(--border-gold-med);
}

.af-empty--compact {
    padding: 22px 16px;
}

.af-empty__art {
    position: relative;
    inline-size: 96px;
    block-size: 96px;
    margin-block-end: 14px;
    display: grid;
    place-items: center;
}

.af-empty--compact .af-empty__art {
    inline-size: 72px;
    block-size: 72px;
    margin-block-end: 10px;
}

.af-empty__svg {
    position: absolute;
    inset: 0;
    inline-size: 100%;
    block-size: 100%;
}

.af-empty__icon-center {
    position: relative;
    z-index: 1;
    display: grid;
    place-items: center;
}

.af-empty__title {
    margin: 0 0 6px;
    font-family: var(--font-display);
    font-size: 1.12rem;
    font-weight: 800;
    color: var(--af-text);
}

.af-empty__desc {
    margin: 0 0 18px;
    max-inline-size: 46ch;
    font-size: 0.9rem;
    font-weight: 500;
    line-height: 1.65;
    color: var(--af-text-muted);
}

.af-empty__actions {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: center;
    gap: 10px;
}
</style>
