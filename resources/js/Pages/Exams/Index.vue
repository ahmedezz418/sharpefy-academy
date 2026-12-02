<script setup>
import {Head,Link} from '@inertiajs/vue3';
import {useI18n} from 'vue-i18n';
import AppShell from '../../Layouts/AppShell.vue';
import PageLinks from '../../Components/PageLinks.vue';
defineProps({exams:Object,canManage:Boolean});
const {t}=useI18n();
</script>
<template>
<Head :title="t('exams.title')"/><AppShell :title="t('exams.title')">
  <div class="d-flex justify-space-between align-start flex-wrap ga-4 mb-6">
    <div><h1 class="text-h4 font-weight-bold mb-2">{{t('exams.title')}}</h1><p>{{canManage?t('exams.manage_intro'):t('exams.learner_intro')}}</p></div>
    <v-btn v-if="canManage" href="/teaching/exams/create" color="primary">{{t('exams.create')}}</v-btn>
  </div>
  <v-card v-if="!exams.data.length" class="pa-8 text-center"><h2 class="text-h6 mb-2">{{t('exams.empty')}}</h2><p>{{canManage?t('exams.empty_manage'):t('exams.empty_learner')}}</p></v-card>
  <v-card v-for="exam in exams.data" :key="exam.id" class="pa-5 mb-4">
    <div class="d-flex justify-space-between flex-wrap ga-3"><div><h2 class="text-h6 mb-2"><Link :href="`/exams/${exam.id}`">{{exam.title}}</Link></h2><p class="text-body-2 text-medium-emphasis">{{exam.program}} / {{exam.cohort}}</p></div><v-chip :color="exam.status==='open'?'success':'default'">{{t(`exams.${exam.status}`)}}</v-chip></div>
    <div class="d-flex flex-wrap ga-4 mt-4 text-body-2"><span>{{t('exams.questions_count',{count:exam.questions_count})}}</span><span v-if="exam.max_score!==null">{{t('exams.total_points',{count:exam.max_score})}}</span><span v-if="canManage">{{t('exams.attempts_count',{count:exam.attempts_count})}}</span></div>
    <v-btn :href="`/exams/${exam.id}`" class="mt-4" variant="outlined">{{exam.submitted?t('exams.view_result'):t('exams.open_exam')}}</v-btn>
  </v-card>
  <PageLinks :page="exams"/>
</AppShell>
</template>
