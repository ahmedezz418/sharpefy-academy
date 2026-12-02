<script setup>
import { onMounted, ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';
const props=defineProps({modelValue:{type:String,default:''}}), emit=defineEmits(['update:modelValue']);
const {t}=useI18n(), editor=ref(null);
const sync=()=>emit('update:modelValue',editor.value.innerHTML);
function format(command,value=null){editor.value.focus();document.execCommand(command,false,value);sync();}
function plain(event){event.preventDefault();editor.value.focus();document.execCommand('insertText',false,(event.clipboardData??event.dataTransfer)?.getData('text/plain')??'');sync();}
onMounted(()=>{editor.value.innerHTML=props.modelValue??'';});
watch(()=>props.modelValue,value=>{if(editor.value && editor.value.innerHTML!==value)editor.value.innerHTML=value??'';});
</script>
<template><div class="my-4">
    <label id="lesson-body-label" class="d-block mb-2">{{t('learning.body')}}</label>
    <div class="d-flex ga-2 flex-wrap mb-3" role="toolbar" :aria-label="t('learning.formatting')">
        <v-btn @mousedown.prevent @click="format('bold')">{{t('learning.bold')}}</v-btn>
        <v-btn @mousedown.prevent @click="format('italic')">{{t('learning.italic')}}</v-btn>
        <v-btn @mousedown.prevent @click="format('insertUnorderedList')">{{t('learning.list')}}</v-btn>
        <v-btn @mousedown.prevent @click="format('formatBlock','h2')">{{t('learning.heading')}}</v-btn>
        <v-btn @mousedown.prevent @click="format('formatBlock','p')">{{t('learning.paragraph')}}</v-btn>
    </div>
    <div ref="editor" contenteditable="true" class="lesson-body rich-editor" role="textbox" aria-multiline="true" aria-labelledby="lesson-body-label" @input="sync" @paste="plain" @drop="plain" />
    <p class="text-caption mt-2">{{t('learning.rich_hint')}}</p>
</div></template>
<style scoped>.rich-editor{min-height:180px;padding:16px;border:1px solid rgba(var(--v-theme-on-surface),.4);border-radius:8px;font-size:16px;overflow-wrap:anywhere}</style>
