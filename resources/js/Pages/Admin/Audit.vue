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
import { fetchAdminAudit } from '../../adapters/completenessAdapter';

const props = defineProps({
    data: { type: Object, default: () => ({}) },
    abilities: { type: Object, default: () => ({}) },
});

const { t } = useI18n();
const loading = ref(false);
const logs = ref(props.data?.data || props.data?.logs || []);
const eventFilter = ref('');
const errorMessage = ref('');
const selectedLog = ref(null);

async function loadAudit() {
    loading.value = true;
    errorMessage.value = '';
    try {
        const params = eventFilter.value ? { event: eventFilter.value } : {};
        const res = await fetchAdminAudit(params);
        logs.value = res.data || res.logs || [];
    } catch (err) {
        errorMessage.value = err.message || t('common.error');
    } finally {
        loading.value = false;
    }
}

onMounted(() => {
    if (!logs.value.length) loadAudit();
});

watch(eventFilter, () => {
    loadAudit();
});

function downloadCsv() {
    const url = `/admin/audit?format=csv${eventFilter.value ? `&event=${eventFilter.value}` : ''}`;
    window.open(url, '_blank');
}
</script>

<template>
    <AppShell :title="t('audit.title')">
        <div class="d-flex align-center justify-space-between flex-wrap ga-3 mb-6">
            <div>
                <h1 class="text-h5 font-weight-bold mb-1">{{ t('audit.title') }}</h1>
                <p class="text-body-2 text-medium-emphasis mb-0">{{ t('audit.subtitle') }}</p>
            </div>
            <div class="d-flex align-center ga-2">
                <AppButton
                    variant="ghost"
                    size="sm"
                    icon="solar:refresh-bold-duotone"
                    :loading="loading"
                    @click="loadAudit"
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
                    {{ t('audit.export_csv') }}
                </AppButton>
            </div>
        </div>

        <AppCard class="mb-6">
            <div class="d-flex align-center ga-3">
                <v-text-field
                    v-model="eventFilter"
                    :label="t('audit.filter_event')"
                    variant="outlined"
                    density="compact"
                    clearable
                    hide-details
                    style="max-width: 360px"
                />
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

        <div v-if="loading" class="d-flex flex-column ga-2">
            <AppSkeleton v-for="n in 6" :key="n" height="52px" rounded="lg" />
        </div>

        <EmptyState
            v-else-if="!logs.length"
            icon="solar:shield-check-bold-duotone"
            :title="t('audit.empty')"
            :description="t('audit.empty_desc')"
        />

        <AppCard v-else class="pa-0 overflow-hidden">
            <div class="af-table-header d-flex align-center justify-space-between pa-3 border-b text-caption font-weight-bold text-medium-emphasis">
                <span style="flex: 2">EVENT / LOG</span>
                <span style="flex: 2">ACTOR</span>
                <span style="flex: 2">SUBJECT</span>
                <span style="flex: 2; text-align: end">TIMESTAMP</span>
            </div>
            <div
                v-for="log in logs"
                :key="log.id"
                class="af-table-row d-flex align-center justify-space-between pa-3 border-b cursor-pointer"
                @click="selectedLog = log"
            >
                <div class="d-flex align-center ga-2" style="flex: 2">
                    <AppChip size="sm" variant="gold">{{ log.event }}</AppChip>
                    <span class="text-caption text-medium-emphasis">{{ log.log_name || log.log }}</span>
                </div>
                <div class="text-caption text-medium-emphasis" style="flex: 2">
                    {{ log.actor_type ? `${log.actor_type} #${log.actor_id}` : (log.causer_id ? `User #${log.causer_id}` : 'System') }}
                </div>
                <div class="text-caption text-medium-emphasis" style="flex: 2">
                    {{ log.subject_type ? `${log.subject_type} #${log.subject_id}` : '—' }}
                </div>
                <div class="text-caption text-medium-emphasis" style="flex: 2; text-align: end">
                    {{ log.created_at ? new Date(log.created_at).toLocaleString() : '—' }}
                </div>
            </div>
        </AppCard>

        <!-- Audit Detail Dialog -->
        <v-dialog v-model="selectedLog" max-width="500">
            <div v-if="selectedLog" class="pa-5 rounded-xl af-dialog-surface">
                <div class="d-flex align-center justify-space-between mb-3">
                    <h3 class="text-subtitle-1 font-weight-bold">{{ t('audit.detail_title') }}</h3>
                    <AppChip size="sm" variant="gold">{{ selectedLog.event }}</AppChip>
                </div>
                <div class="d-flex flex-column ga-2 text-body-2 mb-4">
                    <div><strong>ID:</strong> #{{ selectedLog.id }}</div>
                    <div><strong>Log:</strong> {{ selectedLog.log_name || selectedLog.log }}</div>
                    <div><strong>Actor:</strong> {{ selectedLog.actor_type ? `${selectedLog.actor_type} #${selectedLog.actor_id}` : `User #${selectedLog.causer_id}` }}</div>
                    <div><strong>Subject:</strong> {{ selectedLog.subject_type ? `${selectedLog.subject_type} #${selectedLog.subject_id}` : 'None' }}</div>
                    <div><strong>Timestamp:</strong> {{ selectedLog.created_at }}</div>
                </div>
                <div class="d-flex justify-end">
                    <AppButton variant="secondary" @click="selectedLog = null">{{ t('common.close') }}</AppButton>
                </div>
            </div>
        </v-dialog>
    </AppShell>
</template>

<style scoped>
.af-table-header {
    background: var(--af-light-control-bg, rgba(0, 0, 0, 0.25));
}
.af-table-row {
    transition: background 120ms ease;
}
.af-table-row:hover {
    background: rgba(247, 211, 153, 0.04);
}
.af-dialog-surface {
    background: var(--af-bg-elevated, #09222c);
    color: var(--af-text-primary, #f6f3ea);
    border: 1px solid rgba(217, 164, 38, 0.24);
}
</style>

