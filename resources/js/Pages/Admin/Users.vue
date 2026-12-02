<script setup>
import { ref, watch, onBeforeUnmount } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import { useDisplay } from 'vuetify';
const mdiAccountSwitch = 'solar:user-speak-rounded-bold-duotone';
const mdiCheck = 'lucide:check';
const mdiClose = 'lucide:x';
const mdiDotsVertical = 'lucide:more-vertical';
const mdiMagnify = 'solar:magnifer-bold-duotone';
const mdiPauseCircleOutline = 'solar:pause-circle-bold-duotone';
const mdiPlus = 'lucide:plus';
const mdiRestore = 'lucide:rotate-ccw';
import SavedViews from '../../Components/Workspace/SavedViews.vue';
import BulkActions from '../../Components/Workspace/BulkActions.vue';
import UserWorkspaceProfile from '../../Components/Workspace/UserWorkspaceProfile.vue';
import AppShell from '../../Layouts/AppShell.vue';
import StatusChip from '../../Components/StatusChip.vue';
import AppButton from '../../Components/Design/AppButton.vue';
import { useShellModals } from '../../composables/useShellModals';

const props = defineProps({
    users: { type: Object, required: true },
    filters: { type: Object, required: true },
    roles: { type: Array, default: () => [] },
    statuses: { type: Array, default: () => [] },
    overview: { type: Object, default: () => ({}) },
});
const { t } = useI18n();
const { smAndDown } = useDisplay();
const { openInstructorModeration, openAuditModal } = useShellModals();
import { importUsersCsv, exportUsersCsvUrl } from '../../adapters/completenessAdapter';

const importDialog = ref(false);
const importCsvText = ref('');
const importDryRun = ref(true);
const importLoading = ref(false);
const importResult = ref(null);
const importError = ref('');

async function handleImport() {
    if (!importCsvText.value.trim()) return;
    importLoading.value = true;
    importError.value = '';
    importResult.value = null;
    try {
        const res = await importUsersCsv(importCsvText.value.trim(), importDryRun.value);
        importResult.value = res;
        if (!importDryRun.value && res.valid) {
            visit();
        }
    } catch (err) {
        importError.value = err.message || t('common.error');
    } finally {
        importLoading.value = false;
    }
}

function handleExport() {
    const url = exportUsersCsvUrl(role.value || '');
    window.open(url, '_blank');
}

const selected = ref([]);
const eligible = user => user.can_manage && user.status === 'pending' && ['student','teacher','guardian'].includes(user.role);
function applyView(f) {q.value=f.q??'';role.value=f.role??null;status.value=f.status??null;}
watch(()=>props.users,()=>selected.value=[]);
const profile = ref(null);
const busy = ref(false);
const q = ref(props.filters.q ?? '');
const role = ref(props.filters.role);
const status = ref(props.filters.status);

// The server is the source of truth: every filter change is a visit, so the URL is shareable.
let timer;
function visit(extra = {}) {
    router.get('/admin/users', { q: q.value || undefined, role: role.value || undefined, status: status.value || undefined, ...extra },
        { preserveState: true, preserveScroll: true, replace: true, onStart: () => busy.value = true, onFinish: () => busy.value = false });
}
watch([q, role, status], () => { clearTimeout(timer); timer = setTimeout(() => visit(), 300); });
onBeforeUnmount(() => clearTimeout(timer));
function reset() { q.value = ''; role.value = null; status.value = null; }
watch(() => props.users, () => { if (profile.value) profile.value = props.users.data.find(u => u.id === profile.value.id) ?? null; });

const headers = [
    { title: t('common.name'), key: 'name', sortable: false },
    { title: t('common.role'), key: 'role', sortable: false },
    { title: t('common.status'), key: 'status', sortable: false },
    { title: t('common.created_at'), key: 'created_at', sortable: false },
    { title: t('common.actions'), key: 'actions', sortable: false, align: 'end' },
];

const fmt = (iso) => new Date(iso).toLocaleDateString(document.documentElement.lang, { year: 'numeric', month: 'short', day: 'numeric' });
const suspending = ref(null);
const act = (user, action) => {
    if (action === 'suspend') { suspending.value = user; return; }
    router.post(`/admin/users/${user.id}/${action}`, {}, { preserveScroll: true });
};
const confirmSuspend = () => router.post(`/admin/users/${suspending.value.id}/suspend`, {}, { preserveScroll: true, onFinish: () => suspending.value = null });

// Reject (with an optional reason) and impersonate (with a confirmation) each get a dialog.
const rejecting = ref(null);
const rejectForm = useForm({ reason: '' });
const doReject = () => rejectForm.post(`/admin/users/${rejecting.value.id}/reject`, {
    preserveScroll: true, onSuccess: () => { rejecting.value = null; rejectForm.reset(); },
});
const impersonating = ref(null);
const doImpersonate = () => router.post(`/admin/users/${impersonating.value.id}/impersonate`);

