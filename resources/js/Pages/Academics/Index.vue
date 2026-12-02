<script setup>
import {ref} from 'vue';import {Head,router} from '@inertiajs/vue3';import {useI18n} from 'vue-i18n';
import AppShell from '../../Layouts/AppShell.vue';import PageLinks from '../../Components/PageLinks.vue';
const props=defineProps({enrollments:Object,q:String,staff:Boolean});const {t}=useI18n();const search=ref(props.q);
</script>
<template><Head :title="t('academics.title')"/><AppShell :title="t('academics.title')">
<header class="mb-6"><h1 class="text-h4 font-weight-bold mb-3">{{t('academics.title')}}</h1><p>{{t('academics.subtitle')}}</p></header>
<div class="d-flex flex-wrap ga-3 mb-6"><v-btn href="/academic-schedule" variant="outlined">{{t('academics.schedule')}}</v-btn><v-btn v-if="staff" href="/academic-operations" variant="outlined">{{t('academics.operations')}}</v-btn></div>
<form @submit.prevent="router.get('/academics',{q:search})" class="d-flex align-center ga-3 mb-5"><v-text-field v-model="search" :label="t('academics.search')" hide-details clearable/><v-btn type="submit">{{t('academics.search')}}</v-btn></form>
<v-alert v-if="!enrollments.data.length" type="info">{{t('academics.empty')}}</v-alert>
<v-card v-for="e in enrollments.data" :key="e.id" class="pa-5 mb-4"><div class="d-flex justify-space-between align-center flex-wrap ga-4"><div><h2 class="text-h6">{{e.student}}</h2><p class="mt-2">{{e.program}} / {{e.cohort}}</p><v-chip v-if="staff&&e.warnings" color="warning" class="mt-3">{{t('academics.interventions')}}: {{e.warnings}}</v-chip></div><v-btn :href="`/academics/enrollments/${e.id}`" color="primary">{{t('academics.open')}}</v-btn></div></v-card><PageLinks :page="enrollments"/>
</AppShell></template>
