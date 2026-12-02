<script setup>
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import AppChip from './Design/AppChip.vue';

const props = defineProps({ state: { type: String, required: true } });
const { t } = useI18n();

const map = {
    draft: ['neutral', 'solar:pen-new-square-bold-duotone'],
    in_review: ['warning', 'solar:magnifer-bold-duotone'],
    approved: ['info', 'solar:verified-check-bold-duotone'],
    registration_open: ['success', 'solar:check-circle-bold-duotone'],
    full: ['warning', 'solar:users-group-rounded-bold-duotone'],
    started: ['gold', 'solar:play-circle-bold-duotone'],
    closed: ['neutral', 'solar:lock-bold-duotone'],
    archived: ['neutral', 'solar:archive-bold-duotone'],
};
const cfg = computed(() => map[props.state] ?? ['neutral', 'solar:pen-new-square-bold-duotone']);
</script>

<template>
    <AppChip :variant="cfg[0]" :icon="cfg[1]">{{ t(`state.${state}`) }}</AppChip>
</template>