const teacherDialog = ref(false);
const teacherForm = useForm({ name: '', email: '', phone: '' });
const addTeacher = () => teacherForm.post('/admin/users/teachers', {
    preserveScroll: true, onSuccess: () => { teacherDialog.value = false; teacherForm.reset(); },
});
</script>

<template>
    <Head :title="t('users.title')" />
    <AppShell :title="t('users.title')">
        <header class="ops-page-header">
            <div><span class="ops-eyebrow">{{ t('workspace.workspace') }}</span><h1>{{ t('workspace.people') }}</h1><p>{{ t('workspace.people_note') }}</p></div>
            <div class="ops-actions">
                <AppButton variant="secondary" @click="router.visit('/admin/instructor-profiles')">{{ t('instructors.moderate_btn') }}</AppButton>
                <v-menu><template #activator="{props:menu}"><v-btn v-bind="menu" variant="outlined" :append-icon="mdiDotsVertical">{{ t('workspace.more') }}</v-btn></template><v-list>
                    <v-list-item :title="t('users.import_csv')" @click="router.visit('/admin/users/import')"/>
                    <v-list-item :title="t('users.export_csv')" @click="handleExport"/>
                    <v-list-item :title="t('audit.btn')" @click="router.visit('/admin/audit')"/>
                </v-list></v-menu>
                <AppButton icon="solar:user-plus-rounded-bold-duotone" @click="teacherDialog = true">{{ t('users.add_teacher') }}</AppButton>
            </div>
        </header>
        <div class="ops-metrics">
            <button type="button" @click="reset"><span>{{ t('workspace.all_accounts') }}</span><strong>{{ overview.total ?? 0 }}</strong><small>{{ t('workspace.people') }}</small></button>
            <button type="button" :class="{'is-active':role==='student'}" @click="role='student'"><span>{{ t('workspace.students') }}</span><strong>{{ overview.students ?? 0 }}</strong><small>{{ t('workspace.role_note') }}</small></button>
            <button type="button" :class="{'is-active':role==='teacher'}" @click="role='teacher'"><span>{{ t('workspace.teachers') }}</span><strong>{{ overview.teachers ?? 0 }}</strong><small>{{ t('workspace.role_note') }}</small></button>
            <button type="button" :class="{'is-active':status==='pending'}" @click="role=null;status='pending'"><span>{{ t('workspace.pending') }}</span><strong>{{ overview.pending ?? 0 }}</strong><small>{{ t('common.status') }}</small></button>
        </div>
        <div class="ops-tabs" role="group" :aria-label="t('workspace.role_note')">
            <button v-for="r in [null,'student','teacher','guardian']" :key="r ?? 'all'" type="button" :aria-pressed="role===r || (!role&&!r)" @click="role=r">{{ r ? t(`roles.${r}`) : t('workspace.all_accounts') }}</button>
        </div>
        <SavedViews scope="users" :filters="filters" @apply="applyView"/>
        <v-card class="ops-filter-panel pa-3 pa-sm-4 mb-4">
            <v-row dense>
                <v-col cols="12" md="6">
                    <v-text-field v-model="q" :label="t('common.search')" :placeholder="t('users.search')" :prepend-inner-icon="mdiMagnify" clearable hide-details />
                </v-col>
                <v-col cols="6" md="3">
                    <v-select v-model="role" :label="t('common.role')" :items="roles.map((r) => ({ value: r, title: t(`roles.${r}`) }))" clearable hide-details />
                </v-col>
                <v-col cols="6" md="3">
                    <v-select v-model="status" :label="t('common.status')" :items="statuses.map((s) => ({ value: s, title: t(`status.${s}`) }))" clearable hide-details />
                </v-col>
            </v-row>
        </v-card>

        <div class="ops-results-bar"><span aria-live="polite">{{ busy ? t('workspace.loading') : `${users.total} ${t('workspace.results')}` }}</span><button v-if="q||role||status" type="button" class="ops-text-button" @click="reset">{{ t('workspace.reset') }}</button></div>
        <BulkActions scope="users" :selected="selected" :available="users.data.filter(eligible).length" @select-page="selected=users.data.filter(eligible).map(u=>u.id)" @clear="selected=[]" @done="selected=[];router.reload()"/>
        <v-card class="ops-table">
            <v-data-table-server
                :loading="busy"
                :headers="headers"
                :items="users.data"
                :items-length="users.total"
                :page="users.current_page"
                :items-per-page="users.per_page"
                :items-per-page-options="[users.per_page]"
                :mobile="smAndDown"
                mobile-breakpoint="sm"
                :no-data-text="t('common.no_data')"
                @update:page="(p) => visit({ page: p })"
            >
                <template #item.name="{ item }">
                    <div class="ops-user-identity py-3"><label v-if="eligible(item)" class="flow-select"><input type="checkbox" v-model="selected" :value="item.id" :aria-label="t('ops.select_name',{name:item.name})"/></label>
                        <span class="ops-avatar" aria-hidden="true">{{ item.name?.trim().slice(0,1) }}</span><div>
                        <button type="button" class="ops-name-button" @click="profile = item">{{ item.name }}</button>
                        <div class="text-body-2 text-medium-emphasis" dir="ltr" style="text-align: start">{{ item.email ?? '@' + item.username }}</div>
                        <div v-if="item.guardian" class="text-caption text-medium-emphasis">{{ t('users.guardian_of', { name: item.guardian }) }}</div>
                    </div></div>
                </template>
                <template #item.role="{ item }"><span class="ops-role" :data-role="item.role">{{ t(`roles.${item.role}`) }}</span></template>
                <template #item.status="{ item }"><StatusChip :status="item.status" /></template>
                <template #item.created_at="{ item }">{{ fmt(item.created_at) }}</template>
                <template #item.actions="{ item }">
                    <div class="d-flex justify-end flex-wrap ga-1">
                        <v-btn variant="tonal" size="small" @click="profile = item">{{ t('workspace.view_account') }}</v-btn>
                        <v-btn v-if="item.can_impersonate" variant="text" size="small" @click="impersonating = item">{{ t('workspace.enter_dashboard') }}</v-btn>
                        <v-btn v-if="item.can_manage && item.status === 'pending'" color="primary" :prepend-icon="mdiCheck" @click="act(item, 'approve')">{{ t('users.approve') }}</v-btn>
                        <v-menu v-if="item.can_manage || item.can_impersonate">
                            <template #activator="{ props: menu }">
                                <v-btn v-bind="menu" icon variant="text" :aria-label="t('common.actions')"><v-icon :icon="mdiDotsVertical" /></v-btn>
                            </template>
                            <v-list density="comfortable" min-width="200">
                                <template v-if="item.can_manage">
                                    <v-list-item v-if="item.status !== 'approved'" :prepend-icon="mdiCheck" :title="t('users.approve')" @click="act(item, 'approve')" />
                                    <v-list-item v-if="item.status === 'pending'" :prepend-icon="mdiClose" :title="t('users.reject')" @click="rejecting = item" />
                                    <v-list-item v-if="item.status === 'approved'" :prepend-icon="mdiPauseCircleOutline" :title="t('users.suspend')" @click="act(item, 'suspend')" />
                                    <v-list-item v-if="item.status === 'suspended'" :prepend-icon="mdiRestore" :title="t('users.reactivate')" @click="act(item, 'reactivate')" />
                                </template>
                                <v-list-item v-if="item.can_impersonate" :prepend-icon="mdiAccountSwitch" :title="t('users.impersonate')" @click="impersonating = item" />
                            </v-list>
                        </v-menu>
                    </div>
                </template>
            </v-data-table-server>
        </v-card>

        <UserWorkspaceProfile :user="profile" @close="profile=null" @impersonate="impersonating=$event" @approve="act($event,'approve')" @suspend="act($event,'suspend')" @reactivate="act($event,'reactivate')"/>

        <v-dialog :model-value="!!suspending" max-width="440" @update:model-value="suspending=null">
            <v-card class="pa-6"><h2 class="text-h6 mb-3">{{ t('users.suspend') }} · {{ suspending?.name }}</h2><p class="text-body-2 mb-5">{{ t('workspace.suspend_note') }}</p><div class="d-flex ga-2 justify-end"><v-btn variant="text" @click="suspending=null">{{ t('common.cancel') }}</v-btn><v-btn color="error" @click="confirmSuspend">{{ t('common.confirm') }}</v-btn></div></v-card>
        </v-dialog>
        <v-dialog :model-value="!!rejecting" max-width="440" :fullscreen="$vuetify.display.xs" @update:model-value="rejecting = null">
            <v-card class="pa-5 pa-sm-6">
                <h2 class="text-h6 font-weight-bold mb-4">{{ t('users.reject_title') }}</h2>
                <v-textarea v-model="rejectForm.reason" :label="t('users.reason')" rows="3" :error-messages="rejectForm.errors.reason" />
                <div class="d-flex justify-end ga-2">
                    <v-btn variant="text" @click="rejecting = null">{{ t('common.cancel') }}</v-btn>
                    <v-btn color="error" :loading="rejectForm.processing" @click="doReject">{{ t('users.reject') }}</v-btn>
                </div>
            </v-card>
        </v-dialog>

        <v-dialog :model-value="!!impersonating" max-width="440" @update:model-value="impersonating = null">
            <v-card class="pa-5 pa-sm-6">
                <h2 class="text-h6 font-weight-bold mb-2">{{ t('users.impersonate_title', { name: impersonating?.name }) }}</h2>
                <p class="text-body-2 text-medium-emphasis mb-4">{{ t('users.impersonate_text') }}</p>
                <div class="d-flex justify-end ga-2">
                    <v-btn variant="text" @click="impersonating = null">{{ t('common.cancel') }}</v-btn>
                    <v-btn color="primary" @click="doImpersonate">{{ t('common.confirm') }}</v-btn>
                </div>
            </v-card>
        </v-dialog>

        <v-dialog v-model="teacherDialog" max-width="480" :fullscreen="$vuetify.display.xs">
            <v-card class="pa-5 pa-sm-6">
                <h2 class="text-h6 font-weight-bold mb-1">{{ t('users.teacher_title') }}</h2>
                <p class="text-body-2 text-medium-emphasis mb-4">{{ t('users.teacher_note') }}</p>
                <v-form @submit.prevent="addTeacher">
                    <v-text-field v-model="teacherForm.name" :label="t('common.name')" :error-messages="teacherForm.errors.name" autofocus class="mb-2" />
                    <v-text-field v-model="teacherForm.email" type="email" :label="t('common.email')" :error-messages="teacherForm.errors.email" autocapitalize="none" class="mb-2" />
                    <v-text-field v-model="teacherForm.phone" type="tel" :label="t('common.phone')" :error-messages="teacherForm.errors.phone" />
                    <div class="d-flex justify-end ga-2 mt-2">
                        <v-btn variant="text" @click="teacherDialog = false">{{ t('common.cancel') }}</v-btn>
                        <v-btn type="submit" color="primary" :loading="teacherForm.processing">{{ t('common.save') }}</v-btn>
                    </div>
                </v-form>
            </v-card>
        </v-dialog>
        <!-- Users CSV Import Dialog (Spec 010) -->
        <v-dialog v-model="importDialog" max-width="540" :fullscreen="$vuetify.display.xs">
            <v-card class="pa-5 pa-sm-6">
                <h2 class="text-h6 font-weight-bold mb-2">{{ t('users.import_csv', 'Import Users from CSV') }}</h2>
                <p class="text-caption text-medium-emphasis mb-3">
                    Header format: <code>name,email,role,locale</code> (roles: student, guardian, teacher; locales: ar, en, fr).
                </p>
                <div v-if="importError" class="pa-3 mb-3 rounded-lg text-body-2 text-error" style="background: rgba(239, 68, 68, 0.12); border: 1px solid rgba(239, 68, 68, 0.3)">
                    {{ importError }}
                </div>
                <div v-if="importResult" class="pa-3 mb-3 rounded-lg text-body-2" :class="importResult.valid ? 'text-success' : 'text-warning'" style="background: rgba(255, 255, 255, 0.04); border: 1px solid rgba(255, 255, 255, 0.1)">
                    <div class="font-weight-bold">
                        {{ importResult.dry_run ? 'Dry Run Validation Result' : 'Import Committed' }}:
                    </div>
                    <div>{{ importResult.rows || 0 }} rows checked · {{ importResult.valid ? 'All rows valid' : 'Validation errors found' }}</div>
                    <div v-if="importResult.errors && importResult.errors.length" class="mt-2 text-caption text-error">
                        <div v-for="(err, idx) in importResult.errors.slice(0, 5)" :key="idx">
                            Row {{ err.row }}: {{ err.fields ? Object.values(err.fields).flat().join(', ') : err.message }}
                        </div>
                    </div>
                </div>

                <v-textarea
                    v-model="importCsvText"
                    label="Paste CSV Contents"
                    placeholder="name,email,role,locale&#10;Fatima Zahra,fatima@example.com,student,ar"
                    rows="6"
                    dir="ltr"
                    class="mb-3"
                />

                <div class="d-flex align-center justify-space-between flex-wrap ga-2">
                    <label class="d-flex align-center ga-2 text-caption">
                        <input type="checkbox" v-model="importDryRun" />
                        <span class="font-weight-medium">Dry run only (validate without writing)</span>
                    </label>
                    <div class="d-flex align-center ga-2 ms-auto">
                        <AppButton variant="secondary" @click="importDialog = false">{{ t('common.cancel') }}</AppButton>
                        <AppButton
                            variant="gold"
                            :loading="importLoading"
                            @click="handleImport"
                        >
                            {{ importDryRun ? 'Validate CSV' : 'Execute Import' }}
                        </AppButton>
                    </div>
                </div>
            </v-card>
        </v-dialog>
    </AppShell>
</template>
