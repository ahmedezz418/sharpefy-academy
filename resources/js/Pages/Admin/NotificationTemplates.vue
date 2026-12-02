<script setup>
import { ref, reactive, onMounted } from 'vue';
import { useI18n } from 'vue-i18n';
import AppShell from '../../Layouts/AppShell.vue';
import AppCard from '../../Components/Design/AppCard.vue';
import AppButton from '../../Components/Design/AppButton.vue';
import AppChip from '../../Components/Design/AppChip.vue';
import AppIcon from '../../Components/Design/AppIcon.vue';
import AppSkeleton from '../../Components/Design/AppSkeleton.vue';
import {
    fetchNotificationTemplates,
    saveNotificationTemplate,
    previewNotificationTemplate,
    resetNotificationTemplate,
} from '../../adapters/completenessAdapter';

const props = defineProps({
    data: { type: Object, default: () => ({}) },
    abilities: { type: Object, default: () => ({}) },
});

const { t } = useI18n();
const loading = ref(false);
const saving = ref(false);
const previewing = ref(false);
const resetting = ref(false);

const events = ref(props.data?.events || []);
const variables = ref(props.data?.variables || {});
const templates = ref(props.data?.templates || []);
const selectedEvent = ref(events.value.length ? events.value[0] : '');
const selectedLocale = ref('ar');

const editForm = reactive({
    subject: '',
    body: '',
});

const renderedPreview = ref(null);
const successMessage = ref('');
const errorMessage = ref('');

function findCurrentTemplate() {
    return templates.value.find(
        (t) => t.event === selectedEvent.value && t.locale === selectedLocale.value
    );
}

function syncForm() {
    const tmpl = findCurrentTemplate();
    if (tmpl) {
        editForm.subject = tmpl.subject || '';
        editForm.body = tmpl.body || '';
    } else {
        editForm.subject = '';
        editForm.body = '';
    }
    renderedPreview.value = null;
}

syncForm();

async function loadTemplates() {
    loading.value = true;
    errorMessage.value = '';
    try {
        const res = await fetchNotificationTemplates();
        events.value = res.events || [];
        variables.value = res.variables || {};
        templates.value = res.templates || [];
        if (!selectedEvent.value && events.value.length) {
            selectedEvent.value = events.value[0];
        }
        syncForm();
    } catch (err) {
        errorMessage.value = err.message || t('common.error');
    } finally {
        loading.value = false;
    }
}

onMounted(() => {
    if (!templates.value.length) loadTemplates();
});

function insertVariable(vKey) {
    const placeholder = `{${vKey}}`;
    editForm.body += placeholder;
}

async function handlePreview() {
    previewing.value = true;
    errorMessage.value = '';
    try {
        const res = await previewNotificationTemplate({
            event: selectedEvent.value,
            locale: selectedLocale.value,
            subject: editForm.subject,
            body: editForm.body,
        });
        renderedPreview.value = res;
    } catch (err) {
        errorMessage.value = err.message || t('common.error');
    } finally {
        previewing.value = false;
    }
}

async function handleSave() {
    saving.value = true;
    errorMessage.value = '';
    successMessage.value = '';
    try {
        await saveNotificationTemplate({
            event: selectedEvent.value,
            locale: selectedLocale.value,
            subject: editForm.subject,
            body: editForm.body,
        });
        successMessage.value = t('templates.saved');
        await loadTemplates();
        setTimeout(() => {
            successMessage.value = '';
        }, 3500);
    } catch (err) {
        errorMessage.value = err.message || t('common.error');
    } finally {
        saving.value = false;
    }
}

async function handleReset() {
    const current = findCurrentTemplate();
    if (!current?.id) return;
    if (!confirm(t('common.confirm'))) return;
    resetting.value = true;
    errorMessage.value = '';
    try {
        await resetNotificationTemplate(current.id);
        await loadTemplates();
    } catch (err) {
        errorMessage.value = err.message || t('common.error');
    } finally {
        resetting.value = false;
    }
}
</script>

