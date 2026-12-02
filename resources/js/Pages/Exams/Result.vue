<script setup>
import {Head} from '@inertiajs/vue3';import {useI18n} from 'vue-i18n';import AppShell from '../../Layouts/AppShell.vue';
defineProps({exam:Object,attempt:Object});const {t}=useI18n();
</script>
<template>
<Head :title="t('exams.result_title')"/><AppShell :title="t('exams.results')">
<v-btn :href="`/exams/${exam.id}`" variant="text" class="mb-4">{{t('exams.back')}}</v-btn>
<header class="mb-6"><h1 class="text-h4 font-weight-bold mb-3">{{t('exams.result_title')}}</h1><h2 class="text-h6">{{exam.title}}</h2><p class="mt-2">{{attempt.student}} / {{exam.program}} / {{exam.cohort}}</p></header>
<v-card class="pa-6 mb-6"><div class="d-flex justify-space-between flex-wrap align-center ga-4"><div><p class="text-body-2 mb-2">{{t('exams.score')}}</p><strong class="text-h3" dir="ltr">{{attempt.score}} / {{attempt.max_score}}</strong></div><strong class="text-h4" dir="ltr">{{attempt.percentage}}%</strong></div><p class="mt-5 text-body-2">{{t('exams.submitted_at')}}: {{new Date(attempt.submitted_at).toLocaleString()}}</p></v-card>
<v-chip v-if="attempt.passed!==null" :color="attempt.passed?'success':'warning'" class="mb-4">{{t('academics.'+(attempt.passed?'passed':'not_passed'))}}</v-chip><v-alert type="info" class="mb-5">{{t('exams.result_note')}}</v-alert>
<v-card v-for="(q,i) in attempt.review" :key="i" class="pa-5 mb-4"><div class="d-flex justify-space-between flex-wrap ga-3 mb-3"><h3 class="text-h6">{{t('exams.question_number',{number:i+1})}}</h3><v-chip :color="q.score>0?'success':'warning'"><bdi dir="ltr">{{q.score}} / {{q.max_score}}</bdi></v-chip></div><p style="white-space:pre-wrap">{{q.prompt}}</p><p class="mt-3"><strong>{{t('exams.your_answer')}}:</strong> {{q.options.find(o=>o.id===q.selected_option_id)?.text}}</p></v-card>
</AppShell>
</template>
