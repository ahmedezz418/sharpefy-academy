<script setup>
import { onMounted, ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import AppIcon from '../Design/AppIcon.vue';
import AppButton from '../Design/AppButton.vue';
import AppChip from '../Design/AppChip.vue';
import {
    fetchAdminInstructorProfiles,
    moderateInstructorProfile,
} from '../../adapters/instructorAdapter';
import { pick } from '../../utils/format';

const props = defineProps({
    modelValue: { type: Boolean, default: false },
});

const emit = defineEmits(['update:modelValue']);
const { t } = useI18n();

const loading = ref(false);
const actingId = ref(null);
const profiles = ref([]);
const errorMsg = ref('');
const successMsg = ref('');

async function loadProfiles() {
    loading.value = true;
    errorMsg.value = '';
    try {
        const res = await fetchAdminInstructorProfiles(1);
        profiles.value = res?.data || [];
    } catch (e) {
        errorMsg.value = e.message;
    } finally {
        loading.value = false;
    }
}

async function moderate(profile, action) {
    actingId.value = profile.id;
    errorMsg.value = '';
    successMsg.value = '';
    try {
        await moderateInstructorProfile(profile.id, action);
        await loadProfiles();
        successMsg.value = action === 'approve' ? t('instructors.status_public') : t('instructors.status_hidden');
    } catch (e) {
        errorMsg.value = e.message;
    } finally {
        actingId.value = null;
    }
}

watch(
    () => props.modelValue,
    (open) => {
        if (open) loadProfiles();
    }
);

onMounted(() => {
    if (props.modelValue) loadProfiles();
});
</script>

<template>
    <v-dialog
        :model-value="modelValue"
        max-width="920"
        :fullscreen="$vuetify.display.smAndDown"
        scrollable
        @update:model-value="emit('update:modelValue', $event)"
    >
        <div class="af-mod-modal">
            <header class="af-mod-modal__header">
                <div class="d-flex align-center ga-3">
                    <span class="af-mod-modal__badge">
                        <AppIcon name="solar:shield-user-bold-duotone" :size="22" />
                    </span>
                    <div>
                        <h2 class="text-h6 font-weight-bold mb-0">{{ t('instructors.moderation_title') }}</h2>
                        <p class="text-caption text-medium-emphasis mb-0">
                            {{ t('instructors.moderation_subtitle') }}
                        </p>
                    </div>
                </div>
                <button
                    type="button"
                    class="af-mod-modal__close"
                    :aria-label="t('common.close')"
                    @click="emit('update:modelValue', false)"
                >
                    <AppIcon name="lucide:x" :size="20" />
                </button>
            </header>

            <div class="af-mod-modal__body">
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

                <div v-if="loading" class="py-8 text-center text-medium-emphasis">
                    {{ t('common.loading') }}
                </div>
                <div v-else-if="!profiles.length" class="py-8 text-center text-medium-emphasis">
                    {{ t('common.no_data') }}
                </div>

                <div v-else class="d-flex flex-column ga-3">
                    <div
                        v-for="p in profiles"
                        :key="p.id"
                        class="af-mod-card"
                    >
                        <div class="d-flex align-start justify-space-between flex-wrap ga-3">
                            <div>
                                <div class="d-flex align-center flex-wrap ga-2 mb-1">
                                    <span class="text-subtitle-1 font-weight-bold">
                                        {{ p.display_name || p.slug }}
                                    </span>
                                    <AppChip
                                        :variant="p.visibility === 'public' ? 'success' : 'warning'"
                                        size="sm"
                                    >
                                        {{
                                            p.visibility === 'public'
                                                ? t('instructors.status_public')
                                                : t('instructors.status_hidden')
                                        }}
                                    </AppChip>
                                    <AppChip v-if="p.city" variant="gold" size="sm" icon="lucide:map-pin">
                                        {{ p.city }} ({{ p.country }})
                                    </AppChip>
                                </div>
                                <div class="text-body-2 text-gold mb-1">
                                    {{ pick(p.headline) }}
                                </div>
                                <div class="text-caption text-medium-emphasis mb-2">
                                    {{ pick(p.bio) }}
                                </div>
                                <div class="d-flex flex-wrap ga-2 text-caption text-medium-emphasis">
                                    <span v-if="p.languages?.length">
                                        {{ t('instructors.languages') }}: {{ p.languages.join(', ').toUpperCase() }}
                                    </span>
                                    <span v-if="p.experience_years != null">
                                        · {{ p.experience_years }} {{ t('instructors.experience_years') }}
                                    </span>
                                </div>
                            </div>

                            <div class="d-flex align-center ga-2">
                                <AppButton
                                    v-if="p.visibility !== 'public'"
                                    size="sm"
                                    variant="gold"
                                    icon="lucide:check"
                                    :loading="actingId === p.id"
                                    @click="moderate(p, 'approve')"
                                >
                                    {{ t('instructors.approve_btn') }}
                                </AppButton>
                                <AppButton
                                    v-if="p.visibility === 'public'"
                                    size="sm"
                                    variant="danger"
                                    icon="lucide:eye-off"
                                    :loading="actingId === p.id"
                                    @click="moderate(p, 'hide')"
                                >
                                    {{ t('instructors.hide_btn') }}
                                </AppButton>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </v-dialog>
</template>

<style scoped>
.af-mod-modal {
    background: var(--af-bg-elevated, #09222c);
    color: var(--af-text-primary, #f6f3ea);
    border: 1px solid rgba(217, 164, 38, 0.24);
    border-radius: 18px;
    overflow: hidden;
    display: flex;
    flex-direction: column;
    max-height: 90vh;
}
.af-mod-modal__header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    padding: 16px 20px;
    border-bottom: 1px solid rgba(255, 255, 255, 0.08);
    background: var(--af-light-control-bg, rgba(5, 19, 25, 0.65));
}
.af-mod-modal__badge {
    width: 42px;
    height: 42px;
    border-radius: 12px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    background: rgba(217, 164, 38, 0.16);
    color: var(--af-amber-300);
}
.af-mod-modal__close {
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
.af-mod-modal__body {
    padding: 20px;
    overflow-y: auto;
}
.af-mod-card {
    background: var(--af-light-control-bg, rgba(5, 19, 25, 0.55));
    border: 1px solid rgba(255, 255, 255, 0.08);
    border-radius: 14px;
    padding: 16px;
}
</style>

