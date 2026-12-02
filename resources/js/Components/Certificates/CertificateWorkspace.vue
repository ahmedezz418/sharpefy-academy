<script setup>
import {computed,ref,watch} from 'vue';import {Head,useForm,router} from '@inertiajs/vue3';import {useI18n} from 'vue-i18n';
import AppShell from '../../Layouts/AppShell.vue';import PageLinks from '../PageLinks.vue';import PersonPicker from '../PersonPicker.vue';
const props=defineProps({certificates:Object,canIssue:Boolean,selection:Object,programs:{type:Array,default:()=>[]}});const {t}=useI18n();
const kinds=['completion','attendance','level_report','ijazah'];const revoke=ref(null);
const form=useForm({student_id:props.selection?.student?.id??null,program_id:props.selection?.program_id??null,kind:'completion',student_display_name:props.selection?.student?.name??'',program_display_name:'',details:'',attested:false});
const courseName=computed(()=>form.program_display_name||props.programs.find(p=>p.id===form.program_id)?.title||t('certificates.default_course'));
watch(()=>form.student_id,()=>{form.student_display_name='';});
function issue(){form.post('/admin/certificates',{preserveScroll:true,onSuccess:()=>form.reset()});}
</script>
<template>
<Head :title="t('nav.certificates')"/><AppShell :title="t('nav.certificates')">
<header class="mb-6"><h1 class="text-h4 font-weight-bold mb-2">{{t('nav.certificates')}}</h1><p>{{t('certificates.subtitle')}}</p></header>
<div v-if="canIssue" class="certificate-workspace mb-8">
  <v-card class="pa-5"><h2 class="text-h6 mb-3">{{t('certificates.issue')}}</h2><p class="text-body-2 mb-5">{{t('certificates.issue_help')}}</p>
    <v-form @submit.prevent="issue">
      <PersonPicker :initial-person="selection?.student" v-model="form.student_id" :errors="form.errors.student_id"/>
      <v-select v-model="form.program_id" :items="programs" item-title="title" item-value="id" :label="t('certificates.default_course')" :error-messages="form.errors.program_id" class="mt-4"/>
      <v-text-field v-model="form.student_display_name" :label="t('certificates.student_name_print')" :hint="t('certificates.default_name')" persistent-hint :error-messages="form.errors.student_display_name"/>
      <v-text-field v-model="form.program_display_name" :label="t('certificates.course_name_print')" :hint="t('certificates.default_name')" persistent-hint :error-messages="form.errors.program_display_name" class="mt-3"/>
      <v-expansion-panels class="my-4"><v-expansion-panel :title="t('certificates.other_types')"><v-expansion-panel-text><v-select v-model="form.kind" :items="kinds.map(value=>({value,title:t(`certificates.${value}`)}))" :label="t('forms.type')"/><v-textarea v-model="form.details" :label="t('certificates.details')" rows="3"/></v-expansion-panel-text></v-expansion-panel></v-expansion-panels>
      <v-checkbox v-model="form.attested" :label="t('certificates.attest')" :error-messages="form.errors.attested"/>
      <v-alert v-if="Object.keys(form.errors).length" type="error" class="mb-4">{{Object.values(form.errors).join(' / ')}}</v-alert>
      <v-btn type="submit" color="primary" :loading="form.processing" :disabled="!form.attested">{{t('certificates.issue_confirm')}}</v-btn>
    </v-form>
  </v-card>
  <div><p class="text-body-2 mb-3">{{t('certificates.preview')}}</p><section class="certificate-preview" :aria-label="t('certificates.preview')"><div class="certificate-preview__frame"><p class="certificate-preview__brand">{{t('certificates.academy')}}</p><h2>{{t(`certificates.${form.kind}`)}}</h2><p>{{t('certificates.awarded_to')}}</p><strong class="certificate-preview__name">{{form.student_display_name||t('certificates.default_student')}}</strong><p>{{t('certificates.for_course')}}</p><strong class="certificate-preview__course">{{courseName}}</strong><div class="certificate-preview__rule"></div><small>{{t('certificates.preview_note')}}</small></div></section><p class="text-body-2 mt-4">{{t('certificates.ready_in_account')}}</p><p class="text-body-2 text-medium-emphasis mt-3">{{t('certificates.course_not_finished')}}</p></div>
</div>
<v-alert v-if="!certificates.data.length" type="info">{{t('forms.empty')}}</v-alert>
<v-card v-for="c in certificates.data" :key="c.id" class="pa-5 mb-4">
  <div class="d-flex justify-space-between flex-wrap ga-3"><div><h2 class="text-h6">{{t('certificates.'+c.kind)}}</h2><p class="mt-2">{{c.student}} / {{c.program}}</p><p class="text-body-2 mt-2">{{c.issued_at}}</p></div><v-chip :color="c.revoked?'warning':'success'">{{t('certificates.'+(c.revoked?'revoked':'valid'))}}</v-chip></div>
  <div class="d-flex flex-wrap ga-3 mt-4"><v-btn v-if="!c.revoked" :href="`/certificates/${c.id}/pdf`" color="primary">{{t('certificates.download_pdf')}}</v-btn><v-btn :href="'/certificates/'+c.id" variant="outlined">{{t('certificates.print')}}</v-btn><v-btn :href="'/verify/'+c.code" variant="text">{{t('certificates.verify')}}</v-btn><v-btn v-if="canIssue&&!c.revoked" variant="text" @click="revoke=c">{{t('certificates.revoke')}}</v-btn></div>
</v-card><PageLinks :page="certificates"/>
<v-dialog :model-value="!!revoke" max-width="450" @update:model-value="revoke=null"><v-card class="pa-6"><h2 class="text-h6 mb-4">{{t('certificates.revoke')}}</h2><p>{{revoke?.student}} / {{revoke?.program}}</p><div class="d-flex ga-3 mt-5"><v-btn color="warning" @click="router.post('/admin/certificates/'+revoke.id+'/revoke',{}, {preserveScroll:true,onSuccess:()=>revoke=null})">{{t('common.confirm')}}</v-btn><v-btn variant="text" @click="revoke=null">{{t('common.cancel')}}</v-btn></div></v-card></v-dialog>
</AppShell>
</template>
<style scoped>
.certificate-workspace{display:grid;grid-template-columns:minmax(0,1fr);gap:28px}.certificate-preview{background:#fffdf7;color:#12343c;padding:15px;border:1px solid #d4b372}.certificate-preview__frame{border:3px double #c79948;text-align:center;padding:32px 22px;min-height:350px;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:13px}.certificate-preview__brand,.certificate-preview__course{color:#876018}.certificate-preview h2{font-size:clamp(1.4rem,2vw,2rem);line-height:1.6}.certificate-preview__name{font-size:clamp(1.4rem,2vw,2rem);overflow-wrap:anywhere}.certificate-preview__course{font-size:1.2rem;overflow-wrap:anywhere}.certificate-preview__rule{height:1px;background:#d5b77c;width:80%;margin-top:12px}@media(min-width:1250px){.certificate-workspace{grid-template-columns:minmax(0,1fr) minmax(0,1.1fr)}}
</style>
