<script setup>
import {useI18n} from 'vue-i18n';
const props=defineProps({membership:{type:Object,required:true}});const {t,locale}=useI18n();
</script>
<template>
<section class="flow-panel flow-membership" data-membership-summary>
    <div><span class="ops-eyebrow">{{t('ops.membership')}}</span><h2>{{membership.plan || t('ops.inactive')}}</h2><span class="flow-tag">{{t(`ops.${membership.status}`)}}</span></div>
    <div class="flow-membership-facts"><div v-if="membership.ends_at"><span>{{t('ops.ends')}}</span><strong>{{new Date(membership.ends_at).toLocaleDateString(locale)}}</strong></div><div><strong>{{membership.courses_count}}</strong><span>{{t('ops.course_count')}}</span></div><div v-if="membership.status==='active'&&membership.ends_at"><strong>{{t('ops.remaining',{count:membership.days_left})}}</strong></div></div>
    <p v-if="membership.status==='active'&&membership.ends_at&&membership.days_left<=7" class="flow-reminder">{{t('ops.expiring')}}</p><p v-if="membership.pending" class="flow-reminder">{{t('ops.pending_payment')}}</p>
    <div class="flow-membership-footer"><p class="flow-caption">{{t('ops.manual')}}</p><a class="flow-primary-link" :href="membership.action_url">{{t(membership.pending?'ops.pay':membership.status==='active'?'ops.manage_membership':'ops.renew')}}</a></div>
</section>
</template>
