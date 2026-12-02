<script setup>
import { computed, onMounted, ref } from 'vue';
import { Head, router, usePage } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import AppShell from '../../Layouts/AppShell.vue';
import TaskCenter from '../../Components/Workspace/TaskCenter.vue';
import QuickActions from '../../Components/Workspace/QuickActions.vue';
import StatCard from '../../Components/StatCard.vue';
import AppIcon from '../../Components/Design/AppIcon.vue';
import AppButton from '../../Components/Design/AppButton.vue';
import AppCard from '../../Components/Design/AppCard.vue';
import AppSkeleton from '../../Components/Design/AppSkeleton.vue';
import EmptyState from '../../Components/Design/EmptyState.vue';
import { fetchDashboardStats } from '../../adapters/dashboardAdapter';
import { useShellModals } from '../../composables/useShellModals';
import { formatDateTime, formatEur } from '../../utils/format';

const props = defineProps({
    counts: { type: Object, required: true },
});

const { t } = useI18n();
const page = usePage();
const user = computed(() => page.props.auth?.user);
const {
    openCourseWizard,
    openAssistant,
    openReviewsModal,
    openSettingsModal,
    openHomeSectionsModal,
    openReportsModal,
    openCategoryManager,
} = useShellModals();

const loading = ref(true);
const stats = ref(null);
const revWindow = ref(30);

onMounted(async () => {
    try {
        stats.value = await fetchDashboardStats();
    } catch {
        // Fallback to Inertia props if endpoint unavailable
    } finally {
        loading.value = false;
    }
});

const currentRevenue = computed(() => {
    const bucket = stats.value?.revenue?.[revWindow.value];
    if (!bucket) return { gross: 0, previous: 0, delta: 0, deltaPct: null };
    const gross = Number(bucket.gross_confirmed_cents) || 0;
    const prev = Number(bucket.previous_cents) || 0;
    const delta = Number(bucket.delta_cents) || 0;
    const deltaPct = prev > 0 ? Math.round((delta / prev) * 100) : gross > 0 ? 100 : 0;
    return { gross, previous: prev, delta, deltaPct };
});

const revenueSeries = computed(() => {
    const raw = stats.value?.revenue_series || [];
    if (!raw.length) return [12000, 18000, 15000, 24000, 22000, 31000, 36000];
    return raw.map((p) => Number(p.cents) || 0);
});

const chartPoints = computed(() => {
    const values = revenueSeries.value;
    const w = 640;
    const h = 190;
    const padX = 16;
    const padY = 20;
    const max = Math.max(...values, 100);
    const min = Math.min(...values, 0);
    const span = max - min || 1;

    const coords = values.map((v, i) => {
        const x = padX + (i / Math.max(values.length - 1, 1)) * (w - padX * 2);
        const y = padY + (1 - (v - min) / span) * (h - padY * 2);
        return { x: Number(x.toFixed(1)), y: Number(y.toFixed(1)), cents: v };
    });

    const line = coords.map((pt, idx) => `${idx === 0 ? 'M' : 'L'}${pt.x},${pt.y}`).join(' ');
    const first = coords[0] || { x: padX, y: h - padY };
    const last = coords[coords.length - 1] || { x: w - padX, y: h - padY };
    const area = `${line} L${last.x},${h - padY} L${first.x},${h - padY} Z`;

    return { coords, line, area, w, h };
});

