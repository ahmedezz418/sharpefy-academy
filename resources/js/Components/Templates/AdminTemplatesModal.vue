<script setup>
import { ref, watch, reactive } from 'vue';
import { useI18n } from 'vue-i18n';
import AppDialog from '../Design/AppDialog.vue';
import AppButton from '../Design/AppButton.vue';
import AppChip from '../Design/AppChip.vue';
import AppIcon from '../Design/AppIcon.vue';
import AppSkeleton from '../Design/AppSkeleton.vue';
import { fetchNotificationTemplates, saveNotificationTemplate } from '../../adapters/completenessAdapter';

const props = defineProps({
    modelValue: { type: Boolean, default: false },
});
const emit = defineEmits(['update:modelValue']);

const { t } = useI18n();
const loading = ref(false);
const saving = ref(false);
const templates = ref([]);
const selectedTemplate = ref(null);
const successMessage = ref('');
const errorMessage = ref('');

const editForm = reactive({
    subject: '',
    body_ar: '',
    body_en: '',
    body_fr: '',
});

async function loadTemplates() {
    loading.value = true;
    errorMessage.value = '';
    try {
        const res = await fetchNotificationTemplates();
        templates.value = res.templates || res.data || [];
        if (templates.value.length && !selectedTemplate.value) {
            selectTemplate(templates.value[0]);
        }
    } catch (err) {
        errorMessage.value = err.message || t('common.error');
    } finally {
        loading.value = false;
    }
}

watch(() => props.modelValue, (open) => {
    if (open) loadTemplates();
});

function selectTemplate(tmpl) {
    selectedTemplate.value = tmpl;
    editForm.subject = tmpl.subject || '';
    editForm.body_ar = tmpl.body_ar || tmpl.bodies?.ar || '';
    editForm.body_en = tmpl.body_en || tmpl.bodies?.en || '';
    editForm.body_fr = tmpl.body_fr || tmpl.bodies?.fr || '';
}

async function save() {
    if (!selectedTemplate.value) return;
    saving.value = true;
    errorMessage.value = '';
    successMessage.value = '';
    try {
        await saveNotificationTemplate(selectedTemplate.value.key || selectedTemplate.value.id, {
            subject: editForm.subject,
            body_ar: editForm.body_ar,
            body_en: editForm.body_en,
            body_fr: editForm.body_fr,
        });
        successMessage.value = t('templates.saved', 'Template updated successfully.');
        setTimeout(() => { successMessage.value = ''; }, 3000);
    } catch (err) {
        errorMessage.value = err.message || t('common.error');
    } finally {
        saving.value = false;
    }
}
</script>

<template>
    <AppDialog
        :model-value="modelValue"
        max-width="960"
        @update:model-value="emit('update:modelValue', $event)"
    >
        <template #title>
            <div class="d-flex align-center ga-2">
                <AppIcon name="solar:letter-bold-duotone" size="22" class="text-gold-400" />
                <span>{{ t('templates.title', 'Notification & Email Templates') }}</span>
            </div>
        </template>

        <div class="pa-2">
            <!-- Alerts -->
            <div v-if="successMessage" class="pa-3 mb-4 rounded-lg text-body-2 text-success af-success-banner">
                {{ successMessage }}
            </div>
            <div v-if="errorMessage" class="pa-3 mb-4 rounded-lg text-body-2 text-error af-error-banner">
                {{ errorMessage }}
            </div>

            <div v-if="loading" class="d-flex flex-column ga-3">
                <AppSkeleton v-for="n in 3" :key="n" height="80px" rounded="lg" />
            </div>

            <div v-else class="d-flex flex-column flex-md-row ga-4">
                <!-- Sidebar Templates List -->
                <div class="af-tmpl-sidebar pa-3 rounded-xl">
                    <div class="text-caption font-weight-bold text-medium-emphasis mb-2 px-2">
                        TEMPLATES
                    </div>
                    <div class="d-flex flex-column ga-1">
                        <button
                            v-for="tmpl in templates"
                            :key="tmpl.key || tmpl.id"
                            type="button"
                            class="af-tmpl-tab d-flex align-center justify-space-between w-100 pa-2 rounded-lg text-start"
                            :class="{ 'af-tmpl-tab-active': selectedTemplate?.key === tmpl.key }"
                            @click="selectTemplate(tmpl)"
                        >
                            <span class="font-weight-bold text-body-2">{{ tmpl.name || tmpl.key }}</span>
                        </button>
                    </div>
                </div>

                <!-- Template Editor Area -->
                <div v-if="selectedTemplate" class="af-tmpl-editor pa-4 rounded-xl flex-grow-1">
                    <div class="d-flex align-center justify-space-between flex-wrap ga-2 mb-3 pb-2 border-b">
                        <div>
                            <div class="text-subtitle-1 font-weight-bold">{{ selectedTemplate.name || selectedTemplate.key }}</div>
                            <div class="text-caption text-medium-emphasis">Configure email subject and trilingual notification bodies.</div>
                        </div>
                        <AppButton
                            variant="gold"
                            size="sm"
                            icon="solar:disk-bold-duotone"
                            :loading="saving"
                            @click="save"
                        >
                            {{ t('common.save', 'Save Template') }}
                        </AppButton>
                    </div>

                    <v-text-field
                        v-model="editForm.subject"
                        label="Email Subject Line"
                        class="mb-3"
                    />

                    <v-row dense>
                        <v-col cols="12" md="4">
                            <v-textarea
                                v-model="editForm.body_ar"
                                label="نص الإشعار (العربية)"
                                rows="8"
                            />
                        </v-col>
                        <v-col cols="12" md="4">
                            <v-textarea
                                v-model="editForm.body_en"
                                label="Notification Body (English)"
                                dir="ltr"
                                rows="8"
                            />
                        </v-col>
                        <v-col cols="12" md="4">
                            <v-textarea
                                v-model="editForm.body_fr"
                                label="Corps de notification (Français)"
                                dir="ltr"
                                rows="8"
                            />
                        </v-col>
                    </v-row>
                </div>
            </div>
        </div>

        <template #actions>
            <AppButton variant="secondary" @click="emit('update:modelValue', false)">
                {{ t('common.close', 'Close') }}
            </AppButton>
        </template>
    </AppDialog>
</template>

<style scoped>
.af-tmpl-sidebar {
    background: rgba(255, 255, 255, 0.02);
    border: 1px solid var(--border-color, rgba(255, 255, 255, 0.08));
    min-width: 220px;
}

.af-tmpl-tab {
    background: transparent;
    border: 1px solid transparent;
    color: var(--af-text-muted);
    cursor: pointer;
    font-family: inherit;
    transition: all var(--t-fast, 120ms) ease;
}

.af-tmpl-tab:hover {
    background: rgba(255, 255, 255, 0.04);
    color: var(--af-text);
}

.af-tmpl-tab-active {
    background: rgba(247, 211, 153, 0.12);
    border-color: rgba(247, 211, 153, 0.25);
    color: var(--af-amber-300);
}

.af-tmpl-editor {
    background: rgba(255, 255, 255, 0.02);
    border: 1px solid var(--border-color, rgba(255, 255, 255, 0.08));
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

