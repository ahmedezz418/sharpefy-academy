<script setup>
import { Head, useForm, usePage } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import AppShell from '../../Layouts/AppShell.vue';
import AudioRecorder from '../../Components/AudioRecorder.vue';
defineProps({assignment:Object,submission:Object,audioLimit:Number,fileLimit:Number});
const {t}=useI18n(), page=usePage(); const form=useForm({body:'',upload:null,audio:false});
function attach(e){form.upload=e.target.files[0]??null;form.audio=form.upload?.name.toLowerCase().endsWith('.wav')??false;}
</script>
<template><Head :title="assignment.title"/><AppShell :title="t('nav.assignments')">
    <h1 class="text-h5 mb-4">{{assignment.title}}</h1><p class="mb-5" style="white-space:pre-wrap;overflow-wrap:anywhere">{{assignment.instructions}}</p>
    <v-card v-if="submission" class="pa-5 mb-5"><h2 class="text-h6">{{t(`learning.${submission.status}`)}}</h2><p style="white-space:pre-wrap;overflow-wrap:anywhere">{{submission.body}}</p>
        <audio v-if="submission.url && submission.mime?.startsWith('audio/')" controls preload="none" :src="submission.url" :aria-label="submission.name" style="max-width:100%"/>
        <a v-if="submission.url" :href="submission.url" class="learning-link">{{submission.name}}</a><p style="white-space:pre-wrap;overflow-wrap:anywhere">{{submission.feedback}}</p>
    </v-card>
    <v-card v-if="page.props.auth.user.role==='student' && submission?.status!=='accepted'" class="pa-5"><form @submit.prevent="form.post(`/work/${assignment.id}`,{forceFormData:true,preserveScroll:true})">
        <v-textarea v-model="form.body" :label="t('learning.answer')" :error-messages="form.errors.body"/>
        <AudioRecorder :seconds="audioLimit" @recorded="form.upload=$event;form.audio=true"/>
        <label class="d-block my-3">{{t('learning.upload')}} <input type="file" accept=".pdf,.jpg,.jpeg,.png,.txt,.wav" @change="attach"/></label>
        <p>{{t('learning.file_cap',{kb:fileLimit})}}</p><p v-if="form.upload">{{form.upload.name}}</p><p v-if="form.errors.upload" role="alert">{{form.errors.upload}}</p>
        <v-btn type="submit" color="primary" :loading="form.processing">{{t('learning.submit')}}</v-btn>
    </form></v-card>
</AppShell></template>
