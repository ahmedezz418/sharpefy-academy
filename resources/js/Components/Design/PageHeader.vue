<script setup>
import { ref } from 'vue';
import { Link } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import AppIcon from './AppIcon.vue';
import AppDrawer from './AppDrawer.vue';
import AppButton from './AppButton.vue';

defineProps({
    title: { type: String, required: true },
    subtitle: { type: String, default: '' },
    icon: { type: String, default: 'solar:widget-2-bold-duotone' },
    badge: { type: String, default: '' },
    /** Array of { label, href? } */
    breadcrumbs: { type: Array, default: () => [] },
    helpTitle: { type: String, default: '' },
    helpText: { type: String, default: '' },
    /** Array of strings or { title, body } tips */
    helpTips: { type: Array, default: () => [] },
    primaryActionLabel: { type: String, default: '' },
    primaryActionHref: { type: String, default: '' },
    primaryActionIcon: { type: String, default: '' },
});

const emit = defineEmits(['primaryAction', 'openAssistant']);
const { t } = useI18n();
const helpOpen = ref(false);
</script>

<template>
    <header class="af-page-hero">
        <div class="af-page-hero__pattern" aria-hidden="true" />
        <div class="af-page-hero__glow" aria-hidden="true" />

        <div class="af-page-hero__inner">
            <div class="af-page-hero__main">
                <!-- Breadcrumb trail -->
                <nav
                    v-if="breadcrumbs.length"
                    class="af-page-hero__crumbs"
                    :aria-label="t('design.breadcrumbs')"
                >
                    <template v-for="(crumb, idx) in breadcrumbs" :key="idx">
                        <Link v-if="crumb.href" :href="crumb.href" class="af-page-hero__crumb-link">
                            {{ crumb.label }}
                        </Link>
                        <span v-else class="af-page-hero__crumb-current" aria-current="page">
                            {{ crumb.label }}
                        </span>
                        <AppIcon
                            v-if="idx < breadcrumbs.length - 1"
                            name="lucide:chevron-right"
                            :size="14"
                            tone="muted"
                        />
                    </template>
                </nav>

                <div class="af-page-hero__title-row">
                    <div v-if="icon" class="af-page-hero__icon">
                        <AppIcon :name="icon" :size="26" tone="gold" />
                    </div>
                    <div class="af-page-hero__titles">
                        <div class="af-page-hero__heading-line">
                            <h1 class="af-page-hero__title">{{ title }}</h1>
                            <span v-if="badge" class="af-page-hero__badge">{{ badge }}</span>
                        </div>
                        <p v-if="subtitle" class="af-page-hero__subtitle">{{ subtitle }}</p>
                    </div>
                </div>
            </div>

            <!-- Primary, Secondary & Help (?) Actions -->
            <div class="af-page-hero__actions">
                <slot name="secondaryActions" />
                <slot name="actions">
                    <AppButton
                        v-if="primaryActionLabel"
                        variant="gold"
                        :href="primaryActionHref"
                        :icon="primaryActionIcon"
                        @click="emit('primaryAction')"
                    >
                        {{ primaryActionLabel }}
                    </AppButton>
                </slot>
                <button
                    type="button"
                    class="af-page-hero__help-btn"
                    :aria-label="t('design.context_help')"
                    :title="t('design.context_help')"
                    @click="helpOpen = true"
                >
                    <AppIcon name="solar:question-circle-bold-duotone" :size="20" tone="gold" />
                    <span class="af-page-hero__help-label">{{ t('design.help_short') }}</span>
                </button>
            </div>
        </div>

        <div v-if="$slots.bottom" class="af-page-hero__bottom">
            <slot name="bottom" />
        </div>

        <!-- Context Help Drawer -->
        <AppDrawer
            v-model="helpOpen"
            :title="helpTitle || title"
            :subtitle="t('design.context_help_subtitle')"
            icon="solar:question-circle-bold-duotone"
        >
            <div class="af-help-drawer">
                <p class="af-help-drawer__lead">
                    {{ helpText || subtitle || t('design.default_screen_help') }}
                </p>

                <div v-if="helpTips.length" class="af-help-drawer__tips">
                    <div
                        v-for="(tip, idx) in helpTips"
                        :key="idx"
                        class="af-help-drawer__tip"
                    >
                        <AppIcon name="solar:check-circle-bold-duotone" :size="18" tone="gold" />
                        <div>
                            <strong v-if="typeof tip === 'object' && tip.title" class="d-block mb-1">
                                {{ tip.title }}
                            </strong>
                            <span>{{ typeof tip === 'object' ? tip.body : tip }}</span>
                        </div>
                    </div>
                </div>

                <slot name="helpContent" />
            </div>
        </AppDrawer>
    </header>
