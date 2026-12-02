<script setup>
import { onMounted, reactive, ref, watch } from 'vue';
import { usePage } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import AppIcon from '../Design/AppIcon.vue';
import AppButton from '../Design/AppButton.vue';
import AppChip from '../Design/AppChip.vue';
import {
    fetchMyTeacherProfile,
    saveMyTeacherProfile,
    searchTeacherCities,
    uploadMyTeacherPhoto,
} from '../../adapters/instructorAdapter';
import { pick } from '../../utils/format';

const props = defineProps({
    modelValue: { type: Boolean, default: false },
});

const emit = defineEmits(['update:modelValue', 'saved']);
const { t } = useI18n();
const page = usePage();

const loading = ref(false);
const saving = ref(false);
const uploadingPhoto = ref(false);
const errorMsg = ref('');
const successMsg = ref('');
const langTab = ref('ar');
const incomplete = ref(true);
const visibility = ref('hidden');

const cities = ref([]);
const citySearch = ref('');

const languageOptions = [
    { value: 'ar', title: 'العربية (Arabic)' },
    { value: 'en', title: 'English' },
    { value: 'fr', title: 'Français (French)' },
    { value: 'ur', title: 'اردو (Urdu)' },
    { value: 'tr', title: 'Türkçe (Turkish)' },
    { value: 'id', title: 'Bahasa Indonesia' },
    { value: 'de', title: 'Deutsch (German)' },
    { value: 'es', title: 'Español (Spanish)' },
];

const specialtyOptions = [
    { id: 1, title: 'Software & Web Engineering / هندسة البرمجيات والويب' },
    { id: 2, title: 'AI & Data Science / الذكاء الاصطناعي وعلوم البيانات' },
    { id: 3, title: 'Product Design & UX / تصميم المنتجات وتجربة المستخدم' },
    { id: 4, title: 'Business & Leadership / الأعمال والقيادة' },
    { id: 5, title: 'Digital Marketing & Growth / التسويق الرقمي والنمو' },
    { id: 6, title: 'Cloud & Cybersecurity / السحابة والأمن السيبراني' },
];

const form = reactive({
    slug: '',
    display_name: '',
    headline: { ar: '', en: '', fr: '' },
    bio: { ar: '', en: '', fr: '' },
    qualifications: { ar: '', en: '', fr: '' },
    specialties: [1],
    languages: ['ar', 'en'],
    experience_years: 5,
    city: 'cairo',
    country: 'EG',
    public_consent: true,
});

function hydrateProfile(data) {
    incomplete.value = Boolean(data?.incomplete);
    const p = data?.profile;
    const authName = page.props.auth?.user?.name || 'Teacher';
    if (!p) {
        form.display_name = authName;
        form.slug = authName
            .toLowerCase()
            .replace(/[^a-z0-9]+/g, '-')
            .replace(/^-+|-+$/g, '') || `teacher-${page.props.auth?.user?.id || 1}`;
        return;
    }
    visibility.value = p.visibility || 'hidden';
    form.slug = p.slug || `teacher-${p.user_id}`;
    form.display_name = p.display_name || authName;
    form.headline = {
        ar: p.headline?.ar || '',
        en: p.headline?.en || '',
        fr: p.headline?.fr || '',
    };
    form.bio = {
        ar: p.bio?.ar || '',
        en: p.bio?.en || '',
        fr: p.bio?.fr || '',
    };
    form.qualifications = {
        ar: p.qualifications?.ar || '',
        en: p.qualifications?.en || '',
        fr: p.qualifications?.fr || '',
    };
    form.specialties = Array.isArray(p.specialties) && p.specialties.length ? p.specialties : [1];
    form.languages = Array.isArray(p.languages) && p.languages.length ? p.languages : ['ar'];
    form.experience_years = p.experience_years ?? 5;
    if (p.city) form.city = p.city;
    if (p.country) form.country = p.country;
    form.public_consent = Boolean(p.public_consent);
}

