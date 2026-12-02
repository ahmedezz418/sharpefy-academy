<script setup>
import {Head} from '@inertiajs/vue3';import {useI18n} from 'vue-i18n';import AppShell from '../../Layouts/AppShell.vue';
defineProps({meetings:Object,mail:Object,payments:Object,notice:String});const {t}=useI18n();
</script>
<template><Head :title="t('academics.providers')"/><AppShell :title="t('academics.providers')"><h1 class="text-h4 font-weight-bold mb-5">{{t('academics.providers')}}</h1><v-alert type="info" class="mb-6">{{notice}}</v-alert>
<v-card class="pa-5 mb-5"><h2 class="text-h6 mb-4">Zoom</h2><v-chip :color="meetings.zoom_enabled&&!meetings.missing_fields.length?'success':'warning'">{{t('academics.'+(meetings.zoom_enabled&&!meetings.missing_fields.length?'eligible':'unavailable'))}}</v-chip><p class="mt-4">{{t('academics.missing')}}: {{meetings.missing_fields.length}}</p></v-card>
<v-card class="pa-5 mb-5"><h2 class="text-h6 mb-4">{{t('nav.messages')}}</h2><v-chip :color="mail.configured?'success':'warning'">{{t('academics.'+(mail.configured?'eligible':'unavailable'))}}</v-chip></v-card>
<v-card class="pa-5"><h2 class="text-h6 mb-4">{{t('nav.payments')}}</h2><v-chip :color="!payments.fake&&payments.configured_gateways.length?'success':'warning'">{{t('academics.'+(!payments.fake&&payments.configured_gateways.length?'eligible':'unavailable'))}}</v-chip><p class="mt-4">{{payments.configured_gateways.join(' / ')||'—'}}</p></v-card>
</AppShell></template>
