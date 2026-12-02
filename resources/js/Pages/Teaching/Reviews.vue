<script setup>
import {Head,Link,useForm} from '@inertiajs/vue3';
import {useI18n} from 'vue-i18n';
import AppShell from '../../Layouts/AppShell.vue';
const props=defineProps({assignment:Object,submissions:Object});const {t}=useI18n();
const forms=props.submissions.data.map(s=>useForm({feedback:s.feedback??'',status:'accepted'}));
</script>
<template><Head :title="assignment.title"/><AppShell :title="t('nav.assignments')"><h1 class="text-h5 mb-4">{{assignment.title}}</h1>
    <v-card v-for="(s,i) in submissions.data" :key="s.id" class="pa-5 mb-4"><h2 class="text-h6">{{s.student}} · {{t(`learning.${s.status}`)}}</h2><p style="white-space:pre-wrap;overflow-wrap:anywhere">{{s.body}}</p>
        <audio v-if="s.url&&s.mime?.startsWith('audio/')" controls preload="none" :src="s.url" :aria-label="s.name" style="max-width:100%"/>
        <a v-if="s.url" :href="s.url" class="learning-link">{{s.name}}</a>
        <form v-if="s.status==='submitted'" @submit.prevent="forms[i].post(`/teaching/submissions/${s.id}`,{preserveScroll:true})"><v-textarea v-model="forms[i].feedback" :label="t('learning.feedback')" :error-messages="forms[i].errors.feedback"/>
            <v-select v-model="forms[i].status" :items="['accepted','needs_redo'].map(value=>({value,title:t(`learning.${value}`)}))" :label="t('learning.status')" :error-messages="forms[i].errors.status"/>
            <v-btn type="submit" :loading="forms[i].processing">{{t('learning.save')}}</v-btn>
        </form><p v-else style="white-space:pre-wrap;overflow-wrap:anywhere">{{s.feedback}}</p>
    </v-card>
    <nav class="d-flex ga-3"><Link v-if="submissions.prev_page_url" class="learning-link" :href="submissions.prev_page_url">{{t('learning.previous')}}</Link><Link v-if="submissions.next_page_url" class="learning-link" :href="submissions.next_page_url">{{t('learning.next')}}</Link></nav>
</AppShell></template>
