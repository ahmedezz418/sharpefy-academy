<script setup>
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import AppChip from './Design/AppChip.vue';

const props = defineProps({ status: { type: String, required: true } });
const { t } = useI18n();

// Status is never colour alone: each state also carries an icon and a text label.
const map = {
    pending: { variant: 'warning', icon: 'solar:clock-circle-bold-duotone' },
    approved: { variant: 'success', icon: 'solar:check-circle-bold-duotone' },
    rejected: { variant: 'error', icon: 'solar:close-circle-bold-duotone' },
    suspended: { variant: 'error', icon: 'solar:pause-circle-bold-duotone' },
};
const cfg = computed(() => map[props.status] ?? { variant: 'info', icon: 'solar:clock-circle-bold-duotone' });
</script>

<template>
    <AppChip :variant="cfg.variant" :icon="cfg.icon">{{ t(`status.${status}`) }}</AppChip>
</template>
