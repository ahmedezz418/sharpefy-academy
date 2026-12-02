<script setup>
import { ref, watch, onBeforeUnmount } from 'vue';
import { useI18n } from 'vue-i18n';
const props=defineProps({ initialPerson:{type:Object,default:null}, modelValue: { type: [Number,String], default: null }, errors: { type: [String,Array], default: () => [] } });
const emit=defineEmits(['update:modelValue']);const {t}=useI18n();const search=ref(''),people=ref(props.initialPerson?[{...props.initialPerson,label:props.initialPerson.name+' · '+(props.initialPerson.email||'')}]:[]),loading=ref(false),failed=ref(false);let timer,controller;
watch(search,q=>{clearTimeout(timer);controller?.abort();if(!q||q.length<2)return;timer=setTimeout(async()=>{controller=new AbortController();loading.value=true;failed.value=false;try{const r=await fetch('/admin/people?q='+encodeURIComponent(q),{headers:{Accept:'application/json'},signal:controller.signal});if(!r.ok)throw Error();people.value=(await r.json()).map(p=>({...p,label:p.name+' · '+p.email}));}catch(e){if(e.name!=='AbortError')failed.value=true;}finally{loading.value=false;}},250);});
onBeforeUnmount(()=>{clearTimeout(timer);controller?.abort();});
</script>
<template><v-autocomplete :model-value="modelValue" v-model:search="search" :items="people" item-title="label" item-value="id" :label="t('coupons.person')" :hint="t('forms.person_hint')" persistent-hint :error-messages="failed?t('forms.search_error'):errors" :loading="loading" no-filter clearable @update:model-value="emit('update:modelValue',$event)" /></template>
