<script setup>
import { computed } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import AuthLayout from '../../Layouts/AuthLayout.vue';

const props = defineProps({ portal: { type: String, default: 'learner' } });
const { t } = useI18n();

const form = useForm({ login: '', password: '', remember: false, portal: props.portal });
const submit = () => form.post('/login', { onFinish: () => form.reset('password') });

const publicPortals = [
    { key: 'learner', href: '/login' },
    { key: 'teacher', href: '/teacher/login' },
];
const others = computed(() =>
    props.portal === 'admin' ? [] : publicPortals.filter((p) => p.key !== props.portal)
);
</script>

<template>
    <Head :title="t(`auth.title_${portal}`)" />
    <AuthLayout
        :title="t(`auth.title_${portal}`)"
        :intro="t(`auth.intro_${portal}`)"
        :mood="portal"
        :show-portal-switch="portal !== 'admin'"
    >
        <form class="native-auth" @submit.prevent="submit">
            <label for="login">{{ t('auth.login') }}</label>
            <input
                id="login"
                v-model="form.login"
                autocomplete="username"
                autocapitalize="none"
                required
                autofocus
                :aria-invalid="!!form.errors.login"
                aria-describedby="login-hint login-error"
            >
            <small v-if="portal === 'learner'" id="login-hint" class="text-medium-emphasis">
                {{ t('auth.login_hint') }}
            </small>
            <p v-if="form.errors.login" id="login-error" class="text-error" role="alert">{{ form.errors.login }}</p>

            <label for="password">{{ t('common.password') }}</label>
            <input
                id="password"
                v-model="form.password"
                type="password"
                autocomplete="current-password"
                required
                :aria-invalid="!!form.errors.password"
                aria-describedby="password-error"
            >
            <p v-if="form.errors.password" id="password-error" class="text-error" role="alert">{{ form.errors.password }}</p>

            <div class="d-flex align-center justify-space-between flex-wrap ga-2">
                <label class="auth-check">
                    <input v-model="form.remember" type="checkbox">
                    <span>{{ t('common.remember_me') }}</span>
                </label>
                <Link href="/forgot-password">{{ t('auth.forgot') }}</Link>
            </div>

            <button type="submit" :disabled="form.processing">{{ t('auth.sign_in') }}</button>
        </form>

        <template #footer>
            <p v-if="portal === 'learner'" class="mb-3">
                {{ t('auth.no_account') }}
                <Link href="/register" class="font-weight-bold ms-1">{{ t('auth.register') }}</Link>
            </p>
            <p v-if="others.length" class="text-medium-emphasis">
                {{ t('auth.other_portals') }}:
                <template v-for="(p, i) in others" :key="p.key">
                    <Link :href="p.href">{{ t(`auth.portal_${p.key}`) }}</Link><span v-if="i < others.length - 1"> · </span>
                </template>
            </p>
        </template>
    </AuthLayout>
</template>
