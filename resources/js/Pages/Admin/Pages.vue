<script setup>
import { ref, reactive, onMounted, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import AppShell from '../../Layouts/AppShell.vue';
import AppCard from '../../Components/Design/AppCard.vue';
import AppButton from '../../Components/Design/AppButton.vue';
import AppChip from '../../Components/Design/AppChip.vue';
import AppIcon from '../../Components/Design/AppIcon.vue';
import AppSkeleton from '../../Components/Design/AppSkeleton.vue';
import { fetchAdminPages, createPageDraft, publishPage } from '../../adapters/completenessAdapter';

const props = defineProps({
    data: { type: Object, default: () => ({}) },
    abilities: { type: Object, default: () => ({}) },
});

const { t } = useI18n();
const loading = ref(false);
const saving = ref(false);
const pages = ref(props.data?.data || props.data?.pages || []);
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

function syncDraftForm() {
    if (pages.value.length) {
        const latest = pages.value[0];
        draftForm.titles = {
            ar: latest.titles?.ar || latest.title || '',
            en: latest.titles?.en || '',
            fr: latest.titles?.fr || '',
        };
        draftForm.bodies = {
            ar: latest.bodies?.ar || latest.body || '',
            en: latest.bodies?.en || '',
            fr: latest.bodies?.fr || '',
        };
    }
}

syncDraftForm();

async function loadPages() {
    loading.value = true;
    errorMessage.value = '';
    try {
        const res = await fetchAdminPages({ slug: selectedSlug.value });
        pages.value = res.data || res.pages || [];
        syncDraftForm();
    } catch (err) {
        errorMessage.value = err.message || t('common.error');
    } finally {
        loading.value = false;
    }
}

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
        successMessage.value = t('pages.draft_saved');
        await loadPages();
        setTimeout(() => {
            successMessage.value = '';
        }, 3500);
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
        successMessage.value = t('pages.published_success');
        await loadPages();
        setTimeout(() => {
            successMessage.value = '';
        }, 3500);
    } catch (err) {
        errorMessage.value = err.message || t('common.error');
    } finally {
        saving.value = false;
    }
}
</script>

