<script setup>
import { ref, onMounted } from 'vue';
import { useI18n } from 'vue-i18n';
import AppShell from '../../Layouts/AppShell.vue';
import AppCard from '../../Components/Design/AppCard.vue';
import AppButton from '../../Components/Design/AppButton.vue';
import AppIcon from '../../Components/Design/AppIcon.vue';
import AppSkeleton from '../../Components/Design/AppSkeleton.vue';
import { fetchAdminReports } from '../../adapters/completenessAdapter';
import { formatEur } from '../../utils/format';

const props = defineProps({
    data: { type: Object, default: () => ({}) },
    abilities: { type: Object, default: () => ({}) },
});

const { t } = useI18n();
const loading = ref(false);
const report = ref(props.data && Object.keys(props.data).length ? props.data : null);
const errorMessage = ref('');

// Default to current UTC calendar month through today
const now = new Date();
const startOfMonth = new Date(Date.UTC(now.getUTCFullYear(), now.getUTCMonth(), 1));
const fromDate = ref(startOfMonth.toISOString().slice(0, 10));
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

onMounted(() => {
    if (!report.value) loadReports();
});

function downloadCsv() {
    const url = `/admin/reports?from=${fromDate.value}&to=${toDate.value}&format=csv`;
    window.open(url, '_blank');
}
</script>

