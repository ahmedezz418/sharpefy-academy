<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import AuthLayout from '../../Layouts/AuthLayout.vue';

const props = defineProps({ token: String, email: { type: String, default: '' } });
const { t } = useI18n();
const form = useForm({ token: props.token, email: props.email, password: '', password_confirmation: '' });
const submit = () => form.post('/reset-password', { onFinish: () => form.reset('password', 'password_confirmation') });
</script>

<template>
    <Head :title="t('auth.reset_title')" />
    <AuthLayout :title="t('auth.reset_title')" mood="learner">
        <form class="native-auth" @submit.prevent="submit">
            <label for="reset-email">{{ t('common.email') }}</label>
            <input
                id="reset-email"
                v-model="form.email"
                type="email"
                autocomplete="email"
                autocapitalize="none"
                required
                :aria-invalid="!!form.errors.email"
                aria-describedby="reset-email-error"
            >
            <p v-if="form.errors.email" id="reset-email-error" class="text-error" role="alert">{{ form.errors.email }}</p>

            <label for="reset-password">{{ t('common.password') }}</label>
            <input
                id="reset-password"
                v-model="form.password"
                type="password"
                autocomplete="new-password"
                required
                autofocus
                :aria-invalid="!!form.errors.password"
                aria-describedby="reset-password-error"
            >
            <p v-if="form.errors.password" id="reset-password-error" class="text-error" role="alert">{{ form.errors.password }}</p>

            <label for="reset-password-confirm">{{ t('common.password_confirm') }}</label>
            <input
                id="reset-password-confirm"
                v-model="form.password_confirmation"
                type="password"
                autocomplete="new-password"
                required
            >

            <button type="submit" :disabled="form.processing">{{ t('auth.reset_submit') }}</button>
        </form>
    </AuthLayout>
</template>
