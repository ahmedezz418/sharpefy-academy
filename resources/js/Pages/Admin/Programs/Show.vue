<script setup>
import { ref } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import ReadinessChecklist from '../../../Components/Workspace/ReadinessChecklist.vue';
import AppShell from '../../../Layouts/AppShell.vue';
import StateChip from '../../../Components/StateChip.vue';
import AppButton from '../../../Components/Design/AppButton.vue';
import AppCard from '../../../Components/Design/AppCard.vue';
import AppChip from '../../../Components/Design/AppChip.vue';
import AppIcon from '../../../Components/Design/AppIcon.vue';
import { useShellModals } from '../../../composables/useShellModals';
import { formatDate, pick } from '../../../utils/format';
import { formatMoney } from '../../../utils/money';

const props = defineProps({
    program: { type: Object, required: true },
    cohorts: { type: Array, default: () => [] },
    plans: { type: Array, default: () => [] },
    teachers: { type: Array, default: () => [] },
    readiness: { type: Object, default: null },
    categories: { type: Array, default: () => [] },
    membership_plans: { type: Array, default: () => [] },
    timezones: { type: Array, default: () => [] },
});
const { t } = useI18n();
const discovery = useForm({ category_id: props.program.category_id ?? null, cover: null });
const saveDiscovery = () => discovery.post(`/admin/programs/${props.program.id}/discovery`, { forceFormData: true, preserveScroll: true, onSuccess: () => discovery.reset('cover') });
const bundle = useForm({ tier: props.program.membership_tier ?? null });
const saveBundle = () => bundle.put(`/admin/memberships/programs/${props.program.id}`, { preserveScroll: true });
const { openCourseWizard } = useShellModals();

const form = useForm({
    titles: { ar: '', en: '', fr: '', ...props.program.titles },
    descriptions: { ar: '', en: '', fr: '', ...props.program.descriptions },
    waitlist_only: props.program.waitlist_only,
});
const save = () => form.put(`/admin/programs/${props.program.id}`, { preserveScroll: true });
const moveTo = (state) => router.post(`/admin/programs/${props.program.id}/state`, { state }, { preserveScroll: true });

// Duplicating legacy course into Course Studio draft
const duplicating = ref(false);
function duplicateIntoStudio() {
    duplicating.value = true;
    router.post(`/admin/course-builder/${props.program.id}/duplicate`, {}, {
        preserveScroll: true,
        onFinish: () => { duplicating.value = false; },
    });
}

// Unit accordion open state
const expandedUnits = ref(props.program.units ? props.program.units.map((_, i) => i === 0) : []);
function toggleUnit(i) {
    expandedUnits.value[i] = !expandedUnits.value[i];
}

const dialog = ref(false);
const cohort = useForm({
    name: '', teacher_id: null, junior_only: false, capacity: 6, timezone: 'Europe/Paris', weekdays: [1], start_time: '18:00',
    start_date: new Date(Date.now() + 7 * 864e5).toISOString().slice(0, 10),
});
const addCohort = () => cohort.post(`/admin/programs/${props.program.id}/cohorts`, { onSuccess: () => (dialog.value = false) });
const weekdays = [1, 2, 3, 4, 5, 6, 7];

// Plans carry the price. Editing one reuses the same dialog as adding one.
const planDialog = ref(false);
const editingPlan = ref(null);
const planForm = useForm({ name: { ar: '', en: '', fr: '' }, price: '', sessions_per_month: 4, group_size: 6, active: true });
function openPlan(plan = null) {
    editingPlan.value = plan;
    planForm.clearErrors();
    planForm.name = { ar: '', en: '', fr: '', ...(plan?.names ?? {}) };
    planForm.price = plan?.price_cents != null ? (plan.price_cents / 100).toFixed(2) : '';
    planForm.sessions_per_month = plan?.sessions_per_month ?? 4;
    planForm.group_size = plan?.group_size ?? 6;
    planForm.active = plan?.active ?? true;
    planDialog.value = true;
}
function savePlan() {
    const done = { preserveScroll: true, onSuccess: () => (planDialog.value = false) };
    editingPlan.value ? planForm.put(`/admin/plans/${editingPlan.value.id}`, done) : planForm.post(`/admin/programs/${props.program.id}/plans`, done);
}
</script>

