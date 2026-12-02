<script setup>
import { ref, watch, reactive } from 'vue';
import { useI18n } from 'vue-i18n';
import AppDialog from '../Design/AppDialog.vue';
import AppButton from '../Design/AppButton.vue';
import AppChip from '../Design/AppChip.vue';
import AppIcon from '../Design/AppIcon.vue';
import AppSkeleton from '../Design/AppSkeleton.vue';
import { fetchAdminRoles, createAdminRole, updateAdminRole } from '../../adapters/completenessAdapter';

const props = defineProps({
    modelValue: { type: Boolean, default: false },
});
const emit = defineEmits(['update:modelValue']);

const { t } = useI18n();
const loading = ref(false);
const saving = ref(false);
const roles = ref([]);
const permissions = ref([]);
const screens = ref({});
const successMessage = ref('');
const errorMessage = ref('');

const selectedRole = ref(null);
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

watch(() => props.modelValue, (open) => {
    if (open) loadRoles();
});

function isPermissionChecked(permName) {
    if (!selectedRole.value) return false;
    return (selectedRole.value.permissions || []).some((p) => (typeof p === 'string' ? p === permName : p.name === permName));
}

function togglePermission(permName) {
    if (!selectedRole.value || selectedRole.value.is_system) return;
    const current = (selectedRole.value.permissions || []).map((p) => (typeof p === 'string' ? p : p.name));
    const idx = current.indexOf(permName);
    if (idx >= 0) {
        current.splice(idx, 1);
    } else {
        current.push(permName);
    }
    selectedRole.value.permissions = current;
}

