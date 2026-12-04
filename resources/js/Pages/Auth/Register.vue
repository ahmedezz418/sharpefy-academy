<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import AuthLayout from '../../Layouts/AuthLayout.vue';

const props = defineProps({ policyVersion: String, policyReady: Boolean });
const { t } = useI18n();
const form = useForm({
    role: 'student',
    name: '',
    email: '',
    phone: '',
    password: '',
    password_confirmation: '',
    accept_terms: false,
    adult_confirmed: false,
    policy_version: props.policyVersion,
});
const submit = () => form.post('/register', { onFinish: () => form.reset('password', 'password_confirmation') });
</script>

<template>
    <Head :title="t('auth.register_title')" />
    <AuthLayout :title="t('auth.register_title')" :intro="t('auth.register_note')" mood="learner">
        <form class="native-auth" @submit.prevent="submit">
            <fieldset class="auth-roles">
                <legend class="font-weight-bold px-2">{{ t('auth.i_am') }}</legend>
                <label class="auth-check"><input v-model="form.role" type="radio" value="student">{{ t('roles.student') }}</label>
                <label class="auth-check"><input v-model="form.role" type="radio" value="guardian">{{ t('roles.guardian') }}</label>
                <p v-if="form.errors.role" class="text-error" role="alert">{{ form.errors.role }}</p>
            </fieldset>

            <label class="auth-check"><input type="checkbox" v-model="form.adult_confirmed" required>{{ t('auth.adult_confirmed') }}</label><p v-if="form.errors.adult_confirmed" role="alert">{{ form.errors.adult_confirmed }}</p>
            <label for="name">{{ t('common.name') }}</label>
            <input id="name" v-model="form.name" autocomplete="name" required maxlength="255" aria-describedby="name-error" :aria-invalid="!!form.errors.name">
            <p v-if="form.errors.name" id="name-error" class="text-error" role="alert">{{ form.errors.name }}</p>

            <label for="email">{{ t('common.email') }}</label>
            <input id="email" v-model="form.email" type="email" autocomplete="email" autocapitalize="none" required aria-describedby="email-error" :aria-invalid="!!form.errors.email">
            <p v-if="form.errors.email" id="email-error" class="text-error" role="alert">{{ form.errors.email }}</p>

            <label for="phone">{{ t('common.phone') }}</label>
            <input id="phone" v-model="form.phone" type="tel" autocomplete="tel" maxlength="32" aria-describedby="phone-error">
            <p v-if="form.errors.phone" id="phone-error" class="text-error" role="alert">{{ form.errors.phone }}</p>

            <label for="new-password">{{ t('common.password') }}</label>
            <input id="new-password" v-model="form.password" type="password" autocomplete="new-password" required aria-describedby="password-error" :aria-invalid="!!form.errors.password">
            <p v-if="form.errors.password" id="password-error" class="text-error" role="alert">{{ form.errors.password }}</p>

            <label for="password-confirmation">{{ t('common.password_confirm') }}</label>
            <input id="password-confirmation" v-model="form.password_confirmation" type="password" autocomplete="new-password" required>

            <p class="text-body-2 text-medium-emphasis mb-0">{{ t('hardening.policy_version') }}: {{ policyVersion }}</p>
            <p v-if="!policyReady" class="text-warning text-body-2 mb-0" role="status">{{ t('hardening.policy_draft') }}</p>

            <label class="auth-check">
                <input v-model="form.accept_terms" type="checkbox" required aria-describedby="terms-error">
                <span>{{ t('auth.accept_terms') }}</span>
            </label>
            <p v-if="form.errors.accept_terms || form.errors.policy_version" id="terms-error" class="text-error" role="alert">
                {{ form.errors.accept_terms || form.errors.policy_version }}
            </p>

            <button type="submit" :disabled="form.processing">{{ t('auth.create_account') }}</button>
        </form>

        <template #footer>
            {{ t('auth.have_account') }} <Link href="/login" class="font-weight-bold ms-1">{{ t('auth.sign_in') }}</Link>
        </template>
    </AuthLayout>
</template>
