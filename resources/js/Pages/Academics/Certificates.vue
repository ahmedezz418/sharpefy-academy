<script setup>
import {Head,router} from '@inertiajs/vue3';import {useI18n} from 'vue-i18n';import AppShell from '../../Layouts/AppShell.vue';import ActionForm from '../../Components/Academics/ActionForm.vue';import PageLinks from '../../Components/PageLinks.vue';
const props=defineProps({programs:Array,programId:Number,criteria:Object,students:Object,exams:Array,skills:Array});const {t}=useI18n();
const options=(rows,label)=>rows.map(r=>({value:r.id,title:r[label]}));
const fields=[{name:'attendance_percent',type:'number',min:0,max:100},{name:'exam_ids',label:'exams',type:'select',multiple:true,items:options(props.exams,'title')},{name:'exam_percent',type:'number',default:60,min:1,max:100,required:true},{name:'skill_ids',label:'skills',type:'select',multiple:true,items:options(props.skills,'name')},{name:'skill_level',type:'select',default:3,items:[1,2,3,4].map(value=>({value,title:t('academics.level_'+value)})),required:true}];
</script>
<template><Head :title="t('academics.certificate_readiness')"/><AppShell :title="t('academics.certificate_readiness')"><h1 class="text-h4 font-weight-bold mb-5">{{t('academics.certificate_readiness')}}</h1>
<v-select :model-value="programId" :items="options(programs,'title')" :label="t('certificates.default_course')" @update:model-value="router.get('/academic-certificates',{program_id:$event})"/>
<v-card v-if="programId" class="pa-5 mb-6"><h2 class="text-h6 mb-5">{{t('academics.criteria')}}</h2><ActionForm :key="programId" :action="`/academic-certificates/${programId}/criteria`" method="put" :fields="fields" :initial="criteria"/></v-card>
<v-card v-for="s in students.data" :key="s.id" class="pa-5 mb-4"><h2 class="text-h6 mb-3">{{s.name}}</h2><v-chip :color="s.missing.length?'warning':'success'">{{t('academics.'+(s.missing.length?'missing':'eligible'))}}</v-chip><p class="mt-3">{{s.missing.map(k=>t('academics.'+k)).join(' / ')}}</p><v-btn v-if="!s.missing.length" :href="`/certificates?student_id=${s.id}&program_id=${programId}`" color="primary" class="mt-4">{{t('academics.issue_certificate')}}</v-btn></v-card><PageLinks :page="students"/>
</AppShell></template>
