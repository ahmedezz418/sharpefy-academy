<script setup>
import {Head,Link,useForm} from '@inertiajs/vue3';
import {useI18n} from 'vue-i18n';
import {computed} from 'vue';
import AppShell from '../../Layouts/AppShell.vue';
const props=defineProps({cohorts:Object,assignments:Object});const {t}=useI18n();
const form=useForm({cohort_id:null,student_id:null,title:'',instructions:'',due_at:''});
const students=computed(()=>props.cohorts.data.find(c=>c.id===form.cohort_id)?.students??[]);
</script>
<template><Head :title="t('nav.assignments')"/><AppShell :title="t('nav.assignments')"><h1 class="text-h5 mb-4">{{t('nav.assignments')}}</h1>
    <v-card class="pa-5 mb-5"><form @submit.prevent="form.transform(data=>({...data,due_at:data.due_at ? new Date(data.due_at).toISOString() : null})).post('/teaching/assignments')">
        <v-select v-model="form.cohort_id" :items="cohorts.data.map(c=>({value:c.id,title:c.name}))" :label="t('learning.circle')" :error-messages="form.errors.cohort_id" @update:model-value="form.student_id=null"/>
        <nav class="d-flex ga-3"><Link v-if="cohorts.prev_page_url" class="learning-link" :href="cohorts.prev_page_url">{{t('learning.previous')}}</Link><Link v-if="cohorts.next_page_url" class="learning-link" :href="cohorts.next_page_url">{{t('learning.next')}}</Link></nav>
        <v-select v-model="form.student_id" clearable :items="students.map(s=>({value:s.id,title:s.name}))" :label="t('learning.target_student')" :error-messages="form.errors.student_id"/>
        <v-text-field v-model="form.title" :label="t('learning.title')" :error-messages="form.errors.title"/>
        <v-textarea v-model="form.instructions" :label="t('learning.instructions')" :error-messages="form.errors.instructions"/>
        <v-text-field v-model="form.due_at" type="datetime-local" :label="t('learning.due')" :error-messages="form.errors.due_at"/>
        <v-btn type="submit" color="primary" :loading="form.processing">{{t('learning.save')}}</v-btn>
    </form></v-card>
    <v-card v-for="a in assignments.data" :key="a.id" class="pa-5 mb-3"><Link :href="`/teaching/assignments/${a.id}`" class="learning-link">{{a.title}}</Link></v-card>
    <nav class="d-flex ga-3"><Link v-if="assignments.prev_page_url" class="learning-link" :href="assignments.prev_page_url">{{t('learning.previous')}}</Link><Link v-if="assignments.next_page_url" class="learning-link" :href="assignments.next_page_url">{{t('learning.next')}}</Link></nav>
</AppShell></template>
