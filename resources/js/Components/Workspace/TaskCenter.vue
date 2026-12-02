<script setup>
import { ref, onMounted, onBeforeUnmount } from 'vue';
import { router } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import { workspaceRequest } from '../../adapters/workspaceAdapter';
import AppButton from '../Design/AppButton.vue';
const {t,locale}=useI18n();const data=ref(null),busy=ref(false),error=ref(false),approving=ref(null);const controller=new AbortController();
async function load(){busy.value=true;error.value=false;try{data.value=await workspaceRequest('/workspace/tasks',{signal:controller.signal});}catch(e){if(e.name!=='AbortError')error.value=true;}finally{busy.value=false;}}
function approve(){router.post(`/admin/users/${approving.value.id}/approve`,{}, {preserveScroll:true,onSuccess:load,onFinish:()=>approving.value=null});}
onMounted(load);onBeforeUnmount(()=>controller.abort());
</script>
<template>
<section class="flow-panel" data-task-center :aria-busy="busy">
    <header class="flow-heading"><div><span class="ops-eyebrow">{{t('workspace.workspace')}}</span><h2>{{t('ops.tasks')}}</h2><p>{{t('ops.tasks_note')}}</p></div><AppButton variant="ghost" :loading="busy" @click="load">{{t('ops.refresh')}}</AppButton></header>
    <div v-if="error" class="flow-error" role="alert">{{t('ops.load_error')}} <button type="button" @click="load">{{t('ops.retry')}}</button></div>
    <div v-if="data" class="flow-task-grid">
        <article v-for="group in data.groups" :key="group.key" class="flow-task-group">
            <div class="flow-task-title"><h3>{{t(`ops.${group.key}`)}}</h3><strong>{{group.count}}</strong></div><span class="flow-tag" :data-priority="group.priority">{{t(`ops.${group.priority}`)}}</span>
            <ul><li v-for="item in group.items" :key="item.id"><a :href="item.href">{{item.name}}</a><button v-if="item.can_approve" type="button" @click="approving=item">{{t('users.approve')}}</button></li></ul>
            <p v-if="!group.items.length" class="flow-muted">{{t('ops.nothing')}}</p><a class="flow-link" :href="group.href">{{t('ops.view_all')}}</a>
        </article>
    </div>
    <p v-if="data" class="flow-caption">{{t('ops.updated')}}: {{new Date(data.updated_at).toLocaleTimeString(locale,{hour:'2-digit',minute:'2-digit'})}}</p>
    <v-dialog :model-value="!!approving" max-width="440" @update:model-value="approving=null"><v-card class="pa-6"><h3>{{t('users.approve')}} · {{approving?.name}}</h3><div class="ops-actions mt-5"><AppButton @click="approve">{{t('common.confirm')}}</AppButton><AppButton variant="secondary" @click="approving=null">{{t('common.cancel')}}</AppButton></div></v-card></v-dialog>
</section>
</template>
