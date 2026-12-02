<script setup>
import { ref, useId } from 'vue';
import { useI18n } from 'vue-i18n';
import AppIcon from './AppIcon.vue';

defineProps({
    modelValue: { type: [String, Number], default: '' },
    label: { type: String, default: '' },
    type: { type: String, default: 'text' },
    placeholder: { type: String, default: '' },
    icon: { type: String, default: '' },
    hint: { type: String, default: '' },
    example: { type: String, default: '' },
    whyWeAsk: { type: String, default: '' },
    error: { type: String, default: '' },
    required: { type: Boolean, default: false },
    disabled: { type: Boolean, default: false },
    autocomplete: { type: String, default: undefined },
    rows: { type: Number, default: 3 },
    multiline: { type: Boolean, default: false },
});

const emit = defineEmits(['update:modelValue', 'blur']);
const { t } = useI18n();
const id = useId();
const showWhy = ref(false);
</script>

<template>
    <div class="af-field" :class="{ 'has-error': !!error }">
        <div v-if="label || whyWeAsk || $slots.labelAction" class="af-field__head">
            <label :for="id" class="af-field__label">
                <span>{{ label }}</span>
                <span v-if="required" class="af-field__req" aria-hidden="true">*</span>
            </label>
            <div class="af-field__head-actions">
                <slot name="labelAction" />
                <button
                    v-if="whyWeAsk"
                    type="button"
                    class="af-field__why-btn"
                    :aria-expanded="showWhy ? 'true' : 'false'"
                    @click="showWhy = !showWhy"
                >
                    <AppIcon name="solar:question-circle-bold-duotone" :size="15" tone="gold" />
                    <span>{{ t('design.why_we_ask') }}</span>
                </button>
            </div>
        </div>

        <div v-if="showWhy && whyWeAsk" class="af-field__why-box">
            <AppIcon name="solar:info-circle-bold-duotone" :size="16" tone="gold" />
            <span>{{ whyWeAsk }}</span>
        </div>

        <div class="af-field__control">
            <AppIcon v-if="icon && !multiline" :name="icon" :size="18" tone="muted" class="af-field__icon" />
            <textarea
                v-if="multiline"
                :id="id"
                :value="modelValue"
                :rows="rows"
                :placeholder="placeholder"
                :required="required"
                :disabled="disabled"
                :aria-invalid="error ? 'true' : undefined"
                class="af-field__input af-field__input--area"
                @input="emit('update:modelValue', $event.target.value)"
                @blur="emit('blur', $event)"
            />
            <input
                v-else
                :id="id"
                :type="type"
                :value="modelValue"
                :placeholder="placeholder"
                :required="required"
                :disabled="disabled"
                :autocomplete="autocomplete"
                :aria-invalid="error ? 'true' : undefined"
                class="af-field__input"
                :class="{ 'has-icon': !!icon }"
                @input="emit('update:modelValue', $event.target.value)"
                @blur="emit('blur', $event)"
            >
            <slot name="append" />
        </div>

        <p v-if="error" class="af-field__error" role="alert">
            <AppIcon name="solar:danger-triangle-bold-duotone" :size="15" tone="error" />
            <span>{{ error }}</span>
        </p>
        <div v-else-if="hint || example" class="af-field__meta">
            <span v-if="hint" class="af-field__hint">{{ hint }}</span>
            <span v-if="example" class="af-field__example">
                <strong>{{ t('design.example_label') }}:</strong> {{ example }}
            </span>
        </div>
    </div>
</template>

<style scoped>
.af-field {
    display: flex;
    flex-direction: column;
    gap: 6px;
    min-inline-size: 0;
}

.af-field__head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
}

.af-field__label {
    font-family: var(--font-display);
    font-size: 0.875rem;
    font-weight: 700;
    color: var(--af-text);
}

.af-field__req {
    margin-inline-start: 4px;
    color: var(--af-amber-400);
}

.af-field__head-actions {
    display: flex;
    align-items: center;
    gap: 6px;
}

.af-field__why-btn {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    min-block-size: 32px;
    padding: 3px 10px;
    border-radius: var(--r-pill);
    border: 1px solid rgba(242, 189, 104, 0.28);
    background: rgba(242, 189, 104, 0.08);
    color: var(--af-amber-300);
    font-size: 0.74rem;
    font-weight: 700;
    cursor: pointer;
}

.af-field__why-box {
    display: flex;
    align-items: flex-start;
    gap: 8px;
    padding: 10px 12px;
    border-radius: var(--r-sm, 10px);
    background: rgba(242, 189, 104, 0.10);
    border: 1px solid rgba(242, 189, 104, 0.28);
    font-size: 0.8rem;
    font-weight: 500;
    color: var(--af-text);
    line-height: 1.5;
}

.af-field__control {
    position: relative;
    display: flex;
    align-items: center;
}

.af-field__icon {
    position: absolute;
    inset-inline-start: 14px;
    pointer-events: none;
}

.af-field__input {
    inline-size: 100%;
    min-block-size: 48px;
    padding: 11px 16px;
    border-radius: var(--r-md, 16px);
    border: 1px solid var(--af-border);
    background: var(--af-light-control-bg, rgba(4, 15, 21, 0.65));
    color: var(--af-text);
    font-family: var(--font-body);
    font-size: 16px;
    font-weight: 500;
    line-height: 1.5;
    box-sizing: border-box;
    transition: border-color var(--dur-fast) var(--ease-out),
                box-shadow var(--dur-fast) var(--ease-out),
                background var(--dur-fast) var(--ease-out);
}

.v-theme--light .af-field__input {
    background: #FFFFFF;
}

.af-field__input.has-icon {
    padding-inline-start: 42px;
}

.af-field__input--area {
    min-block-size: 96px;
    resize: vertical;
}

.af-field__input:focus {
    outline: 3px solid var(--amber-400, #F2BD68);
    outline-offset: 1px;
    border-color: var(--af-amber-400);
}

.has-error .af-field__input {
    border-color: var(--af-error);
}

.af-field__error {
    display: flex;
    align-items: center;
    gap: 6px;
    margin: 0;
    font-size: 0.8rem;
    font-weight: 600;
    color: var(--af-error);
}

.af-field__meta {
    display: flex;
    flex-direction: column;
    gap: 2px;
    font-size: 0.78rem;
    color: var(--af-text-muted);
}

.af-field__example {
    color: var(--af-amber-300);
}
</style>