<template>
    <AppShell :title="t('templates.title')">
        <div class="d-flex align-center justify-space-between flex-wrap ga-3 mb-6">
            <div>
                <h1 class="text-h5 font-weight-bold mb-1">{{ t('templates.title') }}</h1>
                <p class="text-body-2 text-medium-emphasis mb-0">{{ t('templates.subtitle') }}</p>
            </div>
            <div class="d-flex align-center ga-2">
                <AppButton
                    variant="ghost"
                    size="sm"
                    icon="solar:refresh-bold-duotone"
                    :loading="loading"
                    @click="loadTemplates"
                >
                    {{ t('common.refresh') }}
                </AppButton>
                <AppButton
                    v-if="abilities.reset !== false && findCurrentTemplate()?.id"
                    variant="danger"
                    size="sm"
                    icon="solar:restart-bold-duotone"
                    :loading="resetting"
                    @click="handleReset"
                >
                    {{ t('templates.reset_btn') }}
                </AppButton>
                <AppButton
                    v-if="abilities.preview !== false"
                    variant="secondary"
                    size="sm"
                    icon="solar:eye-bold-duotone"
                    :loading="previewing"
                    @click="handlePreview"
                >
                    {{ t('templates.preview_btn') }}
                </AppButton>
                <AppButton
                    v-if="abilities.update !== false"
                    variant="gold"
                    size="sm"
                    icon="solar:check-circle-bold-duotone"
                    :loading="saving"
                    @click="handleSave"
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

        <div v-if="loading" class="d-flex flex-column ga-3">
            <AppSkeleton v-for="n in 3" :key="n" height="90px" rounded="lg" />
        </div>

        <v-row v-else>
            <!-- Events List Column -->
            <v-col cols="12" md="4" lg="3">
                <AppCard>
                    <div class="text-caption font-weight-bold text-medium-emphasis mb-3 px-1">
                        EVENTS ({{ events.length }})
                    </div>
                    <div class="d-flex flex-column ga-2">
                        <button
                            v-for="ev in events"
                            :key="ev"
                            type="button"
                            class="af-event-tab pa-3 rounded-lg text-start"
                            :class="{ 'af-event-tab-active': selectedEvent === ev }"
                            @click="selectedEvent = ev; syncForm()"
                        >
                            <div class="font-weight-bold text-body-2">{{ ev }}</div>
                            <div class="text-caption text-medium-emphasis mt-1">Notification event hook</div>
                        </button>
                    </div>
                </AppCard>
            </v-col>

            <!-- Editor Column -->
            <v-col cols="12" md="8" lg="9">
                <AppCard>
                    <div class="d-flex align-center justify-space-between flex-wrap ga-2 mb-4 pb-3 border-b">
                        <div>
                            <h2 class="text-subtitle-1 font-weight-bold mb-1">{{ selectedEvent }}</h2>
                            <p class="text-caption text-medium-emphasis mb-0">Configure email subject line and body per language.</p>
                        </div>
                        <!-- Language switcher pills -->
                        <div class="af-lang-pills">
                            <button
                                v-for="loc in ['ar', 'en', 'fr']"
                                :key="loc"
                                type="button"
                                class="af-lang-pill"
                                :class="{ 'af-lang-pill--active': selectedLocale === loc }"
                                @click="selectedLocale = loc; syncForm()"
                            >
                                {{ loc.toUpperCase() }}
                            </button>
                        </div>
                    </div>

                    <!-- Variable Chips -->
                    <div v-if="variables[selectedEvent] || variables.common" class="mb-4">
                        <div class="text-caption font-weight-bold text-medium-emphasis mb-2">
                            {{ t('templates.variables_label') }}
                        </div>
                        <div class="d-flex flex-wrap ga-2">
                            <AppChip
                                v-for="vKey in [...(variables[selectedEvent] || []), ...(variables.common || [])]"
                                :key="vKey"
                                variant="gold"
                                size="sm"
                                class="cursor-pointer"
                                @click="insertVariable(vKey)"
                            >
                                {<span dir="ltr">{{ vKey }}</span>} +
                            </AppChip>
                        </div>
                    </div>

                    <v-text-field
                        v-model="editForm.subject"
                        label="Email Subject Line"
                        variant="outlined"
                        density="comfortable"
                        :dir="selectedLocale === 'ar' ? 'rtl' : 'ltr'"
                        class="mb-3"
                    />

                    <v-textarea
                        v-model="editForm.body"
                        label="Notification Body"
                        variant="outlined"
                        density="comfortable"
                        rows="8"
                        :dir="selectedLocale === 'ar' ? 'rtl' : 'ltr'"
                        class="mb-4"
                    />

                    <!-- Rendered Preview Output -->
                    <div v-if="renderedPreview" class="pa-4 rounded-xl af-preview-card mt-3">
                        <div class="d-flex align-center ga-2 mb-2">
                            <AppIcon name="solar:eye-bold-duotone" :size="18" class="text-gold" />
                            <span class="font-weight-bold text-gold text-subtitle-2">{{ t('templates.preview_btn') }}</span>
                        </div>
                        <div class="text-body-2 font-weight-bold mb-1">
                            {{ renderedPreview.subject || editForm.subject }}
                        </div>
                        <div class="text-body-2 text-medium-emphasis whitespace-pre-wrap" style="line-height: 1.6">
                            {{ renderedPreview.body || editForm.body }}
                        </div>
                    </div>
                </AppCard>
            </v-col>
        </v-row>
    </AppShell>
</template>

<style scoped>
.af-event-tab {
    background: transparent;
    border: 1px solid rgba(255, 255, 255, 0.08);
    color: var(--af-text-muted);
    cursor: pointer;
    font-family: inherit;
    transition: all 120ms ease;
}
.af-event-tab:hover {
    background: rgba(255, 255, 255, 0.04);
    color: var(--af-text);
}
.af-event-tab-active {
    background: rgba(247, 211, 153, 0.12);
    border-color: rgba(247, 211, 153, 0.35);
    color: var(--af-amber-300);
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
.af-preview-card {
    background: rgba(255, 255, 255, 0.02);
    border: 1px solid rgba(217, 164, 38, 0.25);
}
.whitespace-pre-wrap {
    white-space: pre-wrap;
}
</style>

