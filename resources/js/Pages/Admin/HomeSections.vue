<script setup>
import { ref, computed } from 'vue';
import { useI18n } from 'vue-i18n';
import AppShell from '../../Layouts/AppShell.vue';
import AppCard from '../../Components/Design/AppCard.vue';
import AppButton from '../../Components/Design/AppButton.vue';
import AppChip from '../../Components/Design/AppChip.vue';
import AppIcon from '../../Components/Design/AppIcon.vue';
import AppSkeleton from '../../Components/Design/AppSkeleton.vue';
import EmptyState from '../../Components/Design/EmptyState.vue';
import { fetchHomeSections, saveHomeSections } from '../../adapters/completenessAdapter';

const props = defineProps({
    data: { type: Object, default: () => ({}) },
    abilities: { type: Object, default: () => ({}) },
});

const { t } = useI18n();
const loading = ref(false);
const saving = ref(false);
const successMessage = ref('');
const errorMessage = ref('');
const previewLang = ref('ar');

const KINDS = [
    { value: 'hero', label: 'Hero Header Banner', icon: 'solar:slider-minimalistic-horizontal-bold-duotone' },
    { value: 'categories', label: 'Categories Strips & Carousels', icon: 'solar:folder-with-files-bold-duotone' },
    { value: 'featured_courses', label: 'Featured Courses Section', icon: 'solar:mortarboard-bold-duotone' },
    { value: 'featured_instructors', label: 'Featured Instructors Showcase', icon: 'solar:users-group-rounded-bold-duotone' },
    { value: 'testimonials', label: 'Student Testimonials & Sacred Hadith', icon: 'solar:chat-round-dots-bold-duotone' },
    { value: 'call_to_action', label: 'Registration Call to Action', icon: 'solar:fire-bold-duotone' },
];

function normalizeSections(rawSections) {
    return (rawSections || []).map((s) => ({
        kind: s.kind,
        enabled: Boolean(s.enabled),
        copy_approved: Boolean(s.copy_approved),
        content: {
            ar: {
                title: s.content?.ar?.title || '',
                body: s.content?.ar?.body || '',
                button_label: s.content?.ar?.button_label || '',
                button_path: s.content?.ar?.button_path || '',
            },
            en: {
                title: s.content?.en?.title || '',
                body: s.content?.en?.body || '',
                button_label: s.content?.en?.button_label || '',
                button_path: s.content?.en?.button_path || '',
            },
            fr: {
                title: s.content?.fr?.title || '',
                body: s.content?.fr?.body || '',
                button_label: s.content?.fr?.button_label || '',
                button_path: s.content?.fr?.button_path || '',
            },
        },
        selection: s.selection || [],
    }));
}

const sections = ref(normalizeSections(props.data?.sections || []));

async function loadSections() {
    loading.value = true;
    errorMessage.value = '';
    successMessage.value = '';
    try {
        const res = await fetchHomeSections();
        sections.value = normalizeSections(res.sections || []);
    } catch (err) {
        errorMessage.value = err.message || t('common.error');
    } finally {
        loading.value = false;
    }
}

function moveUp(index) {
    if (index <= 0) return;
    const item = sections.value.splice(index, 1)[0];
    sections.value.splice(index - 1, 0, item);
}

function moveDown(index) {
    if (index >= sections.value.length - 1) return;
    const item = sections.value.splice(index, 1)[0];
    sections.value.splice(index + 1, 0, item);
}

function addSection(kind) {
    sections.value.push({
        kind,
        enabled: true,
        copy_approved: true,
        content: {
            ar: { title: '', body: '', button_label: '', button_path: '' },
            en: { title: '', body: '', button_label: '', button_path: '' },
            fr: { title: '', body: '', button_label: '', button_path: '' },
        },
        selection: [],
    });
}

function removeSection(index) {
    sections.value.splice(index, 1);
}

async function save() {
    saving.value = true;
    errorMessage.value = '';
    successMessage.value = '';
    try {
        await saveHomeSections(sections.value);
        successMessage.value = t('home_sections.saved');
        setTimeout(() => {
            successMessage.value = '';
        }, 3500);
    } catch (err) {
        errorMessage.value = err.message || t('common.error');
    } finally {
        saving.value = false;
    }
}

function getKindInfo(kind) {
    return KINDS.find((k) => k.value === kind) || { label: kind, icon: 'solar:widget-bold-duotone' };
}
</script>

