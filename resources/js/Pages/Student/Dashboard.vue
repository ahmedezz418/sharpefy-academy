<script setup>
import { computed, onMounted, ref } from 'vue';
import { Head, router, usePage } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import AppShell from '../../Layouts/AppShell.vue';
import MembershipSummary from '../../Components/Workspace/MembershipSummary.vue';
import QuickActions from '../../Components/Workspace/QuickActions.vue';
import StatCard from '../../Components/StatCard.vue';
import NextSession from '../../Components/NextSession.vue';
import EnrolStatusChip from '../../Components/EnrolStatusChip.vue';
import AppIcon from '../../Components/Design/AppIcon.vue';
import AppButton from '../../Components/Design/AppButton.vue';
import AppCard from '../../Components/Design/AppCard.vue';
import EmptyState from '../../Components/Design/EmptyState.vue';
import { fetchDashboardStats } from '../../adapters/dashboardAdapter';
import { fetchContinueLearning, fetchSavedCourses, toggleSavedCourse } from '../../adapters/completenessAdapter';
import { useShellModals } from '../../composables/useShellModals';
import { formatDateTime, pick } from '../../utils/format';

const props = defineProps({
    membership: { type: Object, default: null },
    next: { type: Object, default: null },
    enrollments: { type: Array, default: () => [] },
});

const { t, te } = useI18n();
const page = usePage();
const user = computed(() => page.props.auth?.user);
const { openAssistant } = useShellModals();

const stats = ref(null);
const continueCard = ref(null);
const savedList = ref([]);

onMounted(async () => {
    try {
        stats.value = await fetchDashboardStats();
    } catch {
        // Fallback to Inertia props
    }
    try {
        const c = await fetchContinueLearning();
        if (c?.items?.length) continueCard.value = c.items[0];
        const s = await fetchSavedCourses();
        if (s?.saved) savedList.value = s.saved;
    } catch {
        // Optional completeness
    }
});

const encouragement = computed(() => {
    const key = stats.value?.encouragement_key;
    if (key && te(key)) return t(key);
    return t('dashboard.student_hero_subtitle');
});

const progressPct = computed(() => stats.value?.progress?.percent ?? (props.enrollments.length ? 45 : 0));
const tasksDue = computed(() => stats.value?.tasks_due || []);
</script>

