<script setup>
import {ref} from 'vue';import {Head} from '@inertiajs/vue3';import {useI18n} from 'vue-i18n';import AppShell from '../../Layouts/AppShell.vue';import ActionForm from '../../Components/Academics/ActionForm.vue';import LessonReader from '../../Components/LessonReader.vue';
const props=defineProps({program:Object,canManage:Boolean,prerequisites:Array,lessons:Array,gates:[Object,Array],skills:Array,exams:Array,assignments:Array,students:Array});const {t}=useI18n();const selected=ref(null);
const options=(rows,label='title')=>rows.map(x=>({value:x.id,title:x[label]}));
function fields(lesson){const earlier=props.lessons.slice(0,props.lessons.findIndex(l=>l.key===lesson.key));return [
 {name:'requirements.lesson_keys',label:'lessons',type:'select',multiple:true,items:earlier.map(l=>({value:l.key,title:l.title}))},
 {name:'requirements.exam_id',label:'exam',type:'select',items:options(props.exams)}, {name:'requirements.exam_percent',label:'exam_percent',type:'number',default:60,min:1,max:100},
 {name:'requirements.skill_id',label:'skill',type:'select',items:options(props.skills,'name')},{name:'requirements.skill_level',label:'skill_level',type:'select',default:3,items:[1,2,3,4].map(value=>({value,title:t('academics.level_'+value)}))},
 {name:'requirements.assignment_id',label:'assignment',type:'select',items:options(props.assignments)}, {name:'requirements.release_at',label:'release_at',type:'datetime-local'}];}
function initial(l){const r=JSON.parse(JSON.stringify(props.gates[l.id]?.requirements||{}));if(r.release_at){const d=new Date(r.release_at);r.release_at=new Date(d-d.getTimezoneOffset()*60000).toISOString().slice(0,16);}return {requirements:r};}
</script>
<template><Head :title="t('academics.path')"/><AppShell :title="t('academics.path')"><v-btn href="/academics" variant="text" class="mb-3">{{t('academics.title')}}</v-btn><h1 class="text-h4 font-weight-bold mb-3">{{program.title}}</h1><p class="mb-6">{{t('academics.path')}}</p>
<v-card v-if="prerequisites.length" class="pa-5 mb-6"><h2 class="text-h6 mb-4">{{t('academics.prerequisites')}}</h2><p v-for="p in prerequisites" :key="p.code" class="mb-3">{{p.title||p.code}} <v-chip v-if="p.completed" size="small" color="success">{{t('academics.completed')}}</v-chip></p></v-card>
<v-alert v-if="!lessons.length" type="info">{{t('academics.empty')}}</v-alert>
<v-card v-for="(l,i) in lessons" :key="l.key" class="pa-5 mb-5"><div class="d-flex justify-space-between align-center flex-wrap ga-3 mb-3"><h2 class="text-h6">{{i+1}}. {{l.title}}</h2><v-chip v-if="l.done" color="success">{{t('academics.completed')}}</v-chip><v-chip v-else-if="l.locked" color="warning">{{t('academics.locked')}}</v-chip></div>
 <template v-if="l.locked"><p v-for="reason in l.lock_reasons" :key="reason" class="mb-2">{{t('academics.'+reason)}}</p></template>
 <LessonReader v-else-if="!canManage" :lesson="l"/>
 <div v-if="canManage&&l.id" class="mt-4"><v-btn variant="outlined" @click="selected=selected===l.id?null:l.id">{{t('academics.criteria')}}</v-btn>
  <div v-if="selected===l.id" class="mt-5 path-forms"><section><p class="mb-5">{{t('academics.rules_note')}}</p><ActionForm :key="l.id+'gate'" :action="`/academics/paths/${program.id}/lessons/${l.id}`" method="put" :fields="fields(l)" :initial="initial(l)"/></section><section>
   <h3 class="text-h6 mb-4">{{t('academics.override')}}</h3><ActionForm :action="`/academics/paths/${program.id}/lessons/${l.id}/override`" :fields="[{name:'student_id',label:'student',type:'select',items:options(students,'name'),required:true},{name:'reason',type:'textarea',required:true},{name:'revoke',label:'revoke_override',type:'checkbox',default:false}]"/>
   <template v-if="l.kind==='quiz'"><h3 class="text-h6 my-5">{{t('academics.link_exam')}}</h3><ActionForm :action="`/academics/paths/${program.id}/lessons/${l.id}/exam`" :initial="{exam_id:l.exam_id}" :fields="[{name:'exam_id',label:'exam',type:'select',items:options(exams),required:true}]"/></template>
  </section></div>
 </div>
</v-card></AppShell></template>
<style scoped>.path-forms{display:grid;gap:32px;grid-template-columns:minmax(0,1fr)}@media(min-width:1100px){.path-forms{grid-template-columns:minmax(0,1.2fr) minmax(0,1fr)}}</style>
