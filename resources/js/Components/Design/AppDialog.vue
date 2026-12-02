<script setup>
import { useI18n } from 'vue-i18n';
import AppIcon from './AppIcon.vue';

defineProps({
    modelValue: { type: Boolean, default: false },
    title: { type: String, default: '' },
    subtitle: { type: String, default: '' },
    icon: { type: String, default: 'solar:stars-bold-duotone' },
    maxWidth: { type: [Number, String], default: 640 },
});

const emit = defineEmits(['update:modelValue']);
const { t } = useI18n();

function close() {
    emit('update:modelValue', false);
}
</script>

<template>
    <v-dialog
        :model-value="modelValue"
        :max-width="maxWidth"
        @update:model-value="emit('update:modelValue', $event)"
    >
        <div class="af-dialog">
            <header class="af-dialog__header">
                <div class="af-dialog__title-group">
                    <span v-if="icon" class="af-dialog__icon">
                        <AppIcon :name="icon" :size="20" tone="gold" />
                    </span>
                    <div>
                        <h2 class="af-dialog__title">{{ title }}</h2>
                        <p v-if="subtitle" class="af-dialog__subtitle">{{ subtitle }}</p>
                    </div>
                </div>
                <button
                    type="button"
                    class="af-dialog__close"
                    :aria-label="t('common.close')"
                    @click="close"
                >
                    <AppIcon name="lucide:x" :size="20" />
                </button>
            </header>

            <div class="af-dialog__body">
                <slot />
            </div>

            <footer v-if="$slots.footer" class="af-dialog__footer">
                <slot name="footer" />
            </footer>
        </div>
    </v-dialog>
</template>

<style scoped>
.af-dialog {
    border-radius: var(--r-xl, 24px);
    background: var(--grad-petrol-card);
    border: 1px solid var(--border-gold-med);
    box-shadow: var(--shadow-card-hover);
    color: var(--af-text);
    overflow: hidden;
}

.v-theme--light .af-dialog {
    background: #FFFFFF;
}

.af-dialog__header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    padding: 20px 24px;
    background: var(--grad-hero-band);
    border-block-end: 1px solid var(--af-border);
}

.af-dialog__title-group {
    display: flex;
    align-items: center;
    gap: 12px;
    min-inline-size: 0;
}

.af-dialog__icon {
    display: grid;
    place-items: center;
    inline-size: 40px;
    block-size: 40px;
    border-radius: 12px;
    background: rgba(242, 189, 104, 0.14);
    border: 1px solid rgba(242, 189, 104, 0.32);
    flex-shrink: 0;
}

.af-dialog__title {
    margin: 0;
    font-family: var(--font-display);
    font-size: 1.15rem;
    font-weight: 800;
    color: var(--af-text);
}

.af-dialog__subtitle {
    margin: 2px 0 0;
    font-size: 0.82rem;
    color: var(--af-text-muted);
}

.af-dialog__close {
    display: grid;
    place-items: center;
    inline-size: 44px;
    block-size: 44px;
    border-radius: 12px;
    border: 1px solid rgba(255, 255, 255, 0.12);
    background: rgba(255, 255, 255, 0.06);
    color: var(--af-text);
    cursor: pointer;
}

.af-dialog__body {
    padding: 24px;
    max-block-size: 74vh;
    overflow-y: auto;
}

.af-dialog__footer {
    display: flex;
    align-items: center;
    justify-content: flex-end;
    gap: 10px;
    padding: 16px 24px;
    border-block-start: 1px solid var(--af-border);
    background: var(--af-light-control-bg, rgba(2, 9, 13, 0.35));
}
</style>
