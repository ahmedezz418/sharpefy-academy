<script setup>
import { ref, onMounted, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import AppShell from '../../Layouts/AppShell.vue';
import AppCard from '../../Components/Design/AppCard.vue';
import AppButton from '../../Components/Design/AppButton.vue';
import AppChip from '../../Components/Design/AppChip.vue';
import AppIcon from '../../Components/Design/AppIcon.vue';
import AppSkeleton from '../../Components/Design/AppSkeleton.vue';
import EmptyState from '../../Components/Design/EmptyState.vue';
import { fetchAdminReviews, moderateReview } from '../../adapters/completenessAdapter';

const props = defineProps({
    data: { type: Object, default: () => ({}) },
    abilities: { type: Object, default: () => ({}) },
});

const { t } = useI18n();
const loading = ref(false);
const reviews = ref(props.data?.data || props.data?.reviews || []);
const currentStatus = ref('all');
const actingId = ref(null);
const errorMessage = ref('');

const STATUS_TABS = [
    { value: 'all', labelKey: 'common.all' },
    { value: 'pending', labelKey: 'status.pending' },
    { value: 'approved', labelKey: 'status.approved' },
    { value: 'hidden', labelKey: 'status.hidden' },
];

async function loadReviews() {
    loading.value = true;
    errorMessage.value = '';
    try {
        const params = currentStatus.value !== 'all' ? { status: currentStatus.value } : {};
        const res = await fetchAdminReviews(params);
        reviews.value = res.data || res.reviews || [];
    } catch (err) {
        errorMessage.value = err.message || t('common.error');
    } finally {
        loading.value = false;
    }
}

onMounted(() => {
    if (!reviews.value.length) loadReviews();
});

watch(currentStatus, () => {
    loadReviews();
});

async function setAction(review, action) {
    actingId.value = review.id;
    try {
        await moderateReview(review.id, action);
        review.status = action;
    } catch (err) {
        errorMessage.value = err.message || t('common.error');
    } finally {
        actingId.value = null;
    }
}

function statusVariant(status) {
    if (status === 'approved') return 'success';
    if (status === 'pending') return 'warning';
    return 'neutral';
}
</script>

<template>
    <AppShell :title="t('reviews.moderation_title')">
        <div class="d-flex align-center justify-space-between flex-wrap ga-3 mb-6">
            <div>
                <h1 class="text-h5 font-weight-bold mb-1">{{ t('reviews.moderation_title') }}</h1>
                <p class="text-body-2 text-medium-emphasis mb-0">{{ t('reviews.moderation_sub') }}</p>
            </div>
            <div class="d-flex align-center ga-2">
                <AppButton
                    variant="ghost"
                    size="sm"
                    icon="solar:refresh-bold-duotone"
                    :loading="loading"
                    @click="loadReviews"
                >
                    {{ t('common.refresh') }}
                </AppButton>
            </div>
        </div>

        <!-- Filter Tabs Bar -->
        <AppCard class="mb-6">
            <div class="d-flex align-center ga-2 overflow-x-auto">
                <button
                    v-for="tab in STATUS_TABS"
                    :key="tab.value"
                    type="button"
                    class="af-tab-btn"
                    :class="{ 'af-tab-active': currentStatus === tab.value }"
                    @click="currentStatus = tab.value"
                >
                    {{ t(tab.labelKey) }}
                </button>
            </div>
        </AppCard>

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

        <div v-if="loading" class="d-flex flex-column ga-3">
            <AppSkeleton v-for="n in 3" :key="n" height="110px" rounded="lg" />
        </div>

        <EmptyState
            v-else-if="!reviews.length"
            icon="solar:stars-minimalistic-bold-duotone"
            :title="t('reviews.empty_title')"
            :description="t('reviews.empty_desc')"
        />

        <div v-else class="d-flex flex-column ga-4">
            <AppCard
                v-for="r in reviews"
                :key="r.id"
                class="af-review-card"
            >
                <div class="d-flex align-start justify-space-between flex-wrap ga-2 mb-2">
                    <div>
                        <div class="d-flex align-center ga-2 mb-1">
                            <span class="font-weight-bold text-subtitle-2">
                                {{ r.display_name || r.user_name || t('reviews.anonymous') }}
                            </span>
                            <AppChip :variant="statusVariant(r.status)" size="sm">
                                {{ t(`status.${r.status}`) }}
                            </AppChip>
                        </div>
                        <div class="text-caption text-medium-emphasis">
                            {{ r.course_title || r.program_title || t('reviews.course') }} · {{ r.date || r.created_at?.slice(0, 10) }}
                        </div>
                    </div>

                    <!-- 5 Rating Stars -->
                    <div class="d-flex align-center ga-1 text-gold">
                        <AppIcon
                            v-for="star in 5"
                            :key="star"
                            :name="star <= r.rating ? 'solar:star-bold' : 'solar:star-linear'"
                            :size="18"
                        />
                        <span class="text-caption font-weight-bold ms-1">({{ r.rating }}/5)</span>
                    </div>
                </div>

                <p class="text-body-2 mb-3" style="line-height: 1.6">
                    {{ r.body || r.comment }}
                </p>

                <!-- Moderation Buttons -->
                <div v-if="abilities.moderate !== false" class="d-flex align-center justify-end ga-2 pt-2 border-t">
                    <AppButton
                        v-if="r.status !== 'approved'"
                        variant="gold"
                        size="sm"
                        icon="solar:check-circle-bold-duotone"
                        :loading="actingId === r.id"
                        @click="setAction(r, 'approved')"
                    >
                        {{ t('reviews.approve') }}
                    </AppButton>
                    <AppButton
                        v-if="r.status !== 'hidden'"
                        variant="danger"
                        size="sm"
                        icon="solar:eye-closed-bold-duotone"
                        :loading="actingId === r.id"
                        @click="setAction(r, 'hidden')"
                    >
                        {{ t('reviews.hide') }}
                    </AppButton>
                    <AppButton
                        v-if="r.status !== 'pending'"
                        variant="ghost"
                        size="sm"
                        :loading="actingId === r.id"
                        @click="setAction(r, 'pending')"
                    >
                        {{ t('reviews.revert_pending') }}
                    </AppButton>
                </div>
            </AppCard>
        </div>
    </AppShell>
</template>

<style scoped>
.af-tab-btn {
    padding: 6px 16px;
    border-radius: 9999px;
    font-size: 0.85rem;
    font-weight: 600;
    font-family: inherit;
    border: 1px solid rgba(255, 255, 255, 0.1);
    background: transparent;
    color: var(--af-text-muted);
    cursor: pointer;
    transition: all 120ms ease;
}
.af-tab-btn:hover {
    color: var(--af-text);
    border-color: rgba(247, 211, 153, 0.3);
}
.af-tab-active {
    background: rgba(247, 211, 153, 0.15);
    border-color: var(--gold-400, #F7D399);
    color: var(--af-amber-300);
}
</style>

