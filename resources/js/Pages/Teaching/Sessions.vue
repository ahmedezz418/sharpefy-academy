<script setup>
import { Head, Link } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import AppShell from '../../Layouts/AppShell.vue';
import { formatDateTime } from '../../utils/format';
defineProps({ cohorts: Object }); const {t} = useI18n();
</script>
<template><Head :title="t('nav.sessions')" /><AppShell :title="t('nav.sessions')">
    <h1 class="text-h5 mb-5">{{t('nav.sessions')}}</h1>
    <v-card v-for="c in cohorts.data" :key="c.id" class="pa-5 mb-4"><h2 class="text-h6">{{c.name}}</h2><div v-for="s in c.sessions" :key="s.id"><Link class="learning-link" :href="`/teaching/sessions/${s.id}`">{{formatDateTime(s.starts_at)}} · {{t(`teaching.${s.status}`)}}</Link></div></v-card>
    <nav class="d-flex ga-3"><Link v-if="cohorts.prev_page_url" class="learning-link" :href="cohorts.prev_page_url">{{t('learning.previous')}}</Link><Link v-if="cohorts.next_page_url" class="learning-link" :href="cohorts.next_page_url">{{t('learning.next')}}</Link></nav>
</AppShell></template>
