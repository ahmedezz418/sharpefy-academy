<script setup>
import { computed, onMounted, ref } from 'vue';
import { Head, router, usePage } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import AppShell from '../../Layouts/AppShell.vue';
import StatCard from '../../Components/StatCard.vue';
import NextSession from '../../Components/NextSession.vue';
import EnrolStatusChip from '../../Components/EnrolStatusChip.vue';
import AppIcon from '../../Components/Design/AppIcon.vue';
import AppButton from '../../Components/Design/AppButton.vue';
import AppCard from '../../Components/Design/AppCard.vue';
import EmptyState from '../../Components/Design/EmptyState.vue';
import { fetchDashboardStats } from '../../adapters/dashboardAdapter';
import { useShellModals } from '../../composables/useShellModals';
import { formatEur, pick } from '../../utils/format';

const props = defineProps({
    children: { type: Number, default: 0 },
    next: { type: Object, default: null },
    enrollments: { type: Array, default: () => [] },
});

const { t } = useI18n();
const page = usePage();
const user = computed(() => page.props.auth?.user);
const { openAssistant } = useShellModals();

const stats = ref(null);
onMounted(async () => {
    try {
        stats.value = await fetchDashboardStats();
    } catch {
        // Fallback to Inertia props
    }
});

const childrenList = computed(() => stats.value?.children || []);
</script>

<template>
    <Head :title="t('nav.dashboard')" />
    <AppShell :title="t('nav.dashboard')">
        <!-- Guardian Hero Banner -->
        <section class="af-dash-hero mb-6">
            <div class="af-dash-hero__main">
                <div class="af-dash-hero__eyebrow">
                    <AppIcon name="solar:users-group-rounded-bold-duotone" :size="16" />
                    <span>{{ t('roles.guardian') }}</span>
                </div>
                <h1 class="af-dash-hero__title">
                    {{ t('dashboard.welcome', { name: user?.name }) }}
                </h1>
                <p class="af-dash-hero__subtitle">{{ t('dashboard.guardian_intro') }}</p>
            </div>
            <div class="af-dash-hero__actions">
                <AppButton
                    variant="gold"
                    icon="solar:users-group-rounded-bold-duotone"
                    @click="router.visit('/guardian/children')"
                >
                    {{ t('nav.children') }}
                </AppButton>
                <AppButton
                    variant="secondary"
                    icon="solar:bill-list-bold-duotone"
                    @click="router.visit('/billing')"
                >
                    {{ t('nav.billing') }}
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

        <!-- Guardian KPI Row -->
        <v-row class="mb-4">
            <v-col cols="12" sm="4">
                <StatCard
                    :label="t('nav.children')"
                    :value="childrenList.length || children"
                    icon="solar:users-group-rounded-bold-duotone"
                    tone="primary"
                    :sparkline="[1, 1, 2, childrenList.length || children || 1]"
                    href="/guardian/children"
                />
            </v-col>
            <v-col cols="12" sm="4">
                <StatCard
                    :label="t('dashboard.children_enrollments')"
                    :value="enrollments.length"
                    icon="solar:book-2-bold-duotone"
                    tone="secondary"
                    :sparkline="[1, 2, 2, enrollments.length || 1]"
                    href="/learning"
                />
            </v-col>
            <v-col cols="12" sm="4">
                <StatCard
                    :label="t('nav.billing')"
                    :value="formatEur(stats?.amount_due_cents ?? 0)"
                    icon="solar:wallet-bold-duotone"
                    :tone="(stats?.invoices_due ?? 0) > 0 ? 'warning' : 'success'"
                    :sparkline="[0, 0, stats?.amount_due_cents ?? 0]"
                    href="/billing"
                />
            </v-col>
        </v-row>

        <v-row>
            <v-col cols="12" lg="7">
                <AppCard
                    :title="t('dashboard.next_session')"
                    icon="solar:videocamera-record-bold-duotone"
                    elevated
                    class="mb-4"
                >
                    <NextSession
                        v-if="next?.next"
                        :session="{ ...next.next, program: `${next.student} · ${pick(next.program)}` }"
                        :label="t('dashboard.next_session')"
                    />
                    <EmptyState
                        v-else
                        icon="solar:calendar-bold-duotone"
                        :title="t('dashboard.next_session')"
                        :description="children ? t('dashboard.next_session_empty') : t('dashboard.guardian_intro')"
                        :action-label="children ? t('dashboard.browse') : t('dashboard.guardian_add')"
                        @action="router.visit(children ? '/programs' : '/guardian/children')"
                    />
                </AppCard>

                <!-- Per-Child Progress Summary -->
                <AppCard
                    v-if="childrenList.length > 0"
                    :title="t('nav.children')"
                    icon="solar:users-group-rounded-bold-duotone"
                >
                    <div class="af-list-stack">
                        <div
                            v-for="child in childrenList"
                            :key="child.id"
                            class="af-child-row"
                        >
                            <div class="d-flex align-center justify-space-between mb-2">
                                <span class="font-weight-bold">{{ child.name }}</span>
                                <span class="text-caption text-gold font-weight-bold">
                                    {{ child.stats?.progress?.percent ?? 0 }}%
                                </span>
                            </div>
                            <div class="af-prog-track">
                                <div
                                    class="af-prog-fill"
                                    :style="{ width: `${child.stats?.progress?.percent ?? 0}%` }"
                                />
                            </div>
                        </div>
                    </div>
                </AppCard>
            </v-col>

            <v-col cols="12" lg="5">
                <AppCard
                    :title="t('dashboard.children_enrollments')"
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
                                <div class="font-weight-bold">{{ e.student }}</div>
                                <div class="text-caption text-medium-emphasis">
                                    {{ pick(e.program) }} · {{ e.cohort }}
                                </div>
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
    background: var(--grad-hero-band);
    border: 1px solid rgba(229, 169, 60, 0.28);
}
.af-dash-hero__eyebrow {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 4px 10px;
    border-radius: 999px;
    background: rgba(229, 169, 60, 0.14);
    color: var(--af-amber-300, #EFC270);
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
.af-child-row {
    padding: 12px 14px;
    border-radius: 14px;
    background: var(--af-light-control-bg, rgba(5, 22, 31, 0.5));
    border: 1px solid var(--af-border);
}
.af-enrol-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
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
