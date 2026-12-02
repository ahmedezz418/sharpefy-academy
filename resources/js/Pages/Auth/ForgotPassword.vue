<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import AuthLayout from '../../Layouts/AuthLayout.vue';

const { t } = useI18n();
const form = useForm({ email: '' });
const submit = () => form.post('/forgot-password');
</script>

<template>
    <Head :title="t('auth.forgot_title')" />
    <AuthLayout :title="t('auth.forgot_title')" :intro="t('auth.forgot_intro')" mood="learner">
        <form class="native-auth" @submit.prevent="submit">
            <label for="forgot-email">{{ t('common.email') }}</label>
            <input
                id="forgot-email"
                v-model="form.email"
                type="email"
                autocomplete="email"
                autocapitalize="none"
                required
                autofocus
                :aria-invalid="!!form.errors.email"
                aria-describedby="forgot-email-error"
            >
            <p v-if="form.errors.email" id="forgot-email-error" class="text-error" role="alert">{{ form.errors.email }}</p>
            <button type="submit" :disabled="form.processing">{{ t('auth.send_link') }}</button>
        </form>
        <template #footer><Link href="/login">{{ t('auth.sign_in') }}</Link></template>
    </AuthLayout>
</template>