async function loadData() {
    loading.value = true;
    errorMsg.value = '';
    try {
        const [profileRes, citiesRes] = await Promise.all([
            fetchMyTeacherProfile(),
            searchTeacherCities(''),
        ]);
        cities.value = citiesRes?.cities || [];
        hydrateProfile(profileRes);
    } catch (e) {
        errorMsg.value = e.message;
    } finally {
        loading.value = false;
    }
}

let cityTimer = null;
watch(citySearch, (q) => {
    clearTimeout(cityTimer);
    cityTimer = setTimeout(async () => {
        try {
            const res = await searchTeacherCities(q);
            cities.value = res?.cities || [];
        } catch {
            // keep existing list
        }
    }, 250);
});

function selectCity(cityObj) {
    if (!cityObj) return;
    form.city = cityObj.id;
    form.country = cityObj.country;
}

async function onPhotoChange(e) {
    const file = e.target?.files?.[0];
    if (!file) return;
    uploadingPhoto.value = true;
    errorMsg.value = '';
    try {
        // Ensure profile record exists before uploading photo
        await saveMyTeacherProfile(form);
        const res = await uploadMyTeacherPhoto(file);
        hydrateProfile(res);
        successMsg.value = t('instructors.saved_notice');
    } catch (err) {
        errorMsg.value = err.message;
    } finally {
        uploadingPhoto.value = false;
    }
}

async function submitProfile() {
    saving.value = true;
    errorMsg.value = '';
    successMsg.value = '';
    try {
        // Fill empty locale translations with Arabic fallback if teacher only typed one language
        for (const field of ['headline', 'bio', 'qualifications']) {
            const fallback = form[field].ar || form[field].en || form[field].fr || '';
            for (const loc of ['ar', 'en', 'fr']) {
                if (!form[field][loc] && fallback) {
                    form[field][loc] = fallback;
                }
            }
        }
        const res = await saveMyTeacherProfile({
            slug: form.slug,
            display_name: form.display_name,
            headline: form.headline,
            bio: form.bio,
            qualifications: form.qualifications,
            specialties: form.specialties,
            languages: form.languages,
            experience_years: Number(form.experience_years) || 0,
            city: form.city,
            country: form.country,
            public_consent: Boolean(form.public_consent),
        });
        hydrateProfile(res);
        successMsg.value = t('instructors.saved_notice');
        emit('saved', res);
    } catch (e) {
        errorMsg.value = e.message;
    } finally {
        saving.value = false;
    }
}

watch(
    () => props.modelValue,
    (open) => {
        if (open) loadData();
    }
);

onMounted(() => {
    if (props.modelValue) loadData();
});
</script>