<template>
    <AppShell :title="t('home_sections.title')">
        <div class="d-flex align-center justify-space-between flex-wrap ga-3 mb-6">
            <div>
                <h1 class="text-h5 font-weight-bold mb-1">{{ t('home_sections.title') }}</h1>
                <p class="text-body-2 text-medium-emphasis mb-0">{{ t('home_sections.subtitle') }}</p>
            </div>
            <div class="d-flex align-center ga-2">
                <AppButton
                    variant="ghost"
                    size="sm"
                    icon="solar:refresh-bold-duotone"
                    :loading="loading"
                    @click="loadSections"
                >
                    {{ t('common.refresh') }}
                </AppButton>
                <!-- Add Block Menu -->
                <v-menu>
                    <template #activator="{ props: menuProps }">
                        <AppButton
                            v-bind="menuProps"
                            variant="secondary"
                            size="sm"
                            icon="solar:add-circle-bold-duotone"
                        >
                            {{ t('home_sections.add') }}
                        </AppButton>
                    </template>
                    <v-list class="pa-1">
                        <v-list-item
                            v-for="k in KINDS"
                            :key="k.value"
                            @click="addSection(k.value)"
                        >
                            <template #prepend>
                                <AppIcon :name="k.icon" :size="18" class="text-gold me-2" />
                            </template>
                            <v-list-item-title>{{ k.label }}</v-list-item-title>
                        </v-list-item>
                    </v-list>
                </v-menu>
                <AppButton
                    v-if="abilities.update !== false"
                    variant="gold"
                    size="sm"
                    icon="solar:check-circle-bold-duotone"
                    :loading="saving"
                    @click="save"
                >
                    {{ t('common.save') }}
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

        <v-row>
            <!-- Left: List of Sections -->
            <v-col cols="12" lg="8">
                <div v-if="loading" class="d-flex flex-column ga-3">
                    <AppSkeleton v-for="n in 3" :key="n" height="120px" rounded="lg" />
                </div>

                <EmptyState
                    v-else-if="!sections.length"
                    icon="solar:slider-minimalistic-horizontal-bold-duotone"
                    :title="t('home_sections.empty')"
                    :description="t('home_sections.empty_desc')"
                />

                <div v-else class="d-flex flex-column ga-4">
                    <AppCard
                        v-for="(s, idx) in sections"
                        :key="idx"
                        class="af-section-card"
                    >
                        <!-- Block Header Bar -->
                        <div class="d-flex align-center justify-space-between flex-wrap ga-2 mb-3 pb-2 border-b">
                            <div class="d-flex align-center ga-3">
                                <span class="af-kind-icon">
                                    <AppIcon :name="getKindInfo(s.kind).icon" :size="20" />
                                </span>
                                <div>
                                    <div class="font-weight-bold text-subtitle-2">{{ getKindInfo(s.kind).label }}</div>
                                    <div class="d-flex align-center ga-2 mt-1">
                                        <AppChip :variant="s.enabled ? 'success' : 'neutral'" size="sm">
                                            {{ s.enabled ? t('common.active') : t('common.hidden') }}
                                        </AppChip>
                                        <label class="d-flex align-center ga-1 cursor-pointer">
                                            <input type="checkbox" v-model="s.copy_approved" class="cursor-pointer" />
                                            <span class="text-caption text-gold">{{ t('home_sections.copy_approved') }}</span>
                                        </label>
                                    </div>
                                </div>
                            </div>

                            <!-- Controls: Move, Toggle, Delete -->
                            <div class="d-flex align-center ga-1">
                                <AppButton
                                    variant="ghost"
                                    size="sm"
                                    icon="lucide:chevron-up"
                                    :disabled="idx === 0"
                                    @click="moveUp(idx)"
                                />
                                <AppButton
                                    variant="ghost"
                                    size="sm"
                                    icon="lucide:chevron-down"
                                    :disabled="idx === sections.length - 1"
                                    @click="moveDown(idx)"
                                />
                                <v-switch
                                    v-model="s.enabled"
                                    color="primary"
                                    hide-details
                                    inset
                                    density="compact"
                                    class="ms-2"
                                />
                                <AppButton
                                    variant="danger"
                                    size="sm"
                                    icon="lucide:trash-2"
                                    @click="removeSection(idx)"
                                />
                            </div>
                        </div>

                        <!-- Trilingual Editorial Fields -->
                        <v-row dense class="pt-2">
                            <v-col cols="12" md="4">
                                <v-text-field
                                    v-model="s.content.ar.title"
                                    label="العنوان (العربية)"
                                    density="compact"
                                    variant="outlined"
                                    dir="rtl"
                                    class="mb-2"
                                />
                                <v-textarea
                                    v-model="s.content.ar.body"
                                    label="النص التوضيحي (العربية)"
                                    density="compact"
                                    variant="outlined"
                                    dir="rtl"
                                    rows="2"
                                    class="mb-2"
                                />
                                <v-text-field
                                    v-model="s.content.ar.button_label"
                                    :label="t('home_sections.button_label') + ' (AR)'"
                                    density="compact"
                                    variant="outlined"
                                    dir="rtl"
                                    class="mb-2"
                                />
                                <v-text-field
                                    v-model="s.content.ar.button_path"
                                    :label="t('home_sections.button_path')"
                                    placeholder="/programs"
                                    density="compact"
                                    variant="outlined"
                                    dir="ltr"
                                />
                            </v-col>
                            <v-col cols="12" md="4">
                                <v-text-field
                                    v-model="s.content.en.title"
                                    label="Title (English)"
                                    density="compact"
                                    variant="outlined"
                                    dir="ltr"
                                    class="mb-2"
                                />
                                <v-textarea
                                    v-model="s.content.en.body"
                                    label="Body Copy (English)"
                                    density="compact"
                                    variant="outlined"
                                    dir="ltr"
                                    rows="2"
                                    class="mb-2"
                                />
                                <v-text-field
                                    v-model="s.content.en.button_label"
                                    :label="t('home_sections.button_label') + ' (EN)'"
                                    density="compact"
                                    variant="outlined"
                                    dir="ltr"
                                    class="mb-2"
                                />
                                <v-text-field
                                    v-model="s.content.en.button_path"
                                    :label="t('home_sections.button_path')"
                                    placeholder="/en/programs"
                                    density="compact"
                                    variant="outlined"
                                    dir="ltr"
                                />
                            </v-col>
                            <v-col cols="12" md="4">
                                <v-text-field
                                    v-model="s.content.fr.title"
                                    label="Titre (Français)"
                                    density="compact"
                                    variant="outlined"
                                    dir="ltr"
                                    class="mb-2"
                                />
                                <v-textarea
                                    v-model="s.content.fr.body"
                                    label="Texte (Français)"
                                    density="compact"
                                    variant="outlined"
                                    dir="ltr"
                                    rows="2"
                                    class="mb-2"
                                />
                                <v-text-field
                                    v-model="s.content.fr.button_label"
                                    :label="t('home_sections.button_label') + ' (FR)'"
                                    density="compact"
                                    variant="outlined"
                                    dir="ltr"
                                    class="mb-2"
                                />
                                <v-text-field
                                    v-model="s.content.fr.button_path"
                                    :label="t('home_sections.button_path')"
                                    placeholder="/fr/programs"
                                    density="compact"
                                    variant="outlined"
                                    dir="ltr"
                                />
                            </v-col>
                        </v-row>
                    </AppCard>
                </div>
            </v-col>

            <!-- Right: Live Preview Panel -->
            <v-col cols="12" lg="4">
                <AppCard class="sticky-top">
                    <div class="d-flex align-center justify-space-between mb-3">
                        <h2 class="text-subtitle-1 font-weight-bold mb-0">
                            {{ t('home_sections.preview_title') }}
                        </h2>
                        <div class="af-lang-pills">
                            <button
                                v-for="l in ['ar', 'en', 'fr']"
                                :key="l"
                                type="button"
                                class="af-lang-pill"
                                :class="{ 'af-lang-pill--active': previewLang === l }"
                                @click="previewLang = l"
                            >
                                {{ l.toUpperCase() }}
                            </button>
                        </div>
                    </div>

                    <p class="text-caption text-medium-emphasis mb-3">
                        {{ t('home_sections.desc') }}
                    </p>

                    <div class="af-live-flow d-flex flex-column ga-2">
                        <div
                            v-for="(s, sIdx) in sections.filter(sec => sec.enabled)"
                            :key="sIdx"
                            class="af-preview-block pa-3 rounded-lg"
                        >
                            <div class="d-flex align-center justify-space-between mb-1">
                                <span class="text-caption font-weight-bold text-gold">
                                    #{{ sIdx + 1 }} · {{ getKindInfo(s.kind).label }}
                                </span>
                                <AppIcon :name="getKindInfo(s.kind).icon" :size="16" class="text-gold" />
                            </div>
                            <div class="font-weight-medium text-body-2">
                                {{ s.content[previewLang]?.title || `(Untitled ${s.kind})` }}
                            </div>
                            <div
                                v-if="s.content[previewLang]?.body"
                                class="text-caption text-medium-emphasis mt-1 text-truncate"
                            >
                                {{ s.content[previewLang]?.body }}
                            </div>
                            <div
                                v-if="s.content[previewLang]?.button_label"
                                class="mt-2"
                            >
                                <span class="af-preview-btn-mock">
                                    {{ s.content[previewLang]?.button_label }} →
                                </span>
                            </div>
                        </div>
                    </div>
                </AppCard>
            </v-col>
        </v-row>
    </AppShell>
</template>

<style scoped>
.af-kind-icon {
    width: 36px;
    height: 36px;
    border-radius: 10px;
    background: rgba(217, 164, 38, 0.15);
    color: var(--af-amber-300);
    display: inline-flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}
.af-lang-pills {
    display: inline-flex;
    gap: 4px;
    background: rgba(255, 255, 255, 0.05);
    padding: 3px;
    border-radius: 8px;
}
.af-lang-pill {
    padding: 4px 10px;
    border-radius: 6px;
    font-size: 0.75rem;
    font-weight: 700;
    color: inherit;
    border: none;
    background: transparent;
    cursor: pointer;
}
.af-lang-pill--active {
    background: #d9a426;
    color: #06181f;
}
.af-preview-block {
    background: rgba(255, 255, 255, 0.03);
    border: 1px solid rgba(255, 255, 255, 0.08);
}
.af-preview-btn-mock {
    display: inline-block;
    padding: 3px 8px;
    border-radius: 6px;
    font-size: 0.7rem;
    font-weight: 700;
    background: rgba(217, 164, 38, 0.2);
    color: var(--af-amber-300);
}
</style>
