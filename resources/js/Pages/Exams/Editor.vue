<script setup>
import {computed} from 'vue';import {Head,useForm} from '@inertiajs/vue3';import {useI18n} from 'vue-i18n';
import AppShell from '../../Layouts/AppShell.vue';
const props=defineProps({exam:Object,cohorts:Array,bank:{type:Array,default:()=>[]}});const {t}=useI18n();
const question=()=>({prompt:'',options:['',''],correct_index:null,points:1});
const form=useForm({cohort_id:props.exam?.cohort_id??null,title:props.exam?.title??'',instructions:props.exam?.instructions??'',duration_minutes:props.exam?.duration_minutes??null,pass_percent:props.exam?.pass_percent??60,draw_count:props.exam?.draw_count??null,shuffle_options:props.exam?.shuffle_options??false,questions:props.exam?.questions?JSON.parse(JSON.stringify(props.exam.questions)):[question()]});
function addBank(id){const b=props.bank.find(b=>b.id===id);if(b&&b.cohort_id===form.cohort_id&&form.questions.length<100)form.questions.push(JSON.parse(JSON.stringify(b.question)));}
const total=computed(()=>form.questions.reduce((n,q)=>n+(Number(q.points)||0),0));
function removeOption(q,i){q.options.splice(i,1);if(q.correct_index===i)q.correct_index=null;else if(q.correct_index>i)q.correct_index--;}
function save(){props.exam?form.put(`/teaching/exams/${props.exam.id}`):form.post('/teaching/exams');}
</script>
<template>
<Head :title="t('exams.create')"/><AppShell :title="t('exams.create')">
<div class="mb-6"><h1 class="text-h4 font-weight-bold mb-2">{{exam?t('exams.edit'):t('exams.create')}}</h1><p>{{t('exams.draft_note')}}</p></div>
<v-alert v-if="!cohorts.length" type="info" class="mb-5">{{t('exams.no_cohorts')}}</v-alert>
<v-form @submit.prevent="save">
  <v-card class="pa-5 mb-6"><v-select v-model="form.cohort_id" :disabled="!!exam" :items="cohorts.map(c=>({value:c.id,title:c.program+' / '+c.name}))" :label="t('exams.cohort')" :error-messages="form.errors.cohort_id"/>
    <v-text-field v-model="form.title" :label="t('exams.exam_title')" maxlength="255" :error-messages="form.errors.title"/>
    <v-textarea v-model="form.instructions" :label="t('exams.instructions')" rows="3" :error-messages="form.errors.instructions"/>
    <v-text-field v-model.number="form.duration_minutes" type="number" min="1" max="240" :label="t('academics.duration_minutes')" :error-messages="form.errors.duration_minutes"/>
    <v-text-field v-model.number="form.pass_percent" type="number" min="1" max="100" :label="t('academics.pass_percent')" :error-messages="form.errors.pass_percent"/>
    <v-text-field v-model.number="form.draw_count" type="number" min="1" :max="form.questions.length" :label="t('academics.draw_count')" :error-messages="form.errors.draw_count"/>
    <v-checkbox v-model="form.shuffle_options" :label="t('academics.shuffle_options')"/>
    <v-select :items="bank.filter(b=>b.cohort_id===form.cohort_id).map(b=>({value:b.id,title:b.question.prompt+' / '+t('academics.'+b.difficulty)}))" :label="t('academics.add_from_bank')" @update:model-value="addBank"/>
    <v-btn href="/teaching/question-bank" variant="text">{{t('academics.question_bank')}}</v-btn>
  </v-card>
  <v-card v-for="(q,i) in form.questions" :key="i" class="pa-5 mb-5">
    <div class="d-flex justify-space-between align-center ga-3 mb-4"><h2 class="text-h6">{{t('exams.question_number',{number:i+1})}}</h2><v-btn type="button" :disabled="form.questions.length===1" variant="text" @click="form.questions.splice(i,1)">{{t('exams.remove_question')}}</v-btn></div>
    <v-textarea v-model="q.prompt" :label="t('exams.prompt')" rows="2" :error-messages="form.errors[`questions.${i}.prompt`]"/>
    <v-text-field v-model.number="q.points" :label="t('exams.points')" type="number" min="1" max="100" :error-messages="form.errors[`questions.${i}.points`]"/>
    <fieldset class="exam-options"><legend>{{t('exams.choose_correct')}}</legend>
      <div v-for="(_,j) in q.options" :key="j" class="exam-option-editor">
        <v-text-field v-model="q.options[j]" :label="t('exams.option_number',{number:j+1})" :error-messages="form.errors[`questions.${i}.options.${j}`]" hide-details="auto"/>
        <label class="exam-correct-choice"><input v-model="q.correct_index" type="radio" :name="`correct-${i}`" :value="j">{{t('exams.correct_answer')}}</label>
        <v-btn type="button" size="small" variant="text" :disabled="q.options.length<=2" @click="removeOption(q,j)">{{t('exams.remove_option')}}</v-btn>
      </div>
    </fieldset>
    <p v-if="form.errors[`questions.${i}.correct_index`]" class="text-error" role="alert">{{form.errors[`questions.${i}.correct_index`]}}</p>
    <v-btn type="button" variant="outlined" :disabled="q.options.length>=8" class="mt-3" @click="q.options.push('')">{{t('exams.add_option')}}</v-btn>
  </v-card>
  <v-alert v-if="Object.keys(form.errors).length" type="error" class="mb-4">{{Object.values(form.errors).join(' / ')}}</v-alert>
  <div class="d-flex flex-wrap align-center ga-3"><v-btn type="button" variant="outlined" :disabled="form.questions.length>=100" @click="form.questions.push(question())">{{t('exams.add_question')}}</v-btn><strong>{{t('exams.total_points',{count:total})}}</strong><v-btn type="submit" color="primary" :loading="form.processing" :disabled="!cohorts.length">{{t('exams.save_draft')}}</v-btn></div>
</v-form>
</AppShell>
</template>
<style scoped>
.exam-options{border:0;padding:0;min-width:0}.exam-options legend{font-weight:700;margin-bottom:14px}.exam-option-editor{display:flex;align-items:center;gap:12px;margin-bottom:16px}.exam-option-editor>.v-input{flex:1;min-width:120px}.exam-correct-choice{display:flex;align-items:center;gap:7px;cursor:pointer;min-height:44px}.exam-correct-choice input{width:20px;height:20px;accent-color:var(--af-primary)}@media(max-width:650px){.exam-option-editor{flex-wrap:wrap}.exam-option-editor>.v-input{flex-basis:100%}}
</style>
