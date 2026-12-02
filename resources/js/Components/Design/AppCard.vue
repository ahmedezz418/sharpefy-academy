<script setup>
import AppIcon from './AppIcon.vue';

defineProps({
    title: { type: String, default: '' },
    subtitle: { type: String, default: '' },
    icon: { type: String, default: '' },
    /** 'elevated' | 'glass' | 'gold-edge' | 'flat' */
    variant: { type: String, default: 'elevated' },
    hoverable: { type: Boolean, default: false },
    kuficPattern: { type: Boolean, default: false },
    noPadding: { type: Boolean, default: false },
});
</script>

<template>
    <section
        class="af-card"
        :class="[
            `af-card--${variant}`,
            {
                'af-card--hoverable': hoverable,
                'af-card--kufic': kuficPattern,
                'af-card--no-pad': noPadding,
            },
        ]"
    >
        <header v-if="title || subtitle || icon || $slots.header || $slots.actions" class="af-card__header">
            <div class="af-card__heading-group">
                <div v-if="icon" class="af-card__icon-badge">
                    <AppIcon :name="icon" :size="20" tone="gold" />
                </div>
                <div class="af-card__titles">
                    <slot name="header">
                        <h2 v-if="title" class="af-card__title">{{ title }}</h2>
                        <p v-if="subtitle" class="af-card__subtitle">{{ subtitle }}</p>
                    </slot>
                </div>
            </div>
            <div v-if="$slots.actions" class="af-card__actions">
                <slot name="actions" />
            </div>
        </header>

        <div class="af-card__body">
            <slot />
        </div>

        <footer v-if="$slots.footer" class="af-card__footer">
            <slot name="footer" />
        </footer>
    </section>
</template>

<style scoped>
.af-card {
    position: relative;
    border-radius: var(--r-xl, 24px);
    padding: 22px 24px;
    background: var(--grad-petrol-card);
    border: 1px solid var(--af-border);
    box-shadow: var(--shadow-card);
    color: var(--af-text);
    overflow: hidden;
    min-inline-size: 0;
    transition: transform var(--dur-normal, 200ms) var(--ease-out),
                border-color var(--dur-normal, 200ms) var(--ease-out),
                box-shadow var(--dur-normal, 200ms) var(--ease-out);
}

.v-theme--light .af-card {
    background: var(--af-surface, #FFFFFF);
}

.af-card--glass {
    background: var(--glass-petrol, rgba(8, 26, 36, 0.68));
    backdrop-filter: blur(20px) saturate(150%);
    -webkit-backdrop-filter: blur(20px) saturate(150%);
}

.af-card--gold-edge {
    border-color: var(--border-gold-med);
    background: radial-gradient(95% 95% at 100% 0%, rgba(229, 164, 68, 0.12) 0%, transparent 60%),
                var(--grad-petrol-card);
}

.af-card--flat {
    box-shadow: none;
    background: rgba(255, 255, 255, 0.03);
}

.af-card--hoverable:hover {
    transform: translateY(-3px);
    border-color: var(--border-gold-strong);
    box-shadow: var(--shadow-card-hover);
}

.af-card--kufic::before {
    content: '';
    position: absolute;
    inset: 0;
    background-image: var(--pattern-kufic);
    background-size: 64px 64px;
    pointer-events: none;
    opacity: 0.85;
}

.af-card--no-pad {
    padding: 0;
}

.af-card--no-pad .af-card__header {
    padding: 20px 24px 0;
}

.af-card--no-pad .af-card__footer {
    padding: 14px 24px 20px;
}

.af-card__header {
    position: relative;
    z-index: 1;
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    margin-block-end: 18px;
}

.af-card__heading-group {
    display: flex;
    align-items: center;
    gap: 12px;
    min-inline-size: 0;
}

.af-card__icon-badge {
    display: grid;
    place-items: center;
    inline-size: 42px;
    block-size: 42px;
    border-radius: 14px;
    background: rgba(242, 189, 104, 0.12);
    border: 1px solid rgba(242, 189, 104, 0.28);
    flex-shrink: 0;
}

.af-card__titles {
    min-inline-size: 0;
}

.af-card__title {
    margin: 0;
    font-family: var(--font-display);
    font-size: 1.1rem;
    font-weight: 800;
    line-height: 1.45;
    color: var(--af-text);
}

.af-card__subtitle {
    margin: 2px 0 0;
    font-size: 0.84rem;
    font-weight: 500;
    color: var(--af-text-muted);
}

.af-card__actions {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 8px;
}

.af-card__body {
    position: relative;
    z-index: 1;
    min-inline-size: 0;
}

.af-card__footer {
    position: relative;
    z-index: 1;
    margin-block-start: 18px;
    padding-block-start: 14px;
    border-block-start: 1px solid var(--af-border);
}

@media (max-width: 600px) {
    .af-card:not(.af-card--no-pad) {
        padding: 18px 16px;
    }
}
</style>