</template>

<style scoped>
.af-page-hero {
    position: relative;
    padding: 24px 26px;
    margin-block-end: 24px;
    border-radius: var(--r-xl, 24px);
    background: var(--grad-hero-band);
    border: 1px solid var(--border-gold-med);
    box-shadow: var(--shadow-card);
    color: var(--af-text);
    overflow: hidden;
}

.af-page-hero__pattern {
    position: absolute;
    inset: 0;
    background-image: var(--pattern-kufic);
    background-size: 64px 64px;
    opacity: 0.9;
    pointer-events: none;
}

.af-page-hero__glow {
    position: absolute;
    inset-block-start: -60px;
    inset-inline-end: -40px;
    inline-size: 260px;
    block-size: 260px;
    border-radius: 50%;
    background: radial-gradient(circle, rgba(229, 164, 68, 0.22) 0%, transparent 70%);
    pointer-events: none;
}

.af-page-hero__inner {
    position: relative;
    z-index: 1;
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 18px;
}

.af-page-hero__main {
    flex: 1 1 320px;
    min-inline-size: 0;
}

.af-page-hero__crumbs {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 6px;
    margin-block-end: 10px;
    font-size: 0.78rem;
    font-weight: 600;
}

.af-page-hero__crumb-link {
    color: var(--af-amber-300);
    text-decoration: none;
}

.af-page-hero__crumb-link:hover {
    text-decoration: underline;
}

.af-page-hero__crumb-current {
    color: var(--af-text-muted);
}

.af-page-hero__title-row {
    display: flex;
    align-items: flex-start;
    gap: 14px;
}

.af-page-hero__icon {
    display: grid;
    place-items: center;
    inline-size: 50px;
    block-size: 50px;
    border-radius: 16px;
    background: rgba(242, 189, 104, 0.14);
    border: 1px solid rgba(242, 189, 104, 0.34);
    box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.18);
    flex-shrink: 0;
}

.af-page-hero__titles {
    min-inline-size: 0;
}

.af-page-hero__heading-line {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 10px;
}

.af-page-hero__title {
    margin: 0;
    font-family: var(--font-display);
    font-size: clamp(1.35rem, 2.2vw, 1.85rem);
    font-weight: 800;
    line-height: 1.45;
    color: var(--af-text);
}

.af-page-hero__badge {
    padding: 3px 11px;
    border-radius: var(--r-pill);
    background: rgba(242, 189, 104, 0.18);
    border: 1px solid rgba(242, 189, 104, 0.4);
    color: var(--af-amber-300);
    font-size: 0.74rem;
    font-weight: 800;
}

.af-page-hero__subtitle {
    margin: 4px 0 0;
    max-inline-size: 68ch;
    font-size: 0.92rem;
    font-weight: 500;
    line-height: 1.65;
    color: var(--af-text-muted);
}

.af-page-hero__actions {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 10px;
}

.af-page-hero__help-btn {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    min-inline-size: 44px;
    min-block-size: 44px;
    padding: 8px 14px;
    border-radius: var(--r-md, 16px);
    background: rgba(255, 255, 255, 0.06);
    border: 1px solid rgba(242, 189, 104, 0.28);
    color: var(--af-text);
    font-family: var(--font-display);
    font-size: 0.82rem;
    font-weight: 700;
    cursor: pointer;
    transition: all var(--dur-fast) var(--ease-out);
}

.af-page-hero__help-btn:hover {
    background: rgba(242, 189, 104, 0.15);
    border-color: var(--border-gold-strong);
}

.af-page-hero__bottom {
    position: relative;
    z-index: 1;
    margin-block-start: 18px;
    padding-block-start: 16px;
    border-block-start: 1px solid rgba(255, 255, 255, 0.1);
}

.af-help-drawer {
    display: flex;
    flex-direction: column;
    gap: 16px;
}

.af-help-drawer__lead {
    margin: 0;
    font-size: 0.94rem;
    line-height: 1.7;
    color: var(--af-text);
}

.af-help-drawer__tips {
    display: flex;
    flex-direction: column;
    gap: 10px;
}

.af-help-drawer__tip {
    display: flex;
    align-items: flex-start;
    gap: 10px;
    padding: 12px 14px;
    border-radius: var(--r-md, 16px);
    background: rgba(242, 189, 104, 0.08);
    border: 1px solid var(--af-border);
    font-size: 0.86rem;
    line-height: 1.6;
}

@media (max-width: 600px) {
    .af-page-hero {
        padding: 18px 16px;
    }
    .af-page-hero__help-label {
        display: none;
    }
    .af-page-hero__help-btn {
        padding-inline: 11px;
    }
}
</style>
