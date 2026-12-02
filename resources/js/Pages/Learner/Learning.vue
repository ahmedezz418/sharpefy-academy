<script setup>
import { computed, defineAsyncComponent, ref } from 'vue';
import { Head, router, usePage } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import AppShell from '../../Layouts/AppShell.vue';
import NextSession from '../../Components/NextSession.vue';
import AppCard from '../../Components/Design/AppCard.vue';
import AppChip from '../../Components/Design/AppChip.vue';
import AppButton from '../../Components/Design/AppButton.vue';
import AppIcon from '../../Components/Design/AppIcon.vue';
import { formatDateTime } from '../../utils/format';

const LessonReader = defineAsyncComponent(() => import('../../Components/LessonReader.vue'));
const CourseQADrawer = defineAsyncComponent(() => import('../../Components/Learning/CourseQADrawer.vue'));

const props = defineProps({
    programs: { type: Array, default: () => [] },
    students: { type: Array, default: () => [] },
    studentId: Number,
    logs: Object,
    next: Object,
    assignments: Object,
    attendance: Object,
});

const { t } = useI18n();
const page = usePage();

const isGuardian = computed(() => page.props.auth?.user?.role === 'guardian');
const isStudent = computed(() => page.props.auth?.user?.role === 'student');

const qaOpen = ref(false);
const activeQaProgram = ref(null);

function openQa(p) {
    activeQaProgram.value = p;
    qaOpen.value = true;
}

function programProgress(p) {
    if (!p.lessons || !p.lessons.length) return 0;
    const done = p.lessons.filter((l) => l.done).length;
    return Math.round((done / p.lessons.length) * 100);
}

function groupLessonsByUnit(lessons) {
    const groups = {};
    for (const l of lessons || []) {
        const u = l.unit || t('common.general_unit') || 'الوحدة العامة';
        if (!groups[u]) groups[u] = [];
        groups[u].push(l);
    }
    return groups;
}
</script>

