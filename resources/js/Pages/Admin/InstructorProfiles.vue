<script setup>
import { onMounted, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import AppShell from '../../Layouts/AppShell.vue';
import AppCard from '../../Components/Design/AppCard.vue';
import AppButton from '../../Components/Design/AppButton.vue';
import AppChip from '../../Components/Design/AppChip.vue';
import AppIcon from '../../Components/Design/AppIcon.vue';
import AppSkeleton from '../../Components/Design/AppSkeleton.vue';
import EmptyState from '../../Components/Design/EmptyState.vue';
import {
    fetchAdminInstructorProfiles,
    moderateInstructorProfile,
} from '../../adapters/instructorAdapter';
import { pick } from '../../utils/format';

const props = defineProps({
    data: { type: Object, default: () => ({}) },
    abilities: { type: Object, default: () => ({}) },
});

const { t } = useI18n();
const loading = ref(false);
const actingId = ref(null);
const profiles = ref(props.data?.data || props.data?.profiles || []);
const errorMsg = ref('');
const successMsg = ref('');

async function loadProfiles() {
    loading.value = true;
    errorMsg.value = '';
    try {
        const res = await fetchAdminInstructorProfiles(1);
        profiles.value = res?.data || [];
    } catch (e) {
        errorMsg.value = e.message || t('common.error');
    } finally {
        loading.value = false;
    }
}

onMounted(() => {
    if (!profiles.value.length) loadProfiles();
});

async function moderate(profile, action) {
    actingId.value = profile.id;
    errorMsg.value = '';
    successMsg.value = '';
    try {
        await moderateInstructorProfile(profile.id, action);
        await loadProfiles();
        successMsg.value = action === 'approve' ? t('instructors.status_public') : t('instructors.status_hidden');
        setTimeout(() => {
            successMsg.value = '';
        }, 3500);
    } catch (e) {
        errorMsg.value = e.message || t('common.error');
    } finally {
        actingId.value = null;
    }
}
</script>

<template>
    <AppShell :title="t('instructors.moderation_title')">
        <div class="d-flex align-center justify-space-between flex-wrap ga-3 mb-6">
            <div>
                <h1 class="text-h5 font-weight-bold mb-1">{{ t('instructors.moderation_title') }}</h1>
                <p class="text-body-2 text-medium-emphasis mb-0">{{ t('instructors.moderation_subtitle') }}</p>
            </div>
            <div class="d-flex align-center ga-2">
                <AppButton
                    variant="ghost"
                    size="sm"
                    icon="solar:refresh-bold-duotone"
                    :loading="loading"
                    @click="loadProfiles"
                >
                    {{ t('common.refresh') }}
                </AppButton>
            </div>
        </div>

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

        <div v-if="loading" class="d-flex flex-column ga-3">
            <AppSkeleton v-for="n in 3" :key="n" height="110px" rounded="lg" />
        </div>

        <EmptyState
            v-else-if="!profiles.length"
            icon="solar:user-check-bold-duotone"
            :title="t('common.no_data')"
            :description="t('instructors.moderation_subtitle')"
        />

        <div v-else class="d-flex flex-column ga-4">
            <AppCard
                v-for="p in profiles"
                :key="p.id"
            >
                <div class="d-flex align-start justify-space-between flex-wrap ga-3">
                    <div>
                        <div class="d-flex align-center flex-wrap ga-2 mb-2">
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
                        <div class="text-body-2 text-gold font-weight-medium mb-1">
                            {{ pick(p.headline) }}
                        </div>
                        <div class="text-caption text-medium-emphasis mb-3" style="line-height: 1.6">
                            {{ pick(p.bio) }}
                        </div>
                        <div class="d-flex flex-wrap ga-3 text-caption text-medium-emphasis">
                            <span v-if="p.languages?.length">
                                {{ t('instructors.languages') }}: {{ p.languages.join(', ').toUpperCase() }}
                            </span>
                            <span v-if="p.experience_years != null">
                                · {{ p.experience_years }} {{ t('instructors.experience_years') }}
                            </span>
                        </div>
                    </div>

                    <div v-if="abilities.moderate !== false" class="d-flex align-center ga-2">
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
            </AppCard>
        </div>
    </AppShell>
</template>

