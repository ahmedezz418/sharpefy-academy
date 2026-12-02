<script setup>
import{ref,onMounted,onBeforeUnmount}from'vue';import{useI18n}from'vue-i18n';import{workspaceRequest}from'../../adapters/workspaceAdapter';import AppButton from'../Design/AppButton.vue';
const{t,locale,te}=useI18n();const data=ref(null),busy=ref(false),error=ref(false);let abort,requestId=0;
async function load(week){const id=++requestId;abort?.abort();abort=new AbortController();busy.value=true;error.value=false;try{const result=await workspaceRequest('/teacher/workspace/week'+(week?'?week='+week:''),{signal:abort.signal});if(id===requestId)data.value=result;}catch(e){if(id===requestId&&e.name!=='AbortError')error.value=true;}finally{if(id===requestId)busy.value=false;}}
const day=date=>new Intl.DateTimeFormat(locale.value,{weekday:'short',day:'numeric',month:'short',timeZone:'UTC'}).format(new Date(date+'T12:00:00Z'));
const time=(value,date)=>{
 const options={hour:'2-digit',minute:'2-digit',timeZone:data.value.timezone};
 const parts=new Intl.DateTimeFormat('en',{year:'numeric',month:'2-digit',day:'2-digit',timeZone:data.value.timezone}).formatToParts(new Date(value));
 const localDate=['year','month','day'].map(key=>parts.find(part=>part.type===key).value).join('-');
 if(localDate!==date)options.weekday='short';
 return new Intl.DateTimeFormat(locale.value,options).format(new Date(value));
};
const status=s=>te('ops.status_'+s)?t('ops.status_'+s):s;
onMounted(()=>load());onBeforeUnmount(()=>abort?.abort());
</script>
<template>
<section class="flow-panel" data-teacher-calendar :aria-busy="busy">
<header class="flow-heading"><div><span class="ops-eyebrow">{{t('workspace.workspace')}}</span><h2>{{t('ops.calendar')}}</h2><p v-if="data">{{t('ops.timezone')}}: <bdi>{{data.timezone}}</bdi></p></div><div class="ops-actions"><AppButton variant="secondary" size="sm" :disabled="busy" @click="load(data?.previous)">{{t('ops.previous')}}</AppButton><AppButton variant="ghost" size="sm" :disabled="busy" @click="load()">{{t('ops.today')}}</AppButton><AppButton variant="secondary" size="sm" :disabled="busy" @click="load(data?.next)">{{t('ops.next')}}</AppButton></div></header>
<div v-if="error" class="flow-error" role="alert">{{t('ops.load_error')}} <button type="button" @click="load(data?.week)">{{t('ops.retry')}}</button></div>
<template v-if="data"><a class="flow-review-link" href="/teaching/assignments">{{t('ops.review_submissions')}} <strong>{{data.review_count}}</strong></a><div class="flow-week-grid" tabindex="0" :aria-label="t('ops.calendar')"><article v-for="dayRow in data.days" :key="dayRow.date" class="flow-day" tabindex="0" role="region" :aria-labelledby="'teacher-day-'+dayRow.date"><h3 :id="'teacher-day-'+dayRow.date"><time :datetime="dayRow.date">{{day(dayRow.date)}}</time></h3><p v-if="!data.sessions.some(s=>s.date===dayRow.date)" class="flow-caption">{{t('ops.no_sessions')}}</p><div v-for="session in data.sessions.filter(s=>s.date===dayRow.date)" :key="session.id" class="flow-session"><strong>{{session.program}}</strong><span>{{session.cohort}}</span><time :datetime="session.starts_at">{{time(session.starts_at,session.date)}} — {{time(session.ends_at,session.date)}}</time><span class="flow-tag">{{status(session.status)}}</span><a :href="session.href">{{t('ops.open_session')}}</a></div></article></div></template>
</section>
</template>
