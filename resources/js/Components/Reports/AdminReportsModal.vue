<script setup>
import { ref, watch, reactive } from 'vue';
import { useI18n } from 'vue-i18n';
import AppDialog from '../Design/AppDialog.vue';
import AppButton from '../Design/AppButton.vue';
import AppChip from '../Design/AppChip.vue';
import AppIcon from '../Design/AppIcon.vue';
import AppSkeleton from '../Design/AppSkeleton.vue';
import { fetchAdminReports } from '../../adapters/completenessAdapter';
import { formatEur } from '../../utils/format';

const props = defineProps({
    modelValue: { type: Boolean, default: false },
});
const emit = defineEmits(['update:modelValue']);

const { t } = useI18n();
const loading = ref(false);
const report = ref(null);
const errorMessage = ref('');

// Default to last 30 days
const now = new Date();
const past = new Date(now.getTime() - 30 * 864e5);
const fromDate = ref(past.toISOString().slice(0, 10));
const toDate = ref(now.toISOString().slice(0, 10));

async function loadReports() {
    loading.value = true;
    errorMessage.value = '';
    try {
        const res = await fetchAdminReports({ from: fromDate.value, to: toDate.value });
        report.value = res;
    } catch (err) {
        errorMessage.value = err.message || t('common.error');
    } finally {
        loading.value = false;
    }
}

watch(() => props.modelValue, (open) => {
    if (open) loadReports();
});

function downloadCsv() {
    const url = `/admin/reports?from=${fromDate.value}&to=${toDate.value}&format=csv`;
    window.open(url, '_blank');
}
</script>

