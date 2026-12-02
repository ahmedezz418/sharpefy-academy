<script setup>
import { ref, watch, reactive } from 'vue';
import { useI18n } from 'vue-i18n';
import AppDialog from '../Design/AppDialog.vue';
import AppButton from '../Design/AppButton.vue';
import AppChip from '../Design/AppChip.vue';
import AppIcon from '../Design/AppIcon.vue';
import AppSkeleton from '../Design/AppSkeleton.vue';
import EmptyState from '../Design/EmptyState.vue';
import { fetchHomeSections, saveHomeSections } from '../../adapters/completenessAdapter';

const props = defineProps({
    modelValue: { type: Boolean, default: false },
});
const emit = defineEmits(['update:modelValue']);

const { t } = useI18n();
const loading = ref(false);
const saving = ref(false);
const sections = ref([]);
const successMessage = ref('');
const errorMessage = ref('');

const KINDS = [
    { value: 'hero', label: 'Hero Header Banner', icon: 'solar:slider-minimalistic-horizontal-bold-duotone' },
    { value: 'categories', label: 'Categories Pill Strip & Grids', icon: 'solar:folder-with-files-bold-duotone' },
    { value: 'featured_courses', label: 'Featured Courses Section', icon: 'solar:mortarboard-bold-duotone' },
    { value: 'featured_instructors', label: 'Featured Instructors Showcase', icon: 'solar:users-group-rounded-bold-duotone' },
    { value: 'testimonials', label: 'Student Testimonials & Sacred Hadith', icon: 'solar:chat-round-dots-bold-duotone' },
    { value: 'call_to_action', label: 'Registration Call to Action', icon: 'solar:fire-bold-duotone' },
];

async function loadSections() {
    loading.value = true;
    errorMessage.value = '';
    successMessage.value = '';
    try {
        const res = await fetchHomeSections();
        sections.value = (res.sections || []).map((s) => ({
            kind: s.kind,
            enabled: Boolean(s.enabled),
            copy_approved: Boolean(s.copy_approved),
            content: {
                ar: { title: s.content?.ar?.title || '', body: s.content?.ar?.body || '', button_label: s.content?.ar?.button_label || '', button_path: s.content?.ar?.button_path || '' },
                en: { title: s.content?.en?.title || '', body: s.content?.en?.body || '', button_label: s.content?.en?.button_label || '', button_path: s.content?.en?.button_path || '' },
                fr: { title: s.content?.fr?.title || '', body: s.content?.fr?.body || '', button_label: s.content?.fr?.button_label || '', button_path: s.content?.fr?.button_path || '' },
            },
            selection: s.selection || [],
        }));
    } catch (err) {
        errorMessage.value = err.message || t('common.error');
    } finally {
        loading.value = false;
    }
}