<template>
    <Head :title="t('nav.learning')" />
    <AppShell :title="t('nav.learning')">
        <div class="d-flex align-center justify-space-between flex-wrap ga-3 mb-6">
            <div>
                <h1 class="text-h5 font-weight-bold mb-1">{{ t('nav.learning') }}</h1>
                <p class="text-body-2 text-medium-emphasis mb-0">{{ t('learning.room_subtitle') }}</p>
            </div>
            <select
                v-if="isGuardian && students.length"
                :value="studentId"
                class="af-guardian-select"
                :aria-label="t('learner.for_student')"
                @change="router.get('/learning', { student_id: $event.target.value })"
            >
                <option v-for="s in students" :key="s.id" :value="s.id">{{ s.name }}</option>
            </select>
        </div>

        <p v-if="!programs.length" class="text-body-1 text-medium-emphasis pa-8 text-center bg-surface rounded-lg border">
            {{ t('learning.empty') }}
        </p>

        <!-- Next Session Banner -->
        <AppCard v-if="next" class="mb-6" variant="elevated">
            <NextSession :session="next" />
        </AppCard>

        <!-- Course Programs Section -->
        <section v-for="p in programs" :key="p.id" class="af-program-block mb-8">
            <div class="d-flex align-center justify-space-between flex-wrap ga-3 mb-4">
                <div>
                    <h2 class="text-h5 font-weight-bold mb-1">{{ p.title }}</h2>
                    <div class="d-flex align-center ga-3 flex-wrap">
                        <span class="text-caption text-medium-emphasis">{{ p.lessons.length }} {{ t('programs.sessions') || 'درساً' }}</span>
                        <span class="text-caption text-gold font-weight-bold">{{ programProgress(p) }}% {{ t('common.completed') }}</span>
                    </div>
                </div>
                <div class="d-flex align-center ga-2">
                    <AppButton
                        variant="secondary"
                        size="sm"
                        icon="solar:question-circle-bold-duotone"
                        @click="openQa(p)"
                    >
                        {{ t('questions.ask_btn') }}
                    </AppButton>
                    <a
                        v-if="p.lessons.find(l => !l.done)"
                        class="af-resume-btn"
                        :href="`#${p.id}-${p.lessons.find(l => !l.done).key}`"
                    >
                        <AppIcon name="solar:play-bold" :size="16" class="me-1" />
                        {{ t('learning.resume') }}
                    </a>
                </div>
            </div>

            <!-- Units Grouping -->
            <div v-for="(unitLessons, unitName) in groupLessonsByUnit(p.lessons)" :key="unitName" class="af-unit-group mb-6">
                <div class="af-unit-title d-flex align-center ga-2 py-2 mb-3 border-b">
                    <AppIcon name="solar:bookmark-opened-bold-duotone" :size="18" class="text-gold" />
                    <h3 class="text-subtitle-1 font-weight-bold mb-0">{{ unitName }}</h3>
                    <span class="text-caption text-medium-emphasis ms-auto">({{ unitLessons.length }} {{ t('programs.sessions') || 'دروس' }})</span>
                </div>

                <div class="d-flex flex-column ga-4">
                    <div v-for="l in unitLessons" :id="`${p.id}-${l.key}`" :key="l.key">
                        <AppCard class="pa-4 pa-sm-5" :variant="l.done ? 'flat' : 'elevated'">
                            <div class="d-flex align-center justify-space-between flex-wrap ga-2 mb-3">
                                <AppChip :variant="l.done ? 'secondary' : 'gold'" size="sm">
                                    <AppIcon :name="l.done ? 'solar:check-circle-bold' : 'solar:clock-circle-bold-duotone'" :size="14" class="me-1" />
                                    {{ t(l.done ? 'learning.done' : 'learning.not_done') }}
                                </AppChip>
                                <AppButton
                                    v-if="isStudent"
                                    size="sm"
                                    :variant="l.done ? 'outline' : 'gold'"
                                    :disabled="l.locked"
                                    @click="router.post(`/learning/${p.id}/progress`, { key: l.key, done: !l.done }, { preserveScroll: true })"
                                >
                                    {{ t(l.done ? 'learning.undo' : 'learning.complete') }}
                                </AppButton>
                            </div>
                            <LessonReader :lesson="l" />
                        </AppCard>
                    </div>
                </div>
            </div>
        </section>

        <!-- Assignments Section -->
        <section v-if="assignments && assignments.data && assignments.data.length" class="mb-8">
            <h2 class="text-h6 font-weight-bold mb-3 d-flex align-center ga-2">
                <AppIcon name="solar:clipboard-check-bold-duotone" :size="20" class="text-gold" />
                {{ t('nav.assignments') }}
            </h2>
            <div class="af-grid-two">
                <div v-for="a in assignments.data" :key="a.id">
                    <AppCard class="pa-4">
                        <a class="learning-link font-weight-bold d-block mb-1" :href="`/work/${a.id}?student_id=${studentId}`">{{ a.title }}</a>
                        <p class="text-caption text-medium-emphasis mb-0">{{ a.status ? t(`learning.${a.status}`) : t('learning.open_task') }}</p>
                    </AppCard>
                </div>
            </div>
            <nav v-if="assignments.prev_page_url || assignments.next_page_url" class="d-flex ga-3 mt-3">
                <a v-if="assignments.prev_page_url" class="learning-link" :href="assignments.prev_page_url">{{ t('learning.previous') }}</a>
                <a v-if="assignments.next_page_url" class="learning-link" :href="assignments.next_page_url">{{ t('learning.next') }}</a>
            </nav>
        </section>

        <!-- Attendance & Session Logs -->
        <section v-if="attendance && attendance.data && attendance.data.length" class="mb-8">
            <h2 class="text-h6 font-weight-bold mb-3 d-flex align-center ga-2">
                <AppIcon name="solar:calendar-bold-duotone" :size="20" class="text-gold" />
                {{ t('teaching.tracking') }}
            </h2>
            <div class="af-grid-two">
                <div v-for="(a, i) in attendance.data" :key="`a-${i}`">
                    <AppCard class="pa-4">
                        <p class="text-body-2 font-weight-medium mb-1">{{ formatDateTime(a.date) }} · {{ t(`teaching.${a.status}`) }}</p>
                        <a v-if="a.recording" :href="a.recording" class="learning-link text-caption" target="_blank">{{ t('learning.recording') }}</a>
                    </AppCard>
                </div>
            </div>
        </section>

        <!-- Course Q&A Drawer (Spec 010) -->
        <CourseQADrawer
            v-if="activeQaProgram"
            v-model="qaOpen"
            :program-id="activeQaProgram.id"
            :program-title="activeQaProgram.title"
        />
    </AppShell>
</template>

<style scoped>
.af-guardian-select {
    background: var(--af-light-control-bg, rgba(0, 0, 0, 0.35));
    border: 1px solid rgba(255, 255, 255, 0.15);
    border-radius: 8px;
    padding: 6px 12px;
    color: inherit;
    font-family: inherit;
    font-size: 0.85rem;
    max-width: 260px;
}
.af-resume-btn {
    display: inline-flex;
    align-items: center;
    padding: 8px 16px;
    border-radius: var(--r-pill, 9999px);
    background: var(--grad-gold, linear-gradient(135deg, #F7D399 0%, #D49B44 100%));
    color: #02090D;
    font-weight: 800;
    font-size: 0.85rem;
    text-decoration: none;
    box-shadow: 0 4px 14px rgba(229, 164, 68, 0.25);
    transition: transform var(--dur-fast, 120ms);
}
.af-resume-btn:hover {
    transform: translateY(-1px);
}
.af-unit-title {
    border-color: rgba(242, 189, 104, 0.2) !important;
}
.af-grid-two {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
    gap: 16px;
}
</style>
