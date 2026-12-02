<script setup>
import { computed } from 'vue';
import { usePage } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import AppIcon from '../Design/AppIcon.vue';
const props = defineProps({ role: { type: String, required: true } });
const { t } = useI18n();
const page = usePage();
const definitions = {
    admin: [
        ['/admin/programs', 'workspace.courses', 'workspace.courses_note', 'solar:book-bold-duotone'],
        ['/admin/users', 'workspace.people', 'workspace.people_note', 'solar:users-group-rounded-bold-duotone'],
        ['/admin/payments', 'workspace.payments', 'workspace.billing_note', 'solar:wallet-bold-duotone'],
    ],
    student: [
        ['/learning', 'redesign.nav_my_learning', 'workspace.learning_note', 'solar:book-2-bold-duotone'],
        ['/memberships', 'redesign.nav_memberships', 'workspace.membership_note', 'solar:star-bold-duotone'],
        ['/billing', 'redesign.nav_billing', 'workspace.billing_note', 'solar:wallet-bold-duotone'],
    ],
    teacher: [
        ['/teaching/content', 'redesign.nav_content', 'workspace.content_note', 'solar:book-bold-duotone'],
        ['/teaching/sessions', 'redesign.nav_sessions', 'workspace.sessions_note', 'solar:calendar-bold-duotone'],
        ['/teaching/assignments', 'redesign.nav_assignments', 'workspace.assignments_note', 'solar:pen-bold-duotone'],
    ],
};
const links = computed(() => {
    const allowed = (page.props.navigation ?? []).flatMap(g => g.items.map(x => x.href));
    return (definitions[props.role] ?? []).filter(x => allowed.includes(x[0]));
});
</script>
<template>
    <section v-if="links.length" class="ops-quick" :aria-label="t('workspace.quick')">
        <div class="ops-section-heading"><h2>{{ t('workspace.quick') }}</h2><span>{{ t('workspace.workspace') }}</span></div>
        <div class="ops-shortcuts">
            <a v-for="[href, title, description, icon] in links" :key="href" :href="href" class="ops-shortcut">
                <span class="ops-icon"><AppIcon :name="icon" :size="24" /></span>
                <span class="ops-shortcut__copy"><strong>{{ t(title) }}</strong><span>{{ t(description) }}</span></span>
                <span class="ops-direction" aria-hidden="true">←</span>
            </a>
        </div>
    </section>
</template>
