<script setup>
import { ref } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
const mdiAccountChild = 'solar:users-group-rounded-bold-duotone';
const mdiDeleteOutline = 'solar:trash-bin-trash-bold-duotone';
const mdiPlus = 'lucide:plus';
import AppShell from '../../Layouts/AppShell.vue';
import StatusChip from '../../Components/StatusChip.vue';

const props = defineProps({ children: { type: Array, default: () => [] }, ageGroups: { type: Array, default: () => [] }, policyVersion: String, policyReady: Boolean });
const { t } = useI18n();

const dialog = ref(false);
const form = useForm({ name: '', username: '', age_group: null, password: '', policy_version: props.policyVersion, accept_consent: false });
const submit = () => form.post('/guardian/children', {
    preserveScroll: true,
    onSuccess: () => { dialog.value = false; form.reset(); },
});

const remove = (child) => {
    if (window.confirm(t('children.delete_confirm', { name: child.name }))) {
        router.delete(`/guardian/children/${child.id}`, { preserveScroll: true });
    }
};
</script>

<template>
    <Head :title="t('children.title')" />
    <AppShell :title="t('children.title')">
        <div class="d-flex align-start justify-space-between flex-wrap ga-4 mb-6">
            <div>
                <h1 class="text-h5 font-weight-bold mb-1">{{ t('children.title') }}</h1>
                <p class="text-body-2 text-medium-emphasis">{{ t('children.subtitle') }}</p>
            </div>
            <v-btn color="primary" :prepend-icon="mdiPlus" @click="dialog = true">{{ t('children.add') }}</v-btn>
        </div>

        <v-card v-if="!children.length" class="pa-8 text-center">
            <v-icon :icon="mdiAccountChild" size="48" class="mb-3 text-medium-emphasis" />
            <p class="text-body-1 text-medium-emphasis">{{ t('children.empty') }}</p>
        </v-card>

        <v-row v-else>
            <v-col v-for="child in children" :key="child.id" cols="12" sm="6" lg="4">
                <v-card class="pa-4">
                    <div class="d-flex align-center ga-3">
                        <v-avatar color="primary" variant="tonal" rounded="lg"><v-icon :icon="mdiAccountChild" /></v-avatar>
                        <div class="flex-grow-1" style="min-width: 0">
                            <div class="font-weight-bold text-truncate">{{ child.name }}</div>
                            <div class="text-body-2 text-medium-emphasis" dir="ltr" style="text-align: start">@{{ child.username }}</div>
                        </div>
                        <v-btn icon variant="text" color="error" :aria-label="t('children.delete')" @click="remove(child)"><v-icon :icon="mdiDeleteOutline" /></v-btn>
                    </div>
                    <div class="d-flex ga-2 mt-3 flex-wrap">
                        <v-chip variant="tonal">{{ t(`children.age_${child.age_group}`) }}</v-chip>
                        <StatusChip :status="child.status" />
                    </div>
                </v-card>
            </v-col>
        </v-row>

        <v-dialog v-model="dialog" max-width="480" :fullscreen="$vuetify.display.xs">
            <v-card class="pa-5 pa-sm-6">
                <h2 class="text-h6 font-weight-bold mb-4">{{ t('children.add') }}</h2>
                <v-form @submit.prevent="submit">
                    <v-text-field v-model="form.name" :label="t('children.name')" :error-messages="form.errors.name" autofocus class="mb-2" />
                    <v-text-field
                        v-model="form.username"
                        :label="t('children.username')"
                        :hint="t('children.username_help')"
                        persistent-hint
                        :error-messages="form.errors.username"
                        autocapitalize="none"
                        autocomplete="off"
                        dir="ltr"
                        class="mb-4"
                    />
                    <v-select
                        v-model="form.age_group"
                        :items="ageGroups.map((g) => ({ value: g, title: t(`children.age_${g}`) }))"
                        :label="t('children.age_group')"
                        :error-messages="form.errors.age_group"
                        class="mb-2"
                    />
                    <v-text-field v-model="form.password" type="password" :label="t('children.password')" :error-messages="form.errors.password" autocomplete="new-password" />
                    <p>{{ t('hardening.policy_version') }}: {{ policyVersion }}</p>
                    <p v-if="!policyReady">{{ t('hardening.policy_draft') }}</p>
                    <v-checkbox v-model="form.accept_consent" :label="t('hardening.guardian_consent')" :error-messages="form.errors.accept_consent || form.errors.policy_version" />
                    <div class="d-flex justify-end ga-2 mt-2">
                        <v-btn variant="text" @click="dialog = false">{{ t('common.cancel') }}</v-btn>
                        <v-btn type="submit" color="primary" :loading="form.processing">{{ t('common.save') }}</v-btn>
                    </div>
                </v-form>
            </v-card>
        </v-dialog>
    </AppShell>
</template>