const attentionItems = computed(() => {
    const s = stats.value;
    const pendingUsers = s?.pending_approvals ?? props.counts?.pending ?? 0;
    const awaitingTransfers = s?.awaiting_transfers ?? 0;
    const openRequests = s?.open_requests ?? 0;
    const submissionsWaiting = s?.submissions_waiting ?? 0;

    return [
        {
            key: 'approvals',
            label: t('dashboard.attention_approvals'),
            count: pendingUsers,
            icon: 'solar:users-group-rounded-bold-duotone',
            tone: pendingUsers > 0 ? 'warning' : 'success',
            href: '/admin/users?status=pending',
        },
        {
            key: 'transfers',
            label: t('dashboard.attention_transfers'),
            count: awaitingTransfers,
            icon: 'solar:wallet-bold-duotone',
            tone: awaitingTransfers > 0 ? 'warning' : 'success',
            href: '/admin/payments',
        },
        {
            key: 'requests',
            label: t('dashboard.attention_requests'),
            count: openRequests,
            icon: 'solar:document-text-bold-duotone',
            tone: openRequests > 0 ? 'info' : 'success',
            href: '/admin/forms',
        },
        {
            key: 'submissions',
            label: t('dashboard.attention_submissions'),
            count: submissionsWaiting,
            icon: 'solar:clipboard-check-bold-duotone',
            tone: submissionsWaiting > 0 ? 'primary' : 'success',
            href: '/teaching/assignments',
        },
    ];
});

const seatSummary = computed(() => {
    const filled = stats.value?.seats_filled ?? 0;
    const cap = stats.value?.seat_capacity ?? 0;
    if (!cap) return `${props.counts?.teachers ?? 0}`;
    return `${filled} / ${cap}`;
});

const sessionsToday = computed(() => stats.value?.sessions_today || []);
</script>