<template>
    <AppShell :title="t('reports.title')">
        <div class="d-flex align-center justify-space-between flex-wrap ga-3 mb-6">
            <div>
                <h1 class="text-h5 font-weight-bold mb-1">{{ t('reports.title') }}</h1>
                <p class="text-body-2 text-medium-emphasis mb-0">{{ t('reports.subtitle') }}</p>
            </div>
            <div class="d-flex align-center ga-2">
                <AppButton
                    variant="ghost"
                    size="sm"
                    icon="solar:refresh-bold-duotone"
                    :loading="loading"
                    @click="loadReports"
                >
                    {{ t('common.refresh') }}
                </AppButton>
                <AppButton
                    v-if="abilities.export !== false"
                    variant="gold"
                    size="sm"
                    icon="solar:download-square-bold-duotone"
                    @click="downloadCsv"
                >
                    {{ t('reports.export_csv') }}
                </AppButton>
            </div>
        </div>

        <!-- Filter Bar -->
        <AppCard class="mb-6">
            <div class="d-flex align-center justify-space-between flex-wrap ga-3">
                <div class="d-flex align-center flex-wrap ga-4">
                    <div class="d-flex align-center ga-2">
                        <label class="text-caption font-weight-bold text-medium-emphasis">{{ t('reports.from') }}:</label>
                        <input
                            v-model="fromDate"
                            type="date"
                            class="af-date-input"
                            @change="loadReports"
                        />
                    </div>
                    <div class="d-flex align-center ga-2">
                        <label class="text-caption font-weight-bold text-medium-emphasis">{{ t('reports.to') }}:</label>
                        <input
                            v-model="toDate"
                            type="date"
                            class="af-date-input"
                            @change="loadReports"
                        />
                    </div>
                </div>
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
            <v-row dense>
                <v-col v-for="n in 4" :key="n" cols="12" sm="6" md="3">
                    <AppSkeleton height="110px" rounded="lg" />
                </v-col>
            </v-row>
            <AppSkeleton height="200px" rounded="lg" />
        </div>

        <div v-else-if="report" class="d-flex flex-column ga-6">
            <!-- 4 Primary KPI Cards -->
            <v-row dense>
                <!-- Net Revenue -->
                <v-col cols="12" sm="6" md="3">
                    <AppCard class="h-100">
                        <div class="d-flex align-center justify-space-between mb-2">
                            <span class="text-caption font-weight-bold text-medium-emphasis">
                                {{ t('reports.net_revenue') }}
                            </span>
                            <AppIcon name="solar:wallet-money-bold-duotone" :size="20" class="text-gold" />
                        </div>
                        <div class="text-h4 font-weight-bold text-gold">
                            {{ formatEur(report.revenue_cents || report.revenue?.net_cents || 0) }}
                        </div>
                        <div class="text-caption text-medium-emphasis mt-2">
                            {{ t('reports.net_note') }}
                        </div>
                    </AppCard>
                </v-col>

                <!-- Active Enrolments -->
                <v-col cols="12" sm="6" md="3">
                    <AppCard class="h-100">
                        <div class="d-flex align-center justify-space-between mb-2">
                            <span class="text-caption font-weight-bold text-medium-emphasis">
                                {{ t('reports.enrolments') }}
                            </span>
                            <AppIcon name="solar:users-group-rounded-bold-duotone" :size="20" class="text-gold" />
                        </div>
                        <div class="text-h4 font-weight-bold">
                            {{ report.enrolments_count || report.enrolments?.total || 0 }}
                        </div>
                        <div class="text-caption text-medium-emphasis mt-2">
                            {{ t('reports.seats') }}
                        </div>
                    </AppCard>
                </v-col>

                <!-- Attendance Rate -->
                <v-col cols="12" sm="6" md="3">
                    <AppCard class="h-100">
                        <div class="d-flex align-center justify-space-between mb-2">
                            <span class="text-caption font-weight-bold text-medium-emphasis">
                                {{ t('reports.attendance') }}
                            </span>
                            <AppIcon name="solar:calendar-check-bold-duotone" :size="20" class="text-emerald" />
                        </div>
                        <div class="text-h4 font-weight-bold text-emerald">
                            {{ report.attendance_rate !== null && report.attendance_rate !== undefined ? `${(report.attendance_rate * 100).toFixed(1)}%` : '—' }}
                        </div>
                        <div class="text-caption text-medium-emphasis mt-2">
                            {{ t('reports.attendance_note') }}
                        </div>
                    </AppCard>
                </v-col>

                <!-- Completion Rate -->
                <v-col cols="12" sm="6" md="3">
                    <AppCard class="h-100">
                        <div class="d-flex align-center justify-space-between mb-2">
                            <span class="text-caption font-weight-bold text-medium-emphasis">
                                {{ t('reports.completion') }}
                            </span>
                            <AppIcon name="solar:diploma-verified-bold-duotone" :size="20" class="text-sky" />
                        </div>
                        <div class="text-h4 font-weight-bold text-sky">
                            {{ report.completion_rate !== null && report.completion_rate !== undefined ? `${(report.completion_rate * 100).toFixed(1)}%` : '—' }}
                        </div>
                        <div class="text-caption text-medium-emphasis mt-2">
                            {{ t('reports.completed_seats') }}
                        </div>
                    </AppCard>
                </v-col>
            </v-row>

            <!-- Enrolment Status Breakdown -->
            <v-row v-if="report.enrolment_statuses">
                <v-col cols="12" md="6">
                    <AppCard>
                        <h2 class="text-subtitle-1 font-weight-bold mb-3">{{ t('reports.enrolments') }}</h2>
                        <div class="d-flex flex-column ga-2">
                            <div
                                v-for="(count, st) in report.enrolment_statuses"
                                :key="st"
                                class="d-flex align-center justify-space-between pa-2 rounded border"
                            >
                                <span class="font-weight-medium text-body-2 text-capitalize">{{ st }}</span>
                                <span class="font-weight-bold text-gold">{{ count }} {{ t('reports.seats') }}</span>
                            </div>
                        </div>
                    </AppCard>
                </v-col>

                <!-- Teacher Workload -->
                <v-col cols="12" md="6">
                    <AppCard>
                        <h2 class="text-subtitle-1 font-weight-bold mb-3">{{ t('reports.teacher_load') }}</h2>
                        <div v-if="!report.teacher_load?.length" class="text-caption text-medium-emphasis py-4 text-center">
                            {{ t('common.no_data') }}
                        </div>
                        <div v-else class="d-flex flex-column ga-2">
                            <div
                                v-for="(tLoad, idx) in report.teacher_load"
                                :key="idx"
                                class="d-flex align-center justify-space-between pa-2 rounded border"
                            >
                                <span class="font-weight-medium text-body-2">
                                    {{ tLoad.name || `Teacher #${tLoad.teacher_id}` }}
                                </span>
                                <div class="d-flex align-center ga-3 text-caption text-medium-emphasis">
                                    <span>{{ tLoad.sessions || 0 }} {{ t('reports.sessions') }}</span>
                                    <span>·</span>
                                    <span class="text-gold font-weight-bold">{{ tLoad.minutes || 0 }} {{ t('reports.minutes') }}</span>
                                </div>
                            </div>
                        </div>
                    </AppCard>
                </v-col>
            </v-row>
        </div>
    </AppShell>
</template>

<style scoped>
.af-date-input {
    background: var(--af-light-control-bg, rgba(0, 0, 0, 0.35));
    border: 1px solid rgba(255, 255, 255, 0.15);
    border-radius: 8px;
    padding: 6px 12px;
    color: inherit;
    font-family: inherit;
    font-size: 0.85rem;
}
.text-emerald {
    color: var(--af-success);
}
.text-sky {
    color: var(--af-info);
}
</style>

