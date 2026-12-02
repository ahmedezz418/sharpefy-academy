<script setup>
import { ref, onMounted } from 'vue';
import { useI18n } from 'vue-i18n';
import AppShell from '../../Layouts/AppShell.vue';
import AppCard from '../../Components/Design/AppCard.vue';
import AppButton from '../../Components/Design/AppButton.vue';
import AppChip from '../../Components/Design/AppChip.vue';
import AppIcon from '../../Components/Design/AppIcon.vue';
import AppSkeleton from '../../Components/Design/AppSkeleton.vue';
import { fetchAdminRoles, createAdminRole, updateAdminRole } from '../../adapters/completenessAdapter';

const props = defineProps({
    data: { type: Object, default: () => ({}) },
    abilities: { type: Object, default: () => ({}) },
});

const { t } = useI18n();
const loading = ref(false);
const saving = ref(false);
const roles = ref(props.data?.roles || []);
const permissions = ref(props.data?.permissions || []);
const screens = ref(props.data?.screens || {});
const successMessage = ref('');
const errorMessage = ref('');

const selectedRole = ref(roles.value.length ? roles.value[0] : null);
const newRoleDialog = ref(false);
const newRoleName = ref('');

async function loadRoles() {
    loading.value = true;
    errorMessage.value = '';
    try {
        const res = await fetchAdminRoles();
        roles.value = res.roles || [];
        permissions.value = res.permissions || [];
        screens.value = res.screens || {};
        if (roles.value.length && !selectedRole.value) {
            selectedRole.value = roles.value[0];
        } else if (selectedRole.value) {
            const match = roles.value.find((r) => r.id === selectedRole.value.id);
            if (match) selectedRole.value = match;
        }
    } catch (err) {
        errorMessage.value = err.message || t('common.error');
    } finally {
        loading.value = false;
    }
}

onMounted(() => {
    if (!roles.value.length) loadRoles();
});

function isPermissionChecked(permName) {
    if (!selectedRole.value) return false;
    return (selectedRole.value.permissions || []).some((p) =>
        typeof p === 'string' ? p === permName : p.name === permName
    );
}

function togglePermission(permName) {
    if (!selectedRole.value || selectedRole.value.name === 'super_admin' || selectedRole.value.name === 'admin') return;
    const current = (selectedRole.value.permissions || []).map((p) =>
        typeof p === 'string' ? p : p.name
    );
    const idx = current.indexOf(permName);
    if (idx >= 0) {
        current.splice(idx, 1);
    } else {
        current.push(permName);
    }
    selectedRole.value.permissions = current;
}

async function saveCurrentRole() {
    if (!selectedRole.value || selectedRole.value.name === 'super_admin' || selectedRole.value.name === 'admin') return;
    saving.value = true;
    errorMessage.value = '';
    successMessage.value = '';
    try {
        const currentPerms = (selectedRole.value.permissions || []).map((p) =>
            typeof p === 'string' ? p : p.name
        );
        await updateAdminRole(selectedRole.value.id, { permissions: currentPerms });
        successMessage.value = t('roles.saved_success');
        setTimeout(() => {
            successMessage.value = '';
        }, 3500);
    } catch (err) {
        errorMessage.value = err.message || t('common.error');
    } finally {
        saving.value = false;
    }
}

async function handleCreateRole() {
    if (!newRoleName.value.trim()) return;
    saving.value = true;
    try {
        const identifier = newRoleName.value.trim().toLowerCase().replace(/[^a-z0-9_]/g, '_');
        const roleName = identifier.startsWith('staff_') ? identifier : `staff_${identifier}`;
        await createAdminRole({ name: roleName, permissions: [] });
        newRoleDialog.value = false;
        newRoleName.value = '';
        await loadRoles();
    } catch (err) {
        errorMessage.value = err.message || t('common.error');
    } finally {
        saving.value = false;
    }
}
</script>

