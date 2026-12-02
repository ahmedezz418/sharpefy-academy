<script setup>
import { ref, watch, reactive } from 'vue';
import { useI18n } from 'vue-i18n';
import AppDialog from '../Design/AppDialog.vue';
import AppButton from '../Design/AppButton.vue';
import AppIcon from '../Design/AppIcon.vue';
import AppSkeleton from '../Design/AppSkeleton.vue';
import { fetchAdminSettings, saveAdminSettings } from '../../adapters/completenessAdapter';

const props = defineProps({
    modelValue: { type: Boolean, default: false },
});
const emit = defineEmits(['update:modelValue']);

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

async function loadSettings() {
    loading.value = true;
    errorMessage.value = '';
    successMessage.value = '';
    try {
        const res = await fetchAdminSettings();
        const vals = res.values || {};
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
        if (Array.isArray(vals.languages) && vals.languages.length) form.languages = vals.languages;
    } catch (err) {
        errorMessage.value = err.message || t('common.error');
    } finally {
        loading.value = false;
    }
}

watch(() => props.modelValue, (open) => {
    if (open) loadSettings();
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
        successMessage.value = t('settings.saved_success', 'Settings updated successfully.');
        setTimeout(() => { successMessage.value = ''; }, 3000);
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
    <AppDialog
        :model-value="modelValue"
        max-width="880"
        @update:model-value="emit('update:modelValue', $event)"
    >
        <template #title>
            <div class="d-flex align-center ga-2">
                <AppIcon name="solar:settings-bold-duotone" size="22" class="text-gold-400" />
                <span>{{ t('settings.title', 'Academy Platform Settings') }}</span>
            </div>
        </template>

        <div class="pa-2">
            <!-- Navigation Tabs -->
            <div class="d-flex align-center ga-2 mb-4 pb-2 border-b overflow-x-auto">
                <button
                    v-for="tab in TABS"
                    :key="tab.id"
                    type="button"
                    class="af-setting-tab d-flex align-center ga-2"
                    :class="{ 'af-setting-tab-active': activeTab === tab.id }"
                    @click="activeTab = tab.id"
                >
                    <AppIcon :name="tab.icon" size="18" />
                    <span>{{ t(tab.labelKey, tab.id) }}</span>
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
                <AppSkeleton v-for="n in 4" :key="n" height="54px" rounded="lg" />
            </div>

            <div v-else>
                <!-- General Identity Tab -->
                <div v-if="activeTab === 'general'" class="d-flex flex-column ga-3">
                    <h3 class="text-subtitle-1 font-weight-bold mb-1">{{ t('settings.identity', 'Academy Identity & Footer') }}</h3>
                    <v-row dense>
                        <v-col cols="12" md="4">
                            <v-text-field v-model="form.name.ar" :label="`${t('settings.name')} (العربية)`" />
                        </v-col>
                        <v-col cols="12" md="4">
                            <v-text-field v-model="form.name.en" :label="`${t('settings.name')} (English)`" dir="ltr" />
                        </v-col>
                        <v-col cols="12" md="4">
                            <v-text-field v-model="form.name.fr" :label="`${t('settings.name')} (Français)`" dir="ltr" />
                        </v-col>
                    </v-row>
                    <v-row dense>
                        <v-col cols="12" md="4">
                            <v-textarea v-model="form.footer.ar" :label="`${t('settings.footer')} (العربية)`" rows="2" />
                        </v-col>
                        <v-col cols="12" md="4">
                            <v-textarea v-model="form.footer.en" :label="`${t('settings.footer')} (English)`" dir="ltr" rows="2" />
                        </v-col>
                        <v-col cols="12" md="4">
                            <v-textarea v-model="form.footer.fr" :label="`${t('settings.footer')} (Français)`" dir="ltr" rows="2" />
                        </v-col>
                    </v-row>
                    <v-row dense>
                        <v-col cols="12" md="6">
                            <v-text-field v-model="form.logo" label="Logo Path" dir="ltr" />
                        </v-col>
                        <v-col cols="12" md="6">
                            <v-text-field v-model="form.favicon" label="Favicon Path" dir="ltr" />
                        </v-col>
                    </v-row>
                </div>

                <!-- Contact Info Tab -->
                <div v-else-if="activeTab === 'contact'" class="d-flex flex-column ga-3">
                    <h3 class="text-subtitle-1 font-weight-bold mb-1">{{ t('settings.contact_title', 'Contact Information') }}</h3>
                    <v-row dense>
                        <v-col cols="12" md="6">
                            <v-text-field v-model="form.contact_email" label="Contact Email" type="email" dir="ltr" />
                        </v-col>
                        <v-col cols="12" md="6">
                            <v-text-field v-model="form.contact_phone" label="Contact Phone" dir="ltr" />
                        </v-col>
                    </v-row>
                    <v-row dense>
                        <v-col cols="12" md="4">
                            <v-text-field v-model="form.contact_address.ar" label="العنوان (العربية)" />
                        </v-col>
                        <v-col cols="12" md="4">
                            <v-text-field v-model="form.contact_address.en" label="Address (English)" dir="ltr" />
                        </v-col>
                        <v-col cols="12" md="4">
                            <v-text-field v-model="form.contact_address.fr" label="Adresse (Français)" dir="ltr" />
                        </v-col>
                    </v-row>
                </div>

                <!-- SEO Meta Tab -->
                <div v-else-if="activeTab === 'seo'" class="d-flex flex-column ga-3">
                    <h3 class="text-subtitle-1 font-weight-bold mb-1">{{ t('settings.seo_meta', 'Search Engine Optimization (SEO)') }}</h3>
                    <v-row dense>
                        <v-col cols="12" md="4">
                            <v-text-field v-model="form.seo_title.ar" label="عنوان الموقع (العربية)" />
                        </v-col>
                        <v-col cols="12" md="4">
                            <v-text-field v-model="form.seo_title.en" label="Meta Title (English)" dir="ltr" />
                        </v-col>
                        <v-col cols="12" md="4">
                            <v-text-field v-model="form.seo_title.fr" label="Titre Meta (Français)" dir="ltr" />
                        </v-col>
                    </v-row>
                    <v-row dense>
                        <v-col cols="12" md="4">
                            <v-textarea v-model="form.seo_description.ar" label="وصف الموقع (العربية)" rows="3" />
                        </v-col>
                        <v-col cols="12" md="4">
                            <v-textarea v-model="form.seo_description.en" label="Meta Description (English)" dir="ltr" rows="3" />
                        </v-col>
                        <v-col cols="12" md="4">
                            <v-textarea v-model="form.seo_description.fr" label="Description Meta (Français)" dir="ltr" rows="3" />
                        </v-col>
                    </v-row>
                </div>

                <!-- Social Links Tab -->
                <div v-else-if="activeTab === 'social'" class="d-flex flex-column ga-3">
                    <h3 class="text-subtitle-1 font-weight-bold mb-1">{{ t('settings.social_links', 'Social Channels') }}</h3>
                    <v-text-field v-model="form.social_links.facebook" label="Facebook URL" dir="ltr" prepend-inner-icon="solar:share-bold" />
                    <v-text-field v-model="form.social_links.instagram" label="Instagram URL" dir="ltr" />
                    <v-text-field v-model="form.social_links.youtube" label="YouTube URL" dir="ltr" />
                    <v-text-field v-model="form.social_links.telegram" label="Telegram Channel" dir="ltr" />
                    <v-text-field v-model="form.social_links.linkedin" label="LinkedIn URL" dir="ltr" />
                </div>

                <!-- Languages Tab -->
                <div v-else-if="activeTab === 'languages'" class="d-flex flex-column ga-3">
                    <h3 class="text-subtitle-1 font-weight-bold mb-1">{{ t('settings.active_languages', 'Enabled Platform Languages') }}</h3>
                    <p class="text-body-2 text-medium-emphasis">
                        {{ t('settings.lang_note', 'Arabic is the default base language. English and French can be toggled.') }}
                    </p>
                    <div class="d-flex align-center ga-3 mt-2">
                        <label class="af-lang-checkbox d-flex align-center ga-2 pa-3 rounded-lg">
                            <input type="checkbox" checked disabled />
                            <span class="font-weight-bold">العربية (Arabic - Default)</span>
                        </label>
                        <label class="af-lang-checkbox d-flex align-center ga-2 pa-3 rounded-lg" @click.prevent="toggleLanguage('en')">
                            <input type="checkbox" :checked="form.languages.includes('en')" />
                            <span class="font-weight-bold">English</span>
                        </label>
                        <label class="af-lang-checkbox d-flex align-center ga-2 pa-3 rounded-lg" @click.prevent="toggleLanguage('fr')">
                            <input type="checkbox" :checked="form.languages.includes('fr')" />
                            <span class="font-weight-bold">Français</span>
                        </label>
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
                    {{ t('common.save', 'Save Settings') }}
                </AppButton>
            </div>
        </template>
    </AppDialog>
</template>

<style scoped>
.af-setting-tab {
    padding: 8px 16px;
    border-radius: var(--r-md, 12px);
    font-size: 0.875rem;
    font-weight: 600;
    font-family: inherit;
    border: 1px solid transparent;
    background: transparent;
    color: var(--af-text-muted);
    cursor: pointer;
    white-space: nowrap;
    transition: all var(--t-fast, 120ms) ease;
}

.af-setting-tab:hover {
    color: var(--af-text);
    background: rgba(255, 255, 255, 0.04);
}

.af-setting-tab-active {
    background: rgba(247, 211, 153, 0.12);
    border-color: rgba(247, 211, 153, 0.25);
    color: var(--af-amber-300);
}

.af-success-banner {
    background: rgba(34, 197, 94, 0.12);
    border: 1px solid rgba(34, 197, 94, 0.3);
}

.af-error-banner {
    background: rgba(239, 68, 68, 0.12);
    border: 1px solid rgba(239, 68, 68, 0.3);
}

.af-lang-checkbox {
    background: rgba(255, 255, 255, 0.03);
    border: 1px solid var(--border-color, rgba(255, 255, 255, 0.08));
    cursor: pointer;
}
</style>

