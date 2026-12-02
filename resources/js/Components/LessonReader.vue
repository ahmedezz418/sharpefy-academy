<script setup>
import { computed, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import AppIcon from './Design/AppIcon.vue';
import AppChip from './Design/AppChip.vue';
import AppButton from './Design/AppButton.vue';

const props = defineProps({
    lesson: { type: Object, required: true },
});

const { t } = useI18n();
const play = ref(false);

const kindIcons = {
    text: 'solar:document-text-bold-duotone',
    reading: 'solar:document-text-bold-duotone',
    video: 'solar:play-circle-bold-duotone',
    audio: 'solar:music-note-2-bold-duotone',
    file: 'solar:file-download-bold-duotone',
    session: 'solar:videocamera-record-bold-duotone',
    live_session: 'solar:videocamera-record-bold-duotone',
    assignment: 'solar:clipboard-check-bold-duotone',
    quiz: 'solar:question-circle-bold-duotone',
};

const lessonKind = computed(() => props.lesson.kind || 'text');
const iconName = computed(() => kindIcons[lessonKind.value] || 'solar:document-text-bold-duotone');
</script>

<template>
    <section class="af-lesson-reader">
        <header class="af-lesson-reader__head mb-3">
            <div class="d-flex align-center ga-2 flex-wrap mb-1">
                <AppChip variant="secondary" size="sm">
                    <AppIcon :name="iconName" size="14" class="me-1" />
                    {{ t(`studio.kind_${lessonKind}`) || lessonKind }}
                </AppChip>
                <AppChip v-if="lesson.duration_minutes" variant="outline" size="sm">
                    <AppIcon name="solar:clock-circle-bold-duotone" size="14" class="me-1" />
                    {{ lesson.duration_minutes }} {{ t('common.minutes') || 'د' }}
                </AppChip>
                <AppChip v-if="lesson.is_free_preview" variant="gold" size="sm">
                    <AppIcon name="solar:star-fall-bold-duotone" size="14" class="me-1" />
                    {{ t('studio.free_preview_label') || 'معاينة مجانية' }}
                </AppChip>
            </div>
            <p v-if="lesson.unit" class="text-caption text-medium-emphasis mb-1">{{ lesson.unit }}</p>
            <h3 class="text-h6 font-weight-bold mb-2">{{ lesson.title }}</h3>
        </header>

        <v-alert v-if="lesson.locked" type="info" class="mb-4">{{t('academics.locked')}}: {{(lesson.lock_reasons||[]).map(k=>t('academics.'+k)).join(' / ')}}</v-alert>
        <AppButton v-if="lesson.exam_id&&!lesson.locked" :href="`/exams/${lesson.exam_id}`" variant="gold" class="mb-4">{{t('academics.exams')}}</AppButton>
        <div v-if="lesson.body" class="lesson-body mb-4" v-html="lesson.body" />

        <div v-if="lesson.video_url || lesson.embed_url" class="af-lesson-media mb-4">
            <AppButton
                v-if="lesson.embed_url && !play"
                variant="gold"
                size="sm"
                icon="solar:play-bold"
                class="mb-2"
                @click="play = true"
            >
                {{ t('learning.play_here') }}
            </AppButton>
            <a
                v-if="lesson.video_url"
                class="learning-link d-inline-flex align-center ga-1 ms-2"
                :href="lesson.video_url"
                target="_blank"
                rel="noopener noreferrer"
            >
                <AppIcon name="solar:square-top-down-bold-duotone" size="16" />
                {{ t('learning.watch') }}
            </a>
            <iframe
                v-if="lesson.embed_url && play"
                :src="lesson.embed_url"
                :title="lesson.title"
                loading="lazy"
                allow="fullscreen; picture-in-picture"
                referrerpolicy="no-referrer"
                class="af-lesson-iframe mt-2"
            />
        </div>

        <div v-if="lesson.files && lesson.files.length" class="af-lesson-files mt-3">
            <h4 class="text-subtitle-2 font-weight-bold mb-2">
                <AppIcon name="solar:paperclip-bold-duotone" size="16" class="me-1" />
                {{ t('common.attachments') || 'المرفقات والملفات' }}
            </h4>
            <div v-for="file in lesson.files" :key="file.id" class="af-lesson-file-row pa-2 mb-2 rounded border d-flex align-center justify-space-between flex-wrap ga-2">
                <div class="d-flex align-center ga-2 min-w-0">
                    <AppIcon :name="file.mime?.startsWith('audio/') ? 'solar:music-note-bold-duotone' : (file.mime?.startsWith('video/') ? 'solar:videocamera-record-bold-duotone' : 'solar:file-bold-duotone')" size="18" />
                    <span class="text-body-2 font-weight-medium text-truncate">{{ file.name }}</span>
                </div>
                <div class="d-flex align-center ga-2">
                    <audio v-if="file.mime?.startsWith('audio/')" controls preload="none" :src="file.url" :aria-label="file.name" />
                    <video v-else-if="file.mime?.startsWith('video/')" controls preload="none" :src="file.url" :aria-label="file.name" style="max-height:120px" />
                    <a class="learning-link" :href="file.url" download>
                        <AppIcon name="solar:download-minimalistic-bold-duotone" size="16" />
                    </a>
                </div>
            </div>
        </div>
    </section>
</template>

<style scoped>
.af-lesson-iframe {
    width: 100%;
    aspect-ratio: 16 / 9;
    border: 0;
    border-radius: 12px;
}
.af-lesson-file-row {
    background: rgba(255, 255, 255, 0.03);
    border-color: rgba(242, 189, 104, 0.16) !important;
}
</style>