<template>
    <v-dialog
        :model-value="modelValue"
        max-width="820"
        :fullscreen="$vuetify.display.smAndDown"
        scrollable
        @update:model-value="emit('update:modelValue', $event)"
    >
        <div class="af-inst-modal">
            <header class="af-inst-modal__header">
                <div class="d-flex align-center ga-3">
                    <span class="af-inst-modal__badge">
                        <AppIcon name="solar:map-point-wave-bold-duotone" :size="22" />
                    </span>
                    <div>
                        <h2 class="text-h6 font-weight-bold mb-0">{{ t('instructors.profile_modal_title') }}</h2>
                        <div class="d-flex align-center ga-2 mt-1">
                            <AppChip
                                :variant="incomplete ? 'warning' : visibility === 'public' ? 'success' : 'gold'"
                                size="sm"
                            >
                                {{
                                    incomplete
                                        ? t('instructors.status_incomplete')
                                        : visibility === 'public'
                                          ? t('instructors.status_public')
                                          : t('instructors.status_hidden')
                                }}
                            </AppChip>
                        </div>
                    </div>
                </div>
                <button
                    type="button"
                    class="af-inst-modal__close"
                    :aria-label="t('common.close')"
                    @click="emit('update:modelValue', false)"
                >
                    <AppIcon name="lucide:x" :size="20" />
                </button>
            </header>

            <form class="af-inst-modal__body" @submit.prevent="submitProfile">
                <v-alert
                    v-if="errorMsg"
                    type="error"
                    variant="tonal"
                    closable
                    class="mb-4"
                    @click:close="errorMsg = ''"
                >
                    {{ errorMsg }}
                </v-alert>
                <v-alert
                    v-if="successMsg"
                    type="success"
                    variant="tonal"
                    closable
                    class="mb-4"
                    @click:close="successMsg = ''"
                >
                    {{ successMsg }}
                </v-alert>

                <!-- City Picker Section (Highlighted) -->
                <div class="af-city-box mb-4">
                    <div class="d-flex align-center ga-2 mb-2">
                        <AppIcon name="solar:map-point-bold-duotone" :size="20" class="text-gold" />
                        <span class="font-weight-bold">{{ t('instructors.city_picker') }}</span>
                    </div>
                    <v-text-field
                        v-model="citySearch"
                        :placeholder="t('instructors.city_search_placeholder')"
                        prepend-inner-icon="solar:magnifer-bold-duotone"
                        hide-details
                        class="mb-3"
                    />
                    <div class="af-city-pills">
                        <button
                            v-for="c in cities.slice(0, 18)"
                            :key="c.id"
                            type="button"
                            class="af-city-pill"
                            :class="{ 'af-city-pill--active': form.city === c.id }"
                            @click="selectCity(c)"
                        >
                            <AppIcon name="lucide:map-pin" :size="14" />
                            <span>{{ pick(c.names) }}</span>
                            <span class="af-city-pill__cc" dir="ltr">{{ c.country }}</span>
                        </button>
                    </div>
                </div>

                <v-row dense>
                    <v-col cols="12" sm="6">
                        <v-text-field
                            v-model="form.display_name"
                            :label="t('instructors.display_name')"
                            required
                        />
                    </v-col>
                    <v-col cols="12" sm="6">
                        <v-text-field
                            v-model="form.slug"
                            :label="t('instructors.slug')"
                            dir="ltr"
                            required
                        />
                    </v-col>
                </v-row>

                <v-row dense>
                    <v-col cols="12" sm="5">
                        <v-select
                            v-model="form.languages"
                            :items="languageOptions"
                            item-title="title"
                            item-value="value"
                            :label="t('instructors.languages')"
                            multiple
                            chips
                        />
                    </v-col>
                    <v-col cols="12" sm="5">
                        <v-select
                            v-model="form.specialties"
                            :items="specialtyOptions"
                            item-title="title"
                            item-value="id"
                            :label="t('instructors.specialties')"
                            multiple
                            chips
                        />
                    </v-col>
                    <v-col cols="12" sm="2">
                        <v-text-field
                            v-model.number="form.experience_years"
                            type="number"
                            min="0"
                            max="80"
                            :label="t('instructors.experience_years')"
                        />
                    </v-col>
                </v-row>

                <!-- Language Tabs for Headline, Bio & Qualifications -->
                <div class="af-lang-tabs mb-3">
                    <button
                        v-for="loc in ['ar', 'en', 'fr']"
                        :key="loc"
                        type="button"
                        class="af-lang-tab"
                        :class="{ 'af-lang-tab--active': langTab === loc }"
                        @click="langTab = loc"
                    >
                        {{ loc.toUpperCase() }}
                    </button>
                </div>

                <div v-for="loc in ['ar', 'en', 'fr']" :key="loc" v-show="langTab === loc">
                    <v-text-field
                        v-model="form.headline[loc]"
                        :label="`${t('instructors.headline')} (${loc.toUpperCase()})`"
                        :dir="loc === 'ar' ? 'rtl' : 'ltr'"
                        class="mb-2"
                    />
                    <v-textarea
                        v-model="form.bio[loc]"
                        :label="`${t('instructors.bio')} (${loc.toUpperCase()})`"
                        :dir="loc === 'ar' ? 'rtl' : 'ltr'"
                        rows="3"
                        auto-grow
                        class="mb-2"
                    />
                    <v-textarea
                        v-model="form.qualifications[loc]"
                        :label="`${t('instructors.qualifications')} (${loc.toUpperCase()})`"
                        :dir="loc === 'ar' ? 'rtl' : 'ltr'"
                        rows="2"
                        auto-grow
                        class="mb-2"
                    />
                </div>

                <!-- Photo upload -->
                <div class="mb-3">
                    <label class="text-caption font-weight-bold d-block mb-1">
                        {{ t('instructors.photo_upload') }} (JPEG / PNG / WebP, ≤ 2MB)
                    </label>
                    <input
                        type="file"
                        accept="image/jpeg,image/png,image/webp"
                        class="af-file-input"
                        :disabled="uploadingPhoto"
                        @change="onPhotoChange"
                    />
                </div>

                <!-- Explicit Public Consent -->
                <div class="af-consent-box mb-4">
                    <v-switch
                        v-model="form.public_consent"
                        color="primary"
                        inset
                        hide-details
                        :label="t('instructors.public_consent')"
                    />
                </div>

                <div class="d-flex justify-end ga-2">
                    <AppButton
                        type="button"
                        variant="ghost"
                        @click="emit('update:modelValue', false)"
                    >
                        {{ t('common.cancel') }}
                    </AppButton>
                    <AppButton
                        type="submit"
                        variant="gold"
                        icon="lucide:check"
                        :loading="saving"
                    >
                        {{ t('common.save') }}
                    </AppButton>
                </div>
            </form>
        </div>
    </v-dialog>