async function saveCurrentRole() {
    if (!selectedRole.value || selectedRole.value.is_system) return;
    saving.value = true;
    errorMessage.value = '';
    successMessage.value = '';
    try {
        const currentPerms = (selectedRole.value.permissions || []).map((p) => (typeof p === 'string' ? p : p.name));
        await updateAdminRole(selectedRole.value.id, { permissions: currentPerms });
        successMessage.value = t('roles.saved_success', 'Role permissions updated successfully.');
        setTimeout(() => { successMessage.value = ''; }, 3000);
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
        alert(err.message || t('common.error'));
    } finally {
        saving.value = false;
    }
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
                <AppIcon name="solar:shield-keyhole-bold-duotone" size="22" class="text-gold-400" />
                <span>{{ t('roles.title', 'Staff Roles & Permission Matrix') }}</span>
            </div>
        </template>

        <div class="pa-2">
            <div class="d-flex align-center justify-space-between flex-wrap ga-2 mb-4">
                <p class="text-body-2 text-medium-emphasis mb-0">
                    {{ t('roles.desc', 'Configure granular access to admin screens and capabilities.') }}
                </p>
                <AppButton
                    variant="gold"
                    size="sm"
                    icon="solar:add-circle-bold-duotone"
                    @click="newRoleDialog = true"
                >
                    {{ t('roles.create_role', 'Create Custom Staff Role') }}
                </AppButton>
            </div>

            <!-- Alerts -->
            <div v-if="successMessage" class="pa-3 mb-4 rounded-lg text-body-2 text-success af-success-banner">
                {{ successMessage }}
            </div>
            <div v-if="errorMessage" class="pa-3 mb-4 rounded-lg text-body-2 text-error af-error-banner">
                {{ errorMessage }}
            </div>

            <div v-if="loading" class="d-flex flex-column ga-3">
                <AppSkeleton v-for="n in 3" :key="n" height="80px" rounded="lg" />
            </div>

            <div v-else class="d-flex flex-column flex-md-row ga-4">
                <!-- Roles Sidebar -->
                <div class="af-role-sidebar pa-3 rounded-xl">
                    <div class="text-caption font-weight-bold text-medium-emphasis mb-2 px-2">
                        {{ t('roles.roles_list', 'ROLES') }}
                    </div>
                    <div class="d-flex flex-column ga-1">
                        <button
                            v-for="r in roles"
                            :key="r.id"
                            type="button"
                            class="af-role-tab d-flex align-center justify-space-between w-100 pa-2 rounded-lg text-start"
                            :class="{ 'af-role-tab-active': selectedRole?.id === r.id }"
                            @click="selectedRole = r"
                        >
                            <span class="font-weight-bold text-body-2">{{ r.name }}</span>
                            <AppChip v-if="r.is_system" size="xs" variant="neutral">System</AppChip>
                        </button>
                    </div>
                </div>

                <!-- Permission Matrix Grid -->
                <div v-if="selectedRole" class="af-matrix-area pa-4 rounded-xl flex-grow-1">
                    <div class="d-flex align-center justify-space-between flex-wrap ga-2 mb-3 pb-2 border-b">
                        <div>
                            <div class="text-subtitle-1 font-weight-bold">{{ selectedRole.name }}</div>
                            <div class="text-caption text-medium-emphasis">
                                {{ selectedRole.is_system ? 'System default role (read-only).' : 'Custom staff role (toggle permissions below).' }}
                            </div>
                        </div>
                        <AppButton
                            v-if="!selectedRole.is_system"
                            variant="gold"
                            size="sm"
                            icon="solar:disk-bold-duotone"
                            :loading="saving"
                            @click="saveCurrentRole"
                        >
                            {{ t('common.save', 'Save Changes') }}
                        </AppButton>
                    </div>

                    <div class="af-perm-grid">
                        <label
                            v-for="p in permissions"
                            :key="typeof p === 'string' ? p : p.name"
                            class="af-perm-item pa-3 rounded-lg d-flex align-start ga-2"
                            :class="{ 'af-perm-disabled': selectedRole.is_system }"
                            @click.prevent="togglePermission(typeof p === 'string' ? p : p.name)"
                        >
                            <input
                                type="checkbox"
                                :checked="isPermissionChecked(typeof p === 'string' ? p : p.name)"
                                :disabled="selectedRole.is_system"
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
                </div>
            </div>
        </div>

        <template #actions>
            <AppButton variant="secondary" @click="emit('update:modelValue', false)">
                {{ t('common.close', 'Close') }}
            </AppButton>
        </template>
    </AppDialog>

    <!-- Create Role Dialog -->
    <v-dialog v-model="newRoleDialog" max-width="440">
        <div class="pa-5 rounded-xl af-dialog-surface">
            <h3 class="text-subtitle-1 font-weight-bold mb-2">Create Custom Staff Role</h3>
            <p class="text-caption text-medium-emphasis mb-3">
                Role identifier will be prefixed with <code>staff_</code>.
            </p>
            <v-text-field
                v-model="newRoleName"
                label="Role Identifier (e.g. support_lead)"
                autofocus
                class="mb-3"
            />
            <div class="d-flex justify-end ga-2">
                <AppButton variant="secondary" @click="newRoleDialog = false">Cancel</AppButton>
                <AppButton variant="gold" :loading="saving" @click="handleCreateRole">Create</AppButton>
            </div>
        </div>
    </v-dialog>
</template>

<style scoped>
.af-role-sidebar {
    background: rgba(255, 255, 255, 0.02);
    border: 1px solid var(--border-color, rgba(255, 255, 255, 0.08));
    min-width: 220px;
}

.af-role-tab {
    background: transparent;
    border: 1px solid transparent;
    color: var(--af-text-muted);
    cursor: pointer;
    font-family: inherit;
    transition: all var(--t-fast, 120ms) ease;
}

.af-role-tab:hover {
    background: rgba(255, 255, 255, 0.04);
    color: var(--af-text);
}

.af-role-tab-active {
    background: rgba(247, 211, 153, 0.12);
    border-color: rgba(247, 211, 153, 0.25);
    color: var(--af-amber-300);
}

.af-matrix-area {
    background: rgba(255, 255, 255, 0.02);
    border: 1px solid var(--border-color, rgba(255, 255, 255, 0.08));
}

.af-perm-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(260px, 1fr));
    gap: 8px;
}

.af-perm-item {
    background: rgba(255, 255, 255, 0.02);
    border: 1px solid var(--border-color, rgba(255, 255, 255, 0.06));
    cursor: pointer;
    transition: all var(--t-fast, 120ms) ease;
}

.af-perm-item:hover {
    background: rgba(247, 211, 153, 0.05);
    border-color: rgba(247, 211, 153, 0.2);
}

.af-perm-disabled {
    cursor: not-allowed;
    opacity: 0.7;
}

.af-dialog-surface {
    background: var(--af-surface);
    border: 1px solid var(--border-color, rgba(255, 255, 255, 0.12));
}

.af-success-banner {
    background: rgba(34, 197, 94, 0.12);
    border: 1px solid rgba(34, 197, 94, 0.3);
}

.af-error-banner {
    background: rgba(239, 68, 68, 0.12);
    border: 1px solid rgba(239, 68, 68, 0.3);
}
</style>

