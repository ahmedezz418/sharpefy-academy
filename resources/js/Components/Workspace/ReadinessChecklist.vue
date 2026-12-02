<script setup>
import{useI18n}from'vue-i18n';const props=defineProps({readiness:{type:Object,required:true},compact:Boolean});const{t}=useI18n();
const label=key=>key==='membership'?'membership_check':key;
</script>
<template>
<div class="flow-readiness" :class="{'flow-readiness--compact':compact}" data-course-readiness>
<div class="flow-readiness-title"><strong>{{t('ops.readiness')}}</strong><span>{{readiness.percent}}%</span></div>
<div class="flow-progress" role="progressbar" :aria-label="t('ops.readiness')" :aria-valuenow="readiness.completed" :aria-valuemin="0" :aria-valuemax="readiness.total"><span :style="{width:readiness.percent+'%'}"/></div>
<p class="flow-caption">{{t('ops.complete',{done:readiness.completed,total:readiness.total})}}</p>
<template v-if="!compact"><p class="flow-muted">{{t('ops.readiness_note')}}</p><ul class="flow-checklist"><li v-for="check in readiness.checks" :key="check.key"><span :data-done="check.done" aria-hidden="true">{{check.done?'✓':'○'}}</span><span>{{t(`ops.${label(check.key)}`)}}</span><a v-if="!check.done" :href="check.href">{{t('ops.fix')}}</a></li></ul></template>
</div>
</template>