</template>

<style scoped>
.af-inst-modal {
    background: var(--af-bg-elevated, #09222c);
    color: var(--af-text-primary, #f6f3ea);
    border: 1px solid rgba(217, 164, 38, 0.24);
    border-radius: 18px;
    overflow: hidden;
    display: flex;
    flex-direction: column;
    max-height: 90vh;
}
.af-inst-modal__header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    padding: 16px 20px;
    border-bottom: 1px solid rgba(255, 255, 255, 0.08);
    background: var(--af-light-control-bg, rgba(5, 19, 25, 0.65));
}
.af-inst-modal__badge {
    width: 42px;
    height: 42px;
    border-radius: 12px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    background: rgba(217, 164, 38, 0.16);
    color: var(--af-amber-300);
}
.af-inst-modal__close {
    width: 40px;
    height: 40px;
    border-radius: 10px;
    border: 1px solid rgba(255, 255, 255, 0.12);
    background: rgba(255, 255, 255, 0.04);
    color: inherit;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
}
.af-inst-modal__body {
    padding: 20px;
    overflow-y: auto;
}
.af-city-box {
    background: rgba(217, 164, 38, 0.08);
    border: 1px solid rgba(217, 164, 38, 0.28);
    border-radius: 14px;
    padding: 14px;
}
.af-city-pills {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    max-height: 150px;
    overflow-y: auto;
}
.af-city-pill {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 6px 12px;
    border-radius: 999px;
    border: 1px solid rgba(255, 255, 255, 0.14);
    background: var(--af-light-control-bg, rgba(5, 19, 25, 0.65));
    color: inherit;
    font-size: 0.82rem;
    cursor: pointer;
    min-height: 36px;
}
.af-city-pill--active {
    border-color: #d9a426;
    background: #d9a426;
    color: #06181f;
    font-weight: 700;
}
.af-city-pill__cc {
    font-size: 0.7rem;
    opacity: 0.75;
}
.af-lang-tabs {
    display: inline-flex;
    gap: 6px;
    background: rgba(255, 255, 255, 0.04);
    padding: 4px;
    border-radius: 10px;
}
.af-lang-tab {
    padding: 6px 14px;
    border-radius: 8px;
    border: none;
    background: transparent;
    color: inherit;
    font-weight: 700;
    font-size: 0.8rem;
    cursor: pointer;
}
.af-lang-tab--active {
    background: #d9a426;
    color: #06181f;
}
.af-file-input {
    display: block;
    width: 100%;
    padding: 8px;
    border-radius: 10px;
    border: 1px dashed rgba(255, 255, 255, 0.2);
    background: rgba(255, 255, 255, 0.02);
    color: inherit;
}
.af-consent-box {
    background: rgba(16, 185, 129, 0.08);
    border: 1px solid rgba(16, 185, 129, 0.25);
    border-radius: 12px;
    padding: 10px 14px;
}
</style>

