<script setup>
import { ref, watch, reactive } from 'vue';
import { useI18n } from 'vue-i18n';
import AppDialog from '../Design/AppDialog.vue';
import AppButton from '../Design/AppButton.vue';
import AppChip from '../Design/AppChip.vue';
import AppIcon from '../Design/AppIcon.vue';
import AppSkeleton from '../Design/AppSkeleton.vue';
import { fetchAdminPages, createPageDraft, publishPage } from '../../adapters/completenessAdapter';

const props = defineProps({
    modelValue: { type: Boolean, default: false },
});
const emit = defineEmits(['update:modelValue']);

const { t } = useI18n();
const loading = ref(false);
const saving = ref(false);
const pages = ref([]);
const successMessage = ref('');
const errorMessage = ref('');

const selectedSlug = ref('about');
const SLUGS = [
    { value: 'about', label: 'About Us (من نحن)' },
    { value: 'methodology', label: 'Methodology (المنهجية)' },
    { value: 'faq', label: 'Platform FAQs (الأسئلة الشائعة)' },
    { value: 'terms', label: 'Terms of Service (الشروط والأحكام)' },
    { value: 'privacy', label: 'Privacy Policy (سياسة الخصوصية)' },
    { value: 'refunds', label: 'Refund Policy (سياسة الاسترجاع)' },
];

const draftForm = reactive({
    titles: { ar: '', en: '', fr: '' },
    bodies: { ar: '', en: '', fr: '' },
});
const ownerApproved = ref(true);

async function loadPages() {
    loading.value = true;
    errorMessage.value = '';
    try {
        const res = await fetchAdminPages({ slug: selectedSlug.value });
        pages.value = res.data || res.pages || [];
        // If there's a current published or draft version, populate the form
        if (pages.value.length) {
            const latest = pages.value[0];
            draftForm.titles = { ar: latest.titles?.ar || latest.title || '', en: latest.titles?.en || '', fr: latest.titles?.fr || '' };
            draftForm.bodies = { ar: latest.bodies?.ar || latest.body || '', en: latest.bodies?.en || '', fr: latest.bodies?.fr || '' };
        }
    } catch (err) {
        errorMessage.value = err.message || t('common.error');
    } finally {
        loading.value = false;
    }
}

watch(() => props.modelValue, (open) => {
    if (open) loadPages();
});

watch(selectedSlug, () => {
    loadPages();
});

async function saveDraft() {
    saving.value = true;
    errorMessage.value = '';
    successMessage.value = '';
    try {
        await createPageDraft(selectedSlug.value, {
            titles: draftForm.titles,
            bodies: draftForm.bodies,
        });
        successMessage.value = t('pages.draft_saved', 'New revision draft created successfully.');
        await loadPages();
        setTimeout(() => { successMessage.value = ''; }, 3000);
    } catch (err) {
        errorMessage.value = err.message || t('common.error');
    } finally {
        saving.value = false;
    }
}

