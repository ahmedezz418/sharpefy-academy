<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import AppShell from '../../Layouts/AppShell.vue';
import PageLinks from '../../Components/PageLinks.vue';
const props = defineProps({ people: Array, requests: Object });
const { t } = useI18n();
const form = useForm({ subject_id: props.people[0]?.id, kind: 'export' });
</script>
<template>
    <Head :title="t('nav.privacy')" />
    <AppShell :title="t('nav.privacy')">
        <h1 class="text-h5 mb-4">{{ t('nav.privacy') }}</h1>
        <p class="mb-4">{{ t('hardening.privacy_hint') }}</p>
        <v-card class="pa-5 mb-5">
            <form class="native-auth" @submit.prevent="form.post('/account/privacy')">
                <label for="privacy-person">{{ t('hardening.person') }}</label>
                <select id="privacy-person" v-model="form.subject_id"><option v-for="p in people" :key="p.id" :value="p.id">{{ p.name }}</option></select>
                <label for="privacy-kind">{{ t('hardening.request_kind') }}</label>
                <select id="privacy-kind" v-model="form.kind"><option value="export">{{ t('hardening.export') }}</option><option value="deletion">{{ t('hardening.deletion') }}</option></select>
                <p v-for="(error, key) in form.errors" :key="key" role="alert" class="text-error">{{ error }}</p>
                <button type="submit" :disabled="form.processing">{{ t('hardening.request') }}</button>
            </form>
        </v-card>
        <p v-if="!requests.data.length">{{ t('hardening.empty') }}</p>
        <v-card v-for="r in requests.data" :key="r.id" class="pa-5 mb-3">
            <h2 class="text-h6">#{{ r.id }} · {{ t('hardening.' + r.kind) }}</h2>
            <p>{{ people.find(p => p.id === r.subject_id)?.name }} · {{ t('hardening.status_' + r.status) }}</p>
            <p v-if="r.expires_at">{{ t('hardening.expires') }}: {{ new Date(r.expires_at).toLocaleString() }}</p>
            <a v-if="r.status === 'ready'" :href="'/account/privacy/' + r.id + '/download'" class="learning-link">{{ t('hardening.download') }}</a>
        </v-card>
        <PageLinks :page="requests" />
    </AppShell>
</template>
