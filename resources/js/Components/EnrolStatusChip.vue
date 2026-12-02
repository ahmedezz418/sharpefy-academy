<script setup>
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import AppChip from './Design/AppChip.vue';

const props = defineProps({ status: { type: String, required: true } });
const { t } = useI18n();

// Status is never colour alone: each state also has an icon and a text label.
const map = {
    pending: ['warning', 'solar:clock-circle-bold-duotone'],
    active: ['success', 'solar:check-circle-bold-duotone'],
    waitlisted: ['info', 'solar:bill-list-bold-duotone'],
    paused: ['warning', 'solar:pause-circle-bold-duotone'],
    completed: ['gold', 'solar:diploma-bold-duotone'],
    cancelled: ['error', 'solar:close-circle-bold-duotone'],
};
const cfg = computed(() => map[props.status] ?? ['info', 'solar:clock-circle-bold-duotone']);
</script>

<template>
    <AppChip :variant="cfg[0]" :icon="cfg[1]">{{ t(`enrol.${status}`) }}</AppChip>
</template>
