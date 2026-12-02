<script setup>
import { Link } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
const { t }=useI18n();
defineProps({ page: { type: Object, required: true } });
</script>
<template><nav v-if="page.last_page > 1" class="d-flex flex-wrap ga-2 mt-5" :aria-label="t('forms.pagination')"><template v-for="(link,i) in page.links" :key="i"><Link v-if="link.url" :href="link.url" class="page-link" :aria-current="link.active?'page':undefined" v-html="link.label" /><span v-else class="page-link" v-html="link.label" /></template></nav></template>
<style scoped>.page-link{min-height:44px;min-width:44px;padding:10px;display:inline-flex;align-items:center;justify-content:center;border:1px solid currentColor;border-radius:8px;color:inherit;text-decoration:none}.page-link[aria-current]{font-weight:700}</style>
