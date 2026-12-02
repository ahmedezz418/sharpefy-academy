<script setup>
import {Head,Link,usePage} from '@inertiajs/vue3';import {useI18n} from 'vue-i18n';import AppShell from '../Layouts/AppShell.vue';import PageLinks from '../Components/PageLinks.vue';
defineProps({submissions:Object});const {t}=useI18n();const page=usePage();
</script>
<template><Head :title="t('nav.requests')"/><AppShell :title="t('nav.requests')"><h1 class="text-h5 mb-5">{{t('nav.requests')}}</h1><div class="d-flex flex-wrap ga-3 mb-5"><v-btn href="/forms/placement">{{t('forms.placement')}}</v-btn><v-btn href="/forms/supported-seat">{{t('forms.support')}}</v-btn><v-btn href="/forms/contact">{{t('forms.contact')}}</v-btn></div><v-card v-for="s in submissions.data" :key="s.id" class="pa-5 mb-3"><h2 class="text-h6">{{s.titles[page.props.locale]||s.titles.ar}}</h2><p>{{t('forms.status_'+s.status)}}</p><a :href="'/requests/'+s.id" class="request-link">{{t('communication.open')}} #{{s.id}}</a></v-card><p v-if="!submissions.data.length">{{t('forms.empty')}}</p><PageLinks :page="submissions"/></AppShell></template>
<style scoped>h1,h2{line-height:1.5!important}.request-link{min-height:44px;display:inline-flex;align-items:center}</style>
