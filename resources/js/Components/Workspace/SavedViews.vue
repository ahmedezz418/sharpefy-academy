<script setup>
import {ref,onMounted,onBeforeUnmount} from 'vue';import {useI18n} from 'vue-i18n';import {workspaceRequest} from '../../adapters/workspaceAdapter';import AppButton from '../Design/AppButton.vue';
const props=defineProps({scope:String,filters:Object});const emit=defineEmits(['apply']);const {t}=useI18n();const views=ref([]),dialog=ref(false),name=ref(''),busy=ref(false),error=ref(''),deleting=ref(null);const abort=new AbortController();
async function load(){try{views.value=(await workspaceRequest(`/workspace/views?scope=${props.scope}`,{signal:abort.signal})).items;}catch(e){if(e.name!=='AbortError')error.value=t('ops.load_error');}}
async function save(){busy.value=true;error.value='';try{await workspaceRequest('/workspace/views',{method:'POST',body:{scope:props.scope,name:name.value,filters:props.filters}});await load();dialog.value=false;name.value='';}catch(e){error.value=e.message||t('ops.load_error');}finally{busy.value=false;}}
async function remove(){busy.value=true;try{await workspaceRequest(`/workspace/views/${deleting.value.id}`,{method:'DELETE'});await load();deleting.value=null;}catch(e){error.value=t('ops.load_error');}finally{busy.value=false;}}
onMounted(load);onBeforeUnmount(()=>abort.abort());
</script>
<template>
<section class="flow-saved" data-saved-views>
<div class="flow-heading"><div><h2>{{t('ops.saved_views')}}</h2><p>{{t('ops.view_note')}}</p></div><AppButton size="sm" variant="secondary" @click="dialog=true;error=''">{{t('ops.save_view')}}</AppButton></div>
<div class="flow-saved-list"><div v-for="view in views" :key="view.id" class="flow-saved-chip"><button type="button" @click="emit('apply',view.filters)">{{view.name}}</button><button type="button" :aria-label="t('ops.delete_view',{name:view.name})" @click="deleting=view">×</button></div></div><p v-if="error&&!dialog" role="alert" class="flow-error">{{error}}</p>
<v-dialog v-model="dialog" max-width="460"><v-card class="pa-6"><h2 class="text-h6 mb-4">{{t('ops.save_view')}}</h2><v-form @submit.prevent="save"><v-text-field v-model="name" :label="t('ops.view_name')" maxlength="60" required autofocus/><p v-if="error" role="alert" class="flow-error">{{error}}</p><div class="ops-actions"><AppButton type="submit" :loading="busy">{{t('common.save')}}</AppButton><AppButton variant="secondary" @click="dialog=false">{{t('common.cancel')}}</AppButton></div></v-form></v-card></v-dialog>
<v-dialog :model-value="!!deleting" max-width="420" @update:model-value="deleting=null"><v-card class="pa-6"><h3>{{t('ops.delete_view',{name:deleting?.name})}}</h3><div class="ops-actions mt-5"><AppButton :loading="busy" @click="remove">{{t('common.confirm')}}</AppButton><AppButton variant="secondary" @click="deleting=null">{{t('common.cancel')}}</AppButton></div></v-card></v-dialog>
</section>
</template>
