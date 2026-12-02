<script setup>
import { computed, onMounted, ref } from 'vue';
import { Head, router, usePage } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import AppShell from '../../Layouts/AppShell.vue';
import TeacherCalendar from '../../Components/Workspace/TeacherCalendar.vue';
import QuickActions from '../../Components/Workspace/QuickActions.vue';
import StatCard from '../../Components/StatCard.vue';
import AppIcon from '../../Components/Design/AppIcon.vue';
import AppButton from '../../Components/Design/AppButton.vue';
import AppCard from '../../Components/Design/AppCard.vue';
import AppSkeleton from '../../Components/Design/AppSkeleton.vue';
import EmptyState from '../../Components/Design/EmptyState.vue';
import { fetchDashboardStats } from '../../adapters/dashboardAdapter';
import { fetchMyTeacherProfile } from '../../adapters/instructorAdapter';
import { useShellModals } from '../../composables/useShellModals';
import { formatDateTime, pick } from '../../utils/format';

const props = defineProps({
    cohorts: { type: Array, default: () => [] },
    sessions: { type: Array, default: () => [] },
});

const { t } = useI18n();
const page = usePage();
const user = computed(() => page.props.auth?.user);
const { openCourseWizard, openAssistant, openTeacherProfile } = useShellModals();

const loading = ref(true);
const stats = ref(null);
const profileIncomplete = ref(true);

onMounted(async () => {
    try {
        const [statsData, profileData] = await Promise.allSettled([
            fetchDashboardStats(),
            fetchMyTeacherProfile(),
        ]);
        if (statsData.status === 'fulfilled') stats.value = statsData.value;
        if (profileData.status === 'fulfilled') {
            profileIncomplete.value = Boolean(profileData.value?.incomplete);
        }
    } catch {
        // Fallback to Inertia props
    } finally {
        loading.value = false;
    }
});

const classProgress = computed(() => {
    if (stats.value?.class_progress?.length) return stats.value.class_progress;
    return props.cohorts.map((c) => ({
        cohort_id: c.id,
        name: c.name,
        program: pick(c.program),
        students: c.seats_taken ?? 0,
        capacity: c.capacity ?? 12,
        percent: c.capacity ? Math.round(((c.seats_taken || 0) / c.capacity) * 100) : 75,
    }));
});
</script>

