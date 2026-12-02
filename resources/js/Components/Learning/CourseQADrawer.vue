<script setup>
import { ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import AppDrawer from '../Design/AppDrawer.vue';
import AppButton from '../Design/AppButton.vue';
import AppChip from '../Design/AppChip.vue';
import AppIcon from '../Design/AppIcon.vue';
import AppSkeleton from '../Design/AppSkeleton.vue';
import EmptyState from '../Design/EmptyState.vue';
import { fetchCourseQuestions, askCourseQuestion } from '../../adapters/completenessAdapter';

const props = defineProps({
    modelValue: { type: Boolean, default: false },
    programId: { type: [Number, String], required: true },
    programTitle: { type: String, default: '' },
});
const emit = defineEmits(['update:modelValue']);

const { t } = useI18n();
const loading = ref(false);
const submitting = ref(false);
const questions = ref([]);
const newQuestion = ref('');
const errorMessage = ref('');
const successMessage = ref('');

async function loadQuestions() {
    if (!props.programId) return;
    loading.value = true;
    errorMessage.value = '';
    try {
        const res = await fetchCourseQuestions(props.programId);
        questions.value = res.data || res.questions || [];
    } catch (err) {
        errorMessage.value = err.message || t('common.error');
    } finally {
        loading.value = false;
    }
}

watch(() => props.modelValue, (open) => {
    if (open) loadQuestions();
});

async function submitQuestion() {
    if (!newQuestion.value.trim()) return;
    submitting.value = true;
    errorMessage.value = '';
    successMessage.value = '';
    try {
        await askCourseQuestion(props.programId, { question: newQuestion.value.trim() });
        newQuestion.value = '';
        successMessage.value = t('questions.sent_success', 'Question sent to your teacher.');
        await loadQuestions();
        setTimeout(() => { successMessage.value = ''; }, 3000);
    } catch (err) {
        errorMessage.value = err.message || t('common.error');
    } finally {
        submitting.value = false;
    }
}
</script>

<template>
    <AppDrawer
        :model-value="modelValue"
        side="inline-end"
        width="460px"
        @update:model-value="emit('update:modelValue', $event)"
    >
        <template #header>
            <div class="d-flex align-center ga-2">
                <AppIcon name="solar:question-circle-bold-duotone" size="22" class="text-gold-400" />
                <div>
                    <div class="font-weight-bold text-subtitle-1">{{ t('questions.title', 'Ask the Teacher (Q&A)') }}</div>
                    <div class="text-caption text-medium-emphasis text-truncate" style="max-width: 320px">{{ programTitle }}</div>
                </div>
            </div>
        </template>

        <div class="pa-4 d-flex flex-column h-100">
            <!-- Privacy notice -->
            <div class="pa-3 mb-4 rounded-lg text-caption af-privacy-box">
                <div class="d-flex align-center ga-2 mb-1 text-gold-300 font-weight-bold">
                    <AppIcon name="solar:shield-check-bold" size="16" />
                    <span>Private Academic Q&A</span>
                </div>
                <div>Your questions are private between you and your circle instructor.</div>
            </div>

            <!-- Alerts -->
            <div v-if="successMessage" class="pa-3 mb-3 rounded-lg text-body-2 text-success af-success-banner">
                {{ successMessage }}
            </div>
            <div v-if="errorMessage" class="pa-3 mb-3 rounded-lg text-body-2 text-error af-error-banner">
                {{ errorMessage }}
            </div>

            <!-- Ask Form -->
            <div class="mb-4">
                <v-textarea
                    v-model="newQuestion"
                    :placeholder="t('questions.placeholder', 'Ask a question about the lessons or curriculum...')"
                    rows="3"
                    density="comfortable"
                    variant="outlined"
                    counter="3000"
                    maxlength="3000"
                />
                <div class="d-flex justify-end mt-2">
                    <AppButton
                        variant="gold"
                        size="sm"
                        icon="solar:plain-bold"
                        :loading="submitting"
                        :disabled="!newQuestion.trim()"
                        @click="submitQuestion"
                    >
                        {{ t('questions.send_btn', 'Send Question') }}
                    </AppButton>
                </div>
            </div>

            <div class="text-caption font-weight-bold text-medium-emphasis mb-2">
                {{ t('questions.my_questions', 'My Questions & Answers') }}
            </div>

            <!-- Loading -->
            <div v-if="loading" class="d-flex flex-column ga-2">
                <AppSkeleton v-for="n in 3" :key="n" height="72px" rounded="lg" />
            </div>

            <!-- Empty -->
            <EmptyState
                v-else-if="!questions.length"
                icon="solar:chat-round-dots-bold-duotone"
                :title="t('questions.empty_title', 'No questions yet')"
                :description="t('questions.empty_desc', 'Have a question about the course? Ask above.')"
            />

            <!-- Questions List -->
            <div v-else class="af-questions-list d-flex flex-column ga-3 overflow-y-auto flex-grow-1">
                <div
                    v-for="q in questions"
                    :key="q.id"
                    class="af-question-item pa-3 rounded-xl"
                >
                    <div class="d-flex align-center justify-space-between mb-1">
                        <AppChip :variant="q.answer ? 'success' : 'neutral'" size="xs">
                            {{ q.answer ? t('questions.answered', 'Answered') : t('questions.pending', 'Pending teacher') }}
                        </AppChip>
                        <span class="text-caption text-medium-emphasis">{{ q.created_at?.slice(0, 10) }}</span>
                    </div>

                    <div class="text-body-2 font-weight-medium mb-2" style="line-height: 1.5">
                        {{ q.question }}
                    </div>

                    <!-- Teacher Answer -->
                    <div v-if="q.answer" class="af-answer-box pa-3 rounded-lg mt-2">
                        <div class="d-flex align-center ga-1 text-gold-400 text-caption font-weight-bold mb-1">
                            <AppIcon name="solar:user-speak-rounded-bold-duotone" size="14" />
                            <span>Teacher Answer</span>
                        </div>
                        <div class="text-caption text-medium-emphasis" style="line-height: 1.6; white-space: pre-line">
                            {{ q.answer }}
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AppDrawer>
</template>

<style scoped>
.af-privacy-box {
    background: rgba(247, 211, 153, 0.08);
    border: 1px solid rgba(247, 211, 153, 0.2);
}

.af-question-item {
    background: rgba(255, 255, 255, 0.02);
    border: 1px solid var(--border-color, rgba(255, 255, 255, 0.08));
}

.af-answer-box {
    background: rgba(247, 211, 153, 0.05);
    border: 1px solid rgba(247, 211, 153, 0.15);
}

.af-success-banner {
    background: rgba(34, 197, 94, 0.12);
    border: 1px solid rgba(34, 197, 94, 0.3);
}

.af-error-banner {
    background: rgba(239, 68, 68, 0.12);
    border: 1px solid rgba(239, 68, 68, 0.3);
}
</style>

