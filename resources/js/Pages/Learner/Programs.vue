<script setup>
import { computed, ref } from 'vue';
import { Head, router, usePage } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import AppShell from '../../Layouts/AppShell.vue';
import EnrolStatusChip from '../../Components/EnrolStatusChip.vue';
import AppCard from '../../Components/Design/AppCard.vue';
import AppChip from '../../Components/Design/AppChip.vue';
import AppButton from '../../Components/Design/AppButton.vue';
import AppIcon from '../../Components/Design/AppIcon.vue';
import { formatDate } from '../../utils/format';

const props = defineProps({
    programs: { type: Array, default: () => [] },
    students: { type: Array, default: () => [] },
});

const { t } = useI18n();
const page = usePage();

const studentId = ref(props.students[0]?.id ?? null);
const errors = computed(() => page.props.errors ?? {});
const busy = ref(null);
const selectedCategory = ref('all');

const categories = computed(() => {
    const set = new Set();
    for (const p of props.programs) {
        if (p.department) set.add(p.department);
    }
    return ['all', ...Array.from(set)];
});

const filteredPrograms = computed(() => {
    if (selectedCategory.value === 'all') return props.programs;
    return props.programs.filter((p) => p.department === selectedCategory.value);
});

const enrolment = (cohort) => cohort.enrolled.find((e) => e.student_id === studentId.value);
const isWaiting = (program) => program.waiting.includes(studentId.value);
const days = (c) => c.weekdays.map((d) => t(`weekday.${d}`)).join(' · ');

function join(cohort) {
    busy.value = cohort.id;
    router.post(
        `/cohorts/${cohort.id}/enroll`,
        { student_id: studentId.value },
        { preserveScroll: true, onFinish: () => (busy.value = null) }
    );
}

function notify(program) {
    busy.value = `p${program.id}`;
    router.post(
        `/programs/${program.id}/waitlist`,
        { student_id: studentId.value },
        { preserveScroll: true, onFinish: () => (busy.value = null) }
    );
}
</script>

<template>
    <Head :title="t('learner.title')" />
    <AppShell :title="t('nav.programs')">
        <div class="d-flex align-center justify-space-between flex-wrap ga-3 mb-4">
            <div>
                <h1 class="text-h5 font-weight-bold mb-1">{{ t('learner.title') }}</h1>
                <p class="text-body-2 text-medium-emphasis mb-0">{{ t('learner.subtitle') }}</p>
            </div>
            <v-select
                v-if="students.length > 1 || (students.length === 1 && students[0].id !== page.props.auth.user.id)"
                v-model="studentId"
                :items="students.map((s) => ({ value: s.id, title: s.name }))"
                :label="t('learner.for_student')"
                density="compact"
                hide-details
                variant="outlined"
                style="max-width: 260px;"
            />
        </div>

        <v-alert v-if="errors.enroll" type="error" variant="tonal" class="mb-4" role="alert">
            {{ errors.enroll }}
        </v-alert>

        <!-- Category Filter Chips -->
        <div v-if="categories.length > 2" class="d-flex align-center ga-2 flex-wrap mb-6">
            <AppChip
                v-for="cat in categories"
                :key="cat"
                :variant="selectedCategory === cat ? 'gold' : 'outline'"
                clickable
                @click="selectedCategory = cat"
            >
                {{ cat === 'all' ? (t('categories.all') || 'الكل') : cat }}
            </AppChip>
        </div>

        <p v-if="!filteredPrograms.length" class="text-body-1 text-medium-emphasis pa-8 text-center bg-surface rounded-lg border">
            {{ t('learner.empty') }}
        </p>

        <v-row v-else>
            <v-col v-for="program in filteredPrograms" :key="program.id" cols="12" lg="6">
                <AppCard class="pa-5 pa-sm-6 h-100 d-flex flex-column" variant="elevated">
                    <div class="d-flex ga-2 flex-wrap mb-3">
                        <AppChip variant="secondary" size="sm">{{ program.department }}</AppChip>
                        <AppChip v-if="program.level" variant="outline" size="sm">{{ program.level }}</AppChip>
                        <AppChip v-if="program.age_range" variant="outline" size="sm">{{ program.age_range }}</AppChip>
                        <AppChip v-if="program.prerequisites && program.prerequisites.length" variant="warning" size="sm">
                            <AppIcon name="solar:shield-warning-bold-duotone" size="14" class="me-1" />
                            {{ t('programs.prereq') }}: {{ program.prerequisites.join(', ') }}
                        </AppChip>
                    </div>

                    <h2 class="text-h6 font-weight-bold mb-1 text-wrap">{{ program.title }}</h2>
                    <p class="text-body-2 text-medium-emphasis mb-4">
                        {{ t('learner.meta', { sessions: program.sessions_count, minutes: program.minutes_per_session }) }}
                    </p>

                    <template v-if="program.waitlist_only || !program.cohorts.length">
                        <p class="text-body-2 text-medium-emphasis mb-3">{{ t('learner.no_cohorts') }}</p>
                        <div class="mt-auto">
                            <AppButton
                                v-if="!isWaiting(program)"
                                variant="gold"
                                icon="solar:bell-bing-bold-duotone"
                                :loading="busy === `p${program.id}`"
                                @click="notify(program)"
                            >
                                {{ t('learner.notify') }}
                            </AppButton>
                            <AppChip v-else variant="gold" size="sm">
                                <AppIcon name="solar:check-circle-bold" size="14" class="me-1" />
                                {{ t('learner.notify_done') }}
                            </AppChip>
                            <p class="text-caption text-medium-emphasis mt-2 mb-0">{{ t('learner.notify_note') }}</p>
                        </div>
                    </template>

                    <div v-else class="mt-auto">
                        <div
                            v-for="c in program.cohorts"
                            :key="c.id"
                            class="pa-3 mb-2 rounded border d-flex align-center justify-space-between flex-wrap ga-2"
                            style="background: rgba(255, 255, 255, 0.02); border-color: rgba(242, 189, 104, 0.16) !important;"
                        >
                            <div>
                                <div class="text-body-2 font-weight-bold text-wrap">{{ c.name }}</div>
                                <div class="text-caption text-medium-emphasis">
                                    <AppIcon name="solar:calendar-bold-duotone" size="14" class="me-1 text-gold" />
                                    {{ days(c) }} · {{ c.start_time }} ({{ c.timezone }})
                                </div>
                                <div class="text-caption text-medium-emphasis">
                                    {{ t('learner.starts', { date: formatDate(c.start_date) }) }}
                                    <template v-if="c.teacher"> · {{ c.teacher }}</template>
                                    · {{ c.seats_left > 0 ? t('learner.seats_left', { n: c.seats_left }) : t('learner.circle_full') }}
                                </div>
                            </div>
                            <div>
                                <EnrolStatusChip v-if="enrolment(c)" :status="enrolment(c).status" />
                                <AppButton
                                    v-else
                                    :variant="c.seats_left > 0 ? 'gold' : 'secondary'"
                                    size="sm"
                                    :loading="busy === c.id"
                                    @click="join(c)"
                                >
                                    {{ c.seats_left > 0 ? t('learner.join') : t('learner.join_waitlist') }}
                                </AppButton>
                            </div>
                        </div>
                    </div>
                </AppCard>
            </v-col>
        </v-row>
    </AppShell>
</template>
