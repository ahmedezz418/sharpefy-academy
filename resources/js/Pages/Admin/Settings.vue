<script setup>
import { ref, reactive, onMounted } from 'vue';
import { useI18n } from 'vue-i18n';
import AppShell from '../../Layouts/AppShell.vue';
import AppCard from '../../Components/Design/AppCard.vue';
import AppButton from '../../Components/Design/AppButton.vue';
import AppIcon from '../../Components/Design/AppIcon.vue';
import AppSkeleton from '../../Components/Design/AppSkeleton.vue';
import { fetchAdminSettings, saveAdminSettings } from '../../adapters/completenessAdapter';

const props = defineProps({
    data: { type: Object, default: () => ({}) },
    abilities: { type: Object, default: () => ({}) },
});

const { t } = useI18n();
const loading = ref(false);
const saving = ref(false);
const successMessage = ref('');
const errorMessage = ref('');

const activeTab = ref('general');
const TABS = [
    { id: 'general', icon: 'solar:home-smile-bold-duotone', labelKey: 'settings.general' },
    { id: 'contact', icon: 'solar:phone-calling-bold-duotone', labelKey: 'settings.contact' },
    { id: 'seo', icon: 'solar:magnifer-bold-duotone', labelKey: 'settings.seo' },
    { id: 'social', icon: 'solar:share-bold-duotone', labelKey: 'settings.social' },
    { id: 'languages', icon: 'solar:global-bold-duotone', labelKey: 'settings.languages' },
];

const form = reactive({
    name: { ar: '', en: '', fr: '' },
    footer: { ar: '', en: '', fr: '' },
    contact_email: '',
    contact_phone: '',
    contact_address: { ar: '', en: '', fr: '' },
    seo_title: { ar: '', en: '', fr: '' },
    seo_description: { ar: '', en: '', fr: '' },
    logo: '/brand/logo.svg',
    favicon: '/favicon.ico',
    social_links: {
        facebook: '',
        instagram: '',
        youtube: '',
        telegram: '',
        linkedin: '',
    },
    languages: ['ar', 'en', 'fr'],
});

function hydrateValues(vals) {
    if (!vals) return;
    if (vals.name) Object.assign(form.name, vals.name);
    if (vals.footer) Object.assign(form.footer, vals.footer);
    if (vals.contact_email !== undefined) form.contact_email = vals.contact_email || '';
    if (vals.contact_phone !== undefined) form.contact_phone = vals.contact_phone || '';
    if (vals.contact_address) Object.assign(form.contact_address, vals.contact_address);
    if (vals.seo_title) Object.assign(form.seo_title, vals.seo_title);
    if (vals.seo_description) Object.assign(form.seo_description, vals.seo_description);
    if (vals.logo) form.logo = vals.logo;
    if (vals.favicon) form.favicon = vals.favicon;
    if (vals.social_links) Object.assign(form.social_links, vals.social_links);
    if (Array.isArray(vals.languages) && vals.languages.length) form.languages = [...vals.languages];
}

hydrateValues(props.data?.values);

async function loadSettings() {
    loading.value = true;
    errorMessage.value = '';
    try {
        const res = await fetchAdminSettings();
        hydrateValues(res.values || res);
    } catch (err) {
        errorMessage.value = err.message || t('common.error');
    } finally {
        loading.value = false;
    }
}

onMounted(() => {
    if (!props.data?.values) loadSettings();
});

async function save() {
    saving.value = true;
    errorMessage.value = '';
    successMessage.value = '';
    try {
        const payload = {
            name: form.name,
            footer: form.footer,
            contact_email: form.contact_email,
            contact_phone: form.contact_phone,
            contact_address: form.contact_address,
            seo_title: form.seo_title,
            seo_description: form.seo_description,
            logo: form.logo,
            favicon: form.favicon,
            social_links: form.social_links,
            languages: form.languages,
        };
        await saveAdminSettings(payload);
        successMessage.value = t('settings.saved_success');
        setTimeout(() => {
            successMessage.value = '';
        }, 3500);
    } catch (err) {
        errorMessage.value = err.message || t('common.error');
    } finally {
        saving.value = false;
    }
}

function toggleLanguage(lang) {
    if (lang === 'ar') return; // Arabic is mandatory
    const idx = form.languages.indexOf(lang);
    if (idx >= 0) {
        form.languages.splice(idx, 1);
    } else {
        form.languages.push(lang);
    }
}
</script>