watch(() => props.modelValue, (open) => {
    if (open) loadSections();
});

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
        successMessage.value = t('home_sections.saved', 'Home sections updated successfully.');
        setTimeout(() => { successMessage.value = ''; }, 3000);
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
    <AppDialog
        :model-value="modelValue"
        max-width="920"
        @update:model-value="emit('update:modelValue', $event)"
    >
        <template #title>
            <div class="d-flex align-center ga-2">
                <AppIcon name="solar:slider-minimalistic-horizontal-bold-duotone" size="22" class="text-gold-400" />
                <span>{{ t('home_sections.title', 'Home Page Sections Composer') }}</span>
            </div>
        </template>

        <div class="pa-2">
            <div class="d-flex align-center justify-space-between flex-wrap ga-2 mb-4">
                <p class="text-body-2 text-medium-emphasis mb-0">
                    {{ t('home_sections.desc', 'Reorder, toggle, and edit editorial text blocks for the public home page.') }}
                </p>
                <!-- Add Section Menu -->
                <v-menu>
                    <template #activator="{ props: menuProps }">
                        <AppButton
                            v-bind="menuProps"
                            variant="gold"
                            size="sm"
                            icon="solar:add-circle-bold-duotone"
                        >
                            {{ t('home_sections.add', 'Add Section') }}
                        </AppButton>
                    </template>
                    <v-list class="pa-1">
                        <v-list-item
                            v-for="k in KINDS"
                            :key="k.value"
                            @click="addSection(k.value)"
                        >
                            <template #prepend>
                                <AppIcon :name="k.icon" size="18" class="text-gold-400 me-2" />
                            </template>
                            <v-list-item-title>{{ k.label }}</v-list-item-title>
                        </v-list-item>
                    </v-list>
                </v-menu>
            </div>

            <!-- Alerts -->
            <div v-if="successMessage" class="pa-3 mb-4 rounded-lg text-body-2 text-success af-success-banner">
                {{ successMessage }}
            </div>
            <div v-if="errorMessage" class="pa-3 mb-4 rounded-lg text-body-2 text-error af-error-banner">
                {{ errorMessage }}
            </div>

            <div v-if="loading" class="d-flex flex-column ga-3">
                <AppSkeleton v-for="n in 3" :key="n" height="110px" rounded="lg" />
            </div>

            <EmptyState
                v-else-if="!sections.length"
                icon="solar:slider-minimalistic-horizontal-bold-duotone"
                :title="t('home_sections.empty', 'No sections configured')"
                :description="t('home_sections.empty_desc', 'Click Add Section to create your first home block.')"
            />

            <!-- Ordered List of Sections -->
            <div v-else class="d-flex flex-column ga-3">
                <div
                    v-for="(s, idx) in sections"
                    :key="idx"
                    class="af-section-box pa-4 rounded-xl"
                >
                    <!-- Header Bar -->
                    <div class="d-flex align-center justify-space-between flex-wrap ga-2 mb-3">
                        <div class="d-flex align-center ga-2">
                            <div class="af-kind-badge">
                                <AppIcon :name="getKindInfo(s.kind).icon" size="20" class="text-gold-400" />
                            </div>
                            <div>
                                <span class="font-weight-bold text-subtitle-2">{{ getKindInfo(s.kind).label }}</span>
                                <div class="d-flex align-center ga-2 mt-1">
                                    <AppChip :variant="s.enabled ? 'success' : 'neutral'" size="xs">
                                        {{ s.enabled ? t('common.active') : t('common.hidden') }}
                                    </AppChip>
                                    <AppChip v-if="s.copy_approved" variant="gold" size="xs">
                                        {{ t('home_sections.copy_approved', 'Copy Approved') }}
                                    </AppChip>
                                </div>
                            </div>
                        </div>

                        <!-- Actions: Up, Down, Toggle, Delete -->
                        <div class="d-flex align-center ga-1">
                            <AppButton
                                variant="ghost"
                                size="sm"
                                icon="solar:arrow-up-bold"
                                :disabled="idx === 0"
                                @click="moveUp(idx)"
                            />
                            <AppButton
                                variant="ghost"
                                size="sm"
                                icon="solar:arrow-down-bold"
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
                                icon="solar:trash-bin-trash-bold-duotone"
                                @click="removeSection(idx)"
                            />
                        </div>
                    </div>

                    <!-- Trilingual Content Fields -->
                    <div class="af-section-fields pt-2">
                        <v-row dense>
                            <v-col cols="12" md="4">
                                <v-text-field
                                    v-model="s.content.ar.title"
                                    label="العنوان (العربية)"
                                    density="compact"
                                />
                            </v-col>
                            <v-col cols="12" md="4">
                                <v-text-field
                                    v-model="s.content.en.title"
                                    label="Title (English)"
                                    dir="ltr"
                                    density="compact"
                                />
                            </v-col>
                            <v-col cols="12" md="4">
                                <v-text-field
                                    v-model="s.content.fr.title"
                                    label="Titre (Français)"
                                    dir="ltr"
                                    density="compact"
                                />
                            </v-col>
                        </v-row>
                        <v-row dense>
                            <v-col cols="12" md="4">
                                <v-textarea
                                    v-model="s.content.ar.body"
                                    label="الوصف (العربية)"
                                    rows="2"
                                    density="compact"
                                />
                            </v-col>
                            <v-col cols="12" md="4">
                                <v-textarea
                                    v-model="s.content.en.body"
                                    label="Body (English)"
                                    dir="ltr"
                                    rows="2"
                                    density="compact"
                                />
                            </v-col>
                            <v-col cols="12" md="4">
                                <v-textarea
                                    v-model="s.content.fr.body"
                                    label="Texte (Français)"
                                    dir="ltr"
                                    rows="2"
                                    density="compact"
                                />
                            </v-col>
                        </v-row>
                    </div>
                </div>
            </div>
        </div>

        <template #actions>
            <div class="d-flex align-center justify-space-between w-100">
                <AppButton variant="secondary" @click="emit('update:modelValue', false)">
                    {{ t('common.close', 'Close') }}
                </AppButton>
                <AppButton
                    variant="gold"
                    icon="solar:disk-bold-duotone"
                    :loading="saving"
                    @click="save"
                >
                    {{ t('common.save', 'Save Sections') }}
                </AppButton>
            </div>
        </template>
    </AppDialog>
</template>

<style scoped>
.af-section-box {
    background: rgba(255, 255, 255, 0.02);
    border: 1px solid var(--border-color, rgba(255, 255, 255, 0.08));
    transition: all var(--t-fast, 120ms) ease;
}

.af-section-box:hover {
    border-color: rgba(247, 211, 153, 0.25);
}

.af-kind-badge {
    inline-size: 38px;
    block-size: 38px;
    border-radius: var(--r-md, 12px);
    background: rgba(247, 211, 153, 0.12);
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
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

