<script setup>
import { Head, router } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import AppShell from '../../Layouts/AppShell.vue';
import PageLinks from '../../Components/PageLinks.vue';
defineProps({ requests: Object });
const { t } = useI18n();
</script>
<template>
    <Head :title="t('nav.privacy_requests')" />
    <AppShell :title="t('nav.privacy_requests')">
        <h1 class="text-h5 mb-4">{{ t('nav.privacy_requests') }}</h1>
        <p class="mb-4">{{ t('hardening.deletion_review') }}</p>
        <p v-if="!requests.data.length">{{ t('hardening.empty') }}</p>
        <v-card v-for="r in requests.data" :key="r.id" class="pa-5 mb-3">
            <h2 class="text-h6">#{{ r.id }} · {{ t('hardening.deletion') }}</h2>
            <p>{{ t('hardening.person') }} #{{ r.subject_id }} · {{ t('hardening.status_' + r.status) }}</p>
            <div v-if="['requested', 'reviewing'].includes(r.status)" class="d-flex flex-wrap ga-3">
                <v-btn @click="router.post('/admin/privacy/' + r.id, { status: 'reviewing' })">{{ t('hardening.status_reviewing') }}</v-btn>
                <v-btn variant="outlined" @click="router.post('/admin/privacy/' + r.id, { status: 'rejected' })">{{ t('hardening.status_rejected') }}</v-btn>
            </div>
        </v-card>
        <PageLinks :page="requests" />
    </AppShell>
</template>