<template>
    <AppShell :title="t('pages.title')">
        <div class="d-flex align-center justify-space-between flex-wrap ga-3 mb-6">
            <div>
                <h1 class="text-h5 font-weight-bold mb-1">{{ t('pages.title') }}</h1>
                <p class="text-body-2 text-medium-emphasis mb-0">{{ t('pages.subtitle') }}</p>
            </div>
            <div class="d-flex align-center ga-2">
                <AppButton
                    variant="ghost"
                    size="sm"
                    icon="solar:refresh-bold-duotone"
                    :loading="loading"
                    @click="loadPages"
                >
                    {{ t('common.refresh') }}
                </AppButton>
                <AppButton
                    v-if="abilities.create !== false"
                    variant="gold"
                    size="sm"
                    icon="solar:disk-bold-duotone"
                    :loading="saving"
                    @click="saveDraft"
                >
                    {{ t('pages.save_draft') }}
                </AppButton>
            </div>
        </div>

        <v-alert
            v-if="errorMessage"
            type="error"
            variant="tonal"
            closable
            class="mb-4"
            @click:close="errorMessage = ''"
        >
            {{ errorMessage }}
        </v-alert>
        <v-alert
            v-if="successMessage"
            type="success"
            variant="tonal"
            closable
            class="mb-4"
            @click:close="successMessage = ''"
        >
            {{ successMessage }}
        </v-alert>

        <!-- Slug Selection Tabs -->
        <div class="d-flex align-center ga-2 mb-6 pb-2 border-b overflow-x-auto">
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

        <div v-if="loading" class="d-flex flex-column ga-3">
            <AppSkeleton v-for="n in 3" :key="n" height="90px" rounded="lg" />
        </div>

        <v-row v-else>
            <!-- Revision Draft Editor -->
            <v-col cols="12" lg="8">
                <AppCard class="mb-4">
                    <div class="d-flex align-center justify-space-between flex-wrap ga-2 mb-3">
                        <h2 class="text-subtitle-1 font-weight-bold mb-0">
                            {{ t('pages.draft_title') }} ({{ selectedSlug }})
                        </h2>
                        <AppChip v-if="['terms', 'privacy', 'refunds'].includes(selectedSlug)" variant="warning" size="sm">
                            <AppIcon name="solar:shield-warning-bold-duotone" :size="14" class="me-1" />
                            {{ t('pages.policy_locked_badge') }}
                        </AppChip>
                    </div>

                    <v-row dense class="mb-2">
                        <v-col cols="12" md="4">
                            <v-text-field v-model="draftForm.titles.ar" label="العنوان (العربية)" variant="outlined" density="comfortable" dir="rtl" />
                        </v-col>
                        <v-col cols="12" md="4">
                            <v-text-field v-model="draftForm.titles.en" label="Title (English)" variant="outlined" density="comfortable" dir="ltr" />
                        </v-col>
                        <v-col cols="12" md="4">
                            <v-text-field v-model="draftForm.titles.fr" label="Titre (Français)" variant="outlined" density="comfortable" dir="ltr" />
                        </v-col>
                    </v-row>

                    <v-row dense class="mb-3">
                        <v-col cols="12" md="4">
                            <v-textarea v-model="draftForm.bodies.ar" label="المحتوى (العربية)" variant="outlined" density="comfortable" dir="rtl" rows="8" />
                        </v-col>
                        <v-col cols="12" md="4">
                            <v-textarea v-model="draftForm.bodies.en" label="Content (English)" variant="outlined" density="comfortable" dir="ltr" rows="8" />
                        </v-col>
                        <v-col cols="12" md="4">
                            <v-textarea v-model="draftForm.bodies.fr" label="Contenu (Français)" variant="outlined" density="comfortable" dir="ltr" rows="8" />
                        </v-col>
                    </v-row>

                    <div class="d-flex align-center justify-space-between flex-wrap ga-2 pt-2 border-t">
                        <label v-if="['terms', 'privacy', 'refunds'].includes(selectedSlug)" class="d-flex align-center ga-2 text-caption">
                            <input type="checkbox" v-model="ownerApproved" class="cursor-pointer" />
                            <span class="font-weight-medium text-gold">{{ t('pages.policy_locked_badge') }}</span>
                        </label>
                        <div class="ms-auto">
                            <AppButton
                                variant="gold"
                                size="sm"
                                icon="solar:disk-bold-duotone"
                                :loading="saving"
                                @click="saveDraft"
                            >
                                {{ t('pages.save_draft') }}
                            </AppButton>
                        </div>
                    </div>
                </AppCard>
            </v-col>

            <!-- Version History List -->
            <v-col cols="12" lg="4">
                <AppCard>
                    <h2 class="text-subtitle-1 font-weight-bold mb-3">{{ t('pages.history') }}</h2>
                    <div v-if="!pages.length" class="text-caption text-medium-emphasis py-4 text-center">
                        {{ t('common.no_data') }}
                    </div>
                    <div v-else class="d-flex flex-column ga-2">
                        <div
                            v-for="p in pages"
                            :key="p.id"
                            class="d-flex align-center justify-space-between flex-wrap ga-2 pa-3 rounded-lg border"
                        >
                            <div class="d-flex align-center ga-2">
                                <AppChip :variant="p.status === 'published' ? 'success' : 'neutral'" size="sm">
                                    {{ p.status || (p.is_published ? 'published' : 'draft') }}
                                </AppChip>
                                <span class="font-weight-medium text-body-2">v{{ p.version || p.id }}</span>
                                <span class="text-caption text-medium-emphasis">({{ p.created_at?.slice(0, 10) }})</span>
                            </div>

                            <div v-if="p.status !== 'published' && !p.is_published && abilities.publish !== false">
                                <AppButton
                                    variant="gold"
                                    size="sm"
                                    icon="solar:check-circle-bold-duotone"
                                    :loading="saving"
                                    @click="doPublish(p)"
                                >
                                    {{ t('pages.publish') }}
                                </AppButton>
                            </div>
                        </div>
                    </div>
                </AppCard>
            </v-col>
        </v-row>
    </AppShell>
</template>

<style scoped>
.af-slug-btn {
    padding: 6px 14px;
    border-radius: 9999px;
    font-size: 0.85rem;
    font-weight: 600;
    font-family: inherit;
    border: 1px solid rgba(255, 255, 255, 0.1);
    background: transparent;
    color: var(--af-text-muted);
    cursor: pointer;
    white-space: nowrap;
    transition: all 120ms ease;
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
</style>

