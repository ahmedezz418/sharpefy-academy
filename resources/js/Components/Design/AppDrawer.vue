<script setup>
import { onBeforeUnmount, onMounted, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import AppIcon from './AppIcon.vue';

const props = defineProps({
    modelValue: { type: Boolean, default: false },
    title: { type: String, default: '' },
    subtitle: { type: String, default: '' },
    icon: { type: String, default: 'solar:question-circle-bold-duotone' },
    width: { type: Number, default: 420 },
});

const emit = defineEmits(['update:modelValue']);
const { t } = useI18n();

function close() {
    emit('update:modelValue', false);
}

function onKey(e) {
    if (props.modelValue && e.key === 'Escape') {
        e.stopPropagation();
        close();
    }
}

onMounted(() => document.addEventListener('keydown', onKey));
onBeforeUnmount(() => document.removeEventListener('keydown', onKey));

watch(() => props.modelValue, (open) => {
    if (typeof document !== 'undefined') {
        document.body.style.overflow = open ? 'hidden' : '';
    }
});
</script>

<template>
    <Teleport to="body">
        <Transition name="af-drawer-fade">
            <div
                v-if="modelValue"
                class="af-drawer-backdrop"
                role="dialog"
                aria-modal="true"
                :aria-label="title"
                @click.self="close"
            >
                <aside class="af-drawer" :style="{ maxInlineSize: `${width}px` }">
                    <header class="af-drawer__header">
                        <div class="af-drawer__title-group">
                            <span class="af-drawer__icon">
                                <AppIcon :name="icon" :size="22" tone="gold" />
                            </span>
                            <div class="min-w-0">
                                <h2 class="af-drawer__title">{{ title }}</h2>
                                <p v-if="subtitle" class="af-drawer__subtitle">{{ subtitle }}</p>
                            </div>
                        </div>
                        <button
                            type="button"
                            class="af-drawer__close"
                            :aria-label="t('common.close')"
                            @click="close"
                        >
                            <AppIcon name="lucide:x" :size="20" />
                        </button>
                    </header>

                    <div class="af-drawer__body">
                        <slot />
                    </div>

                    <footer v-if="$slots.footer" class="af-drawer__footer">
                        <slot name="footer" />
                    </footer>
                </aside>
            </div>
        </Transition>
    </Teleport>
</template>

<style scoped>
.af-drawer-backdrop {
    position: fixed;
    inset: 0;
    z-index: 2400;
    display: flex;
    justify-content: flex-end;
    background: rgba(2, 9, 13, 0.68);
    backdrop-filter: blur(6px);
    -webkit-backdrop-filter: blur(6px);
}

.af-drawer {
    display: flex;
    flex-direction: column;
    inline-size: 100%;
    block-size: 100dvh;
    background: var(--grad-petrol-card);
    border-inline-start: 1px solid var(--border-gold-med);
    box-shadow: -16px 0 48px rgba(2, 9, 13, 0.85);
    color: var(--af-text);
}

.v-theme--light .af-drawer {
    background: #FFFFFF;
}

.af-drawer__header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    padding: 20px 22px;
    background: var(--grad-hero-band);
    border-block-end: 1px solid var(--af-border);
}

.af-drawer__title-group {
    display: flex;
    align-items: center;
    gap: 12px;
    min-inline-size: 0;
}

.af-drawer__icon {
    display: grid;
    place-items: center;
    inline-size: 42px;
    block-size: 42px;
    border-radius: 14px;
    background: rgba(242, 189, 104, 0.15);
    border: 1px solid rgba(242, 189, 104, 0.35);
    flex-shrink: 0;
}

.af-drawer__title {
    margin: 0;
    font-family: var(--font-display);
    font-size: 1.1rem;
    font-weight: 800;
    color: var(--af-text);
}

.af-drawer__subtitle {
    margin: 2px 0 0;
    font-size: 0.8rem;
    color: var(--af-text-muted);
}

.af-drawer__close {
    display: grid;
    place-items: center;
    inline-size: 44px;
    block-size: 44px;
    border-radius: 12px;
    border: 1px solid rgba(255, 255, 255, 0.14);
    background: rgba(255, 255, 255, 0.06);
    color: var(--af-text);
    cursor: pointer;
    flex-shrink: 0;
}

.af-drawer__body {
    flex: 1;
    padding: 22px;
    overflow-y: auto;
}

.af-drawer__footer {
    padding: 16px 22px;
    border-block-start: 1px solid var(--af-border);
    background: var(--af-light-control-bg, rgba(2, 9, 13, 0.35));
}

.af-drawer-fade-enter-active,
.af-drawer-fade-leave-active {
    transition: opacity var(--dur-normal, 200ms) var(--ease-out);
}

.af-drawer-fade-enter-active .af-drawer,
.af-drawer-fade-leave-active .af-drawer {
    transition: transform var(--dur-slow, 320ms) var(--ease-out);
}

.af-drawer-fade-enter-from,
.af-drawer-fade-leave-to {
    opacity: 0;
}

.af-drawer-fade-enter-from .af-drawer,
.af-drawer-fade-leave-to .af-drawer {
    transform: translateX(32px);
}

[dir='rtl'] .af-drawer-fade-enter-from .af-drawer,
[dir='rtl'] .af-drawer-fade-leave-to .af-drawer {
    transform: translateX(-32px);
}
</style>
