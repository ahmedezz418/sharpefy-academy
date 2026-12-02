<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import AuthLayout from '../../Layouts/AuthLayout.vue';

const { t } = useI18n();
const form = useForm({ password: '' });
const submit = () => form.post('/user/confirm-password', { onFinish: () => form.reset('password') });
</script>

<template>
    <Head :title="t('hardening.confirm_password')" />
    <AuthLayout :title="t('hardening.confirm_password')" mood="admin">
        <form class="native-auth" @submit.prevent="submit">
            <label for="confirm-password">{{ t('common.password') }}</label>
            <input
                id="confirm-password"
                v-model="form.password"
                type="password"
                autocomplete="current-password"
                required
                autofocus
                :aria-invalid="!!form.errors.password"
                aria-describedby="password-error"
            >
            <p v-if="form.errors.password" id="password-error" class="text-error" role="alert">{{ form.errors.password }}</p>
            <button type="submit" :disabled="form.processing">{{ t('auth.verify') }}</button>
        </form>
    </AuthLayout>
</template>
