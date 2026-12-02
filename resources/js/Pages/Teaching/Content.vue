<script setup>
import { ref, computed } from 'vue';
import { Head, useForm, router } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import AppShell from '../../Layouts/AppShell.vue';
import LessonReader from '../../Components/LessonReader.vue';
import RichTextEditor from '../../Components/RichTextEditor.vue';
const props = defineProps({ program: Object, lessons: Array, limits: Object });
const { t } = useI18n();
const selected = ref(null), preview = ref(false), dragging = ref(null);
const uploaded = computed(() => props.lessons.filter(l => l.id));
const form = useForm({ titles: { ar: '', en: '', fr: '' }, kind: 'text', unit: '', body: '', video_url: '', status: 'draft', upload: null });
function edit(l = null) { selected.value = l?.id ?? null; form.reset(); if(l) Object.assign(form, { titles: {...l.titles}, kind: l.kind, unit: l.unit, body: l.body, video_url: l.video_url, status: l.status }); }
function save() { form.post(`/teaching/content/${props.program.id}${selected.value ? `/lessons/${selected.value}` : ''}`, { forceFormData: true, preserveScroll: true, onSuccess: () => edit() }); }
function move(from, to) { const ids = uploaded.value.map(l => l.id); const [id] = ids.splice(from, 1); ids.splice(to, 0, id); router.post(`/teaching/content/${props.program.id}/reorder`, {ids}, {preserveScroll:true}); }
</script>
<template>
    <Head :title="program.title" /><AppShell :title="t('nav.content')">
        <h1 class="text-h5 mb-4">{{ program.title }}</h1>
        <v-btn class="mb-4" @click="preview = !preview">{{ t(preview ? 'learning.edit' : 'learning.preview') }}</v-btn>
        <template v-if="preview"><v-card v-for="l in lessons.filter(x => !x.status || x.status === 'published')" :key="l.key" class="pa-5 mb-4"><LessonReader :lesson="l" /></v-card></template>
        <template v-else>
            <v-card class="pa-5 mb-6">
                <form @submit.prevent="save">
                    <h2 class="text-h6 mb-4">{{ t(selected ? 'learning.edit' : 'learning.add') }}</h2>
                    <v-text-field v-for="lang in ['ar','en','fr']" :key="lang" v-model="form.titles[lang]" :label="`${t('learning.title')} (${lang})`" :dir="lang === 'ar' ? 'rtl' : 'ltr'" :error-messages="form.errors[`titles.${lang}`]" />
                    <v-text-field v-model="form.unit" :label="t('learning.unit')" :error-messages="form.errors.unit" />
                    <v-select v-model="form.kind" :label="t('learning.kind')" :items="['text','file','audio','video'].map(value => ({value,title:t(`learning.${value}`)}))" :error-messages="form.errors.kind" />
                    <RichTextEditor v-model="form.body" />
                    <p v-if="form.errors.body" role="alert">{{form.errors.body}}</p>
                    <v-text-field v-if="form.kind === 'video'" v-model="form.video_url" :label="t('learning.video_url')" :error-messages="form.errors.video_url" dir="ltr" />
                    <label class="d-block my-4">{{ t('learning.upload') }} <input type="file" @change="form.upload = $event.target.files[0]" /></label>
                    <p class="text-caption mb-3">{{ t('learning.limits', limits) }}</p>
                    <p v-if="form.errors.upload" role="alert">{{ form.errors.upload }}</p>
                    <v-select v-model="form.status" :label="t('learning.status')" :items="['draft','published'].map(value => ({value,title:t(`learning.${value}`)}))" />
                    <v-btn type="submit" color="primary" :loading="form.processing">{{ t('learning.save') }}</v-btn><v-btn class="ms-2" @click="edit()">{{ t('learning.new') }}</v-btn>
                </form>
            </v-card>
            <v-card v-for="(l,i) in uploaded" :key="l.id" class="pa-4 mb-3" draggable="true" @dragstart="dragging=i" @dragover.prevent @drop.prevent="move(dragging,i)">
                <h2 class="text-h6">{{ l.title }}</h2><p>{{ t(`learning.${l.status}`) }}</p>
                <div class="d-flex flex-wrap ga-2 mt-3"><v-btn @click="edit(l)">{{ t('learning.edit') }}</v-btn><v-btn :disabled="i === 0" @click="move(i,i-1)">{{ t('learning.up') }}</v-btn><v-btn :disabled="i === uploaded.length-1" @click="move(i,i+1)">{{ t('learning.down') }}</v-btn></div>
            </v-card>
        </template>
    </AppShell>
</template>
