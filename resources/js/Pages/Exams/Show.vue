<script setup>
import {computed,ref,watch,onMounted,onBeforeUnmount} from 'vue';import axios from 'axios';import ActionForm from '../../Components/Academics/ActionForm.vue';import {Head,useForm,router} from '@inertiajs/vue3';import {useI18n} from 'vue-i18n';import AppShell from '../../Layouts/AppShell.vue';import PageLinks from '../../Components/PageLinks.vue';
const props=defineProps({exam:Object,questions:Array,canManage:Boolean,canTake:Boolean,ownAttempt:Number,attempts:Object,sitting:Object,serverNow:String,students:Array,progressionLocked:Boolean});const {t}=useI18n();
const form=useForm({answers:{},sitting_id:null});const confirm=ref(false),changing=ref(false);const answered=computed(()=>Object.keys(form.answers).length);
function state(status){changing.value=true;router.post(`/teaching/exams/${props.exam.id}/state`,{status},{onFinish:()=>changing.value=false});}
const saveStatus=ref('saved'),clock=ref(Date.now());let debounce=null,interval=null,saving=false,again=false,submitting=false,autoSent=false;let revision=0,loadedAt=Date.now();
watch(()=>props.sitting?.id,()=>{form.answers=JSON.parse(JSON.stringify(props.sitting?.answers||{}));form.sitting_id=props.sitting?.id??null;revision=props.sitting?.answers_revision??0;},{immediate:true});
watch(()=>props.serverNow,()=>loadedAt=Date.now());
const remaining=computed(()=>props.sitting?.expires_at?Math.max(0,Math.ceil((Date.parse(props.sitting.expires_at)-Date.parse(props.serverNow)-(clock.value-loadedAt))/1000)):null);
async function autosave(){
 if(!props.sitting||!props.canTake||submitting)return;if(saving){again=true;return;}if(remaining.value===0)return;
 saving=true;saveStatus.value='saving';
 try{const response=await axios.put(`/exams/${props.exam.id}/answers`,{sitting_id:props.sitting.id,answers:{...form.answers},revision});revision=response.data.revision;saveStatus.value='saved';}
 catch(e){saveStatus.value='save_failed';again=false;}finally{saving=false;if(again){again=false;await autosave();}}
}
watch(()=>form.answers,()=>{if(!props.sitting)return;saveStatus.value='saving';clearTimeout(debounce);debounce=setTimeout(autosave,400);},{deep:true});
async function submit(){if(submitting)return;clearTimeout(debounce);while(saving)await new Promise(resolve=>setTimeout(resolve,50));submitting=true;form.sitting_id=props.sitting?.id??null;form.post(`/exams/${props.exam.id}/submit`,{onFinish:()=>{confirm.value=false;submitting=false;}});}
onMounted(()=>{interval=setInterval(()=>{clock.value=Date.now();if(remaining.value===0&&props.canTake&&props.sitting&&!submitting&&!autoSent){autoSent=true;submit();}},1000);});
onBeforeUnmount(()=>{clearTimeout(debounce);clearInterval(interval);});
</script>
<template>
<Head :title="exam.title"/><AppShell :title="t('exams.title')">
  <v-btn href="/exams" variant="text" class="mb-3">{{t('exams.back')}}</v-btn>
  <header class="mb-6"><div class="d-flex justify-space-between flex-wrap ga-4"><h1 class="text-h4 font-weight-bold">{{exam.title}}</h1><v-chip :color="exam.status==='open'?'success':'default'">{{t(`exams.${exam.status}`)}}</v-chip></div><p class="mt-3">{{exam.program}} / {{exam.cohort}}</p><p class="mt-2">{{t('exams.questions_count',{count:exam.questions_count})}}<template v-if="exam.max_score!==null"> / {{t('exams.total_points',{count:exam.max_score})}}</template></p><p v-if="exam.instructions" class="exam-instructions mt-4">{{exam.instructions}}</p></header>
  <v-alert v-if="$page.props.errors.status||$page.props.errors.exam" type="error" class="mb-5">{{$page.props.errors.status||$page.props.errors.exam}}</v-alert>
  <div v-if="canManage" class="d-flex flex-wrap ga-3 mb-6"><v-btn v-if="exam.status==='draft'" :href="`/teaching/exams/${exam.id}/edit`" variant="outlined">{{t('exams.edit')}}</v-btn><v-btn v-if="exam.status!=='open'" color="primary" :loading="changing" @click="state('open')">{{t('exams.open_students')}}</v-btn><v-btn v-else color="warning" variant="outlined" :loading="changing" @click="state('closed')">{{t('exams.close_exam')}}</v-btn></div>
  <v-alert v-if="canManage&&exam.status!=='draft'" type="info" class="mb-5">{{t('exams.frozen')}}</v-alert>
  <v-alert v-if="canTake&&exam.duration_minutes" type="info" class="mb-5">{{t('academics.timer_note')}}</v-alert>
  <v-btn v-if="canTake&&!sitting" color="primary" class="mb-5" @click="router.post(`/exams/${exam.id}/start`)">{{t('academics.start_exam')}}</v-btn>
  <div v-if="canTake&&sitting" class="d-flex flex-wrap ga-4 mb-5" aria-live="polite"><strong v-if="remaining!==null">{{t('academics.time_left')}}: <bdi dir="ltr">{{Math.floor(remaining/60)}}:{{String(remaining%60).padStart(2,'0')}}</bdi></strong><span :class="saveStatus==='save_failed'?'text-error':''">{{t('academics.'+saveStatus)}}</span><v-btn v-if="saveStatus==='save_failed'" variant="outlined" @click="autosave">{{t('academics.retry')}}</v-btn></div>
  <v-alert v-if="progressionLocked" type="info" class="mb-5">{{t('academics.locked')}}</v-alert>
  <v-btn v-if="ownAttempt" :href="`/exams/${exam.id}/results/${ownAttempt}`" color="primary" class="mb-5">{{t('exams.view_result')}}</v-btn>
  <form v-if="questions.length&&(canManage||sitting)" @submit.prevent="confirm=true">
    <v-card v-for="(q,i) in questions" :key="q.id" class="pa-5 mb-4">
      <div class="d-flex justify-space-between flex-wrap ga-3 mb-3"><h2 class="text-h6">{{t('exams.question_number',{number:i+1})}}</h2><span>{{t('exams.total_points',{count:q.points})}}</span></div><p class="text-body-1 exam-instructions mb-4">{{q.prompt}}</p>
      <v-radio-group v-if="canTake" v-model="form.answers[q.id]" :aria-label="q.prompt"><v-radio v-for="o in q.options" :key="o.id" :value="o.id" :label="o.text" class="mb-2"/></v-radio-group>
      <ul v-else class="exam-choice-list"><li v-for="o in q.options" :key="o.id"><span>{{o.text}}</span><v-chip v-if="o.id===q.correct_option_id" size="small" color="success">{{t('exams.correct_answer')}}</v-chip></li></ul>
    </v-card>
    <v-alert v-if="form.errors.answers" type="error" class="mb-4">{{form.errors.answers}}</v-alert>
    <div v-if="canTake" class="d-flex align-center flex-wrap ga-4 my-5"><p aria-live="polite">{{t('exams.answered',{done:answered,total:questions.length})}}</p><v-btn type="submit" color="primary" :disabled="answered!==questions.length" :loading="form.processing">{{t('exams.submit')}}</v-btn></div>
  </form>
  <v-card v-if="canManage&&students?.length" class="pa-5 mt-6"><h2 class="text-h6 mb-4">{{t('academics.retake')}}</h2><ActionForm :action="`/teaching/exams/${exam.id}/retake`" :fields="[{name:'student_id',label:'student',type:'select',items:students.map(s=>({value:s.id,title:s.name})),required:true},{name:'reason',type:'textarea',required:true}]" submit-label="retake"/></v-card>
  <section v-if="canManage||attempts.data.length" class="mt-8"><h2 class="text-h5 mb-4">{{t('exams.results')}}</h2><p v-if="!attempts.data.length">{{t('exams.no_results')}}</p><v-card v-for="a in attempts.data" :key="a.id" class="pa-4 mb-3"><div class="d-flex justify-space-between align-center flex-wrap ga-3"><div><strong>{{a.student}}</strong><p><bdi dir="ltr">{{a.score}} / {{a.max_score}} ({{a.percentage}}%)</bdi></p></div><v-btn :href="`/exams/${exam.id}/results/${a.id}`" variant="outlined">{{t('exams.view_result')}}</v-btn></div></v-card><PageLinks :page="attempts"/></section>
  <v-dialog v-model="confirm" max-width="500"><v-card class="pa-6"><h2 class="text-h6 mb-3">{{t('exams.confirm_submit')}}</h2><p class="mb-5">{{t('exams.confirm_submit')}}</p><div class="d-flex ga-3"><v-btn color="primary" :loading="form.processing" @click="submit">{{t('exams.submit')}}</v-btn><v-btn variant="text" :disabled="form.processing" @click="confirm=false">{{t('common.cancel')}}</v-btn></div></v-card></v-dialog>
</AppShell>
</template>
<style scoped>.exam-instructions{white-space:pre-wrap;overflow-wrap:anywhere}.exam-choice-list{padding-inline-start:22px}.exam-choice-list li{padding:10px 0;display:flex;gap:12px;align-items:center;flex-wrap:wrap}</style>
