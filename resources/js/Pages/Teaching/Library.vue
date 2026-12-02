<script setup>
import { computed } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import AppShell from '../../Layouts/AppShell.vue';
import AppButton from '../../Components/Design/AppButton.vue';
import { useShellModals } from '../../composables/useShellModals';
defineProps({ programs: Object });
const { t } = useI18n();
const page = usePage();
const isAdmin = computed(() => ['super_admin', 'admin'].includes(page.props.auth?.user?.role));
const { openCourseWizard } = useShellModals();
</script>
<template>
    <Head :title="t('nav.content')" /><AppShell :title="t('nav.content')">
        <div class="d-flex flex-wrap align-center justify-space-between ga-3 mb-5">
            <h1 class="text-h5 font-weight-bold mb-0">{{ t('nav.content') }}</h1>
            <AppButton v-if="isAdmin" variant="gold" icon="solar:magic-stick-3-bold-duotone" @click="openCourseWizard(null)">
                {{ t('wizard.new_course_btn') }}
            </AppButton>
        </div>
        <v-card v-for="p in programs.data" :key="p.id" class="pa-5 mb-3 d-flex align-center justify-space-between flex-wrap ga-3">
            <Link class="learning-link font-weight-bold" :href="`/teaching/content/${p.id}`">{{ p.title }}</Link>
            <AppButton size="sm" variant="secondary" icon="solar:magic-stick-3-bold-duotone" @click="openCourseWizard(p.id)">
                {{ t('wizard.open_btn') }}
            </AppButton>
        </v-card>
        <p v-if="!programs.data.length">{{ t('learning.empty') }}</p>
        <nav class="d-flex ga-3"><Link v-if="programs.prev_page_url" class="learning-link" :href="programs.prev_page_url">{{ t('learning.previous') }}</Link><Link v-if="programs.next_page_url" class="learning-link" :href="programs.next_page_url">{{ t('learning.next') }}</Link></nav>
    </AppShell>
</template>