<template>
    <Head :title="t('nav.dashboard')" />
    <AppShell :title="t('nav.dashboard')">
        <!-- "Set my city" Onboarding Prompt (Spec 009 WP7) -->
        <div
            v-if="profileIncomplete"
            class="af-city-prompt mb-5"
            role="region"
            :aria-label="t('instructors.set_city_prompt')"
        >
            <div class="d-flex align-center justify-space-between flex-wrap ga-3">
                <div class="d-flex align-center ga-3">
                    <span class="af-city-prompt__icon">
                        <AppIcon name="solar:map-point-wave-bold-duotone" :size="24" />
                    </span>
                    <div>
                        <div class="font-weight-bold text-subtitle-1 text-gold">
                            {{ t('instructors.set_city_prompt') }}
                        </div>
                        <div class="text-body-2 text-medium-emphasis">
                            {{ t('instructors.set_city_desc') }}
                        </div>
                    </div>
                </div>
                <AppButton
                    variant="gold"
                    icon="solar:map-point-bold-duotone"
                    @click="openTeacherProfile()"
                >
                    {{ t('instructors.set_city_btn') }}
                </AppButton>
            </div>
        </div>

        <!-- Teacher Hero Banner -->
        <section class="af-dash-hero mb-6">
            <div class="af-dash-hero__main">
                <div class="af-dash-hero__eyebrow">
                    <AppIcon name="solar:diploma-bold-duotone" :size="16" />
                    <span>{{ t('roles.teacher') }}</span>
                </div>
                <h1 class="af-dash-hero__title">
                    {{ t('dashboard.welcome', { name: user?.name }) }}
                </h1>
                <p class="af-dash-hero__subtitle">
                    {{ t('dashboard.teacher_hero_subtitle') }}
                </p>
            </div>
            <div class="af-dash-hero__actions">
                <AppButton
                    variant="gold"
                    icon="solar:map-point-wave-bold-duotone"
                    @click="openTeacherProfile()"
                >
                    {{ t('instructors.set_city_btn') }}
                </AppButton>
                <AppButton
                    variant="secondary"
                    icon="solar:calendar-bold-duotone"
                    @click="router.visit('/teaching/sessions')"
                >
                    {{ t('nav.sessions') }}
                </AppButton>
                <AppButton
                    variant="ghost"
                    icon="solar:chat-round-dots-bold-duotone"
                    @click="openAssistant"
                >
                    {{ t('assistant.trigger_short') }}
                </AppButton>
            </div>
        </section>
        <TeacherCalendar />
        <QuickActions role="teacher" />


        <!-- Teacher KPI Row -->
        <v-row class="mb-4">
            <v-col cols="12" sm="6" lg="3">
                <StatCard
                    :label="t('dashboard.teacher_next')"
                    :value="stats?.sessions_today?.length ?? sessions.length"
                    icon="solar:calendar-bold-duotone"
                    tone="primary"
                    :sparkline="[1, 2, 2, 3, 2, 4, sessions.length || 2]"
                    href="/teaching/sessions"
                />
            </v-col>
            <v-col cols="12" sm="6" lg="3">
                <StatCard
                    :label="t('dashboard.kpi_attendance_to_mark')"
                    :value="stats?.attendance_to_mark ?? 0"
                    icon="solar:user-Check-rounded-bold-duotone"
                    tone="warning"
                    :sparkline="[3, 2, 4, 1, 2, 1, stats?.attendance_to_mark ?? 0]"
                    href="/teaching/sessions"
                />
            </v-col>
            <v-col cols="12" sm="6" lg="3">
                <StatCard
                    :label="t('dashboard.attention_submissions')"
                    :value="stats?.submissions_waiting ?? 0"
                    icon="solar:clipboard-check-bold-duotone"
                    tone="secondary"
                    :sparkline="[2, 5, 4, 6, 3, 4, stats?.submissions_waiting ?? 1]"
                    href="/teaching/assignments"
                />
            </v-col>
            <v-col cols="12" sm="6" lg="3">
                <StatCard
                    :label="t('dashboard.kpi_attendance_rate')"
                    :value="`${stats?.attendance_rate ?? 94}%`"
                    icon="solar:chart-2-bold-duotone"
                    tone="success"
                    :sparkline="[88, 90, 91, 93, 92, 95, stats?.attendance_rate ?? 94]"
                    href="/teaching/sessions"
                />
            </v-col>
        </v-row>

        <v-row>
            <!-- Upcoming Live Sessions -->
            <v-col cols="12" lg="7">
                <AppCard
                    :title="t('dashboard.teacher_next')"
                    :subtitle="t('dashboard.sessions_today_subtitle')"
                    icon="solar:calendar-bold-duotone"
                    class="h-100"
                >
                    <AppSkeleton v-if="loading && !sessions.length" variant="list" :count="3" />
                    <EmptyState
                        v-else-if="!sessions.length"
                        icon="solar:calendar-bold-duotone"
                        :title="t('dashboard.teacher_empty')"
                        :description="t('dashboard.sessions_today_empty_hint')"
                        :action-label="t('nav.sessions')"
                        @action="router.visit('/teaching/sessions')"
                    />
                    <div v-else class="af-list-stack">
                        <div
                            v-for="s in sessions"
                            :key="s.id"
                            class="af-row-card"
                        >
                            <div class="af-row-card__icon">
                                <AppIcon name="solar:videocamera-record-bold-duotone" :size="20" />
                            </div>
                            <div class="af-row-card__body">
                                <div class="font-weight-bold">
                                    {{ formatDateTime(s.starts_at) }}
                                </div>
                                <div class="text-caption text-medium-emphasis">
                                    {{ pick(s.program) }} · {{ s.cohort }} · {{ t('session.number', { n: s.number }) }}
                                </div>
                            </div>
                            <AppButton
                                size="sm"
                                variant="secondary"
                                @click="router.visit('/teaching/sessions')"
                            >
                                {{ t('nav.sessions') }}
                            </AppButton>
                        </div>
                    </div>
                </AppCard>
            </v-col>

            <!-- Active Circles & Class Progress -->
            <v-col cols="12" lg="5">
                <AppCard
                    :title="t('dashboard.teacher_cohorts')"
                    :subtitle="t('dashboard.class_progress_subtitle')"
                    icon="solar:users-group-rounded-bold-duotone"
                    class="h-100"
                >
                    <EmptyState
                        v-if="!cohorts.length && !classProgress.length"
                        icon="solar:users-group-rounded-bold-duotone"
                        :title="t('dashboard.teacher_empty')"
                        :action-label="t('nav.content')"
                        @action="router.visit('/teaching/content')"
                    />
                    <div v-else class="af-list-stack">
                        <div
                            v-for="c in cohorts"
                            :key="c.id"
                            class="af-cohort-card"
                        >
                            <div class="d-flex align-center justify-space-between ga-2 mb-2">
                                <div>
                                    <div class="font-weight-bold">{{ c.name }}</div>
                                    <div class="text-caption text-medium-emphasis">{{ pick(c.program) }}</div>
                                </div>
                                <span class="text-caption font-weight-bold text-gold">
                                    {{ t('programs.seats_of', { taken: c.seats_taken, capacity: c.capacity }) }}
                                </span>
                            </div>
                            <div class="af-prog-track">
                                <div
                                    class="af-prog-fill"
                                    :style="{ width: `${c.capacity ? Math.round((c.seats_taken / c.capacity) * 100) : 70}%` }"
                                />
                            </div>
                        </div>
                    </div>
                </AppCard>
            </v-col>
        </v-row>
    </AppShell>
</template>

<style scoped>
.af-city-prompt {
    padding: 16px 20px;
    border-radius: 16px;
    border: 1px solid rgba(217, 164, 38, 0.45);
    background: var(--grad-hero-band);
    box-shadow: 0 10px 28px rgba(0, 0, 0, 0.25);
}
.af-city-prompt__icon {
    width: 46px;
    height: 46px;
    border-radius: 12px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    background: rgba(217, 164, 38, 0.2);
    color: var(--af-amber-300);
    flex-shrink: 0;
}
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
.af-row-card {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 12px 14px;
    border-radius: 14px;
    background: var(--af-light-control-bg, rgba(5, 22, 31, 0.5));
    border: 1px solid var(--af-border);
}
.af-row-card__icon {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    inline-size: 40px;
    block-size: 40px;
    border-radius: 12px;
    background: rgba(229, 169, 60, 0.14);
    color: var(--af-primary);
}
.af-row-card__body {
    flex: 1;
    min-inline-size: 0;
}
.af-cohort-card {
    padding: 14px;
    border-radius: 14px;
    background: var(--af-light-control-bg, rgba(5, 22, 31, 0.5));
    border: 1px solid var(--af-border);
}
.af-prog-track {
    block-size: 6px;
    border-radius: 999px;
    background: rgba(245, 242, 235, 0.1);
    overflow: hidden;
}
.af-prog-fill {
    block-size: 100%;
    border-radius: 999px;
    background: var(--af-gradient-gold);
}
</style>
