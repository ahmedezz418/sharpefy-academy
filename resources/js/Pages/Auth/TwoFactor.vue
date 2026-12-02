<script setup>
import { ref } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import AuthLayout from '../../Layouts/AuthLayout.vue';

const { t } = useI18n();
const useRecovery = ref(false);
const form = useForm({ code: '', recovery_code: '' });
const submit = () => form.post('/two-factor-challenge');
</script>

<template>
    <Head :title="t('auth.two_factor_title')" />
    <AuthLayout :title="t('auth.two_factor_title')" :intro="t('auth.two_factor_intro')" mood="admin">
        <form class="native-auth" @submit.prevent="submit">
            <template v-if="!useRecovery">
                <label for="tfa-code">{{ t('auth.code') }}</label>
                <input
                    id="tfa-code"
                    v-model="form.code"
                    inputmode="numeric"
                    autocomplete="one-time-code"
                    autofocus
                    required
                    :aria-invalid="!!form.errors.code"
                    aria-describedby="tfa-code-error"
                >
                <p v-if="form.errors.code" id="tfa-code-error" class="text-error" role="alert">{{ form.errors.code }}</p>
            </template>
            <template v-else>
                <label for="tfa-recovery">{{ t('auth.recovery_code') }}</label>
                <input
                    id="tfa-recovery"
                    v-model="form.recovery_code"
                    autocomplete="one-time-code"
                    autofocus
                    required
                    :aria-invalid="!!form.errors.recovery_code"
                    aria-describedby="tfa-recovery-error"
                >
                <p v-if="form.errors.recovery_code" id="tfa-recovery-error" class="text-error" role="alert">{{ form.errors.recovery_code }}</p>
            </template>
            <button type="submit" :disabled="form.processing">{{ t('auth.verify') }}</button>
        </form>
        <template #footer>
            <button type="button" class="account-action" @click="useRecovery = !useRecovery">
                {{ useRecovery ? t('auth.use_code') : t('auth.use_recovery') }}
            </button>
        </template>
    </AuthLayout>
</template>