<template>
    <Head :title="pick(program.titles)" />
    <AppShell :title="program.code">
        <!-- Top Title & Quick Actions -->
        <div class="d-flex align-start justify-space-between flex-wrap ga-3 mb-3">
            <div class="min-w-0">
                <div class="text-caption text-medium-emphasis mb-1" dir="ltr" style="text-align: start">
                    {{ program.code }} · {{ program.department }}
                </div>
                <h1 class="text-h5 font-weight-bold text-wrap mb-1" style="line-height: 1.4">
                    {{ pick(program.titles) }}
                </h1>
                <div class="d-flex align-center flex-wrap ga-2 text-body-2 text-medium-emphasis">
                    <span>{{ program.level }}</span>
                    <span>·</span>
                    <span>{{ program.age_range }}</span>
                    <span>·</span>
                    <span>{{ t('learner.meta', { sessions: program.sessions_count, minutes: program.minutes_per_session }) }}</span>
                    <template v-if="program.prerequisites && program.prerequisites.length">
                        <span>·</span>
                        <span class="text-amber-lighten-2">{{ t('programs.prereq') }}: {{ program.prerequisites.join(', ') }}</span>
                    </template>
                </div>
            </div>
            <div class="d-flex align-center flex-wrap ga-2">
                <AppButton
                    variant="gold"
                    size="md"
                    icon="solar:magic-stick-3-bold-duotone"
                    @click="program.builder_managed ? openCourseWizard(program.id) : router.visit(`/teaching/content/${program.id}`)"
                >
                    {{ program.builder_managed ? t('wizard.open_btn') : t('workspace.edit_content') }}
                </AppButton>
                <StateChip :state="program.state" />
            </div>
        </div>

        <nav class="ops-section-nav" :aria-label="t('workspace.course_sections')">
            <a href="#course-details">{{ t('workspace.course_details') }}</a>
            <a href="#course-state">{{ t('programs.state') }}</a>
            <a href="#course-plans">{{ t('plans.title') }}</a>
            <a href="#course-cohorts">{{ t('programs.cohorts_title') }}</a>
            <a href="#course-membership">{{ t('workspace.bundle') }}</a>
        </nav>
        <div class="ops-course-summary">
            <div><span>{{ t('programs.sessions') }}</span><strong>{{ program.sessions_count }}</strong></div>
            <div><span>{{ t('programs.cohorts') }}</span><strong>{{ cohorts.length }}</strong></div>
            <div><span>{{ t('plans.title') }}</span><strong>{{ plans.length }}</strong></div>
            <div><span>{{ t('common.status') }}</span><StateChip :state="program.state"/></div>
        </div>
        <section v-if="readiness" id="course-readiness" class="flow-panel"><ReadinessChecklist :readiness="readiness"/></section>
        <section id="course-content-tools" class="flow-panel">
            <div id="course-discovery"><h2>{{t('ops.discovery')}}</h2>
                <AppButton v-if="program.builder_managed" class="mt-4" @click="openCourseWizard(program.id)">{{t('wizard.open_btn')}}</AppButton>
                <v-form v-else @submit.prevent="saveDiscovery" class="flow-discovery-form">
                    <v-select v-model="discovery.category_id" :items="categories.map(c=>({value:c.id,title:c.name}))" :label="t('workspace.category')" clearable variant="outlined" :error-messages="discovery.errors.category_id"/>
                    <label>{{t('ops.cover')}}<input type="file" accept="image/jpeg,image/png,image/webp" @change="discovery.cover=$event.target.files[0]??null"/></label><p class="flow-caption">{{t('ops.cover_note')}}</p><p v-if="discovery.errors.cover" role="alert">{{discovery.errors.cover}}</p><AppButton type="submit" :loading="discovery.processing">{{t('common.save')}}</AppButton>
                </v-form>
            </div>
        </section>
        <section id="course-membership" class="ops-membership-editor">
            <div><h2>{{ t('workspace.course_membership') }}</h2><p>{{ t('workspace.courses_note') }}</p></div>
            <form @submit.prevent="saveBundle">
                <v-select v-model="bundle.tier" :items="[{value:null,title:t('workspace.no_bundle')},...membership_plans.map(p=>({value:p.tier,title:`${p.name} · €${p.price_cents/100}`}))]" :label="t('workspace.bundle')" :error-messages="bundle.errors.tier" hide-details="auto" variant="outlined" density="comfortable"/>
                <AppButton type="submit" :loading="bundle.processing">{{ t('common.save') }}</AppButton>
            </form>
        </section>
        <!-- Studio Parity Notice Banner -->
        <AppCard elevation="tier-1" class="pa-4 mb-5 af-studio-banner">
            <div class="d-flex align-center justify-space-between flex-wrap ga-3">
                <div class="d-flex align-start ga-3 min-w-0">
                    <div class="af-studio-icon">
                        <AppIcon name="solar:clapperboard-edit-bold-duotone" size="24" class="text-gold-400" />
                    </div>
                    <div>
                        <div class="font-weight-bold text-subtitle-1 mb-1">
                            {{ t('wizard.title') }} (7-Tab Rocket LMS Parity)
                        </div>
                        <div class="text-caption text-medium-emphasis">
                            {{ t('studio.banner_desc', 'Use the full Course Studio for Rocket-LMS complete curriculum (units, lessons, video/file attachments, outcomes, FAQs, SEO, and live cohorts).') }}
                        </div>
                    </div>
                </div>
                <div class="d-flex align-center ga-2">
                    <AppButton
                        variant="gold"
                        size="sm"
                        icon="solar:clapperboard-edit-bold-duotone"
                        @click="openCourseWizard(program.id)"
                    >
                        {{ t('wizard.open_btn') }}
                    </AppButton>
                    <AppButton
                        v-if="!program.managed"
                        variant="secondary"
                        size="sm"
                        icon="solar:copy-bold-duotone"
                        :loading="duplicating"
                        @click="duplicateIntoStudio"
                    >
                        {{ t('studio.duplicate_draft', 'Duplicate into Studio Draft') }}
                    </AppButton>
                </div>
            </div>
        </AppCard>

        <v-row>
            <v-col cols="12" lg="7">
                <!-- Program Details Card (Trilingual Titles & Descriptions) -->
                <AppCard id="course-details" elevation="tier-1" class="pa-5 pa-sm-6 mb-4">
                    <h2 class="text-h6 font-weight-bold mb-1">{{ t('programs.details') }}</h2>
                    <p class="text-body-2 text-medium-emphasis mb-4">{{ t('programs.title_note') }}</p>
                    <v-form @submit.prevent="save">
                        <v-text-field
                            v-model="form.titles.ar"
                            :label="`${t('programs.title_field')} (العربية)`"
                            :error-messages="form.errors['titles.ar']"
                            class="mb-2"
                        />
                        <v-text-field
                            v-model="form.titles.en"
                            :label="`${t('programs.title_field')} (English)`"
                            dir="ltr"
                            class="mb-2"
                        />
                        <v-text-field
                            v-model="form.titles.fr"
                            :label="`${t('programs.title_field')} (Français)`"
                            dir="ltr"
                            class="mb-2"
                        />
                        <v-textarea
                            v-model="form.descriptions.ar"
                            :label="`${t('programs.description')} (العربية)`"
                            rows="4"
                            auto-grow
                            class="mb-2"
                        />
                        <v-textarea
                            v-model="form.descriptions.en"
                            :label="`${t('programs.description')} (English)`"
                            dir="ltr"
                            rows="3"
                            auto-grow
                            class="mb-2"
                        />
                        <v-textarea
                            v-model="form.descriptions.fr"
                            :label="`${t('programs.description')} (Français)`"
                            dir="ltr"
                            rows="3"
                            auto-grow
                            class="mb-2"
                        />
                        <v-switch
                            v-model="form.waitlist_only"
                            color="primary"
                            inset
                            :label="t('programs.waitlist_only')"
                            :hint="t('programs.waitlist_only_help')"
                            persistent-hint
                            class="mb-4"
                        />
                        <div class="d-flex justify-end">
                            <AppButton
                                type="submit"
                                variant="gold"
                                :loading="form.processing"
                            >
                                {{ t('common.save') }}
                            </AppButton>
                        </div>
                    </v-form>
                </AppCard>

                <!-- Units & Lessons (Robust Custom Accordion, Zero Vuetify Expansion Glitches) -->
                <AppCard v-if="program.units && program.units.length" elevation="tier-1" class="pa-5 pa-sm-6 mb-4">
                    <div class="d-flex align-center justify-space-between mb-4">
                        <div>
                            <h2 class="text-h6 font-weight-bold">{{ t('programs.units') }}</h2>
                            <span class="text-caption text-medium-emphasis">
                                {{ program.units.length }} {{ t('course.units_count', 'units') }}
                            </span>
                        </div>
                        <AppButton
                            variant="secondary"
                            size="sm"
                            icon="solar:clapperboard-edit-bold-duotone"
                            @click="openCourseWizard(program.id)"
                        >
                            {{ t('studio.edit_curriculum', 'Edit in Studio') }}
                        </AppButton>
                    </div>

                    <div class="af-unit-list d-flex flex-column ga-3">
                        <div
                            v-for="(u, i) in program.units"
                            :key="i"
                            class="af-unit-box"
                        >
                            <!-- Unit Header -->
                            <button
                                type="button"
                                class="af-unit-toggle"
                                @click="toggleUnit(i)"
                                :aria-expanded="expandedUnits[i]"
                            >
                                <div class="d-flex align-center ga-2 min-w-0">
                                    <div class="af-unit-badge">
                                        <AppIcon name="solar:book-bookmark-bold-duotone" size="18" class="text-gold-400" />
                                    </div>
                                    <span class="font-weight-bold text-subtitle-1 text-wrap text-start">
                                        {{ u.title }}
                                    </span>
                                </div>
                                <div class="d-flex align-center ga-2 flex-shrink-0">
                                    <AppChip size="xs" variant="neutral">
                                        {{ u.lessons ? u.lessons.length : 0 }} {{ t('course.lessons_count', 'lessons') }}
                                    </AppChip>
                                    <AppIcon
                                        :name="expandedUnits[i] ? 'solar:alt-arrow-up-bold' : 'solar:alt-arrow-down-bold'"
                                        size="18"
                                        class="text-medium-emphasis af-unit-arrow"
                                    />
                                </div>
                            </button>

                            <!-- Unit Lessons Body -->
                            <div v-show="expandedUnits[i]" class="af-unit-lessons pa-4">
                                <div
                                    v-for="(l, j) in (u.lessons || [])"
                                    :key="j"
                                    class="af-lesson-item pa-3 mb-2 rounded-lg"
                                >
                                    <div class="d-flex align-center justify-space-between mb-1">
                                        <div class="d-flex align-center ga-2">
                                            <AppIcon name="solar:document-text-bold-duotone" size="16" class="text-gold-400" />
                                            <span class="font-weight-medium text-body-2">{{ l.title }}</span>
                                        </div>
                                        <AppChip v-if="l.duration_minutes" size="xs" variant="neutral">
                                            {{ l.duration_minutes }} {{ t('common.min', 'm') }}
                                        </AppChip>
                                    </div>
                                    <div
                                        v-if="l.content"
                                        class="text-caption text-medium-emphasis mt-1"
                                        style="white-space: pre-line; line-height: 1.6"
                                    >
                                        {{ l.content }}
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </AppCard>
            </v-col>

            <v-col cols="12" lg="5">
                <!-- Program State Card -->
                <AppCard id="course-state" elevation="tier-1" class="pa-5 pa-sm-6 mb-4">
                    <h2 class="text-h6 font-weight-bold mb-3">{{ t('programs.state') }}</h2>
                    <p v-if="!program.next_states.length" class="text-body-2 text-medium-emphasis">
                        {{ t('programs.no_moves') }}
                    </p>
                    <div class="d-flex flex-column ga-2">
                        <AppButton
                            v-for="s in program.next_states"
                            :key="s"
                            variant="secondary"
                            block
                            @click="moveTo(s)"
                        >
                            {{ t('programs.move_to', { state: t(`state.${s}`) }) }}
                        </AppButton>
                    </div>
                    <div v-if="form.errors.state" class="text-error text-body-2 mt-2" role="alert">
                        {{ form.errors.state }}
                    </div>
                </AppCard>

                <!-- Plans & Pricing Card -->
                <AppCard id="course-plans" elevation="tier-1" class="pa-5 pa-sm-6 mb-4">
                    <div class="d-flex align-center justify-space-between mb-2">
                        <h2 class="text-h6 font-weight-bold">{{ t('plans.title') }}</h2>
                        <AppButton
                            variant="gold"
                            size="sm"
                            icon="solar:add-circle-bold-duotone"
                            @click="openPlan()"
                        >
                            {{ t('plans.add') }}
                        </AppButton>
                    </div>
                    <p class="text-body-2 text-medium-emphasis mb-3">{{ t('plans.help') }}</p>
                    <p v-if="!plans.length" class="text-body-2 text-medium-emphasis">{{ t('plans.empty') }}</p>
                    <div v-else class="d-flex flex-column ga-2">
                        <div
                            v-for="pl in plans"
                            :key="pl.id"
                            class="af-plan-row pa-3 rounded-lg d-flex align-center justify-space-between"
                            @click="openPlan(pl)"
                            role="button"
                            tabindex="0"
                        >
                            <div class="min-w-0">
                                <div class="font-weight-medium text-subtitle-2 text-wrap">{{ pick(pl.names) }}</div>
                                <div class="text-caption text-medium-emphasis">
                                    {{ pl.price_cents ? formatMoney(pl.price_cents) : t('plans.no_price') }} · {{ pl.sessions_per_month }} {{ t('plans.sessions') }} · {{ pl.group_size }} {{ t('plans.group') }}
                                </div>
                            </div>
                            <div class="d-flex align-center ga-2 flex-shrink-0">
                                <AppChip v-if="!pl.active" size="xs" variant="neutral">
                                    {{ t('coupons.disable') }}
                                </AppChip>
                                <AppIcon name="solar:pen-new-square-bold-duotone" size="16" class="text-medium-emphasis" />
                            </div>
                        </div>
                    </div>
                </AppCard>

                <!-- Cohorts & Circles Card -->
                <AppCard id="course-cohorts" elevation="tier-1" class="pa-5 pa-sm-6 mb-4">
                    <div class="d-flex align-center justify-space-between mb-2">
                        <h2 class="text-h6 font-weight-bold">{{ t('programs.cohorts_title') }}</h2>
                        <AppButton
                            variant="gold"
                            size="sm"
                            icon="solar:add-circle-bold-duotone"
                            @click="dialog = true"
                        >
                            {{ t('programs.add_cohort') }}
                        </AppButton>
                    </div>
                    <p v-if="!cohorts.length" class="text-body-2 text-medium-emphasis">{{ t('programs.cohorts_empty') }}</p>
                    <div v-else class="d-flex flex-column ga-2">
                        <div
                            v-for="c in cohorts"
                            :key="c.id"
                            class="af-cohort-row pa-3 rounded-lg d-flex align-center justify-space-between"
                            role="button"
                            tabindex="0"
                            @click="router.visit(`/admin/cohorts/${c.id}`)"
                        >
                            <div class="min-w-0">
                                <div class="font-weight-medium text-subtitle-2 text-wrap">{{ c.name }}</div>
                                <div class="text-caption text-medium-emphasis">
                                    {{ c.teacher ?? t('programs.no_teacher') }}
                                </div>
                                <div class="text-caption text-gold-400">
                                    {{ formatDate(c.start_date) }} · {{ t('programs.seats_of', { taken: c.seats_taken, capacity: c.capacity }) }}
                                </div>
                            </div>
                            <AppIcon name="solar:alt-arrow-right-bold" size="16" class="text-medium-emphasis" mirror-in-rtl />
                        </div>
                    </div>
                </AppCard>
            </v-col>
        </v-row>

        <!-- Edit Plan Modal -->
        <v-dialog v-model="planDialog" max-width="480" :fullscreen="$vuetify.display.xs" scrollable>
            <AppCard elevation="tier-2" class="pa-5 pa-sm-6">
                <h2 class="text-h6 font-weight-bold mb-4">{{ editingPlan ? t('plans.title') : t('plans.add') }}</h2>
                <v-form @submit.prevent="savePlan">
                    <v-text-field v-model="planForm.name.ar" :label="`${t('plans.name')} (العربية)`" :error-messages="planForm.errors['name.ar']" autofocus class="mb-2" />
                    <v-text-field v-model="planForm.name.en" :label="`${t('plans.name')} (English)`" dir="ltr" class="mb-2" />
                    <v-text-field v-model="planForm.name.fr" :label="`${t('plans.name')} (Français)`" dir="ltr" class="mb-2" />
                    <v-text-field v-model="planForm.price" type="number" step="0.01" min="0" :label="t('plans.price')" :error-messages="planForm.errors.price" dir="ltr" class="mb-2" />
                    <v-row dense>
                        <v-col cols="6"><v-text-field v-model.number="planForm.sessions_per_month" type="number" min="1" max="31" :label="t('plans.sessions')" :error-messages="planForm.errors.sessions_per_month" /></v-col>
                        <v-col cols="6"><v-text-field v-model.number="planForm.group_size" type="number" min="1" max="30" :label="t('plans.group')" :error-messages="planForm.errors.group_size" /></v-col>
                    </v-row>
                    <v-switch v-model="planForm.active" color="primary" inset hide-details :label="t('plans.active')" class="mb-2" />
                    <div class="d-flex justify-end ga-2 mt-3">
                        <AppButton variant="ghost" @click="planDialog = false">{{ t('common.cancel') }}</AppButton>
                        <AppButton type="submit" variant="gold" :loading="planForm.processing">{{ t('common.save') }}</AppButton>
                    </div>
                </v-form>
            </AppCard>
        </v-dialog>

        <!-- Add Cohort Modal -->
        <v-dialog v-model="dialog" max-width="540" :fullscreen="$vuetify.display.xs" scrollable>
            <AppCard elevation="tier-2" class="pa-5 pa-sm-6">
                <h2 class="text-h6 font-weight-bold mb-1">{{ t('programs.add_cohort') }}</h2>
                <p class="text-body-2 text-medium-emphasis mb-4">{{ t('programs.cohort_help') }}</p>
                <v-form @submit.prevent="addCohort">
                    <v-text-field v-model="cohort.name" :label="t('programs.cohort_name')" :error-messages="cohort.errors.name" autofocus class="mb-2" />
                    <v-select v-model="cohort.teacher_id" :items="teachers.map((x) => ({ value: x.id, title: x.name }))" :label="t('programs.teacher')" :error-messages="cohort.errors.teacher_id" clearable class="mb-2" />
                    <v-row dense>
                        <v-col cols="12"><v-checkbox v-model="cohort.junior_only" :label="t('programs.junior_only')" /></v-col><v-col cols="6"><v-text-field v-model.number="cohort.capacity" type="number" min="1" max="30" :label="t('programs.capacity')" :error-messages="cohort.errors.capacity" /></v-col>
                        <v-col cols="6"><v-select v-model="cohort.timezone" :items="timezones" :label="t('programs.timezone')" :error-messages="cohort.errors.timezone" /></v-col>
                    </v-row>
                    <div class="text-body-2 text-medium-emphasis mb-1">{{ t('programs.weekdays') }}</div>
                    <v-chip-group v-model="cohort.weekdays" multiple column color="primary" class="mb-1">
                        <v-chip v-for="d in weekdays" :key="d" :value="d" variant="outlined" filter size="default">{{ t(`weekday.${d}`) }}</v-chip>
                    </v-chip-group>
                    <div v-if="cohort.errors.weekdays" class="text-error text-caption mb-2">{{ cohort.errors.weekdays }}</div>
                    <v-row dense>
                        <v-col cols="6"><v-text-field v-model="cohort.start_time" type="time" :label="t('programs.start_time')" :error-messages="cohort.errors.start_time" /></v-col>
                        <v-col cols="6"><v-text-field v-model="cohort.start_date" type="date" :label="t('programs.start_date')" :error-messages="cohort.errors.start_date" /></v-col>
                    </v-row>
                    <div class="d-flex justify-end ga-2 mt-3">
                        <AppButton variant="ghost" @click="dialog = false">{{ t('common.cancel') }}</AppButton>
                        <AppButton type="submit" variant="gold" :loading="cohort.processing">{{ t('common.save') }}</AppButton>
                    </div>
                </v-form>
            </AppCard>
        </v-dialog>
    </AppShell>