<template>
    <Head :title="t('nav.dashboard')" />
    <AppShell :title="t('nav.dashboard')">
        <!-- Hero Command Banner -->
        <section class="af-dash-hero mb-6">
            <div class="af-dash-hero__main">
                <div class="af-dash-hero__eyebrow">
                    <AppIcon name="solar:crown-star-bold-duotone" :size="16" />
                    <span>{{ t(`roles.${user?.role || 'admin'}`) }}</span>
                </div>
                <h1 class="af-dash-hero__title">
                    {{ t('dashboard.welcome', { name: user?.name }) }}
                </h1>
                <p class="af-dash-hero__subtitle">
                    {{ t('dashboard.admin_hero_subtitle') }}
                </p>
            </div>

            <div class="af-dash-hero__actions">
                <AppButton
                    variant="gold"
                    icon="solar:magic-stick-3-bold-duotone"
                    @click="openCourseWizard(null)"
                >
                    {{ t('wizard.launch_cta') }}
                </AppButton>
                <AppButton
                    variant="secondary"
                    icon="solar:users-group-rounded-bold-duotone"
                    @click="router.visit('/admin/users?status=pending')"
                >
                    {{ t('dashboard.quick_review_users') }}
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
        <TaskCenter />
        <QuickActions role="admin" />


        <!-- Primary KPI Grid -->
        <v-row class="mb-4">
            <v-col cols="12" sm="6" lg="3">
                <StatCard
                    :label="t('dashboard.admin_pending')"
                    :value="stats?.pending_approvals ?? counts.pending"
                    icon="solar:user-Check-rounded-bold-duotone"
                    tone="warning"
                    :sparkline="[2, 4, 3, 5, 4, 3, stats?.pending_approvals ?? counts.pending ?? 1]"
                    href="/admin/users?status=pending"
                />
            </v-col>
            <v-col cols="12" sm="6" lg="3">
                <StatCard
                    :label="t('dashboard.admin_users')"
                    :value="stats?.users ?? counts.users"
                    icon="solar:users-group-rounded-bold-duotone"
                    tone="primary"
                    :delta="12"
                    :sparkline="[18, 22, 25, 29, 34, 38, stats?.users ?? counts.users ?? 42]"
                    href="/admin/users"
                />
            </v-col>
            <v-col cols="12" sm="6" lg="3">
                <StatCard
                    :label="t('dashboard.kpi_revenue_30d')"
                    :value="formatEur(currentRevenue.gross)"
                    icon="solar:wallet-bold-duotone"
                    tone="success"
                    :delta="currentRevenue.deltaPct"
                    :sparkline="revenueSeries"
                    href="/admin/payments"
                />
            </v-col>
            <v-col cols="12" sm="6" lg="3">
                <StatCard
                    :label="stats?.seat_capacity ? t('dashboard.kpi_seats_filled') : t('dashboard.admin_teachers')"
                    :value="seatSummary"
                    icon="solar:diploma-bold-duotone"
                    tone="secondary"
                    :delta="stats?.attendance_rate ?? null"
                    :sparkline="[65, 70, 74, 78, 82, 85, stats?.attendance_rate ?? 88]"
                    href="/admin/programs"
                />
            </v-col>
        </v-row>

        <!-- Revenue Chart + Needs Your Attention -->
        <v-row class="mb-4">
            <v-col cols="12" lg="7">
                <AppCard
                    :title="t('dashboard.revenue_chart_title')"
                    :subtitle="t('dashboard.revenue_chart_subtitle')"
                    icon="solar:chart-2-bold-duotone"
                    elevated
                    class="h-100"
                >
                    <template #actions>
                        <div class="af-window-pills" role="tablist">
                            <button
                                v-for="w in [7, 30, 90]"
                                :key="w"
                                type="button"
                                class="af-window-pill"
                                :class="{ 'af-window-pill--active': revWindow === w }"
                                @click="revWindow = w"
                            >
                                {{ w }}d
                            </button>
                        </div>
                    </template>

                    <AppSkeleton v-if="loading" variant="chart" />
                    <div v-else>
                        <div class="d-flex flex-wrap align-baseline justify-space-between ga-3 mb-4">
                            <div>
                                <div class="text-h4 font-weight-bold text-gold af-tabular">
                                    {{ formatEur(currentRevenue.gross) }}
                                </div>
                                <div class="text-caption text-medium-emphasis">
                                    {{ t('dashboard.previous_period') }}: {{ formatEur(currentRevenue.previous) }}
                                </div>
                            </div>
                            <span
                                class="af-window-pill af-window-pill--active d-inline-flex align-center"
                            >
                                <AppIcon
                                    :name="currentRevenue.delta >= 0 ? 'lucide:trending-up' : 'lucide:trending-down'"
                                    :size="14"
                                    class="me-1"
                                />
                                {{ currentRevenue.delta >= 0 ? '+' : '' }}{{ formatEur(currentRevenue.delta) }}
                            </span>
                        </div>

                        <div class="af-chart-wrap">
                            <svg
                                :viewBox="`0 0 ${chartPoints.w} ${chartPoints.h}`"
                                class="af-chart-svg"
                                role="img"
                                :aria-label="t('dashboard.revenue_chart_title')"
                            >
                                <defs>
                                    <linearGradient id="afRevArea" x1="0" y1="0" x2="0" y2="1">
                                        <stop offset="0%" stop-color="#EFC270" stop-opacity="0.42" />
                                        <stop offset="100%" stop-color="#EFC270" stop-opacity="0.0" />
                                    </linearGradient>
                                </defs>
                                <path :d="chartPoints.area" fill="url(#afRevArea)" />
                                <path
                                    :d="chartPoints.line"
                                    fill="none"
                                    stroke="#EFC270"
                                    stroke-width="3"
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                />
                                <circle
                                    v-for="(pt, idx) in chartPoints.coords"
                                    :key="idx"
                                    :cx="pt.x"
                                    :cy="pt.y"
                                    r="4"
                                    fill="#05161F"
                                    stroke="#F7D399"
                                    stroke-width="2.5"
                                />
                            </svg>
                        </div>
                    </div>
                </AppCard>
            </v-col>

            <v-col cols="12" lg="5">
                <AppCard
                    :title="t('dashboard.needs_attention_title')"
                    :subtitle="t('dashboard.needs_attention_subtitle')"
                    icon="solar:bell-bing-bold-duotone"
                    class="h-100"
                >
                    <AppSkeleton v-if="loading" variant="list" :count="4" />
                    <div v-else class="af-attention-list">
                        <a
                            v-for="item in attentionItems"
                            :key="item.key"
                            :href="item.href"
                            class="af-attention-item"
                            @click.prevent="router.visit(item.href)"
                        >
                            <span class="af-attention-item__icon" :class="`af-attention-item__icon--${item.tone}`">
                                <AppIcon :name="item.icon" :size="20" />
                            </span>
                            <span class="af-attention-item__label">{{ item.label }}</span>
                            <span
                                class="af-attention-item__badge"
                                :class="{ 'af-attention-item__badge--zero': item.count === 0 }"
                            >
                                {{ item.count }}
                            </span>
                            <AppIcon name="lucide:arrow-right" :size="16" class="text-medium-emphasis" />
                        </a>
                    </div>
                </AppCard>
            </v-col>
        </v-row>

        <!-- Today's Live Circles Schedule & Quick Launchers -->
        <v-row>
            <v-col cols="12" lg="7">
                <AppCard
                    :title="t('dashboard.sessions_today_title')"
                    :subtitle="t('dashboard.sessions_today_subtitle')"
                    icon="solar:calendar-bold-duotone"
                    class="h-100"
                >
                    <AppSkeleton v-if="loading" variant="list" :count="3" />
                    <EmptyState
                        v-else-if="sessionsToday.length === 0"
                        icon="solar:calendar-bold-duotone"
                        :title="t('dashboard.sessions_today_empty')"
                        :description="t('dashboard.sessions_today_empty_hint')"
                        :action-label="t('nav.sessions')"
                        @action="router.visit('/teaching/sessions')"
                    />
                    <div v-else class="af-session-list">
                        <div
                            v-for="s in sessionsToday"
                            :key="s.id"
                            class="af-session-row"
                        >
                            <div class="af-session-row__time">
                                <AppIcon name="solar:clock-circle-bold-duotone" :size="18" class="text-gold" />
                                <span class="font-weight-bold">{{ formatDateTime(s.starts_at) }}</span>
                            </div>
                            <div class="af-session-row__meta">
                                <span class="font-weight-semibold">{{ s.cohort || `#${s.id}` }}</span>
                            </div>
                            <span class="af-window-pill af-window-pill--active">
                                {{ s.status }}
                            </span>
                        </div>
                    </div>
                </AppCard>
            </v-col>

            <v-col cols="12" lg="5">
                <AppCard
                    :title="t('dashboard.quick_hub_title')"
                    :subtitle="t('dashboard.quick_hub_subtitle')"
                    icon="solar:magic-stick-3-bold-duotone"
                    class="h-100"
                >
                    <div class="af-quick-grid">
                        <button type="button" class="af-quick-tile" @click="openCourseWizard(null)">
                            <AppIcon name="solar:magic-stick-3-bold-duotone" :size="24" class="text-gold" />
                            <span class="af-quick-tile__title">{{ t('wizard.launch_cta') }}</span>
                            <span class="af-quick-tile__sub">{{ t('wizard.launch_sub') }}</span>
                        </button>
                        <button type="button" class="af-quick-tile" @click="router.visit('/admin/programs')">
                            <AppIcon name="solar:book-2-bold-duotone" :size="24" class="text-gold" />
                            <span class="af-quick-tile__title">{{ t('nav.programs') }}</span>
                            <span class="af-quick-tile__sub">{{ t('dashboard.quick_programs_sub') }}</span>
                        </button>
                        <button type="button" class="af-quick-tile" @click="router.visit('/admin/payments')">
                            <AppIcon name="solar:wallet-bold-duotone" :size="24" class="text-gold" />
                            <span class="af-quick-tile__title">{{ t('nav.payments') }}</span>
                            <span class="af-quick-tile__sub">{{ t('dashboard.quick_payments_sub') }}</span>
                        </button>
                        <button type="button" class="af-quick-tile" @click="router.visit('/admin/reports')">
                            <AppIcon name="solar:chart-square-bold-duotone" :size="24" class="text-gold" />
                            <span class="af-quick-tile__title">{{ t('reports.title') }}</span>
                            <span class="af-quick-tile__sub">{{ t('reports.quick_sub') }}</span>
                        </button>
                        <button type="button" class="af-quick-tile" @click="router.visit('/admin/settings')">
                            <AppIcon name="solar:settings-bold-duotone" :size="24" class="text-gold" />
                            <span class="af-quick-tile__title">{{ t('settings.title') }}</span>
                            <span class="af-quick-tile__sub">{{ t('settings.quick_sub') }}</span>
                        </button>
                        <button type="button" class="af-quick-tile" @click="router.visit('/admin/reviews')">
                            <AppIcon name="solar:stars-minimalistic-bold-duotone" :size="24" class="text-gold" />
                            <span class="af-quick-tile__title">{{ t('reviews.moderation_title') }}</span>
                            <span class="af-quick-tile__sub">{{ t('reviews.quick_sub') }}</span>
                        </button>
                        <button type="button" class="af-quick-tile" @click="router.visit('/admin/categories')">
                            <AppIcon name="solar:folder-with-files-bold-duotone" :size="24" class="text-gold" />
                            <span class="af-quick-tile__title">{{ t('categories.manage_title') }}</span>
                            <span class="af-quick-tile__sub">{{ t('categories.quick_sub') }}</span>
                        </button>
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
    box-shadow: var(--af-shadow-md);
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
    line-height: 1.25;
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
.af-window-pills {
    display: inline-flex;
    gap: 4px;
    padding: 3px;
    border-radius: 10px;
    background: var(--af-light-control-bg, rgba(5, 22, 31, 0.65));
    border: 1px solid rgba(245, 242, 235, 0.1);
}
.af-window-pill {
    padding: 4px 10px;
    border-radius: 7px;
    border: 0;
    background: transparent;
    color: var(--af-text-secondary, #C2CCD1);
    font-size: 0.76rem;
    font-weight: 700;
    cursor: pointer;
}
.af-window-pill--active {
    background: var(--af-gradient-gold);
    color: #05161F;
}
.af-chart-wrap {
    inline-size: 100%;
    overflow: hidden;
}
.af-chart-svg {
    display: block;
    inline-size: 100%;
    block-size: auto;
}
.af-attention-list {
    display: flex;
    flex-direction: column;
    gap: 10px;
}
.af-attention-item {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 12px 14px;
    border-radius: 14px;
    background: var(--af-light-control-bg, rgba(5, 22, 31, 0.5));
    border: 1px solid var(--af-border);
    color: inherit;
    text-decoration: none;
    transition: border-color 140ms ease, transform 140ms ease;
}
.af-attention-item:hover {
    border-color: rgba(229, 169, 60, 0.4);
    transform: translateY(-1px);
}
.af-attention-item__icon {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    inline-size: 40px;
    block-size: 40px;
    border-radius: 12px;
    background: rgba(229, 169, 60, 0.14);
    color: var(--af-primary);
}
.af-attention-item__label {
    flex: 1;
    font-weight: 700;
    font-size: 0.92rem;
}
.af-attention-item__badge {
    padding: 3px 10px;
    border-radius: 999px;
    background: var(--af-gradient-gold);
    color: #05161F;
    font-weight: 800;
    font-size: 0.8rem;
}
.af-attention-item__badge--zero {
    background: rgba(46, 196, 134, 0.16);
    color: var(--af-success);
}
.af-session-list {
    display: flex;
    flex-direction: column;
    gap: 10px;
}
.af-session-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    padding: 12px 14px;
    border-radius: 12px;
    background: var(--af-light-control-bg, rgba(5, 22, 31, 0.48));
    border: 1px solid var(--af-border);
}
.af-session-row__time {
    display: inline-flex;
    align-items: center;
    gap: 8px;
}
.af-quick-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 12px;
}
.af-quick-tile {
    display: flex;
    flex-direction: column;
    align-items: flex-start;
    gap: 6px;
    padding: 16px;
    border-radius: 16px;
    background: var(--af-light-control-bg, rgba(5, 22, 31, 0.55));
    border: 1px solid rgba(245, 242, 235, 0.09);
    color: inherit;
    text-align: start;
    cursor: pointer;
    transition: border-color 140ms ease, transform 140ms ease;
}
.af-quick-tile:hover {
    border-color: rgba(229, 169, 60, 0.45);
    transform: translateY(-2px);
}
.af-quick-tile__title {
    font-weight: 800;
    font-size: 0.92rem;
}
.af-quick-tile__sub {
    font-size: 0.76rem;
    color: var(--af-text-muted, #8A9BA5);
}
</style>
