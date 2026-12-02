<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import AppShell from '../../Layouts/AppShell.vue';
const props=defineProps({session:Object,students:Array}); const {t}=useI18n();
const forms=props.students.map(s => useForm({student_id:s.id,attendance:s.attendance ?? 'present',topic:s.log?.topic ?? '',task:s.log?.task ?? '',note:s.log?.note ?? '',review_date:s.log?.review_date ?? ''}));
const schedule=useForm({starts_at:props.session.starts_at,ends_at:props.session.ends_at,status:props.session.status});
</script>
<template><Head :title="t('nav.sessions')"/><AppShell :title="t('nav.sessions')">
    <h1 class="text-h5 mb-4">{{t('teaching.tracking')}}</h1>
    <v-card class="pa-5 mb-5"><form @submit.prevent="schedule.post(`/teaching/sessions/${session.id}/schedule`)">
        <v-text-field v-model="schedule.starts_at" :label="t('teaching.starts')" :error-messages="schedule.errors.starts_at" dir="ltr"/>
        <v-text-field v-model="schedule.ends_at" :label="t('teaching.ends')" :error-messages="schedule.errors.ends_at" dir="ltr"/>
        <v-select v-model="schedule.status" :label="t('learning.status')" :items="['scheduled','done','cancelled'].map(value=>({value,title:t(`teaching.${value}`)}))"/>
        <v-btn type="submit" :loading="schedule.processing">{{t('learning.save')}}</v-btn>
    </form></v-card>
    <v-card v-for="(s,i) in students" :key="s.id" class="pa-5 mb-4"><h2 class="text-h6 mb-4">{{s.name}}</h2>
        <form @submit.prevent="forms[i].post(`/teaching/sessions/${session.id}`, {preserveScroll:true})">
            <v-select v-model="forms[i].attendance" :label="t('teaching.attendance')" :items="['present','absent','excused'].map(value=>({value,title:t(`teaching.${value}`)}))"/>
            <v-textarea v-for="field in ['topic','task','note']" :key="field" v-model="forms[i][field]" :label="t(`teaching.${field}`)" :error-messages="forms[i].errors[field]" rows="2"/>
            <v-text-field v-model="forms[i].review_date" type="date" :label="t('teaching.review_date')" :error-messages="forms[i].errors.review_date"/>
            <v-btn type="submit" color="primary" :loading="forms[i].processing">{{t('learning.save')}}</v-btn>
        </form>
    </v-card>
</AppShell></template>