</template>

<style scoped>
.min-w-0 { min-width: 0; }

.af-studio-banner {
    border: 1px solid rgba(247, 211, 153, 0.25);
    background: var(--grad-hero-band);
    border-radius: var(--r-xl, 24px);
}

.af-studio-icon {
    inline-size: 42px;
    block-size: 42px;
    border-radius: var(--r-md, 12px);
    background: rgba(247, 211, 153, 0.12);
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}

.af-unit-box {
    border: 1px solid var(--border-color, rgba(255, 255, 255, 0.08));
    border-radius: var(--r-lg, 16px);
    overflow: hidden;
    background: rgba(255, 255, 255, 0.02);
    transition: border-color var(--t-fast, 120ms) ease;
}

.af-unit-box:hover {
    border-color: rgba(247, 211, 153, 0.3);
}

.af-unit-toggle {
    width: 100%;
    padding: 14px 16px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    background: none;
    border: none;
    cursor: pointer;
    font-family: inherit;
    color: inherit;
    text-align: inherit;
    gap: 12px;
}

.af-unit-badge {
    inline-size: 32px;
    block-size: 32px;
    border-radius: var(--r-sm, 8px);
    background: rgba(247, 211, 153, 0.1);
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}

.af-unit-lessons {
    border-top: 1px solid var(--border-color, rgba(255, 255, 255, 0.06));
    background: var(--af-light-control-bg, rgba(0, 0, 0, 0.15));
}

.af-lesson-item {
    background: rgba(255, 255, 255, 0.03);
    border: 1px solid rgba(255, 255, 255, 0.05);
}

.af-plan-row,
.af-cohort-row {
    background: rgba(255, 255, 255, 0.02);
    border: 1px solid var(--border-color, rgba(255, 255, 255, 0.06));
    cursor: pointer;
    transition: all var(--t-fast, 120ms) ease;
}

.af-plan-row:hover,
.af-cohort-row:hover {
    background: rgba(247, 211, 153, 0.06);
    border-color: rgba(247, 211, 153, 0.25);
    transform: translateY(-1px);
}
</style>