<template>
    <AppDialog
        :model-value="modelValue"
        max-width="960"
        @update:model-value="emit('update:modelValue', $event)"
    >
        <template #title>
            <div class="d-flex align-center ga-2">
                <AppIcon name="solar:chart-square-bold-duotone" size="22" class="text-gold-400" />
                <span>{{ t('reports.title', 'Academic & Operational Reports') }}</span>
            </div>
        </template>

        <div class="pa-2">
            <!-- Filter Bar -->
            <div class="af-filter-bar pa-4 rounded-xl mb-4 d-flex align-center justify-space-between flex-wrap ga-3">
                <div class="d-flex align-center flex-wrap ga-3">
                    <div class="d-flex align-center ga-2">
                        <label class="text-caption text-medium-emphasis">{{ t('reports.from', 'From') }}:</label>
                        <input
                            v-model="fromDate"
                            type="date"
                            class="af-date-input"
                            @change="loadReports"
                        />
                    </div>
                    <div class="d-flex align-center ga-2">
                        <label class="text-caption text-medium-emphasis">{{ t('reports.to', 'To') }}:</label>
                        <input
                            v-model="toDate"
                            type="date"
                            class="af-date-input"
                            @change="loadReports"
                        />
                    </div>
                </div>

                <div class="d-flex align-center ga-2">
                    <AppButton
                        variant="ghost"
                        size="sm"
                        icon="solar:refresh-bold-duotone"
                        :loading="loading"
                        @click="loadReports"
                    >
                        {{ t('common.refresh', 'Refresh') }}
                    </AppButton>
                    <AppButton
                        variant="gold"
                        size="sm"
                        icon="solar:download-square-bold-duotone"
                        @click="downloadCsv"
                    >
                        {{ t('reports.export_csv', 'Export CSV') }}
                    </AppButton>
                </div>
            </div>

            <div v-if="errorMessage" class="pa-3 mb-4 rounded-lg text-body-2 text-error af-error-banner">
                {{ errorMessage }}
            </div>

            <div v-if="loading" class="d-flex flex-column ga-3">
                <AppSkeleton v-for="n in 3" :key="n" height="100px" rounded="lg" />
            </div>

            <!-- Report KPI Grid -->
            <div v-else-if="report" class="d-flex flex-column ga-4">
                <v-row dense>
                    <!-- Revenue Card -->
                    <v-col cols="12" sm="6" md="3">
                        <div class="af-kpi-card pa-4 rounded-xl">
                            <div class="text-caption text-medium-emphasis mb-1">{{ t('reports.net_revenue', 'Net Cash Revenue') }}</div>
                            <div class="text-h5 font-weight-bold text-gold-400">
                                {{ formatEur(report.revenue_cents || report.revenue?.net_cents || 0) }}
                            </div>
                            <div class="text-caption text-medium-emphasis mt-1">
                                {{ t('reports.net_note', 'Captures minus refunds') }}
                            </div>
                        </div>
                    </v-col>

                    <!-- New Enrolments Card -->
                    <v-col cols="12" sm="6" md="3">
                        <div class="af-kpi-card pa-4 rounded-xl">
                            <div class="text-caption text-medium-emphasis mb-1">{{ t('reports.enrolments', 'New Enrolments') }}</div>
                            <div class="text-h5 font-weight-bold">
                                {{ report.enrolments_count || report.enrolments?.total || 0 }}
                            </div>
                            <div class="text-caption text-medium-emphasis mt-1">
                                {{ t('reports.seats', 'Learner seats') }}
                            </div>
                        </div>
                    </v-col>

                    <!-- Attendance Rate Card -->
                    <v-col cols="12" sm="6" md="3">
                        <div class="af-kpi-card pa-4 rounded-xl">
                            <div class="text-caption text-medium-emphasis mb-1">{{ t('reports.attendance', 'Attendance Rate') }}</div>
                            <div class="text-h5 font-weight-bold text-emerald-400">
                                {{ report.attendance_rate !== null && report.attendance_rate !== undefined ? `${(report.attendance_rate * 100).toFixed(1)}%` : '—' }}
                            </div>
                            <div class="text-caption text-medium-emphasis mt-1">
                                {{ t('reports.attendance_note', 'Present / recorded rows') }}
                            </div>
                        </div>
                    </v-col>

                    <!-- Completion Rate Card -->
                    <v-col cols="12" sm="6" md="3">
                        <div class="af-kpi-card pa-4 rounded-xl">
                            <div class="text-caption text-medium-emphasis mb-1">{{ t('reports.completion', 'Cohort Completion') }}</div>
                            <div class="text-h5 font-weight-bold text-sky-400">
                                {{ report.completion_rate !== null && report.completion_rate !== undefined ? `${(report.completion_rate * 100).toFixed(1)}%` : '—' }}
                            </div>
                            <div class="text-caption text-medium-emphasis mt-1">
                                {{ t('reports.completed_seats', 'Finished cohort seats') }}
                            </div>
                        </div>
                    </v-col>
                </v-row>

                <!-- Teacher Teaching Load Breakdown -->
                <div v-if="report.teacher_load || report.teachers" class="af-kpi-card pa-4 rounded-xl">
                    <h3 class="text-subtitle-1 font-weight-bold mb-3">{{ t('reports.teacher_load', 'Teacher Session Load') }}</h3>
                    <div class="d-flex flex-column ga-2">
                        <div
                            v-for="(tLoad, tId) in (report.teacher_load || report.teachers || [])"
                            :key="tId"
                            class="d-flex align-center justify-space-between pa-2 border-b"
                        >
                            <span class="font-weight-medium text-body-2">{{ tLoad.name || `Teacher #${tId}` }}</span>
                            <div class="d-flex align-center ga-3 text-caption text-medium-emphasis">
                                <span>{{ tLoad.sessions || 0 }} {{ t('reports.sessions', 'sessions') }}</span>
                                <span>·</span>
                                <span>{{ tLoad.minutes || 0 }} {{ t('reports.minutes', 'minutes') }}</span>
                            </div>
                        </div>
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
.af-filter-bar {
    background: rgba(255, 255, 255, 0.02);
    border: 1px solid var(--border-color, rgba(255, 255, 255, 0.08));
}

.af-date-input {
    background: var(--af-light-control-bg, rgba(0, 0, 0, 0.3));
    border: 1px solid var(--border-color, rgba(255, 255, 255, 0.15));
    border-radius: var(--r-md, 12px);
    padding: 6px 12px;
    color: inherit;
    font-family: inherit;
    font-size: 0.85rem;
}

.af-kpi-card {
    background: rgba(255, 255, 255, 0.02);
    border: 1px solid var(--border-color, rgba(255, 255, 255, 0.08));
}

.af-error-banner {
    background: rgba(239, 68, 68, 0.12);
    border: 1px solid rgba(239, 68, 68, 0.3);
}
</style>

