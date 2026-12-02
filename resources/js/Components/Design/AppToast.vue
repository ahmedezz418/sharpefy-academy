<script setup>
import { useI18n } from 'vue-i18n';
import AppIcon from './AppIcon.vue';

defineProps({
    modelValue: { type: Boolean, default: false },
    message: { type: String, default: '' },
    /** 'gold' | 'success' | 'warning' | 'error' | 'info' */
    tone: { type: String, default: 'gold' },
    timeout: { type: Number, default: 4000 },
});

const emit = defineEmits(['update:modelValue']);
const { t } = useI18n();

const iconMap = {
    gold: 'solar:stars-bold-duotone',
    success: 'solar:check-circle-bold-duotone',
    warning: 'solar:clock-circle-bold-duotone',
    error: 'solar:danger-triangle-bold-duotone',
    info: 'solar:info-circle-bold-duotone',
};
</script>

<template>
    <v-snackbar
        :model-value="modelValue"
        :timeout="timeout"
        location="bottom"
        color="transparent"
        elevation="0"
        role="status"
        @update:model-value="emit('update:modelValue', $event)"
    >
        <div class="af-toast" :class="`af-toast--${tone}`">
            <AppIcon :name="iconMap[tone] || iconMap.gold" :size="22" :tone="tone === 'gold' ? 'gold' : tone" />
            <span class="af-toast__msg">{{ message }}</span>
            <button
                type="button"
                class="af-toast__close"
                :aria-label="t('common.close')"
                @click="emit('update:modelValue', false)"
            >
                <AppIcon name="lucide:x" :size="16" />
            </button>
        </div>
    </v-snackbar>
</template>

<style scoped>
.af-toast {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 12px 16px;
    border-radius: var(--r-lg, 20px);
    background: var(--af-surface);
    border: 1px solid var(--border-gold-med);
    box-shadow: var(--shadow-card-hover);
    color: var(--af-text);
}

.af-toast__msg {
    flex: 1;
    font-size: 0.9rem;
    font-weight: 600;
}

.af-toast__close {
    display: grid;
    place-items: center;
    inline-size: 36px;
    block-size: 36px;
    border-radius: 10px;
    border: 0;
    background: rgba(255, 255, 255, 0.08);
    color: var(--af-text);
    cursor: pointer;
}
</style>
