<script setup>
import { ref, onBeforeUnmount } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import axios from 'axios';
import AuthLayout from '../../Layouts/AuthLayout.vue';

const props = defineProps({ enabled: Boolean, pending: Boolean, required: Boolean });
const { t } = useI18n();
const form = useForm({ code: '' });
const qr = ref('');
const codes = ref([]);
const error = ref('');
const busy = ref(false);

async function loadSecrets() {
    busy.value = true;
    error.value = '';
    try {
        if (!props.enabled) qr.value = (await axios.get('/user/two-factor-qr-code')).data.svg;
        if (props.enabled) codes.value = (await axios.get('/user/two-factor-recovery-codes')).data;
    } catch (e) {
        if ([409, 423].includes(e.response?.status)) router.visit('/user/confirm-password');
        else error.value = t('hardening.retry');
    } finally {
        busy.value = false;
    }
}

const enable = () => router.post('/user/two-factor-authentication', {}, { onSuccess: loadSecrets });
const confirm = () =>
    form.post('/user/confirmed-two-factor-authentication', {
        errorBag: 'confirmTwoFactorAuthentication',
        onSuccess: () => {
            qr.value = '';
            loadSecrets();
        },
        onFinish: () => form.reset('code'),
    });
const regenerate = () => router.post('/user/two-factor-recovery-codes', {}, { onSuccess: loadSecrets });

onBeforeUnmount(() => {
    qr.value = '';
    codes.value = [];
});
</script>

<template>
    <Head :title="t('hardening.security')" />
    <AuthLayout :title="t('hardening.security')" :intro="t('hardening.two_factor_required')" mood="admin">
        <p v-if="enabled" class="text-success font-weight-bold mb-3" role="status">{{ t('hardening.enabled') }}</p>
        <button v-if="!enabled && !pending" class="account-action w-100" @click="enable">{{ t('hardening.enable') }}</button>

        <template v-if="pending">
            <button class="account-action w-100 mb-3" :disabled="busy" @click="loadSecrets">{{ t('hardening.show_qr') }}</button>
            <div v-if="qr" class="two-factor-qr mb-4" v-html="qr" />
            <form class="native-auth" @submit.prevent="confirm">
                <label for="otp">{{ t('auth.code') }}</label>
                <input
                    id="otp"
                    v-model="form.code"
                    inputmode="numeric"
                    autocomplete="one-time-code"
                    pattern="[0-9]{6}"
                    maxlength="6"
                    required
                    aria-describedby="otp-error"
                >
                <p v-if="form.errors.code" id="otp-error" class="text-error" role="alert">{{ form.errors.code }}</p>
                <button :disabled="form.processing" type="submit">{{ t('auth.verify') }}</button>
            </form>
        </template>

        <template v-if="enabled">
            <p class="text-body-2 text-medium-emphasis">{{ t('hardening.recovery_hint') }}</p>
            <div class="d-flex flex-wrap ga-2 mb-3">
                <button class="account-action" :disabled="busy" @click="loadSecrets">{{ t('hardening.show_recovery') }}</button>
                <button class="account-action" :disabled="busy" @click="regenerate">{{ t('hardening.regenerate') }}</button>
            </div>
            <ul v-if="codes.length" class="recovery-codes mb-4" dir="ltr">
                <li v-for="code in codes" :key="code"><code>{{ code }}</code></li>
            </ul>
            <Link href="/dashboard" class="learning-link font-weight-bold">{{ t('nav.dashboard') }}</Link>
        </template>

        <p v-if="error" class="text-error mt-2" role="alert">{{ error }}</p>

        <template #footer>
            <Link href="/logout" method="post" as="button" class="account-action">{{ t('common.logout') }}</Link>
        </template>
    </AuthLayout>
</template>