<template>
    <AppShell :title="t('roles.title')">
        <div class="d-flex align-center justify-space-between flex-wrap ga-3 mb-6">
            <div>
                <h1 class="text-h5 font-weight-bold mb-1">{{ t('roles.title') }}</h1>
                <p class="text-body-2 text-medium-emphasis mb-0">{{ t('roles.subtitle') }}</p>
            </div>
            <div class="d-flex align-center ga-2">
                <AppButton
                    variant="ghost"
                    size="sm"
                    icon="solar:refresh-bold-duotone"
                    :loading="loading"
                    @click="loadRoles"
                >
                    {{ t('common.refresh') }}
                </AppButton>
                <AppButton
                    v-if="abilities.create !== false"
                    variant="gold"
                    size="sm"
                    icon="solar:add-circle-bold-duotone"
                    @click="newRoleDialog = true"
                >
                    {{ t('roles.create_role') }}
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

        <div v-if="loading" class="d-flex flex-column ga-3">
            <AppSkeleton v-for="n in 3" :key="n" height="90px" rounded="lg" />
        </div>

        <v-row v-else>
            <!-- Roles Sidebar List -->
            <v-col cols="12" md="4" lg="3">
                <AppCard>
                    <div class="text-caption font-weight-bold text-medium-emphasis mb-3 px-1">
                        {{ t('roles.roles_list') }} ({{ roles.length }})
                    </div>
                    <div class="d-flex flex-column ga-2">
                        <button
                            v-for="r in roles"
                            :key="r.id"
                            type="button"
                            class="af-role-tab d-flex align-center justify-space-between w-100 pa-3 rounded-lg text-start"
                            :class="{ 'af-role-tab-active': selectedRole?.id === r.id }"
                            @click="selectedRole = r"
                        >
                            <span class="font-weight-bold text-body-2">{{ r.name }}</span>
                            <AppChip v-if="['admin', 'super_admin'].includes(r.name)" size="sm" variant="neutral">System</AppChip>
                        </button>
                    </div>
                </AppCard>
            </v-col>

            <!-- Permission Matrix Area -->
            <v-col cols="12" md="8" lg="9">
                <AppCard v-if="selectedRole">
                    <div class="d-flex align-center justify-space-between flex-wrap ga-2 mb-4 pb-3 border-b">
                        <div>
                            <h2 class="text-subtitle-1 font-weight-bold mb-1">{{ selectedRole.name }}</h2>
                            <p class="text-caption text-medium-emphasis mb-0">
                                {{ ['admin', 'super_admin'].includes(selectedRole.name) ? 'System default role (read-only).' : t('roles.desc') }}
                            </p>
                        </div>
                        <AppButton
                            v-if="!['admin', 'super_admin'].includes(selectedRole.name) && abilities.update !== false"
                            variant="gold"
                            size="sm"
                            icon="solar:disk-bold-duotone"
                            :loading="saving"
                            @click="saveCurrentRole"
                        >
                            {{ t('common.save') }}
                        </AppButton>
                    </div>

                    <div class="af-perm-grid">
                        <label
                            v-for="p in permissions"
                            :key="typeof p === 'string' ? p : p.name"
                            class="af-perm-item pa-3 rounded-lg d-flex align-start ga-3"
                            :class="{ 'af-perm-disabled': ['admin', 'super_admin'].includes(selectedRole.name) }"
                            @click.prevent="togglePermission(typeof p === 'string' ? p : p.name)"
                        >
                            <input
                                type="checkbox"
                                :checked="isPermissionChecked(typeof p === 'string' ? p : p.name)"
                                :disabled="['admin', 'super_admin'].includes(selectedRole.name)"
                                class="mt-1"
                            />
                            <div>
                                <div class="font-weight-medium text-body-2">{{ typeof p === 'string' ? p : p.name }}</div>
                                <div class="text-caption text-medium-emphasis">
                                    {{ screens[typeof p === 'string' ? p : p.name] || 'Admin screen access' }}
                                </div>
                            </div>
                        </label>
                    </div>
                </AppCard>
            </v-col>
        </v-row>

        <!-- Create Custom Staff Role Dialog -->
        <v-dialog v-model="newRoleDialog" max-width="440">
            <div class="pa-5 rounded-xl af-dialog-surface">
                <h3 class="text-subtitle-1 font-weight-bold mb-2">{{ t('roles.create_role') }}</h3>
                <p class="text-caption text-medium-emphasis mb-3">
                    Role identifier will be prefixed with <code>staff_</code>.
                </p>
                <v-text-field
                    v-model="newRoleName"
                    label="Role Identifier (e.g. support_lead)"
                    variant="outlined"
                    density="comfortable"
                    autofocus
                    class="mb-3"
                />
                <div class="d-flex justify-end ga-2">
                    <AppButton variant="secondary" @click="newRoleDialog = false">{{ t('common.cancel') }}</AppButton>
                    <AppButton variant="gold" :loading="saving" @click="handleCreateRole">{{ t('common.confirm') }}</AppButton>
                </div>
            </div>
        </v-dialog>
    </AppShell>
</template>

<style scoped>
.af-role-tab {
    background: transparent;
    border: 1px solid rgba(255, 255, 255, 0.08);
    color: var(--af-text-muted);
    cursor: pointer;
    font-family: inherit;
    transition: all 120ms ease;
}
.af-role-tab:hover {
    background: rgba(255, 255, 255, 0.04);
    color: var(--af-text);
}
.af-role-tab-active {
    background: rgba(247, 211, 153, 0.12);
    border-color: rgba(247, 211, 153, 0.35);
    color: var(--af-amber-300);
}
.af-perm-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
    gap: 12px;
}
.af-perm-item {
    background: rgba(255, 255, 255, 0.02);
    border: 1px solid rgba(255, 255, 255, 0.08);
    cursor: pointer;
    transition: all 120ms ease;
}
.af-perm-item:hover {
    border-color: rgba(247, 211, 153, 0.3);
}
.af-perm-disabled {
    cursor: default;
    opacity: 0.8;
}
.af-dialog-surface {
    background: var(--af-bg-elevated, #09222c);
    color: var(--af-text-primary, #f6f3ea);
    border: 1px solid rgba(217, 164, 38, 0.24);
}
</style>

