<script setup>
import { ref } from 'vue';
import { useI18n } from 'vue-i18n';
import AppShell from '../../Layouts/AppShell.vue';
import AppCard from '../../Components/Design/AppCard.vue';
import AppButton from '../../Components/Design/AppButton.vue';
import AppChip from '../../Components/Design/AppChip.vue';
import AppIcon from '../../Components/Design/AppIcon.vue';
import { importUsersCsv, exportUsersCsvUrl } from '../../adapters/completenessAdapter';

const props = defineProps({
    data: { type: Object, default: () => ({}) },
    abilities: { type: Object, default: () => ({}) },
});

const { t } = useI18n();
const csvText = ref('name,email,role,locale\n');
const testing = ref(false);
const importing = ref(false);
const report = ref(null);
const successMessage = ref('');
const errorMessage = ref('');

function onFileChange(e) {
    const file = e.target?.files?.[0];
    if (!file) return;
    const reader = new FileReader();
    reader.onload = (ev) => {
        csvText.value = ev.target?.result || '';
    };
    reader.readAsText(file);
}

async function runDryRun() {
    if (!csvText.value.trim()) return;
    testing.value = true;
    errorMessage.value = '';
    report.value = null;
    try {
        const res = await importUsersCsv(csvText.value, true);
        report.value = res;
    } catch (err) {
        errorMessage.value = err.message || t('common.error');
    } finally {
        testing.value = false;
    }
}

async function runConfirmImport() {
    if (!csvText.value.trim()) return;
    importing.value = true;
    errorMessage.value = '';
    successMessage.value = '';
    try {
        const res = await importUsersCsv(csvText.value, false);
        report.value = res;
        successMessage.value = `Successfully imported ${res.created || res.rows} user accounts!`;
    } catch (err) {
        errorMessage.value = err.message || t('common.error');
    } finally {
        importing.value = false;
    }
}

function handleExport(role = '') {
    window.open(exportUsersCsvUrl(role), '_blank');
}
</script>

<template>
    <AppShell :title="t('users.import_title')">
        <div class="d-flex align-center justify-space-between flex-wrap ga-3 mb-6">
            <div>
                <h1 class="text-h5 font-weight-bold mb-1">{{ t('users.import_title') }}</h1>
                <p class="text-body-2 text-medium-emphasis mb-0">{{ t('users.import_subtitle') }}</p>
            </div>
            <div class="d-flex align-center ga-2">
                <AppButton
                    v-if="abilities.export !== false"
                    variant="secondary"
                    size="sm"
                    icon="solar:export-bold-duotone"
                    @click="handleExport('')"
                >
                    {{ t('users.export_csv') }}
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

        <v-row>
            <!-- CSV Input Area -->
            <v-col cols="12" lg="7">
                <AppCard>
                    <div class="d-flex align-center justify-space-between flex-wrap ga-2 mb-3">
                        <h2 class="text-subtitle-1 font-weight-bold mb-0">CSV Payload Input</h2>
                        <label class="af-file-upload-btn">
                            <AppIcon name="solar:upload-bold-duotone" :size="16" class="me-1" />
                            <span>Upload File</span>
                            <input type="file" accept=".csv,text/csv" class="d-none" @change="onFileChange" />
                        </label>
                    </div>

                    <div class="pa-3 mb-3 rounded-lg af-format-hint text-caption">
                        <strong>Expected Header:</strong> <code>name,email,role,locale</code><br />
                        <strong>Roles:</strong> <code>student, guardian, teacher</code> · <strong>Locales:</strong> <code>ar, en, fr</code>
                    </div>

                    <v-textarea
                        v-model="csvText"
                        rows="12"
                        variant="outlined"
                        density="comfortable"
                        dir="ltr"
                        class="af-csv-textarea font-mono mb-4"
                        :placeholder="t('users.csv_placeholder')"
                    />

                    <div class="d-flex align-center justify-end ga-2">
                        <AppButton
                            variant="secondary"
                            icon="solar:shield-check-bold-duotone"
                            :loading="testing"
                            @click="runDryRun"
                        >
                            {{ t('users.dry_run_btn') }}
                        </AppButton>
                        <AppButton
                            v-if="abilities.import !== false"
                            variant="gold"
                            icon="solar:import-bold-duotone"
                            :loading="importing"
                            @click="runConfirmImport"
                        >
                            {{ t('users.confirm_import_btn') }}
                        </AppButton>
                    </div>
                </AppCard>
            </v-col>

            <!-- Dry-run / Import Report -->
            <v-col cols="12" lg="5">
                <AppCard>
                    <h2 class="text-subtitle-1 font-weight-bold mb-3">Validation Report</h2>
                    <div v-if="!report" class="py-8 text-center text-caption text-medium-emphasis">
                        Run a Dry-Run test to preview rows, validate emails, and check duplicates.
                    </div>
                    <div v-else class="d-flex flex-column ga-3">
                        <div class="d-flex align-center ga-3">
                            <AppChip :variant="report.valid ? 'success' : 'danger'" size="sm">
                                {{ report.valid ? 'Valid Payload' : 'Errors Found' }}
                            </AppChip>
                            <span class="text-caption font-weight-bold">
                                {{ report.rows }} Rows Found · {{ report.created || 0 }} Created
                            </span>
                        </div>

                        <!-- Errors Table -->
                        <div v-if="report.errors?.length" class="mt-2">
                            <div class="text-caption font-weight-bold text-danger mb-2">Errors List:</div>
                            <div class="d-flex flex-column ga-2 max-h-60 overflow-y-auto">
                                <div
                                    v-for="(err, idx) in report.errors"
                                    :key="idx"
                                    class="pa-2 rounded border border-danger text-caption"
                                >
                                    <div class="font-weight-bold">Row #{{ err.row }}:</div>
                                    <div class="text-medium-emphasis">{{ JSON.stringify(err.fields || err) }}</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </AppCard>
            </v-col>
        </v-row>
    </AppShell>
</template>

<style scoped>
.af-format-hint {
    background: rgba(255, 255, 255, 0.03);
    border: 1px solid rgba(255, 255, 255, 0.08);
}
.af-file-upload-btn {
    display: inline-flex;
    align-items: center;
    padding: 6px 12px;
    border-radius: 8px;
    background: rgba(255, 255, 255, 0.06);
    border: 1px solid rgba(255, 255, 255, 0.12);
    font-size: 0.8rem;
    font-weight: 600;
    cursor: pointer;
    color: inherit;
    transition: all 120ms ease;
}
.af-file-upload-btn:hover {
    background: rgba(255, 255, 255, 0.1);
    color: var(--af-text);
}
.font-mono {
    font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace !important;
    font-size: 0.85rem;
}
</style>