<template>
    <Head :title="t('nav.dashboard')" />
    <AppShell :title="t('nav.dashboard')">
        <!-- Student Hero Banner -->
        <section class="af-dash-hero mb-6">
            <div class="af-dash-hero__main">
                <div class="af-dash-hero__eyebrow">
                    <AppIcon name="solar:book-2-bold-duotone" :size="16" />
                    <span>{{ t('roles.student') }}</span>
                </div>
                <h1 class="af-dash-hero__title">
                    {{ t('dashboard.welcome', { name: user?.name }) }}
                </h1>
                <p class="af-dash-hero__subtitle">{{ encouragement }}</p>
            </div>
            <div class="af-dash-hero__actions">
                <AppButton
                    variant="gold"
                    icon="solar:book-2-bold-duotone"
                    @click="router.visit('/learning')"
                >
                    {{ t('nav.my_learning') }}
                </AppButton>
                <AppButton
                    variant="secondary"
                    icon="solar:book-bold-duotone"
                    @click="router.visit('/programs')"
                >
                    {{ t('dashboard.browse') }}
                </AppButton>
                <AppButton
                    v-if="!user?.is_child"
                    variant="ghost"
                    icon="solar:chat-round-dots-bold-duotone"
                    @click="openAssistant"
                >
                    {{ t('assistant.trigger_short') }}
                </AppButton>
            </div>
        </section>
        <MembershipSummary v-if="membership" :membership="membership" />
        <QuickActions role="student" />


        <!-- Continue Learning (Spec 010) -->
        <AppCard
            v-if="continueCard"
            class="mb-6 pa-4 pa-sm-5"
            variant="elevated"
        >
            <div class="d-flex align-center justify-space-between flex-wrap ga-3">
                <div class="d-flex align-center ga-3 min-w-0">
                    <div class="pa-2 rounded-circle bg-primary-subtle text-gold">
                        <AppIcon name="solar:play-circle-bold-duotone" size="32" />
                    </div>
                    <div class="min-w-0">
                        <span class="text-caption text-gold font-weight-bold text-uppercase">{{ t('learning.continue_heading') || 'تابع تعلّمك' }}</span>
                        <h3 class="text-h6 font-weight-bold text-truncate mb-1">{{ continueCard.title }}</h3>
                        <p class="text-caption text-medium-emphasis mb-0">
                            {{ continueCard.last_lesson_title ? `${t('learning.last_lesson') || 'آخر درس'}: ${continueCard.last_lesson_title}` : '' }}
                            · {{ continueCard.percent }}% {{ t('common.completed') || 'مكتمل' }}
                        </p>
                    </div>
                </div>
                <AppButton
                    variant="gold"
                    icon="solar:play-bold"
                    @click="router.visit(`/learning`)"
                >
                    {{ t('learning.resume') || 'متابعة الدرس' }}
                </AppButton>
            </div>
        </AppCard>

        <!-- Student KPI Row -->
        <v-row class="mb-4">
            <v-col cols="12" sm="4">
                <StatCard
                    :label="t('dashboard.my_programs')"
                    :value="enrollments.length"
                    icon="solar:book-2-bold-duotone"
                    tone="primary"
                    :sparkline="[1, 1, 2, 2, 2, enrollments.length || 1]"
                    href="/learning"
                />
            </v-col>
            <v-col cols="12" sm="4">
                <StatCard
                    :label="t('dashboard.kpi_learning_progress')"
                    :value="`${progressPct}%`"
                    icon="solar:diploma-bold-duotone"
                    tone="success"
                    :sparkline="[15, 25, 32, 38, 42, progressPct]"
                    href="/learning"
                />
            </v-col>
            <v-col cols="12" sm="4">
                <StatCard
                    :label="t('dashboard.kpi_tasks_due')"
                    :value="tasksDue.length"
                    icon="solar:clipboard-check-bold-duotone"
                    tone="warning"
                    :sparkline="[2, 1, 3, 2, 1, tasksDue.length]"
                    href="/learning"
                />
            </v-col>
        </v-row>

        <v-row>
            <!-- Next Live Circle + Tasks Due -->
            <v-col cols="12" lg="7">
                <AppCard
                    :title="t('dashboard.next_session')"
                    icon="solar:videocamera-record-bold-duotone"
                    elevated
                    class="mb-4"
                >
                    <NextSession
                        v-if="next?.next"
                        :session="{ ...next.next, program: pick(next.program) }"
                        :label="t('dashboard.next_session')"
                    />
                    <EmptyState
                        v-else
                        icon="solar:calendar-bold-duotone"
                        :title="t('dashboard.next_session')"
                        :description="t('dashboard.next_session_empty')"
                        :action-label="t('dashboard.browse')"
                        @action="router.visit('/programs')"
                    />
                </AppCard>

                <AppCard
                    v-if="tasksDue.length > 0"
                    :title="t('dashboard.kpi_tasks_due')"
                    icon="solar:clipboard-check-bold-duotone"
                >
                    <div class="af-list-stack">
                        <a
                            v-for="task in tasksDue"
                            :key="task.id"
                            :href="task.href || '/learning'"
                            class="af-task-row"
                            @click.prevent="router.visit(task.href || '/learning')"
                        >
                            <AppIcon name="solar:clipboard-check-bold-duotone" :size="20" class="text-gold" />
                            <div class="flex-1-1">
                                <div class="font-weight-bold">{{ task.title }}</div>
                                <div v-if="task.due_at" class="text-caption text-medium-emphasis">
                                    {{ formatDateTime(task.due_at) }}
                                </div>
                            </div>
                            <AppIcon name="lucide:arrow-right" :size="16" />
                        </a>
                    </div>
                </AppCard>
            </v-col>

            <!-- Enrolled Programs -->
            <v-col cols="12" lg="5">
                <AppCard
                    :title="t('dashboard.my_programs')"
                    icon="solar:book-bold-duotone"
                    class="h-100"
                >
                    <EmptyState
                        v-if="!enrollments.length"
                        icon="solar:book-bold-duotone"
                        :title="t('dashboard.my_programs_empty')"
                        :action-label="t('dashboard.browse')"
                        @action="router.visit('/programs')"
                    />
                    <div v-else class="af-list-stack">
                        <div
                            v-for="e in enrollments"
                            :key="e.id"
                            class="af-enrol-row"
                        >
                            <div>
                                <div class="font-weight-bold">{{ pick(e.program) }}</div>
                                <div class="text-caption text-medium-emphasis">{{ e.cohort }}</div>
                            </div>
                            <EnrolStatusChip :status="e.status" />
                        </div>
                    </div>
                </AppCard>
            </v-col>
        </v-row>
    </AppShell>
</template>

<style scoped>
.af-dash-hero {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 20px;
    padding: 24px 28px;
    border-radius: var(--af-radius-xl, 22px);
    background: radial-gradient(ellipse at 100% 0%, var(--glow-amber-soft), transparent 65%), var(--af-surface);
    border: 1px solid rgba(229, 169, 60, 0.28);
}
.af-dash-hero__eyebrow {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 4px 10px;
    border-radius: 999px;
    background: rgba(229, 169, 60, 0.14);
    color: var(--af-primary);
    font-size: 0.75rem;
    font-weight: 800;
    text-transform: uppercase;
    margin-block-end: 8px;
}
.af-dash-hero__title {
    font-size: clamp(1.35rem, 2.2vw, 1.85rem);
    font-weight: 800;
    margin: 0 0 4px;
}
.af-dash-hero__subtitle {
    margin: 0;
    color: var(--af-text-secondary, #C2CCD1);
    font-size: 0.95rem;
}
.af-dash-hero__actions {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
}
.af-list-stack {
    display: flex;
    flex-direction: column;
    gap: 10px;
}
.af-enrol-row,
.af-task-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    padding: 12px 14px;
    border-radius: 14px;
    background: var(--af-light-control-bg, rgba(5, 22, 31, 0.5));
    border: 1px solid var(--af-border);
    color: inherit;
    text-decoration: none;
}
</style>
