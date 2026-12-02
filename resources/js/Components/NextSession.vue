<script setup>
import { useI18n } from 'vue-i18n';
import { deviceZone, formatDateTime } from '../utils/format';
import AppButton from './Design/AppButton.vue';
import AppIcon from './Design/AppIcon.vue';

defineProps({ session: { type: Object, required: true }, label: { type: String, default: '' } });
const { t } = useI18n();
const zone = deviceZone();
</script>

<template>
    <div>
        <div class="d-flex align-center ga-3 mb-3">
            <span class="af-next-session__avatar" aria-hidden="true">
                <AppIcon name="solar:calendar-bold-duotone" :size="20" />
            </span>
            <div class="min-w-0">
                <div class="text-body-2 text-medium-emphasis">{{ label }}</div>
                <div class="text-subtitle-1 font-weight-bold text-wrap">{{ session.program }}</div>
            </div>
        </div>
        <div class="text-h6 font-weight-bold mb-1" style="line-height: 1.5">{{ formatDateTime(session.starts_at) }}</div>
        <div class="text-body-2 text-medium-emphasis mb-4">
            {{ t('session.number', { n: session.number }) }} · {{ session.cohort }} · {{ t('session.zone', { zone }) }}
        </div>
        <AppButton
            v-if="session.join_url"
            variant="primary"
            :href="session.join_url"
            target="_blank"
            rel="noopener"
            icon="solar:videocamera-record-bold-duotone"
        >
            {{ t('session.join') }}
        </AppButton>
        <template v-else>
            <AppButton
                variant="secondary"
                disabled
                icon="solar:videocamera-record-bold-duotone"
                aria-describedby="join-reason"
            >
                {{ t('session.join') }}
            </AppButton>
            <p id="join-reason" class="text-body-2 text-medium-emphasis mt-2">{{ t('session.not_started') }}</p>
        </template>
    </div>
</template>

<style scoped>
.af-next-session__avatar {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    inline-size: 40px;
    block-size: 40px;
    border-radius: 12px;
    background: rgba(229, 169, 60, 0.14);
    border: 1px solid rgba(229, 169, 60, 0.3);
    color: var(--af-amber-300, #EFC270);
    flex-shrink: 0;
}
</style>
