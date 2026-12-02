<script setup>
import { ref, watch, computed } from 'vue';
import { useI18n } from 'vue-i18n';
import AppDialog from '../Design/AppDialog.vue';
import AppButton from '../Design/AppButton.vue';
import AppChip from '../Design/AppChip.vue';
import AppIcon from '../Design/AppIcon.vue';
import AppSkeleton from '../Design/AppSkeleton.vue';
import EmptyState from '../Design/EmptyState.vue';
import { fetchAdminReviews, moderateReview } from '../../adapters/completenessAdapter';

const props = defineProps({
    modelValue: { type: Boolean, default: false },
});
const emit = defineEmits(['update:modelValue']);

const { t } = useI18n();
const loading = ref(false);
const reviews = ref([]);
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

watch(() => props.modelValue, (open) => {
    if (open) loadReviews();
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
        alert(err.message || t('common.error'));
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
    <AppDialog
        :model-value="modelValue"
        max-width="840"
        @update:model-value="emit('update:modelValue', $event)"
    >
        <template #title>
            <div class="d-flex align-center ga-2">
                <AppIcon name="solar:stars-minimalistic-bold-duotone" size="22" class="text-gold-400" />
                <span>{{ t('reviews.moderation_title', 'Course Reviews & Ratings') }}</span>
            </div>
        </template>

        <div class="pa-2">
            <!-- Filter Tabs -->
            <div class="d-flex align-center justify-space-between flex-wrap ga-2 mb-4">
                <div class="d-flex align-center ga-2">
                    <button
                        v-for="tab in STATUS_TABS"
                        :key="tab.value"
                        type="button"
                        class="af-tab-btn"
                        :class="{ 'af-tab-active': currentStatus === tab.value }"
                        @click="currentStatus = tab.value"
                    >
                        {{ t(tab.labelKey, tab.value) }}
                    </button>
                </div>
                <AppButton
                    variant="ghost"
                    size="sm"
                    icon="solar:refresh-bold-duotone"
                    :loading="loading"
                    @click="loadReviews"
                >
                    {{ t('common.refresh', 'Refresh') }}
                </AppButton>
            </div>

            <!-- Error Banner -->
            <div v-if="errorMessage" class="pa-3 mb-3 rounded-lg text-body-2 text-error af-error-banner">
                {{ errorMessage }}
            </div>

            <!-- Loading Skeleton -->
            <div v-if="loading" class="d-flex flex-column ga-3">
                <AppSkeleton v-for="n in 3" :key="n" height="96px" rounded="lg" />
            </div>

            <!-- Empty State -->
            <EmptyState
                v-else-if="!reviews.length"
                icon="solar:stars-minimalistic-bold-duotone"
                :title="t('reviews.empty_title', 'No reviews found')"
                :description="t('reviews.empty_desc', 'There are no course reviews matching this filter.')"
            />

            <!-- Review Items List -->
            <div v-else class="d-flex flex-column ga-3">
                <div
                    v-for="r in reviews"
                    :key="r.id"
                    class="af-review-card pa-4 rounded-xl"
                >
                    <div class="d-flex align-start justify-space-between flex-wrap ga-2 mb-2">
                        <div>
                            <div class="d-flex align-center ga-2 mb-1">
                                <span class="font-weight-bold text-subtitle-2">{{ r.display_name || r.user_name || t('reviews.anonymous', 'Student') }}</span>
                                <AppChip :variant="statusVariant(r.status)" size="xs">
                                    {{ t(`status.${r.status}`, r.status) }}
                                </AppChip>
                            </div>
                            <div class="text-caption text-medium-emphasis">
                                {{ r.course_title || r.program_title || t('reviews.course', 'Course') }} · {{ r.date || r.created_at?.slice(0, 10) }}
                            </div>
                        </div>

                        <!-- Rating Stars -->
                        <div class="d-flex align-center ga-1 text-gold-400">
                            <AppIcon
                                v-for="star in 5"
                                :key="star"
                                :name="star <= r.rating ? 'solar:star-bold' : 'solar:star-linear'"
                                size="16"
                            />
                            <span class="text-caption font-weight-bold ms-1">({{ r.rating }}/5)</span>
                        </div>
                    </div>

                    <p class="text-body-2 text-wrap mb-3" style="line-height: 1.6">
                        {{ r.body || r.comment }}
                    </p>

                    <!-- Moderation Actions -->
                    <div class="d-flex align-center justify-end ga-2 pt-2 border-t">
                        <AppButton
                            v-if="r.status !== 'approved'"
                            variant="gold"
                            size="sm"
                            icon="solar:check-circle-bold-duotone"
                            :loading="actingId === r.id"
                            @click="setAction(r, 'approved')"
                        >
                            {{ t('reviews.approve', 'Approve') }}
                        </AppButton>
                        <AppButton
                            v-if="r.status !== 'hidden'"
                            variant="danger"
                            size="sm"
                            icon="solar:eye-closed-bold-duotone"
                            :loading="actingId === r.id"
                            @click="setAction(r, 'hidden')"
                        >
                            {{ t('reviews.hide', 'Hide') }}
                        </AppButton>
                        <AppButton
                            v-if="r.status !== 'pending'"
                            variant="ghost"
                            size="sm"
                            :loading="actingId === r.id"
                            @click="setAction(r, 'pending')"
                        >
                            {{ t('reviews.revert_pending', 'Set Pending') }}
                        </AppButton>
                    </div>
                </div>
            </div>
        </div>

        <template #actions>
            <AppButton variant="secondary" @click="emit('update:modelValue', false)">
                {{ t('common.close', 'Close') }}
            </AppButton>
        </template>
    </AppDialog>
</template>

<style scoped>
.af-tab-btn {
    padding: 6px 14px;
    border-radius: var(--r-full, 9999px);
    font-size: 0.85rem;
    font-weight: 600;
    font-family: inherit;
    border: 1px solid var(--border-color, rgba(255, 255, 255, 0.1));
    background: transparent;
    color: var(--af-text-muted);
    cursor: pointer;
    transition: all var(--t-fast, 120ms) ease;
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

.af-review-card {
    background: rgba(255, 255, 255, 0.02);
    border: 1px solid var(--border-color, rgba(255, 255, 255, 0.06));
}

.af-error-banner {
    background: rgba(239, 68, 68, 0.12);
    border: 1px solid rgba(239, 68, 68, 0.3);
}
</style>