async function doPublish(pageItem) {
    saving.value = true;
    try {
        await publishPage(pageItem.id, ownerApproved.value);
        successMessage.value = t('pages.published_success', 'Page version published live.');
        await loadPages();
        setTimeout(() => { successMessage.value = ''; }, 3000);
    } catch (err) {
        alert(err.message || t('common.error'));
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
                <AppIcon name="solar:document-text-bold-duotone" size="22" class="text-gold-400" />
                <span>{{ t('pages.title', 'Content Pages & Legal Policies') }}</span>
            </div>
        </template>

        <div class="pa-2">
            <!-- Slug Selector Tabs -->
            <div class="d-flex align-center ga-2 mb-4 pb-2 border-b overflow-x-auto">
                <button
                    v-for="s in SLUGS"
                    :key="s.value"
                    type="button"
                    class="af-slug-btn"
                    :class="{ 'af-slug-active': selectedSlug === s.value }"
                    @click="selectedSlug = s.value"
                >
                    {{ s.label }}
                </button>
            </div>

            <!-- Alerts -->
            <div v-if="successMessage" class="pa-3 mb-4 rounded-lg text-body-2 text-success af-success-banner">
                {{ successMessage }}
            </div>
            <div v-if="errorMessage" class="pa-3 mb-4 rounded-lg text-body-2 text-error af-error-banner">
                {{ errorMessage }}
            </div>

            <div v-if="loading" class="d-flex flex-column ga-3">
                <AppSkeleton v-for="n in 3" :key="n" height="90px" rounded="lg" />
            </div>

            <div v-else class="d-flex flex-column ga-4">
                <!-- Editor Area for New Revision -->
                <div class="af-editor-area pa-4 rounded-xl">
                    <h3 class="text-subtitle-1 font-weight-bold mb-1">
                        {{ t('pages.draft_title', 'Draft New Revision') }} ({{ selectedSlug }})
                    </h3>
                    <p class="text-caption text-medium-emphasis mb-3">
                        Drafts create immutable version history. Fill Arabic, English, and French fields.
                    </p>

                    <v-row dense>
                        <v-col cols="12" md="4">
                            <v-text-field v-model="draftForm.titles.ar" label="العنوان (العربية)" />
                        </v-col>
                        <v-col cols="12" md="4">
                            <v-text-field v-model="draftForm.titles.en" label="Title (English)" dir="ltr" />
                        </v-col>
                        <v-col cols="12" md="4">
                            <v-text-field v-model="draftForm.titles.fr" label="Titre (Français)" dir="ltr" />
                        </v-col>
                    </v-row>

                    <v-row dense>
                        <v-col cols="12" md="4">
                            <v-textarea v-model="draftForm.bodies.ar" label="المحتوى (العربية)" rows="6" />
                        </v-col>
                        <v-col cols="12" md="4">
                            <v-textarea v-model="draftForm.bodies.en" label="Content (English)" dir="ltr" rows="6" />
                        </v-col>
                        <v-col cols="12" md="4">
                            <v-textarea v-model="draftForm.bodies.fr" label="Contenu (Français)" dir="ltr" rows="6" />
                        </v-col>
                    </v-row>

                    <div class="d-flex align-center justify-between flex-wrap ga-2 pt-2">
                        <label v-if="['terms', 'privacy', 'refunds'].includes(selectedSlug)" class="d-flex align-center ga-2 text-caption">
                            <input type="checkbox" v-model="ownerApproved" />
                            <span class="font-weight-medium text-gold-300">Owner Super-Admin Attestation (Required for Legal Publication)</span>
                        </label>
                        <div class="ms-auto">
                            <AppButton
                                variant="gold"
                                size="sm"
                                icon="solar:disk-bold-duotone"
                                :loading="saving"
                                @click="saveDraft"
                            >
                                {{ t('pages.save_draft', 'Create Version Draft') }}
                            </AppButton>
                        </div>
                    </div>
                </div>

                <!-- Version History List -->
                <div v-if="pages.length" class="af-editor-area pa-4 rounded-xl">
                    <h3 class="text-subtitle-1 font-weight-bold mb-3">{{ t('pages.history', 'Version Revisions') }}</h3>
                    <div class="d-flex flex-column ga-2">
                        <div
                            v-for="p in pages"
                            :key="p.id"
                            class="d-flex align-center justify-space-between flex-wrap ga-2 pa-3 rounded-lg border-b"
                        >
                            <div class="d-flex align-center ga-2">
                                <AppChip :variant="p.status === 'published' ? 'success' : 'neutral'" size="xs">
                                    {{ p.status || (p.is_published ? 'published' : 'draft') }}
                                </AppChip>
                                <span class="font-weight-medium text-body-2">v{{ p.version || p.id }} · {{ p.titles?.ar || p.title }}</span>
                                <span class="text-caption text-medium-emphasis">({{ p.created_at?.slice(0, 10) }})</span>
                            </div>

                            <div v-if="p.status !== 'published' && !p.is_published">
                                <AppButton
                                    variant="gold"
                                    size="xs"
                                    icon="solar:check-circle-bold-duotone"
                                    :loading="saving"
                                    @click="doPublish(p)"
                                >
                                    {{ t('pages.publish', 'Publish Live') }}
                                </AppButton>
                            </div>
                        </div>
                    </div>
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
.af-slug-btn {
    padding: 6px 14px;
    border-radius: var(--r-full, 9999px);
    font-size: 0.85rem;
    font-weight: 600;
    font-family: inherit;
    border: 1px solid var(--border-color, rgba(255, 255, 255, 0.1));
    background: transparent;
    color: var(--af-text-muted);
    cursor: pointer;
    white-space: nowrap;
    transition: all var(--t-fast, 120ms) ease;
}

.af-slug-btn:hover {
    color: var(--af-text);
    border-color: rgba(247, 211, 153, 0.3);
}

.af-slug-active {
    background: rgba(247, 211, 153, 0.15);
    border-color: var(--gold-400, #F7D399);
    color: var(--af-amber-300);
}

.af-editor-area {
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

