<script setup>
import { ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import AppDialog from '../Design/AppDialog.vue';
import AppButton from '../Design/AppButton.vue';
import AppChip from '../Design/AppChip.vue';
import AppIcon from '../Design/AppIcon.vue';
import AppSkeleton from '../Design/AppSkeleton.vue';
import EmptyState from '../Design/EmptyState.vue';
import { fetchAdminAudit } from '../../adapters/completenessAdapter';

const props = defineProps({
    modelValue: { type: Boolean, default: false },
});
const emit = defineEmits(['update:modelValue']);

const { t } = useI18n();
const loading = ref(false);
const logs = ref([]);
const eventFilter = ref('');
const errorMessage = ref('');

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

watch(() => props.modelValue, (open) => {
    if (open) loadAudit();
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
    <AppDialog
        :model-value="modelValue"
        max-width="960"
        @update:model-value="emit('update:modelValue', $event)"
    >
        <template #title>
            <div class="d-flex align-center ga-2">
                <AppIcon name="solar:shield-warning-bold-duotone" size="22" class="text-gold-400" />
                <span>{{ t('audit.title', 'Security Audit Trail & Activity Log') }}</span>
            </div>
        </template>

        <div class="pa-2">
            <!-- Filter Bar -->
            <div class="d-flex align-center justify-space-between flex-wrap ga-2 mb-4">
                <div class="d-flex align-center ga-2">
                    <v-text-field
                        v-model="eventFilter"
                        :label="t('audit.filter_event', 'Filter by event (e.g. login, moderate)')"
                        density="compact"
                        clearable
                        hide-details
                        style="min-width: 260px"
                    />
                </div>
                <div class="d-flex align-center ga-2">
                    <AppButton
                        variant="ghost"
                        size="sm"
                        icon="solar:refresh-bold-duotone"
                        :loading="loading"
                        @click="loadAudit"
                    >
                        {{ t('common.refresh', 'Refresh') }}
                    </AppButton>
                    <AppButton
                        variant="gold"
                        size="sm"
                        icon="solar:download-square-bold-duotone"
                        @click="downloadCsv"
                    >
                        {{ t('audit.export_csv', 'Export CSV') }}
                    </AppButton>
                </div>
            </div>

            <div v-if="errorMessage" class="pa-3 mb-4 rounded-lg text-body-2 text-error af-error-banner">
                {{ errorMessage }}
            </div>

            <div v-if="loading" class="d-flex flex-column ga-2">
                <AppSkeleton v-for="n in 5" :key="n" height="48px" rounded="lg" />
            </div>

            <EmptyState
                v-else-if="!logs.length"
                icon="solar:shield-check-bold-duotone"
                :title="t('audit.empty', 'No audit events found')"
                :description="t('audit.empty_desc', 'All security events and administrative actions will be logged here.')"
            />

            <!-- Audit Rows -->
            <div v-else class="af-audit-table rounded-xl overflow-hidden">
                <div class="af-table-header d-flex align-center justify-space-between pa-3 border-b text-caption font-weight-bold text-medium-emphasis">
                    <span style="flex: 2">EVENT / LOG</span>
                    <span style="flex: 2">ACTOR</span>
                    <span style="flex: 2">SUBJECT</span>
                    <span style="flex: 1; text-align: end">TIMESTAMP</span>
                </div>
                <div
                    v-for="log in logs"
                    :key="log.id"
                    class="af-table-row d-flex align-center justify-space-between pa-3 border-b"
                >
                    <div class="d-flex align-center ga-2" style="flex: 2">
                        <AppChip size="xs" variant="gold">{{ log.event }}</AppChip>
                        <span class="text-caption text-medium-emphasis">{{ log.log_name || log.log }}</span>
                    </div>
                    <div class="text-caption text-medium-emphasis" style="flex: 2">
                        {{ log.actor_type ? `${log.actor_type} #${log.actor_id}` : (log.causer_id ? `User #${log.causer_id}` : 'System') }}
                    </div>
                    <div class="text-caption text-medium-emphasis" style="flex: 2">
                        {{ log.subject_type ? `${log.subject_type} #${log.subject_id}` : '—' }}
                    </div>
                    <div class="text-caption text-medium-emphasis" style="flex: 1; text-align: end">
                        {{ log.created_at ? new Date(log.created_at).toLocaleString() : '—' }}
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
.af-audit-table {
    background: rgba(255, 255, 255, 0.02);
    border: 1px solid var(--border-color, rgba(255, 255, 255, 0.08));
}

.af-table-header {
    background: var(--af-light-control-bg, rgba(0, 0, 0, 0.2));
}

.af-table-row {
    transition: background var(--t-fast, 120ms) ease;
}

.af-table-row:hover {
    background: rgba(247, 211, 153, 0.03);
}

.af-error-banner {
    background: rgba(239, 68, 68, 0.12);
    border: 1px solid rgba(239, 68, 68, 0.3);
}
</style>

