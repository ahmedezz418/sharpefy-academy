<script setup>
import {useForm} from '@inertiajs/vue3';
import {useI18n} from 'vue-i18n';
const props=defineProps({action:String,method:{type:String,default:'post'},fields:Array,initial:{type:Object,default:()=>({})},submitLabel:{type:String,default:'save'},reset:{type:Boolean,default:false}});
const {t}=useI18n();
const value=(obj,key)=>key.split('.').reduce((a,k)=>a?.[k],obj);
const clone=v=>v===undefined?undefined:JSON.parse(JSON.stringify(v));
const data=Object.fromEntries(props.fields.map(f=>[f.name,clone(value(props.initial,f.name))??clone(f.default)??(f.multiple?[]:null)]));
const form=useForm({...props.initial,...data});
function submit(){form.transform(values=>{
 const output={};for(const [key,raw] of Object.entries(values)){let v=raw;const field=props.fields.find(f=>f.name===key);if(field?.type==='datetime-local'&&v)v=new Date(v).toISOString();
 const parts=key.split('.');let o=output;parts.slice(0,-1).forEach(k=>o=o[k]??={});o[parts.at(-1)]=v;}return output;
})[props.method](props.action,{preserveScroll:true,onSuccess:()=>{if(props.reset)form.reset();}});}
</script>
<template>
<v-form @submit.prevent="submit" class="academic-form">
 <template v-for="f in fields" :key="f.name">
  <v-select v-if="f.type==='select'" v-model="form[f.name]" :items="f.items||[]" item-title="title" item-value="value" :label="t('academics.'+(f.label||f.name))" :multiple="f.multiple" :clearable="!f.required" :error-messages="form.errors[f.name]"/>
  <v-checkbox v-else-if="f.type==='checkbox'" v-model="form[f.name]" :label="t('academics.'+(f.label||f.name))" :error-messages="form.errors[f.name]"/>
  <v-textarea v-else-if="f.type==='textarea'" v-model="form[f.name]" :label="t('academics.'+(f.label||f.name))" :rows="f.rows||3" :error-messages="form.errors[f.name]" :required="f.required"/>
  <v-text-field v-else v-model="form[f.name]" :type="f.type||'text'" :label="t('academics.'+(f.label||f.name))" :min="f.min" :max="f.max" :maxlength="f.maxlength||3000" :required="f.required" :error-messages="form.errors[f.name]"/>
 </template>
 <v-alert v-if="Object.keys(form.errors).length" type="error" class="mb-4">{{Object.values(form.errors).join(' / ')}}</v-alert>
 <v-btn type="submit" color="primary" :loading="form.processing">{{t('academics.'+submitLabel)}}</v-btn>
</v-form>
</template>
