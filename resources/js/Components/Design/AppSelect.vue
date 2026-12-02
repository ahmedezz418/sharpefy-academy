<script setup>
import { useId } from 'vue';
import AppIcon from './AppIcon.vue';

defineProps({
    modelValue: { type: [String, Number], default: '' },
    label: { type: String, default: '' },
    /** Array of { value, label } */
    options: { type: Array, default: () => [] },
    placeholder: { type: String, default: '' },
    hint: { type: String, default: '' },
    error: { type: String, default: '' },
    required: { type: Boolean, default: false },
    disabled: { type: Boolean, default: false },
});

const emit = defineEmits(['update:modelValue']);
const id = useId();
</script>

<template>
    <div class="af-select" :class="{ 'has-error': !!error }">
        <label v-if="label" :for="id" class="af-select__label">
            <span>{{ label }}</span>
            <span v-if="required" class="af-select__req" aria-hidden="true">*</span>
        </label>
        <div class="af-select__wrap">
            <select
                :id="id"
                :value="modelValue"
                :required="required"
                :disabled="disabled"
                class="af-select__control"
                @change="emit('update:modelValue', $event.target.value)"
            >
                <option v-if="placeholder" value="" disabled>{{ placeholder }}</option>
                <option v-for="opt in options" :key="opt.value" :value="opt.value">
                    {{ opt.label }}
                </option>
            </select>
            <AppIcon name="lucide:chevron-down" :size="18" tone="gold" class="af-select__chevron" />
        </div>
        <p v-if="error" class="af-select__error" role="alert">
            <AppIcon name="solar:danger-triangle-bold-duotone" :size="15" tone="error" />
            <span>{{ error }}</span>
        </p>
        <p v-else-if="hint" class="af-select__hint">{{ hint }}</p>
    </div>
</template>

<style scoped>
.af-select {
    display: flex;
    flex-direction: column;
    gap: 6px;
    min-inline-size: 0;
}

.af-select__label {
    font-family: var(--font-display);
    font-size: 0.875rem;
    font-weight: 700;
    color: var(--af-text);
}

.af-select__req {
    margin-inline-start: 4px;
    color: var(--af-amber-400);
}

.af-select__wrap {
    position: relative;
    display: flex;
    align-items: center;
}

.af-select__control {
    inline-size: 100%;
    min-block-size: 48px;
    padding: 10px 40px 10px 16px;
    border-radius: var(--r-md, 16px);
    border: 1px solid var(--af-border);
    background: var(--af-light-control-bg, rgba(4, 15, 21, 0.65));
    color: var(--af-text);
    font-family: var(--font-body);
    font-size: 16px;
    font-weight: 600;
    appearance: none;
    cursor: pointer;
}

[dir='rtl'] .af-select__control {
    padding: 10px 16px 10px 40px;
}

.v-theme--light .af-select__control {
    background: #FFFFFF;
}

.af-select__control option {
    background: var(--af-surface);
    color: var(--af-text);
}

.af-select__control:focus {
    outline: 3px solid var(--amber-400, #F2BD68);
    outline-offset: 1px;
    border-color: var(--af-amber-400);
}

.af-select__chevron {
    position: absolute;
    inset-inline-end: 14px;
    pointer-events: none;
}

.af-select__error {
    display: flex;
    align-items: center;
    gap: 6px;
    margin: 0;
    font-size: 0.8rem;
    font-weight: 600;
    color: var(--af-error);
}

.af-select__hint {
    margin: 0;
    font-size: 0.78rem;
    color: var(--af-text-muted);
}
</style>