<template>
    <AppShell :title="t('settings.title')">
        <div class="d-flex align-center justify-space-between flex-wrap ga-3 mb-6">
            <div>
                <h1 class="text-h5 font-weight-bold mb-1">{{ t('settings.title') }}</h1>
                <p class="text-body-2 text-medium-emphasis mb-0">{{ t('settings.subtitle') }}</p>
            </div>
            <div class="d-flex align-center ga-2">
                <AppButton
                    variant="ghost"
                    size="sm"
                    icon="solar:refresh-bold-duotone"
                    :loading="loading"
                    @click="loadSettings"
                >
                    {{ t('common.refresh') }}
                </AppButton>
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

        <AppCard>
            <!-- Navigation Tabs -->
            <div class="d-flex align-center ga-2 mb-6 pb-2 border-b overflow-x-auto">
                <button
                    v-for="tab in TABS"
                    :key="tab.id"
                    type="button"
                    class="af-setting-tab d-flex align-center ga-2"
                    :class="{ 'af-setting-tab-active': activeTab === tab.id }"
                    @click="activeTab = tab.id"
                >
                    <AppIcon :name="tab.icon" :size="18" />
                    <span>{{ t(tab.labelKey) }}</span>
                </button>
            </div>

            <div v-if="loading" class="d-flex flex-column ga-3">
                <AppSkeleton v-for="n in 4" :key="n" height="54px" rounded="lg" />
            </div>

            <div v-else>
                <!-- General Identity Tab -->
                <div v-if="activeTab === 'general'" class="d-flex flex-column ga-4">
                    <h2 class="text-subtitle-1 font-weight-bold mb-1">{{ t('settings.identity') }}</h2>
                    <v-row dense>
                        <v-col cols="12" md="4">
                            <v-text-field v-model="form.name.ar" :label="`${t('settings.name')} (العربية)`" variant="outlined" density="comfortable" dir="rtl" />
                        </v-col>
                        <v-col cols="12" md="4">
                            <v-text-field v-model="form.name.en" :label="`${t('settings.name')} (English)`" variant="outlined" density="comfortable" dir="ltr" />
                        </v-col>
                        <v-col cols="12" md="4">
                            <v-text-field v-model="form.name.fr" :label="`${t('settings.name')} (Français)`" variant="outlined" density="comfortable" dir="ltr" />
                        </v-col>
                    </v-row>
                    <v-row dense>
                        <v-col cols="12" md="4">
                            <v-textarea v-model="form.footer.ar" :label="`${t('settings.footer')} (العربية)`" variant="outlined" density="comfortable" dir="rtl" rows="2" />
                        </v-col>
                        <v-col cols="12" md="4">
                            <v-textarea v-model="form.footer.en" :label="`${t('settings.footer')} (English)`" variant="outlined" density="comfortable" dir="ltr" rows="2" />
                        </v-col>
                        <v-col cols="12" md="4">
                            <v-textarea v-model="form.footer.fr" :label="`${t('settings.footer')} (Français)`" variant="outlined" density="comfortable" dir="ltr" rows="2" />
                        </v-col>
                    </v-row>
                    <v-row dense>
                        <v-col cols="12" md="6">
                            <v-text-field v-model="form.logo" label="Logo Path (/brand/...)" variant="outlined" density="comfortable" dir="ltr" />
                        </v-col>
                        <v-col cols="12" md="6">
                            <v-text-field v-model="form.favicon" label="Favicon Path (/favicon.ico)" variant="outlined" density="comfortable" dir="ltr" />
                        </v-col>
                    </v-row>
                </div>

                <!-- Contact Info Tab -->
                <div v-else-if="activeTab === 'contact'" class="d-flex flex-column ga-4">
                    <h2 class="text-subtitle-1 font-weight-bold mb-1">{{ t('settings.contact_title') }}</h2>
                    <v-row dense>
                        <v-col cols="12" md="6">
                            <v-text-field v-model="form.contact_email" label="Contact Email" type="email" variant="outlined" density="comfortable" dir="ltr" />
                        </v-col>
                        <v-col cols="12" md="6">
                            <v-text-field v-model="form.contact_phone" label="Contact Phone" variant="outlined" density="comfortable" dir="ltr" />
                        </v-col>
                    </v-row>
                    <v-row dense>
                        <v-col cols="12" md="4">
                            <v-text-field v-model="form.contact_address.ar" label="العنوان (العربية)" variant="outlined" density="comfortable" dir="rtl" />
                        </v-col>
                        <v-col cols="12" md="4">
                            <v-text-field v-model="form.contact_address.en" label="Address (English)" variant="outlined" density="comfortable" dir="ltr" />
                        </v-col>
                        <v-col cols="12" md="4">
                            <v-text-field v-model="form.contact_address.fr" label="Adresse (Français)" variant="outlined" density="comfortable" dir="ltr" />
                        </v-col>
                    </v-row>
                </div>

                <!-- SEO Meta Tab -->
                <div v-else-if="activeTab === 'seo'" class="d-flex flex-column ga-4">
                    <h2 class="text-subtitle-1 font-weight-bold mb-1">{{ t('settings.seo_meta') }}</h2>
                    <v-row dense>
                        <v-col cols="12" md="4">
                            <v-text-field v-model="form.seo_title.ar" label="عنوان الموقع (العربية)" variant="outlined" density="comfortable" dir="rtl" />
                        </v-col>
                        <v-col cols="12" md="4">
                            <v-text-field v-model="form.seo_title.en" label="Meta Title (English)" variant="outlined" density="comfortable" dir="ltr" />
                        </v-col>
                        <v-col cols="12" md="4">
                            <v-text-field v-model="form.seo_title.fr" label="Titre Meta (Français)" variant="outlined" density="comfortable" dir="ltr" />
                        </v-col>
                    </v-row>
                    <v-row dense>
                        <v-col cols="12" md="4">
                            <v-textarea v-model="form.seo_description.ar" label="وصف الموقع (العربية)" variant="outlined" density="comfortable" rows="3" dir="rtl" />
                        </v-col>
                        <v-col cols="12" md="4">
                            <v-textarea v-model="form.seo_description.en" label="Meta Description (English)" variant="outlined" density="comfortable" rows="3" dir="ltr" />
                        </v-col>
                        <v-col cols="12" md="4">
                            <v-textarea v-model="form.seo_description.fr" label="Description Meta (Français)" variant="outlined" density="comfortable" rows="3" dir="ltr" />
                        </v-col>
                    </v-row>
                </div>

                <!-- Social Links Tab -->
                <div v-else-if="activeTab === 'social'" class="d-flex flex-column ga-4">
                    <h2 class="text-subtitle-1 font-weight-bold mb-1">{{ t('settings.social_links') }}</h2>
                    <v-text-field v-model="form.social_links.facebook" label="Facebook URL" variant="outlined" density="comfortable" dir="ltr" />
                    <v-text-field v-model="form.social_links.instagram" label="Instagram URL" variant="outlined" density="comfortable" dir="ltr" />
                    <v-text-field v-model="form.social_links.youtube" label="YouTube URL" variant="outlined" density="comfortable" dir="ltr" />
                    <v-text-field v-model="form.social_links.telegram" label="Telegram Channel URL" variant="outlined" density="comfortable" dir="ltr" />
                    <v-text-field v-model="form.social_links.linkedin" label="LinkedIn URL" variant="outlined" density="comfortable" dir="ltr" />
                </div>

                <!-- Languages Tab -->
                <div v-else-if="activeTab === 'languages'" class="d-flex flex-column ga-4">
                    <h2 class="text-subtitle-1 font-weight-bold mb-1">{{ t('settings.active_languages') }}</h2>
                    <p class="text-caption text-medium-emphasis mb-3">{{ t('settings.lang_note') }}</p>

                    <div class="d-flex flex-wrap ga-3">
                        <div
                            v-for="l in ['ar', 'en', 'fr']"
                            :key="l"
                            class="pa-4 rounded-xl border d-flex align-center ga-3 cursor-pointer"
                            :class="{ 'af-lang-card-active': form.languages.includes(l) }"
                            @click="toggleLanguage(l)"
                        >
                            <input
                                type="checkbox"
                                :checked="form.languages.includes(l)"
                                :disabled="l === 'ar'"
                                class="cursor-pointer"
                            />
                            <div>
                                <div class="font-weight-bold text-body-1 text-uppercase">{{ l }}</div>
                                <div class="text-caption text-medium-emphasis">
                                    {{ l === 'ar' ? 'العربية (إلزامية)' : l === 'en' ? 'English' : 'Français' }}
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </AppCard>
    </AppShell>
</template>

<style scoped>
.af-setting-tab {
    padding: 8px 16px;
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
.af-setting-tab:hover {
    color: var(--af-text);
    border-color: rgba(247, 211, 153, 0.3);
}
.af-setting-tab-active {
    background: rgba(247, 211, 153, 0.15);
    border-color: var(--gold-400, #F7D399);
    color: var(--af-amber-300);
}
.af-lang-card-active {
    background: rgba(247, 211, 153, 0.08);
    border-color: rgba(247, 211, 153, 0.4);
}
</style>

