<script setup>
import { computed, onMounted, reactive, ref, watch } from 'vue';
import { usePage } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import AppIcon from '../Design/AppIcon.vue';
import AppButton from '../Design/AppButton.vue';
import AppChip from '../Design/AppChip.vue';
import {
    autosaveBuilderBasics,
    createBuilderDraft,
    deleteLessonAttachment,
    duplicateBuilderCourse,
    fetchBuilderPreview,
    fetchBuilderProgram,
    fetchBuilderTemplates,
    generateBuilderSchedule,
    saveBuilderExtras,
    saveBuilderLesson,
    saveBuilderPricing,
    saveBuilderStructure,
    transitionBuilderWorkflow,
    uploadBuilderCover,
    uploadBuilderImage,
    uploadLessonAttachment,
} from '../../adapters/courseBuilderAdapter';
import { fetchCategoryTree, flattenCategoryTree } from '../../adapters/categoriesAdapter';
import { formatDateTime, formatEur, pick } from '../../utils/format';

const props = defineProps({
    modelValue: { type: Boolean, default: false },
    initialProgramId: { type: [Number, String], default: null },
});

const emit = defineEmits(['update:modelValue', 'saved']);
const { t, te } = useI18n();
const page = usePage();
const user = computed(() => page.props.auth?.user);
const isAdmin = computed(() => ['super_admin', 'admin'].includes(user.value?.role));

// 7 Course Studio Tabs (Spec 009 WP5)
const steps = computed(() => [
    { number: 1, key: 'basics', title: t('studio.tab_basics'), desc: t('wizard.step_1_desc'), icon: 'solar:document-text-bold-duotone' },
    { number: 2, key: 'curriculum', title: t('studio.tab_curriculum'), desc: t('wizard.step_2_desc'), icon: 'solar:folder-with-files-bold-duotone' },
    { number: 3, key: 'schedule', title: t('studio.tab_circles'), desc: t('wizard.step_4_desc'), icon: 'solar:calendar-bold-duotone' },
    { number: 4, key: 'pricing', title: t('studio.tab_pricing'), desc: t('wizard.step_5_desc'), icon: 'solar:wallet-bold-duotone' },
    { number: 5, key: 'extras', title: t('studio.tab_extras'), desc: t('studio.outcomes_title'), icon: 'solar:star-Fall-minimalistic-2-bold-duotone' },
    { number: 6, key: 'seo', title: t('studio.tab_seo'), desc: t('studio.seo_title_label'), icon: 'solar:global-bold-duotone' },
    { number: 7, key: 'publish', title: t('studio.tab_publish'), desc: t('wizard.step_6_desc'), icon: 'solar:diploma-bold-duotone' },
]);

const currentStep = ref(1);
const langTab = ref('ar');
const showHelpDrawer = ref(false);
const showTour = ref(false);
const showPreview = ref(false);
const previewData = ref(null);
const successBanner = ref('');
const errorBanner = ref('');

// Meta from /admin/course-builder/templates & /admin/categories
const metaLoading = ref(false);
const templates = ref([]);
const departments = ref([]);
const categories = ref([]);
const teachers = ref([]);
const timezones = ref(['Europe/Paris', 'UTC', 'Africa/Cairo', 'Asia/Riyadh']);

// Starter selection (before program exists)
const starterForm = reactive({
    department_id: null,
    template: 'guided',
});
const creatingDraft = ref(false);

// Loaded Builder State
const loadingProgram = ref(false);
const builderState = ref(null);
const saveStatus = ref('idle'); // idle | saving | saved | error
const revision = computed(
    () => builderState.value?.program?.revision ?? builderState.value?.program?.builder_revision ?? 0
);
const isLegacy = computed(
    () => Boolean(builderState.value?.program && builderState.value.program.managed === false)
);

// Tab 1: Basics & Category reactive form
const basicsForm = reactive({
    department_id: null,
    category_id: null,
    titles: { ar: '', en: '', fr: '' },
    summaries: { ar: '', en: '', fr: '' },
    descriptions: { ar: '', en: '', fr: '' },
    level: 'beginner',
    age_range: '12+',
    sessions_count: 12,
    minutes_per_session: 60,
    weeks: 6,
    intro_video_url: '',
    tags: [],
});
const newTag = ref('');
const coverProgress = ref(0);
const uploadingCover = ref(false);

// Tab 2: Curriculum (Units + Lessons + Attachments + Free Preview)
const editableUnits = ref([]);
const dragUnitIndex = ref(null);
const savingStructure = ref(false);

const lessonKinds = computed(() => [
    { value: 'text', title: t('studio.kind_text') },
    { value: 'video', title: t('studio.kind_video') },
    { value: 'audio', title: t('studio.kind_audio') },
    { value: 'file', title: t('studio.kind_file') },
    { value: 'session', title: t('studio.kind_live_session') },
    { value: 'assignment', title: t('studio.kind_assignment') },
    { value: 'quiz', title: t('studio.kind_quiz') },
]);

const lessonForm = reactive({
    id: null,
    course_unit_id: null,
    titles: { ar: '', en: '', fr: '' },
    kind: 'text',
    body: '',
    video_url: '',
    status: 'published',
    duration_minutes: 25,
    free_preview: false,
    file: null,
    files: [],
});
const lessonUploadProgress = ref(0);
const savingLesson = ref(false);
const attachmentKind = ref('file');
const uploadingAttachment = ref(false);

// Tab 3: Live Cohorts & Schedule Generator (integer weekdays 1..7)
const scheduleForm = reactive({
    name: 'Cohort 1 — 2026',
    teacher_id: null,
    co_teacher_ids: [],
    plan_id: null,
    capacity: 25,
    timezone: 'Europe/London',
    weekdays: [1, 4],
    start_time: '18:00',
    start_date: new Date(Date.now() + 86400000 * 3).toISOString().slice(0, 10),
});
const generatingSchedule = ref(false);

// Tab 4: Pricing & Access Window
const pricingForm = reactive({
    names: {
        ar: 'الاشتراك الشهري المنتظم',
        en: 'Standard Monthly Plan',
        fr: 'Formule mensuelle standard',
    },
    price_eur: 49,
    sessions_per_month: 8,
    group_size: 10,
    access_days: 90,
});
const savingPricing = ref(false);

// Tab 5: Extras (Outcomes, Requirements, Target Audience, FAQs, Prerequisites, Certificate)
const extrasForm = reactive({
    outcomes: { ar: [''], en: [''], fr: [''] },
    requirements: { ar: [''], en: [''], fr: [''] },
    audience: { ar: [''], en: [''], fr: [''] },
    faqs: {
        ar: [{ question: '', answer: '' }],
        en: [{ question: '', answer: '' }],
        fr: [{ question: '', answer: '' }],
    },
    prerequisites_csv: '',
    certificate_enabled: true,
    completion_percent: 85,
    assignments_accepted: true,
});
const savingExtras = ref(false);

// Tab 6: SEO & Share Image
const seoForm = reactive({
    slug: '',
    meta_titles: { ar: '', en: '', fr: '' },
    meta_descriptions: { ar: '', en: '', fr: '' },
});
const savingSeo = ref(false);
const uploadingShareImage = ref(false);

// Tab 7: Workflow transition
const transitioning = ref(false);

try {
    if (localStorage.getItem('afiidah-wizard-tour-seen') !== '1') {
        showTour.value = true;
    }
} catch {
    // ignore
}

function dismissTour() {
    showTour.value = false;
    try {
        localStorage.setItem('afiidah-wizard-tour-seen', '1');
    } catch {
        // ignore
    }
}

function hydrateFromBuilderData(data) {
    builderState.value = data;
    const p = data.program || {};
    const ex = p.extras || {};

    basicsForm.department_id = p.department_id;
    basicsForm.category_id = p.category_id || (categories.value[0]?.id ?? null);
    basicsForm.titles = { ar: p.titles?.ar || '', en: p.titles?.en || '', fr: p.titles?.fr || '' };
    basicsForm.summaries = { ar: p.summaries?.ar || '', en: p.summaries?.en || '', fr: p.summaries?.fr || '' };
    basicsForm.descriptions = { ar: p.descriptions?.ar || '', en: p.descriptions?.en || '', fr: p.descriptions?.fr || '' };
    basicsForm.level = p.level || 'beginner';
    basicsForm.age_range = p.age_range || '12+';
    basicsForm.sessions_count = p.sessions_count || 12;
    basicsForm.minutes_per_session = p.minutes_per_session || 60;
    basicsForm.weeks = p.weeks || 6;
    basicsForm.intro_video_url = ex.intro_video_url || '';
    basicsForm.tags = Array.isArray(p.tags) ? [...p.tags] : [];

    // Group lessons by course_unit_id
    const allLessons = data.lessons || [];
    editableUnits.value = (data.units || []).map((u) => ({
        id: u.id,
        titles: {
            ar: u.titles?.ar || '',
            en: u.titles?.en || '',
            fr: u.titles?.fr || '',
        },
        lessons: allLessons.filter((l) => l.course_unit_id === u.id),
    }));

    if (!lessonForm.course_unit_id && editableUnits.value.length > 0) {
        lessonForm.course_unit_id = editableUnits.value[0].id;
    }

    if (data.plans?.length > 0 && !scheduleForm.plan_id) {
        scheduleForm.plan_id = data.plans[0].id;
    }

    scheduleForm.co_teacher_ids = Array.isArray(ex.co_teacher_ids) ? [...ex.co_teacher_ids] : [];
    pricingForm.access_days = p.access_days ?? 90;

    // Hydrate Extras
    for (const key of ['outcomes', 'requirements', 'audience']) {
        for (const loc of ['ar', 'en', 'fr']) {
            const arr = ex[key]?.[loc];
            extrasForm[key][loc] = Array.isArray(arr) && arr.length ? [...arr] : [''];
        }
    }
    for (const loc of ['ar', 'en', 'fr']) {
        const fArr = ex.faqs?.[loc];
        extrasForm.faqs[loc] =
            Array.isArray(fArr) && fArr.length
                ? fArr.map((f) => ({ question: f.question || '', answer: f.answer || '' }))
                : [{ question: '', answer: '' }];
    }
    extrasForm.prerequisites_csv = Array.isArray(p.prerequisites) ? p.prerequisites.join(', ') : '';
    if (ex.certificate_rule) {
        extrasForm.certificate_enabled = true;
        extrasForm.completion_percent = ex.certificate_rule.completion_percent ?? 85;
        extrasForm.assignments_accepted = Boolean(ex.certificate_rule.assignments_accepted);
    }

    // Hydrate SEO
    seoForm.slug = p.slug || '';
    seoForm.meta_titles = {
        ar: ex.meta_titles?.ar || p.titles?.ar || '',
        en: ex.meta_titles?.en || p.titles?.en || '',
        fr: ex.meta_titles?.fr || p.titles?.fr || '',
    };
    seoForm.meta_descriptions = {
        ar: ex.meta_descriptions?.ar || p.summaries?.ar || '',
        en: ex.meta_descriptions?.en || p.summaries?.en || '',
        fr: ex.meta_descriptions?.fr || p.summaries?.fr || '',
    };
}

async function loadMeta() {
    metaLoading.value = true;
    try {
        const [metaRes, catRes] = await Promise.allSettled([
            fetchBuilderTemplates(),
            fetchCategoryTree(),
        ]);
        if (metaRes.status === 'fulfilled') {
            const meta = metaRes.value;
            templates.value = meta.templates || [];
            departments.value = meta.departments || [];
            teachers.value = meta.teachers || [];
            if (meta.timezones?.length) timezones.value = meta.timezones;
            if (!starterForm.department_id && departments.value.length > 0) {
                starterForm.department_id = departments.value[0].id;
            }
            if (!scheduleForm.teacher_id && teachers.value.length > 0) {
                scheduleForm.teacher_id = teachers.value[0].id;
            }
        }
        if (catRes.status === 'fulfilled') {
            categories.value = flattenCategoryTree(catRes.value || []);
        }
    } catch (e) {
        errorBanner.value = e.message;
    } finally {
        metaLoading.value = false;
    }
}

async function loadProgram(programId) {
    if (!programId) return;
    loadingProgram.value = true;
    errorBanner.value = '';
    try {
        const data = await fetchBuilderProgram(programId);
        hydrateFromBuilderData(data);
        saveStatus.value = 'saved';
    } catch (e) {
        errorBanner.value = e.message;
    } finally {
        loadingProgram.value = false;
    }
}

onMounted(async () => {
    await loadMeta();
    if (props.initialProgramId) {
        await loadProgram(props.initialProgramId);
    }
});

watch(
    () => props.initialProgramId,
    async (id) => {
        if (id) await loadProgram(id);
        else builderState.value = null;
    }
);

async function startFromTemplate() {
    if (!starterForm.department_id) return;
    creatingDraft.value = true;
    errorBanner.value = '';
    try {
        const data = await createBuilderDraft({
            department_id: starterForm.department_id,
            template: ['blank', 'guided'].includes(starterForm.template) ? starterForm.template : 'guided',
        });
        hydrateFromBuilderData(data);
        saveStatus.value = 'saved';
        currentStep.value = 1;
    } catch (e) {
        errorBanner.value = e.message;
    } finally {
        creatingDraft.value = false;
    }
}

// Debounced autosave for Tab 1 Basics
let autosaveTimer = null;
function scheduleAutosave() {
    if (!builderState.value?.program?.id || isLegacy.value) return;
    saveStatus.value = 'saving';
    clearTimeout(autosaveTimer);
    autosaveTimer = setTimeout(() => {
        saveBasicsNow();
    }, 650);
}

async function saveBasicsNow() {
    const progId = builderState.value?.program?.id;
    if (!progId || isLegacy.value) return;
    saveStatus.value = 'saving';
    errorBanner.value = '';
    try {
        let data = await autosaveBuilderBasics(progId, {
            revision: revision.value,
            department_id: basicsForm.department_id,
            titles: basicsForm.titles,
            summaries: basicsForm.summaries,
            descriptions: basicsForm.descriptions,
            level: basicsForm.level,
            age_range: basicsForm.age_range,
            sessions_count: Number(basicsForm.sessions_count) || 12,
            minutes_per_session: Number(basicsForm.minutes_per_session) || 60,
            weeks: Number(basicsForm.weeks) || 6,
        });
        // Also persist category_id, tags, and intro_video_url if provided
        if (basicsForm.category_id || basicsForm.tags.length || basicsForm.intro_video_url) {
            const payload = {
                revision: data.program?.revision ?? revision.value,
                tags: basicsForm.tags,
                extras: {},
            };
            if (basicsForm.category_id) payload.category_id = basicsForm.category_id;
            if (basicsForm.intro_video_url) payload.extras.intro_video_url = basicsForm.intro_video_url;
            try {
                data = await saveBuilderExtras(progId, payload);
            } catch {
                // Keep basics result if optional extras field validation fails
            }
        }
        hydrateFromBuilderData(data);
        saveStatus.value = 'saved';
        emit('saved', data);
    } catch (e) {
        saveStatus.value = 'error';
        errorBanner.value = e.message;
    }
}

function addTag() {
    const clean = newTag.value.trim();
    if (clean && !basicsForm.tags.includes(clean)) {
        basicsForm.tags.push(clean);
        scheduleAutosave();
    }
    newTag.value = '';
}

function removeTag(tag) {
    basicsForm.tags = basicsForm.tags.filter((tItem) => tItem !== tag);
    scheduleAutosave();
}

async function onCoverFileChange(e) {
    const file = e.target?.files?.[0];
    const progId = builderState.value?.program?.id;
    if (!file || !progId || isLegacy.value) return;
    uploadingCover.value = true;
    coverProgress.value = 5;
    errorBanner.value = '';
    try {
        const data = await uploadBuilderCover(progId, revision.value, file, (pct) => {
            coverProgress.value = pct;
        });
        hydrateFromBuilderData(data);
        saveStatus.value = 'saved';
    } catch (err) {
        saveStatus.value = 'error';
        errorBanner.value = err.message;
    } finally {
        uploadingCover.value = false;
        setTimeout(() => {
            coverProgress.value = 0;
        }, 600);
    }
}

// Tab 2: Unit Structure + Lesson Studio
function addUnit() {
    const num = editableUnits.value.length + 1;
    editableUnits.value.push({
        id: null,
        titles: {
            ar: `الوحدة ${num}: محور جديد`,
            en: `Unit ${num}: New Module`,
            fr: `Unité ${num} : Nouveau module`,
        },
        lessons: [],
    });
}

function moveUnit(idx, dir) {
    const target = idx + dir;
    if (target < 0 || target >= editableUnits.value.length) return;
    const copy = [...editableUnits.value];
    const [moved] = copy.splice(idx, 1);
    copy.splice(target, 0, moved);
    editableUnits.value = copy;
}

function onUnitDragStart(idx) {
    dragUnitIndex.value = idx;
}

function onUnitDrop(idx) {
    if (dragUnitIndex.value === null || dragUnitIndex.value === idx) return;
    const copy = [...editableUnits.value];
    const [moved] = copy.splice(dragUnitIndex.value, 1);
    copy.splice(idx, 0, moved);
    editableUnits.value = copy;
    dragUnitIndex.value = null;
}

function moveLessonInUnit(unitIdx, lessonIdx, dir) {
    const unit = editableUnits.value[unitIdx];
    if (!unit) return;
    const target = lessonIdx + dir;
    if (target < 0 || target >= unit.lessons.length) return;
    const copy = [...unit.lessons];
    const [moved] = copy.splice(lessonIdx, 1);
    copy.splice(target, 0, moved);
    unit.lessons = copy;
}

async function saveStructureNow() {
    const progId = builderState.value?.program?.id;
    if (!progId || isLegacy.value) return;
    savingStructure.value = true;
    saveStatus.value = 'saving';
    errorBanner.value = '';
    try {
        const payload = {
            revision: revision.value,
            units: editableUnits.value.map((u) => ({
                id: u.id || undefined,
                titles: u.titles,
                lesson_ids: (u.lessons || []).map((l) => l.id),
            })),
        };
        const data = await saveBuilderStructure(progId, payload);
        hydrateFromBuilderData(data);
        saveStatus.value = 'saved';
    } catch (e) {
        saveStatus.value = 'error';
        errorBanner.value = e.message;
    } finally {
        savingStructure.value = false;
    }
}

function editExistingLesson(lesson) {
    lessonForm.id = lesson.id;
    lessonForm.course_unit_id = lesson.course_unit_id;
    lessonForm.titles = {
        ar: lesson.titles?.ar || lesson.title || '',
        en: lesson.titles?.en || '',
        fr: lesson.titles?.fr || '',
    };
    lessonForm.kind = lesson.kind || 'text';
    lessonForm.body = lesson.body || '';
    lessonForm.video_url = lesson.video_url || '';
    lessonForm.status = lesson.status || 'published';
    lessonForm.duration_minutes = lesson.duration_minutes ?? 25;
    lessonForm.free_preview = Boolean(lesson.free_preview);
    lessonForm.file = null;
    lessonForm.files = lesson.files || [];
}

function resetLessonForm() {
    lessonForm.id = null;
    lessonForm.titles = { ar: '', en: '', fr: '' };
    lessonForm.kind = 'text';
    lessonForm.body = '';
    lessonForm.video_url = '';
    lessonForm.status = 'published';
    lessonForm.duration_minutes = 25;
    lessonForm.free_preview = false;
    lessonForm.file = null;
    lessonForm.files = [];
}

async function submitLesson() {
    const progId = builderState.value?.program?.id;
    if (!progId || isLegacy.value) return;
    savingLesson.value = true;
    saveStatus.value = 'saving';
    errorBanner.value = '';
    lessonUploadProgress.value = 10;

    try {
        // Ensure at least one unit exists before saving a lesson
        if (!lessonForm.course_unit_id && editableUnits.value.length === 0) {
            addUnit();
            await saveStructureNow();
            lessonForm.course_unit_id = editableUnits.value[0]?.id;
        }
        const fd = new FormData();
        fd.append('revision', String(revision.value));
        if (lessonForm.course_unit_id) {
            fd.append('course_unit_id', String(lessonForm.course_unit_id));
        }
        fd.append('titles[ar]', lessonForm.titles.ar || '');
        fd.append('titles[en]', lessonForm.titles.en || lessonForm.titles.ar || '');
        fd.append('titles[fr]', lessonForm.titles.fr || lessonForm.titles.ar || '');
        fd.append('kind', lessonForm.kind);
        fd.append('status', lessonForm.kind === 'quiz' ? 'draft' : lessonForm.status);
        fd.append('duration_minutes', String(Number(lessonForm.duration_minutes) || 0));
        const canPreview = !['session', 'assignment', 'quiz'].includes(lessonForm.kind);
        fd.append('free_preview', canPreview && lessonForm.free_preview ? '1' : '0');
        if (lessonForm.body) fd.append('body', lessonForm.body);
        if (lessonForm.video_url) fd.append('video_url', lessonForm.video_url);
        if (lessonForm.file) fd.append('upload', lessonForm.file);

        const data = await saveBuilderLesson(progId, lessonForm.id, fd, (pct) => {
            lessonUploadProgress.value = pct;
        });
        hydrateFromBuilderData(data);
        resetLessonForm();
        saveStatus.value = 'saved';
    } catch (e) {
        saveStatus.value = 'error';
        errorBanner.value = e.message;
    } finally {
        savingLesson.value = false;
        setTimeout(() => {
            lessonUploadProgress.value = 0;
        }, 500);
    }
}

async function onAddExtraAttachment(e) {
    const file = e.target?.files?.[0];
    const progId = builderState.value?.program?.id;
    if (!file || !progId || !lessonForm.id) return;
    uploadingAttachment.value = true;
    errorBanner.value = '';
    try {
        const data = await uploadLessonAttachment(
            progId,
            lessonForm.id,
            revision.value,
            attachmentKind.value,
            file
        );
        hydrateFromBuilderData(data);
        const updated = (data.lessons || []).find((l) => l.id === lessonForm.id);
        if (updated) lessonForm.files = updated.files || [];
        saveStatus.value = 'saved';
    } catch (err) {
        errorBanner.value = err.message;
    } finally {
        uploadingAttachment.value = false;
    }
}

async function onRemoveAttachment(fileObj) {
    const progId = builderState.value?.program?.id;
    if (!progId || !lessonForm.id || !fileObj?.id) return;
    try {
        const data = await deleteLessonAttachment(progId, lessonForm.id, fileObj.id, revision.value);
        hydrateFromBuilderData(data);
        const updated = (data.lessons || []).find((l) => l.id === lessonForm.id);
        if (updated) lessonForm.files = updated.files || [];
        saveStatus.value = 'saved';
    } catch (err) {
        errorBanner.value = err.message;
    }
}

// Tab 3: Schedule Generator (integer weekdays 1..7)
const allWeekdays = [
    { code: 1, label: 'Mon / الإثنين' },
    { code: 2, label: 'Tue / الثلاثاء' },
    { code: 3, label: 'Wed / الأربعاء' },
    { code: 4, label: 'Thu / الخميس' },
    { code: 5, label: 'Fri / الجمعة' },
    { code: 6, label: 'Sat / السبت' },
    { code: 7, label: 'Sun / الأحد' },
];

function toggleWeekday(code) {
    const idx = scheduleForm.weekdays.indexOf(code);
    if (idx >= 0) {
        if (scheduleForm.weekdays.length > 1) scheduleForm.weekdays.splice(idx, 1);
    } else {
        scheduleForm.weekdays.push(code);
    }
}

async function submitSchedule() {
    const progId = builderState.value?.program?.id;
    if (!progId || isLegacy.value) return;
    generatingSchedule.value = true;
    saveStatus.value = 'saving';
    errorBanner.value = '';
    try {
        const data = await generateBuilderSchedule(progId, {
            revision: revision.value,
            name: scheduleForm.name,
            teacher_id: scheduleForm.teacher_id,
            plan_id: scheduleForm.plan_id || undefined,
            capacity: Number(scheduleForm.capacity) || 12,
            timezone: scheduleForm.timezone,
            weekdays: scheduleForm.weekdays.map((d) => Number(d)),
            start_time: scheduleForm.start_time,
            start_date: scheduleForm.start_date,
        });
        hydrateFromBuilderData(data);
        saveStatus.value = 'saved';
    } catch (e) {
        saveStatus.value = 'error';
        errorBanner.value = e.message;
    } finally {
        generatingSchedule.value = false;
    }
}

// Tab 4: Save Plan & Pricing + Access Window
async function submitPricing() {
    const progId = builderState.value?.program?.id;
    if (!progId || isLegacy.value) return;
    savingPricing.value = true;
    saveStatus.value = 'saving';
    errorBanner.value = '';
    try {
        let data = await saveBuilderPricing(progId, {
            revision: revision.value,
            names: pricingForm.names,
            price_cents: Math.round((Number(pricingForm.price_eur) || 0) * 100),
            sessions_per_month: Number(pricingForm.sessions_per_month) || 8,
            group_size: Number(pricingForm.group_size) || 10,
        });
        if (pricingForm.access_days) {
            try {
                data = await saveBuilderExtras(progId, {
                    revision: data.program?.revision ?? revision.value,
                    access_days: Number(pricingForm.access_days) || null,
                });
            } catch {
                // ignore
            }
        }
        hydrateFromBuilderData(data);
        saveStatus.value = 'saved';
    } catch (e) {
        saveStatus.value = 'error';
        errorBanner.value = e.message;
    } finally {
        savingPricing.value = false;
    }
}

// Tab 5: Save Extras (Outcomes, Requirements, Audience, FAQs, Prerequisites, Certificate)
function cleanLocalizedLists(obj) {
    const out = { ar: [], en: [], fr: [] };
    const fallback = (obj.ar || []).map((s) => s.trim()).filter(Boolean);
    for (const loc of ['ar', 'en', 'fr']) {
        const cleaned = (obj[loc] || []).map((s) => s.trim()).filter(Boolean);
        out[loc] = cleaned.length ? cleaned : fallback;
    }
    return out;
}

function cleanLocalizedFaqs(obj) {
    const out = { ar: [], en: [], fr: [] };
    const fallback = (obj.ar || [])
        .map((f) => ({ question: (f.question || '').trim(), answer: (f.answer || '').trim() }))
        .filter((f) => f.question && f.answer);
    for (const loc of ['ar', 'en', 'fr']) {
        const cleaned = (obj[loc] || [])
            .map((f) => ({ question: (f.question || '').trim(), answer: (f.answer || '').trim() }))
            .filter((f) => f.question && f.answer);
        out[loc] = cleaned.length ? cleaned : fallback;
    }
    return out;
}

async function submitExtras() {
    const progId = builderState.value?.program?.id;
    if (!progId || isLegacy.value) return;
    savingExtras.value = true;
    saveStatus.value = 'saving';
    errorBanner.value = '';
    try {
        const prereqArr = extrasForm.prerequisites_csv
            .split(',')
            .map((s) => s.trim())
            .filter(Boolean);
        const payload = {
            revision: revision.value,
            prerequisites: prereqArr,
            extras: {
                outcomes: cleanLocalizedLists(extrasForm.outcomes),
                requirements: cleanLocalizedLists(extrasForm.requirements),
                audience: cleanLocalizedLists(extrasForm.audience),
                faqs: cleanLocalizedFaqs(extrasForm.faqs),
                certificate_rule: extrasForm.certificate_enabled
                    ? {
                          completion_percent: Number(extrasForm.completion_percent) || 85,
                          assignments_accepted: Boolean(extrasForm.assignments_accepted),
                      }
                    : null,
            },
        };
        const data = await saveBuilderExtras(progId, payload);
        hydrateFromBuilderData(data);
        saveStatus.value = 'saved';
    } catch (e) {
        saveStatus.value = 'error';
        errorBanner.value = e.message;
    } finally {
        savingExtras.value = false;
    }
}

// Tab 6: Save SEO & Share Image
async function submitSeo() {
    const progId = builderState.value?.program?.id;
    if (!progId || isLegacy.value) return;
    savingSeo.value = true;
    saveStatus.value = 'saving';
    errorBanner.value = '';
    try {
        const payload = {
            revision: revision.value,
            slug: seoForm.slug,
            extras: {
                meta_titles: seoForm.meta_titles,
                meta_descriptions: seoForm.meta_descriptions,
            },
        };
        const data = await saveBuilderExtras(progId, payload);
        hydrateFromBuilderData(data);
        saveStatus.value = 'saved';
    } catch (e) {
        saveStatus.value = 'error';
        errorBanner.value = e.message;
    } finally {
        savingSeo.value = false;
    }
}

async function onShareImageChange(e) {
    const file = e.target?.files?.[0];
    const progId = builderState.value?.program?.id;
    if (!file || !progId || isLegacy.value) return;
    uploadingShareImage.value = true;
    errorBanner.value = '';
    try {
        const data = await uploadBuilderImage(progId, revision.value, 'share_image', file);
        hydrateFromBuilderData(data);
        saveStatus.value = 'saved';
    } catch (err) {
        errorBanner.value = err.message;
    } finally {
        uploadingShareImage.value = false;
    }
}

// Tab 7: Readiness, Preview, Publish & Duplicate
const readiness = computed(() => builderState.value?.readiness || { ready: false, missing: [] });

function stepNumberForKey(stepName) {
    const map = {
        basics: 1,
        structure: 2,
        content: 2,
        curriculum: 2,
        schedule: 3,
        pricing: 4,
        extras: 5,
        seo: 6,
    };
    return map[stepName] || 1;
}

async function openStudentPreview() {
    const progId = builderState.value?.program?.id;
    if (!progId) return;
    try {
        previewData.value = await fetchBuilderPreview(progId);
        showPreview.value = true;
    } catch (e) {
        errorBanner.value = e.message;
    }
}

async function runTransition(action) {
    const progId = builderState.value?.program?.id;
    if (!progId || isLegacy.value) return;
    transitioning.value = true;
    errorBanner.value = '';
    successBanner.value = '';
    try {
        const data = await transitionBuilderWorkflow(progId, revision.value, action);
        hydrateFromBuilderData(data);
        saveStatus.value = 'saved';
        successBanner.value = t('wizard.publish_success_title');
        emit('saved', data);
    } catch (e) {
        errorBanner.value = e.message;
    } finally {
        transitioning.value = false;
    }
}

async function runDuplicate() {
    const progId = builderState.value?.program?.id;
    if (!progId) return;
    transitioning.value = true;
    errorBanner.value = '';
    try {
        const data = await duplicateBuilderCourse(progId);
        hydrateFromBuilderData(data);
        currentStep.value = 1;
        successBanner.value = t('wizard.publish_success_title');
    } catch (e) {
        errorBanner.value = e.message;
    } finally {
        transitioning.value = false;
    }
}

function closeWizard() {
    emit('update:modelValue', false);
}

// Guided UX helpers & 1-click time-savers for admins
const uiLocale = computed(() => {
    const loc = page.props.locale || 'en';
    return ['ar', 'en', 'fr'].includes(loc) ? loc : 'en';
});

const stepGuide = computed(() => {
    const stepKey = !builderState.value?.program ? 0 : currentStep.value;
    const guides = {
        en: {
            0: { title: 'Step 0 · Pick a Track & Starter Template', body: 'Choose which faculty/department this course belongs to, pick a template, and click "Create New Course". Everything you enter next is autosaved automatically.', tip: 'Tip: Use "Guided" to start with pre-structured modules ready to customize.' },
            1: { title: 'Step 1 · Course Identity & Cover', body: 'Select the Category, enter your Course Title, Summary, and Description, and upload a cover image on the right.', tip: 'Time-saver: Type in English or Arabic once, then click "Copy to empty languages" to auto-fill the other tabs.' },
            2: { title: 'Step 2 · Modules, Videos & PDFs', body: '1) Add your course Modules (or click "+ 4 Starter Modules") and click "Save Structure". 2) Pick a module below, choose Video, PDF, or Live Session in 1 click, attach your file or video link, and click Save.', tip: 'Tip: You can upload MP4 videos directly, paste a YouTube/Vimeo link, or attach multiple PDF guides per lesson.' },
            3: { title: 'Step 3 · Live Cohorts & Schedule', body: 'Assign an Instructor, choose the weekly days and start time, then click Generate to automatically create all live sessions.', tip: 'Tip: You can add multiple cohorts for the same course (e.g., Morning & Evening).' },
            4: { title: 'Step 4 · Pricing & Tuition', body: 'Set the course tuition fee (or 0 for a free course), currency, and how many days learners keep access.', tip: 'Tip: Clear pricing immediately unlocks online checkout and bank transfer invoicing.' },
            5: { title: 'Step 5 · Outcomes, Requirements & Certificates', body: 'List what students will master, any prerequisites, FAQs, and enable automatic Sharpefy Academy certificate rules.', tip: 'Tip: Even 3 concise learning outcomes dramatically boost course sign-ups.' },
            6: { title: 'Step 6 · SEO & Share Preview', body: 'Customize the URL slug and social share title/description for Google and LinkedIn.', tip: 'Tip: Already pre-filled from your course title — edit only if you want custom wording.' },
            7: { title: 'Step 7 · Review & Publish', body: 'Check the readiness list below. If anything is missing, click it to jump directly there. When ready, click Publish!', tip: 'Tip: Use "Student Preview" anytime to see how learners will view your course.' },
        },
        ar: {
            0: { title: 'الخطوة 0 · اختر القسم وقالب البداية', body: 'اختر القسم المناسب للدورة ثم اختر قالب البداية واضغط «إنشاء دورة جديدة». كل خطوة بعد ذلك تُحفظ تلقائياً.', tip: 'نصيحة: اختر القالب الإرشادي ليجهّز لك هيكلاً مرتباً قابلاً للتعديل فوراً.' },
            1: { title: 'الخطوة 1 · بيانات الدورة والغلاف', body: 'اختر التصنيف واكتب عنوان الدورة والملخص والوصف، ثم ارفع صورة الغلاف من الجهة المقابلة.', tip: 'توفير وقت: اكتب بالعربي أو الإنجليزي مرة واحدة واضغط «نسخ للغات الفارغة» لملء باقي التبويبات تلقائياً.' },
            2: { title: 'الخطوة 2 · الوحدات والفيديو والـ PDF', body: '1) أضف الوحدات الدراسية (أو اضغط «+ 4 وحدات جاهزة») ثم اضغط «حفظ هيكل الوحدات». 2) اختر الوحدة بالأسفل، واضغط زر «فيديو» أو «ملف PDF» أو «جلسة مباشرة»، ثم ارفع الملف أو ضع رابط الفيديو واحفظ.', tip: 'نصيحة: يمكنك رفع فيديو MP4 مباشر أو لصق رابط YouTube/Vimeo وإرفاق عدة ملفات PDF لكل درس.' },
            3: { title: 'الخطوة 3 · الدفعات ومواعيد الجلسات', body: 'اختر المدرب وأيام الأسبوع ووقت البداية ثم اضغط توليد المواعيد لإنشاء كل الجلسات تلقائياً.', tip: 'نصيحة: يمكنك إنشاء أكثر من دفعة لنفس الدورة (صباحية ومسائية مثلاً).' },
            4: { title: 'الخطوة 4 · السعر ومدة الوصول', body: 'حدد رسوم الدورة (أو 0 للدورة المجانية) والعملة وعدد أيام وصول المتعلم للمحتوى.', tip: 'نصيحة: تحديد الخطة يفعّل الدفع الإلكتروني والتحويل البنكي تلقائياً.' },
            5: { title: 'الخطوة 5 · المخرجات والمتطلبات والشهادات', body: 'أضف ما سيتعلمه الطالب والأسئلة الشائعة، وفعّل إصدار شهادة أكاديمية شاربفاي المعتمدة.', tip: 'نصيحة: إضافة 3 مخرجات تعليمية واضحة ترفع نسبة تسجيل الطلاب بشكل كبير.' },
            6: { title: 'الخطوة 6 · تحسين محركات البحث (SEO)', body: 'خصص رابط الدورة وعنوان ووصف المشاركة على Google و LinkedIn.', tip: 'نصيحة: الحقول ممتلئة تلقائياً من عنوان الدورة — عدّلها فقط إذا أردت صياغة خاصة.' },
            7: { title: 'الخطوة 7 · المراجعة النهائية والنشر', body: 'راجع قائمة الجاهزية بالأسفل؛ أي بند ناقص يمكنك الضغط عليه للانتقال إليه فوراً، ثم اضغط نشر!', tip: 'نصيحة: استخدم «معاينة الطالب» لرؤية صفحة الدورة كما يراها المتعلم.' },
        },
        fr: {
            0: { title: 'Étape 0 · Choisir une filière & un modèle', body: 'Sélectionnez la filière du cours, choisissez un modèle et cliquez sur « Créer un nouveau cours ». Tout est sauvegardé automatiquement.', tip: 'Astuce : le modèle guidé pré-remplit une structure prête à l’emploi.' },
            1: { title: 'Étape 1 · Identité du cours & couverture', body: 'Choisissez la catégorie, saisissez le titre, le résumé et la description, puis importez l’image de couverture.', tip: 'Gain de temps : remplissez une langue puis cliquez sur « Copier vers les langues vides ».' },
            2: { title: 'Étape 2 · Modules, Vidéos & PDF', body: '1) Ajoutez vos modules (ou « + 4 modules types ») puis cliquez sur « Enregistrer la structure ». 2) Utilisez les raccourcis Vidéo, PDF ou Session en direct ci-dessous.', tip: 'Astuce : importez un MP4, collez un lien YouTube/Vimeo ou joignez plusieurs PDF par leçon.' },
            3: { title: 'Étape 3 · Cohortes & Planning', body: 'Assignez un formateur, choisissez les jours et l’horaire puis générez automatiquement les sessions.', tip: 'Astuce : vous pouvez créer plusieurs cohortes pour un même cours.' },
            4: { title: 'Étape 4 · Tarifs & Accès', body: 'Définissez le tarif (ou 0 pour gratuit) et la durée d’accès des apprenants.', tip: 'Astuce : le tarif active immédiatement le paiement en ligne.' },
            5: { title: 'Étape 5 · Objectifs, Prérequis & Certificat', body: 'Listez les acquis, prérequis, FAQ et activez les règles de certification Sharpefy.', tip: 'Astuce : 3 objectifs clairs augmentent fortement les inscriptions.' },
            6: { title: 'Étape 6 · SEO & Partage', body: 'Personnalisez le slug et les métadonnées Google/LinkedIn.', tip: 'Astuce : déjà pré-rempli depuis le titre du cours.' },
            7: { title: 'Étape 7 · Vérification & Publication', body: 'Vérifiez la checklist ci-dessous. Cliquez sur un élément manquant pour y accéder, puis publiez !', tip: 'Astuce : cliquez sur « Aperçu élève » pour vérifier le rendu final.' },
        },
    };
    return guides[uiLocale.value][stepKey] || guides.en[0];
});

const quickLabels = computed(() => ({
    en: {
        copyLangs: 'Copy to empty languages',
        starterModules: '+ 4 Starter Modules',
        saveFirstHint: 'Click "Save Structure" above first so your new modules appear in the dropdown below.',
        presetsLabel: 'Quick-add lesson type:',
        presetVideo: '🎬 Video Lesson',
        presetPdf: '📄 PDF / File',
        presetLive: '📡 Live Session',
        presetTask: '📝 Project / Task',
        copyLessonTitle: 'Copy title to EN/AR/FR',
    },
    ar: {
        copyLangs: 'نسخ للغات الفارغة',
        starterModules: '+ 4 وحدات جاهزة',
        saveFirstHint: 'اضغط «حفظ هيكل الوحدات» بالأعلى أولاً لتظهر الوحدات الجديدة في القائمة بالأسفل وتضيف لها الدروس.',
        presetsLabel: 'إضافة سريعة لنوع الدرس:',
        presetVideo: '🎬 درس فيديو',
        presetPdf: '📄 ملف PDF / مرفق',
        presetLive: '📡 جلسة مباشرة',
        presetTask: '📝 مشروع / واجب',
        copyLessonTitle: 'نسخ العنوان لباقي اللغات',
    },
    fr: {
        copyLangs: 'Copier vers langues vides',
        starterModules: '+ 4 modules types',
        saveFirstHint: 'Cliquez d’abord sur « Enregistrer la structure » ci-dessus pour sélectionner vos modules.',
        presetsLabel: 'Ajout rapide :',
        presetVideo: '🎬 Vidéo',
        presetPdf: '📄 PDF / Fichier',
        presetLive: '📡 Session Live',
        presetTask: '📝 Projet / Devoir',
        copyLessonTitle: 'Copier le titre (AR/EN/FR)',
    },
}[uiLocale.value]));

function copyBasicsToOtherLangs() {
    const src = langTab.value;
    for (const loc of ['ar', 'en', 'fr']) {
        if (loc === src) continue;
        if (!basicsForm.titles[loc]?.trim() && basicsForm.titles[src]?.trim()) basicsForm.titles[loc] = basicsForm.titles[src];
        if (!basicsForm.summaries[loc]?.trim() && basicsForm.summaries[src]?.trim()) basicsForm.summaries[loc] = basicsForm.summaries[src];
        if (!basicsForm.descriptions[loc]?.trim() && basicsForm.descriptions[src]?.trim()) basicsForm.descriptions[loc] = basicsForm.descriptions[src];
    }
    scheduleAutosave();
}

function addStarterModules() {
    const starters = [
        { ar: 'الوحدة 1: الأساسيات والانطلاق', en: 'Module 1: Foundations & Setup', fr: 'Module 1 : Fondamentaux & Mise en place' },
        { ar: 'الوحدة 2: المهارات الأساسية والتطبيق', en: 'Module 2: Core Skills & Architecture', fr: 'Module 2 : Compétences clés & Architecture' },
        { ar: 'الوحدة 3: المشروع العملي التطبيقي', en: 'Module 3: Hands-On Production Project', fr: 'Module 3 : Projet Pratique' },
        { ar: 'الوحدة 4: المراجعة النهائية والشهادة', en: 'Module 4: Capstone Review & Certification', fr: 'Module 4 : Soutenance & Certification' },
    ];
    for (const s of starters) {
        editableUnits.value.push({ id: null, titles: { ...s }, lessons: [] });
    }
}

function setLessonPreset(kind) {
    lessonForm.kind = kind;
    if (kind === 'video') lessonForm.duration_minutes = 20;
    else if (kind === 'file') lessonForm.duration_minutes = 15;
    else if (kind === 'session') lessonForm.duration_minutes = 60;
    else if (kind === 'assignment') lessonForm.duration_minutes = 45;
    if (!lessonForm.course_unit_id) {
        const savedUnit = editableUnits.value.find((u) => u.id);
        if (savedUnit) lessonForm.course_unit_id = savedUnit.id;
    }
}

function copyLessonTitleToOtherLangs() {
    const src = lessonForm.titles.en?.trim() || lessonForm.titles.ar?.trim() || lessonForm.titles.fr?.trim();
    if (!src) return;
    if (!lessonForm.titles.en?.trim()) lessonForm.titles.en = src;
    if (!lessonForm.titles.ar?.trim()) lessonForm.titles.ar = src;
    if (!lessonForm.titles.fr?.trim()) lessonForm.titles.fr = src;
}
</script>

<template>
    <v-dialog
        :model-value="modelValue"
        fullscreen
        transition="dialog-bottom-transition"
        @update:model-value="emit('update:modelValue', $event)"
    >
        <div class="af-wizard">
            <!-- Top Studio Bar -->
            <header class="af-wizard__header">
                <div class="d-flex align-center ga-3">
                    <span class="af-wizard__badge-icon">
                        <AppIcon name="solar:magic-stick-3-bold-duotone" :size="22" />
                    </span>
                    <div>
                        <h2 class="af-wizard__title">{{ t('wizard.title') }}</h2>
                        <div class="af-wizard__subtitle">
                            <span v-if="builderState?.program">
                                {{ pick(builderState.program.titles) || t('wizard.subtitle') }}
                            </span>
                            <span v-else>{{ t('wizard.subtitle') }}</span>
                        </div>
                    </div>
                </div>

                <!-- Autosave Indicator + Utility Buttons -->
                <div class="d-flex flex-wrap align-center ga-2">
                    <div
                        v-if="builderState?.program"
                        class="af-autosave-pill"
                        :class="`af-autosave-pill--${saveStatus}`"
                        role="status"
                    >
                        <AppIcon
                            :name="
                                saveStatus === 'saving'
                                    ? 'lucide:loader-circle'
                                    : saveStatus === 'error'
                                      ? 'solar:danger-triangle-bold-duotone'
                                      : 'solar:check-circle-bold-duotone'
                            "
                            :size="16"
                        />
                        <span v-if="saveStatus === 'saving'">{{ t('wizard.autosave_saving') }}</span>
                        <span v-else-if="saveStatus === 'saved'">
                            {{ t('wizard.autosave_saved', { rev: revision }) }}
                        </span>
                        <span v-else-if="saveStatus === 'error'">{{ t('wizard.autosave_error') }}</span>
                        <span v-else>{{ t('wizard.autosave_idle') }}</span>
                    </div>

                    <AppButton
                        size="sm"
                        variant="ghost"
                        icon="solar:question-circle-bold-duotone"
                        @click="showHelpDrawer = !showHelpDrawer"
                    >
                        {{ t('design.help_short') }}
                    </AppButton>

                    <AppButton
                        size="sm"
                        variant="ghost"
                        icon="solar:compass-bold-duotone"
                        @click="showTour = !showTour"
                    >
                        {{ t('wizard.tour_btn') }}
                    </AppButton>

                    <AppButton
                        v-if="builderState?.program"
                        size="sm"
                        variant="secondary"
                        icon="solar:eye-bold-duotone"
                        @click="openStudentPreview"
                    >
                        {{ t('wizard.preview_btn') }}
                    </AppButton>

                    <button
                        type="button"
                        class="af-wizard__close"
                        :aria-label="t('common.close')"
                        @click="closeWizard"
                    >
                        <AppIcon name="lucide:x" :size="20" />
                    </button>
                </div>
            </header>

            <!-- First-Run Guided Tour Callout -->
            <div v-if="showTour" class="af-wizard__tour">
                <div class="d-flex align-center justify-space-between flex-wrap ga-3">
                    <div class="d-flex align-center ga-3">
                        <AppIcon name="solar:compass-bold-duotone" :size="24" class="text-gold" />
                        <div>
                            <div class="font-weight-bold text-gold">{{ t('wizard.tour_btn') }}</div>
                            <div class="text-caption">
                                {{ t('wizard.tour_step_1') }} · {{ t('wizard.tour_step_2') }} · {{ t('wizard.tour_step_3') }}
                            </div>
                        </div>
                    </div>
                    <AppButton size="sm" variant="gold" @click="dismissTour">
                        {{ t('common.close') }}
                    </AppButton>
                </div>
            </div>

            <!-- 7-Tab Course Studio Progress Rail -->
            <nav
                v-if="builderState?.program"
                class="af-wizard__rail"
                :aria-label="t('wizard.title')"
            >
                <button
                    v-for="s in steps"
                    :key="s.number"
                    type="button"
                    class="af-rail-step"
                    :class="{
                        'af-rail-step--active': currentStep === s.number,
                        'af-rail-step--done': currentStep > s.number,
                    }"
                    @click="currentStep = s.number"
                >
                    <span class="af-rail-step__num">
                        <AppIcon v-if="currentStep > s.number" name="lucide:check" :size="15" />
                        <span v-else>{{ s.number }}</span>
                    </span>
                    <span class="af-rail-step__copy">
                        <span class="af-rail-step__title">{{ s.title }}</span>
                        <span class="af-rail-step__desc d-none d-lg-inline">{{ s.desc }}</span>
                    </span>
                </button>
            </nav>

            <!-- Main Body -->
            <div class="af-wizard__body">
                <div class="af-wizard__content">
                    <!-- Legacy Course Read-Only / One-Click Duplicate Callout -->
                    <div
                        v-if="isLegacy"
                        class="af-legacy-callout mb-4"
                        role="region"
                        :aria-label="t('studio.legacy_banner_title')"
                    >
                        <div class="d-flex align-center justify-space-between flex-wrap ga-3">
                            <div class="d-flex align-center ga-3">
                                <AppIcon name="solar:shield-warning-bold-duotone" :size="28" class="text-gold" />
                                <div>
                                    <div class="font-weight-bold text-gold">{{ t('studio.legacy_banner_title') }}</div>
                                    <div class="text-body-2 text-medium-emphasis">
                                        {{ t('studio.legacy_banner_desc') }}
                                    </div>
                                </div>
                            </div>
                            <AppButton
                                v-if="isAdmin"
                                variant="gold"
                                icon="solar:copy-bold-duotone"
                                :loading="transitioning"
                                @click="runDuplicate"
                            >
                                {{ t('studio.duplicate_now_btn') }}
                            </AppButton>
                        </div>
                    </div>

                    <!-- Alerts -->
                    <v-alert
                        v-if="errorBanner"
                        type="error"
                        variant="tonal"
                        closable
                        class="mb-4"
                        @click:close="errorBanner = ''"
                    >
                        {{ errorBanner }}
                    </v-alert>

                    <v-alert
                        v-if="successBanner"
                        type="success"
                        variant="tonal"
                        closable
                        class="mb-4"
                        @click:close="successBanner = ''"
                    >
                        <div class="font-weight-bold">{{ successBanner }}</div>
                        <div class="text-caption">{{ t('wizard.publish_Next_steps') }}</div>
                    </v-alert>

                    <!-- Contextual Step-by-Step Guide Strip -->
                    <div class="sp-step-guide mb-4">
                        <div class="sp-step-guide__head">
                            <span class="sp-step-guide__icon">✦</span>
                            <strong>{{ stepGuide.title }}</strong>
                        </div>
                        <p class="sp-step-guide__body">{{ stepGuide.body }}</p>
                        <p class="sp-step-guide__tip">{{ stepGuide.tip }}</p>
                    </div>

                    <!-- Starter Screen: Choose Department & Template -->
                    <section v-if="!builderState?.program" class="af-wizard-card">
                        <div class="d-flex align-center ga-3 mb-3">
                            <AppIcon name="solar:magic-stick-3-bold-duotone" :size="28" class="text-gold" />
                            <div>
                                <h3 class="text-h5 font-weight-bold">{{ t('wizard.template_pick_title') }}</h3>
                                <p class="text-body-2 text-medium-emphasis mb-0">
                                    {{ t('wizard.template_pick_desc') }}
                                </p>
                            </div>
                        </div>

                        <v-row class="mt-2">
                            <v-col cols="12" md="5">
                                <label class="af-field-label">{{ t('programs.department') }}</label>
                                <v-select
                                    v-model="starterForm.department_id"
                                    :items="departments"
                                    :item-title="(d) => pick(d.names || d.name) || d.name"
                                    item-value="id"
                                    variant="outlined"
                                    density="comfortable"
                                />
                            </v-col>
                            <v-col cols="12" md="7">
                                <label class="af-field-label">{{ t('wizard.template_pick_title') }}</label>
                                <div class="af-template-grid">
                                    <button
                                        v-for="tpl in templates"
                                        :key="tpl.key"
                                        type="button"
                                        class="af-template-card"
                                        :class="{ 'af-template-card--active': starterForm.template === tpl.key }"
                                        @click="starterForm.template = tpl.key"
                                    >
                                        <div class="d-flex align-center justify-space-between mb-1">
                                            <span class="font-weight-bold text-gold">
                                                {{ te(tpl.label_key) ? t(tpl.label_key) : tpl.key }}
                                            </span>
                                            <AppIcon name="solar:check-circle-bold-duotone" :size="18" class="text-gold" />
                                        </div>
                                    </button>
                                </div>
                            </v-col>
                        </v-row>

                        <div class="d-flex justify-end mt-4">
                            <AppButton
                                variant="gold"
                                size="lg"
                                icon="solar:magic-stick-3-bold-duotone"
                                :loading="creatingDraft"
                                @click="startFromTemplate"
                            >
                                {{ t('wizard.new_course_btn') }}
                            </AppButton>
                        </div>
                    </section>

                    <!-- TAB 1: BASICS, CATEGORY, TAGS, INTRO VIDEO & COVER -->
                    <section v-else-if="currentStep === 1" class="af-wizard-card">
                        <div class="d-flex flex-wrap align-center justify-space-between ga-3 mb-4">
                            <div>
                                <h3 class="text-h6 font-weight-bold">{{ t('studio.tab_basics') }}</h3>
                                <p class="text-body-2 text-medium-emphasis mb-0">{{ t('wizard.why_title') }}</p>
                            </div>
                            <div class="d-flex flex-wrap align-center ga-2">
                                <div class="af-lang-pills">
                                    <button
                                        v-for="l in ['ar', 'en', 'fr']"
                                        :key="l"
                                        type="button"
                                        class="af-lang-pill"
                                        :class="{ 'af-lang-pill--active': langTab === l }"
                                        @click="langTab = l"
                                    >
                                        {{ l.toUpperCase() }}
                                    </button>
                                </div>
                                <v-btn
                                    size="small"
                                    variant="tonal"
                                    color="primary"
                                    @click="copyBasicsToOtherLangs"
                                >
                                    {{ quickLabels.copyLangs }}
                                </v-btn>
                            </div>
                        </div>

                        <v-row>
                            <v-col cols="12" md="8">
                                <v-row dense class="mb-2">
                                    <v-col cols="12" sm="6">
                                        <v-select
                                            v-model="basicsForm.category_id"
                                            :items="categories"
                                            :item-title="(c) => `${'— '.repeat(c.depth || 0)}${pick(c.names) || c.slug}`"
                                            item-value="id"
                                            :label="t('studio.category_label')"
                                            variant="outlined"
                                            density="comfortable"
                                            clearable
                                            @update:model-value="scheduleAutosave"
                                        />
                                    </v-col>
                                    <v-col cols="12" sm="6">
                                        <v-select
                                            v-model="basicsForm.department_id"
                                            :items="departments"
                                            :item-title="(d) => pick(d.names || d.name) || d.name"
                                            item-value="id"
                                            :label="t('programs.department')"
                                            variant="outlined"
                                            density="comfortable"
                                            @update:model-value="scheduleAutosave"
                                        />
                                    </v-col>
                                </v-row>

                                <div class="mb-3">
                                    <div class="d-flex align-center justify-space-between mb-1">
                                        <label class="af-field-label">
                                            {{ t('programs.title_field') }} ({{ langTab.toUpperCase() }})
                                        </label>
                                        <span class="text-caption text-gold">{{ t('wizard.example_title_ar') }}</span>
                                    </div>
                                    <v-text-field
                                        v-model="basicsForm.titles[langTab]"
                                        variant="outlined"
                                        density="comfortable"
                                        :dir="langTab === 'ar' ? 'rtl' : 'ltr'"
                                        @update:model-value="scheduleAutosave"
                                    />
                                </div>

                                <div class="mb-3">
                                    <label class="af-field-label">
                                        {{ t('studio.summary') }} ({{ langTab.toUpperCase() }})
                                    </label>
                                    <v-textarea
                                        v-model="basicsForm.summaries[langTab]"
                                        rows="2"
                                        variant="outlined"
                                        density="comfortable"
                                        :dir="langTab === 'ar' ? 'rtl' : 'ltr'"
                                        @update:model-value="scheduleAutosave"
                                    />
                                </div>

                                <div class="mb-3">
                                    <label class="af-field-label">
                                        {{ t('programs.description') }} ({{ langTab.toUpperCase() }})
                                    </label>
                                    <v-textarea
                                        v-model="basicsForm.descriptions[langTab]"
                                        rows="4"
                                        variant="outlined"
                                        density="comfortable"
                                        :dir="langTab === 'ar' ? 'rtl' : 'ltr'"
                                        @update:model-value="scheduleAutosave"
                                    />
                                </div>

                                <v-row dense>
                                    <v-col cols="12" sm="6">
                                        <v-text-field
                                            v-model="basicsForm.intro_video_url"
                                            :label="t('studio.intro_video_label')"
                                            placeholder="https://www.youtube.com/embed/..."
                                            dir="ltr"
                                            variant="outlined"
                                            density="comfortable"
                                            @blur="scheduleAutosave"
                                        />
                                    </v-col>
                                    <v-col cols="12" sm="6">
                                        <v-text-field
                                            v-model="newTag"
                                            :label="t('studio.tags_label')"
                                            :placeholder="t('studio.tags_placeholder')"
                                            variant="outlined"
                                            density="comfortable"
                                            @keydown.enter.prevent="addTag"
                                        />
                                        <div v-if="basicsForm.tags.length" class="d-flex flex-wrap ga-1 mt-1">
                                            <AppChip
                                                v-for="tg in basicsForm.tags"
                                                :key="tg"
                                                variant="gold"
                                                size="sm"
                                                @click="removeTag(tg)"
                                            >
                                                #{{ tg }} ×
                                            </AppChip>
                                        </div>
                                    </v-col>
                                </v-row>
                            </v-col>

                            <v-col cols="12" md="4">
                                <div class="af-cover-box mb-4">
                                    <div class="af-field-label mb-2">{{ t('wizard.cover_label') }}</div>
                                    <div v-if="builderState.program.cover_url" class="text-caption text-success mb-2">
                                        ✓ Cover uploaded
                                    </div>
                                    <v-progress-linear
                                        v-if="uploadingCover"
                                        :model-value="coverProgress"
                                        color="primary"
                                        height="8"
                                        rounded
                                        class="mb-2"
                                    />
                                    <label class="af-upload-btn">
                                        <AppIcon name="solar:upload-bold-duotone" :size="18" />
                                        <span>{{ t('wizard.cover_upload_btn') }}</span>
                                        <input
                                            type="file"
                                            accept="image/jpeg,image/png,image/webp"
                                            class="d-none"
                                            @change="onCoverFileChange"
                                        />
                                    </label>
                                </div>

                                <v-select
                                    v-model="basicsForm.level"
                                    :items="['beginner', 'intermediate', 'advanced']"
                                    :label="t('programs.level')"
                                    variant="outlined"
                                    density="comfortable"
                                    @update:model-value="scheduleAutosave"
                                />
                                <v-text-field
                                    v-model="basicsForm.age_range"
                                    :label="t('studio.age_range')"
                                    variant="outlined"
                                    density="comfortable"
                                    @update:model-value="scheduleAutosave"
                                />
                                <v-text-field
                                    v-model.number="basicsForm.sessions_count"
                                    type="number"
                                    :label="t('studio.sessions_count')"
                                    variant="outlined"
                                    density="comfortable"
                                    @update:model-value="scheduleAutosave"
                                />
                                <v-text-field
                                    v-model.number="basicsForm.minutes_per_session"
                                    type="number"
                                    :label="t('studio.minutes')"
                                    variant="outlined"
                                    density="comfortable"
                                    @update:model-value="scheduleAutosave"
                                />
                                <v-text-field
                                    v-model.number="basicsForm.weeks"
                                    type="number"
                                    :label="t('studio.weeks')"
                                    variant="outlined"
                                    density="comfortable"
                                    @update:model-value="scheduleAutosave"
                                />
                            </v-col>
                        </v-row>
                    </section>

                    <!-- TAB 2: CURRICULUM (UNITS + LESSONS + ATTACHMENTS + FREE PREVIEW) -->
                    <section v-else-if="currentStep === 2" class="af-wizard-card">
                        <div class="d-flex flex-wrap align-center justify-space-between ga-3 mb-4">
                            <div>
                                <h3 class="text-h6 font-weight-bold">{{ t('studio.tab_curriculum') }}</h3>
                                <p class="text-body-2 text-medium-emphasis mb-0">{{ t('wizard.drag_hint') }}</p>
                            </div>
                            <div class="d-flex flex-wrap ga-2">
                                <AppButton
                                    variant="ghost"
                                    icon="solar:magic-stick-3-bold-duotone"
                                    @click="addStarterModules"
                                >
                                    {{ quickLabels.starterModules }}
                                </AppButton>
                                <AppButton
                                    variant="secondary"
                                    icon="lucide:plus"
                                    @click="addUnit"
                                >
                                    {{ t('wizard.add_unit_btn') }}
                                </AppButton>
                                <AppButton
                                    variant="gold"
                                    icon="solar:check-circle-bold-duotone"
                                    :loading="savingStructure"
                                    @click="saveStructureNow"
                                >
                                    {{ t('wizard.save_structure_btn') }}
                                </AppButton>
                            </div>
                        </div>

                        <!-- Units List -->
                        <div class="af-unit-list mb-6">
                            <div
                                v-for="(u, uIdx) in editableUnits"
                                :key="u.id || `new-${uIdx}`"
                                class="af-unit-card"
                                draggable="true"
                                @dragstart="onUnitDragStart(uIdx)"
                                @dragover.prevent
                                @drop="onUnitDrop(uIdx)"
                            >
                                <div class="d-flex align-center flex-wrap ga-3 mb-3">
                                    <AppIcon name="lucide:grip-vertical" :size="18" class="text-gold cursor-grab" />
                                    <span class="af-unit-card__badge">#{{ uIdx + 1 }}</span>
                                    <v-text-field
                                        v-model="u.titles.ar"
                                        label="العنوان (AR)"
                                        variant="outlined"
                                        density="compact"
                                        hide-details
                                        class="flex-1-1"
                                    />
                                    <v-text-field
                                        v-model="u.titles.en"
                                        label="Title (EN)"
                                        variant="outlined"
                                        density="compact"
                                        hide-details
                                        class="flex-1-1"
                                    />
                                    <v-text-field
                                        v-model="u.titles.fr"
                                        label="Titre (FR)"
                                        variant="outlined"
                                        density="compact"
                                        hide-details
                                        class="flex-1-1"
                                    />
                                    <div class="d-flex ga-1">
                                        <v-btn
                                            icon
                                            size="small"
                                            variant="text"
                                            :disabled="uIdx === 0"
                                            @click="moveUnit(uIdx, -1)"
                                        >
                                            <AppIcon name="lucide:arrow-up" :size="16" />
                                        </v-btn>
                                        <v-btn
                                            icon
                                            size="small"
                                            variant="text"
                                            :disabled="uIdx === editableUnits.length - 1"
                                            @click="moveUnit(uIdx, 1)"
                                        >
                                            <AppIcon name="lucide:arrow-down" :size="16" />
                                        </v-btn>
                                    </div>
                                </div>

                                <!-- Lessons inside unit -->
                                <div v-if="u.lessons?.length" class="af-unit-lessons">
                                    <div
                                        v-for="(l, lIdx) in u.lessons"
                                        :key="l.id"
                                        class="af-unit-lesson-pill cursor-pointer"
                                        @click="editExistingLesson(l)"
                                    >
                                        <AppIcon name="solar:document-text-bold-duotone" :size="16" class="text-gold" />
                                        <span class="flex-1-1 font-weight-semibold">
                                            {{ pick(l.titles) || l.title }}
                                        </span>
                                        <AppChip v-if="l.free_preview" variant="success" size="sm">
                                            {{ t('studio.free_preview_label') }}
                                        </AppChip>
                                        <v-chip size="x-small" variant="tonal">{{ l.kind }}</v-chip>
                                        <v-btn
                                            icon
                                            size="x-small"
                                            variant="text"
                                            :disabled="lIdx === 0"
                                            @click.stop="moveLessonInUnit(uIdx, lIdx, -1)"
                                        >
                                            <AppIcon name="lucide:arrow-up" :size="14" />
                                        </v-btn>
                                        <v-btn
                                            icon
                                            size="x-small"
                                            variant="text"
                                            :disabled="lIdx === u.lessons.length - 1"
                                            @click.stop="moveLessonInUnit(uIdx, lIdx, 1)"
                                        >
                                            <AppIcon name="lucide:arrow-down" :size="14" />
                                        </v-btn>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Lesson Authoring Box -->
                        <div class="af-unit-card">
                            <div class="d-flex flex-wrap align-center justify-space-between ga-2 mb-3">
                                <h4 class="text-subtitle-1 font-weight-bold mb-0">
                                    {{ lessonForm.id ? t('learning.edit') : t('learning.add') }}
                                </h4>
                                <v-btn
                                    size="x-small"
                                    variant="tonal"
                                    color="primary"
                                    @click="copyLessonTitleToOtherLangs"
                                >
                                    {{ quickLabels.copyLessonTitle }}
                                </v-btn>
                            </div>

                            <v-alert
                                v-if="!editableUnits.some((u) => u.id)"
                                type="info"
                                variant="tonal"
                                density="compact"
                                class="mb-3"
                            >
                                {{ quickLabels.saveFirstHint }}
                            </v-alert>

                            <!-- 1-Click Lesson Type Presets (Video / PDF / Live / Project) -->
                            <div class="sp-preset-bar mb-4">
                                <span class="sp-preset-bar__label">{{ quickLabels.presetsLabel }}</span>
                                <button type="button" class="sp-preset-btn" :class="{ 'is-active': lessonForm.kind === 'video' }" @click="setLessonPreset('video')">{{ quickLabels.presetVideo }}</button>
                                <button type="button" class="sp-preset-btn" :class="{ 'is-active': lessonForm.kind === 'file' }" @click="setLessonPreset('file')">{{ quickLabels.presetPdf }}</button>
                                <button type="button" class="sp-preset-btn" :class="{ 'is-active': lessonForm.kind === 'session' }" @click="setLessonPreset('session')">{{ quickLabels.presetLive }}</button>
                                <button type="button" class="sp-preset-btn" :class="{ 'is-active': lessonForm.kind === 'assignment' }" @click="setLessonPreset('assignment')">{{ quickLabels.presetTask }}</button>
                            </div>
                            <v-row>
                                <v-col cols="12" md="7">
                                    <v-select
                                        v-model="lessonForm.course_unit_id"
                                        :items="editableUnits.filter((u) => u.id)"
                                        :item-title="(u) => pick(u.titles)"
                                        item-value="id"
                                        label="Course Unit / الوحدة الدراسية"
                                        variant="outlined"
                                        density="comfortable"
                                    />
                                    <v-row dense>
                                        <v-col cols="12" sm="4">
                                            <v-text-field
                                                v-model="lessonForm.titles.ar"
                                                label="عنوان الدرس (AR)"
                                                variant="outlined"
                                                density="comfortable"
                                            />
                                        </v-col>
                                        <v-col cols="12" sm="4">
                                            <v-text-field
                                                v-model="lessonForm.titles.en"
                                                label="Lesson Title (EN)"
                                                dir="ltr"
                                                variant="outlined"
                                                density="comfortable"
                                            />
                                        </v-col>
                                        <v-col cols="12" sm="4">
                                            <v-text-field
                                                v-model="lessonForm.titles.fr"
                                                label="Titre (FR)"
                                                dir="ltr"
                                                variant="outlined"
                                                density="comfortable"
                                            />
                                        </v-col>
                                    </v-row>

                                    <v-row dense>
                                        <v-col cols="12" sm="4">
                                            <v-select
                                                v-model="lessonForm.kind"
                                                :items="lessonKinds"
                                                item-title="title"
                                                item-value="value"
                                                :label="t('learning.kind')"
                                                variant="outlined"
                                                density="comfortable"
                                            />
                                        </v-col>
                                        <v-col cols="6" sm="4">
                                            <v-text-field
                                                v-model.number="lessonForm.duration_minutes"
                                                type="number"
                                                min="0"
                                                max="1440"
                                                :label="t('studio.duration_minutes_label')"
                                                variant="outlined"
                                                density="comfortable"
                                            />
                                        </v-col>
                                        <v-col cols="6" sm="4">
                                            <v-select
                                                v-model="lessonForm.status"
                                                :items="['published', 'draft']"
                                                :label="t('learning.status')"
                                                variant="outlined"
                                                density="comfortable"
                                            />
                                        </v-col>
                                    </v-row>

                                    <v-switch
                                        v-if="!['session', 'assignment', 'quiz'].includes(lessonForm.kind)"
                                        v-model="lessonForm.free_preview"
                                        color="primary"
                                        inset
                                        hide-details
                                        :label="t('studio.free_preview_label')"
                                        class="mb-3"
                                    />

                                    <v-text-field
                                        v-if="lessonForm.kind === 'video'"
                                        v-model="lessonForm.video_url"
                                        label="Video URL (https://...)"
                                        dir="ltr"
                                        variant="outlined"
                                        density="comfortable"
                                    />

                                    <v-textarea
                                        v-model="lessonForm.body"
                                        rows="4"
                                        label="Lesson Content & Study Notes / محتوى الدرس"
                                        variant="outlined"
                                        density="comfortable"
                                    />

                                    <div class="mb-3">
                                        <v-file-input
                                            label="Primary File (PDF / Audio / Video)"
                                            variant="outlined"
                                            density="comfortable"
                                            @update:model-value="(files) => (lessonForm.file = Array.isArray(files) ? files[0] : files)"
                                        />
                                        <v-progress-linear
                                            v-if="savingLesson && lessonUploadProgress > 0"
                                            :model-value="lessonUploadProgress"
                                            color="primary"
                                            height="8"
                                            rounded
                                        />
                                    </div>

                                    <div class="d-flex ga-2">
                                        <AppButton
                                            variant="gold"
                                            icon="solar:check-circle-bold-duotone"
                                            :loading="savingLesson"
                                            @click="submitLesson"
                                        >
                                            {{ t('learning.save') }}
                                        </AppButton>
                                        <AppButton
                                            v-if="lessonForm.id"
                                            variant="ghost"
                                            @click="resetLessonForm"
                                        >
                                            {{ t('common.cancel') }}
                                        </AppButton>
                                    </div>
                                </v-col>

                                <!-- Multiple Attachments Manager (when editing an existing lesson) -->
                                <v-col cols="12" md="5">
                                    <div class="af-field-label mb-2">
                                        {{ t('nav.content') }} ({{ builderState.lessons?.length || 0 }})
                                    </div>
                                    <div class="af-unit-lessons mb-4">
                                        <div
                                            v-for="l in builderState.lessons || []"
                                            :key="l.id"
                                            class="af-unit-lesson-pill cursor-pointer"
                                            @click="editExistingLesson(l)"
                                        >
                                            <AppIcon name="solar:book-2-bold-duotone" :size="18" class="text-gold" />
                                            <div class="flex-1-1">
                                                <div class="font-weight-bold">{{ pick(l.titles) || l.title }}</div>
                                                <div class="text-caption text-medium-emphasis">
                                                    {{ l.kind }} · {{ l.status }}
                                                    <span v-if="l.duration_minutes"> · {{ l.duration_minutes }}m</span>
                                                </div>
                                            </div>
                                            <AppIcon name="lucide:pen-line" :size="15" />
                                        </div>
                                    </div>

                                    <div v-if="lessonForm.id" class="af-cover-box">
                                        <div class="font-weight-bold text-caption mb-2">
                                            Attachments ({{ lessonForm.files?.length || 0 }})
                                        </div>
                                        <div
                                            v-for="f in lessonForm.files"
                                            :key="f.id"
                                            class="d-flex align-center justify-space-between text-caption py-1 border-b"
                                        >
                                            <span class="text-truncate">{{ f.name }}</span>
                                            <button
                                                type="button"
                                                class="text-error ms-2"
                                                @click="onRemoveAttachment(f)"
                                            >
                                                ×
                                            </button>
                                        </div>
                                        <div class="d-flex align-center ga-2 mt-2">
                                            <select v-model="attachmentKind" class="af-mini-select">
                                                <option value="file">PDF / Doc</option>
                                                <option value="audio">Audio</option>
                                                <option value="video">Video</option>
                                            </select>
                                            <label class="af-upload-btn flex-grow-1">
                                                <AppIcon name="lucide:paperclip" :size="15" />
                                                <span>+ Attachment</span>
                                                <input
                                                    type="file"
                                                    class="d-none"
                                                    :disabled="uploadingAttachment"
                                                    @change="onAddExtraAttachment"
                                                />
                                            </label>
                                        </div>
                                    </div>
                                </v-col>
                            </v-row>
                        </div>
                    </section>

                    <!-- TAB 3: LIVE CIRCLES & SCHEDULE GENERATOR -->
                    <section v-else-if="currentStep === 3" class="af-wizard-card">
                        <h3 class="text-h6 font-weight-bold mb-1">{{ t('studio.tab_circles') }}</h3>
                        <p class="text-body-2 text-medium-emphasis mb-4">{{ t('wizard.step_4_desc') }}</p>

                        <v-row>
                            <v-col cols="12" md="7">
                                <v-text-field
                                    v-model="scheduleForm.name"
                                    :label="t('programs.cohort_name')"
                                    variant="outlined"
                                    density="comfortable"
                                />
                                <v-row dense>
                                    <v-col cols="12" sm="6">
                                        <v-select
                                            v-model="scheduleForm.teacher_id"
                                            :items="teachers"
                                            item-title="name"
                                            item-value="id"
                                            :label="t('roles.teacher')"
                                            variant="outlined"
                                            density="comfortable"
                                        />
                                    </v-col>
                                    <v-col cols="12" sm="6">
                                        <v-text-field
                                            v-model.number="scheduleForm.capacity"
                                            type="number"
                                            min="1"
                                            max="30"
                                            :label="t('programs.capacity')"
                                            variant="outlined"
                                            density="comfortable"
                                        />
                                    </v-col>
                                </v-row>

                                <v-row dense>
                                    <v-col cols="12" sm="4">
                                        <v-select
                                            v-model="scheduleForm.timezone"
                                            :items="timezones"
                                            :label="t('programs.timezone')"
                                            variant="outlined"
                                            density="comfortable"
                                        />
                                    </v-col>
                                    <v-col cols="12" sm="4">
                                        <v-text-field
                                            v-model="scheduleForm.start_date"
                                            type="date"
                                            :label="t('programs.start_date')"
                                            variant="outlined"
                                            density="comfortable"
                                        />
                                    </v-col>
                                    <v-col cols="12" sm="4">
                                        <v-text-field
                                            v-model="scheduleForm.start_time"
                                            type="time"
                                            :label="t('programs.start_time')"
                                            variant="outlined"
                                            density="comfortable"
                                        />
                                    </v-col>
                                </v-row>

                                <div class="mb-4">
                                    <div class="af-field-label mb-2">{{ t('programs.weekdays') }}</div>
                                    <div class="d-flex flex-wrap ga-2">
                                        <button
                                            v-for="wd in allWeekdays"
                                            :key="wd.code"
                                            type="button"
                                            class="af-lang-pill"
                                            :class="{ 'af-lang-pill--active': scheduleForm.weekdays.includes(wd.code) }"
                                            @click="toggleWeekday(wd.code)"
                                        >
                                            {{ wd.label }}
                                        </button>
                                    </div>
                                </div>

                                <AppButton
                                    v-if="isAdmin"
                                    variant="gold"
                                    icon="solar:calendar-bold-duotone"
                                    :loading="generatingSchedule"
                                    @click="submitSchedule"
                                >
                                    {{ t('wizard.step_4') }}
                                </AppButton>
                            </v-col>

                            <v-col cols="12" md="5">
                                <div class="af-field-label mb-2">
                                    Generated Circles ({{ builderState.circles?.length || 0 }})
                                </div>
                                <div class="af-unit-lessons">
                                    <div
                                        v-for="c in builderState.circles || []"
                                        :key="c.id"
                                        class="af-unit-card"
                                    >
                                        <div class="font-weight-bold text-gold">{{ c.name }}</div>
                                        <div class="text-caption text-medium-emphasis">
                                            {{ c.timezone }} · {{ c.start_date }} · {{ c.start_time }}
                                        </div>
                                    </div>
                                </div>
                            </v-col>
                        </v-row>
                    </section>

                    <!-- TAB 4: PRICING & ACCESS -->
                    <section v-else-if="currentStep === 4" class="af-wizard-card">
                        <h3 class="text-h6 font-weight-bold mb-1">{{ t('studio.tab_pricing') }}</h3>
                        <p class="text-body-2 text-medium-emphasis mb-4">{{ t('wizard.step_5_desc') }}</p>

                        <v-row>
                            <v-col cols="12" md="7">
                                <v-row dense>
                                    <v-col cols="12" sm="4">
                                        <v-text-field
                                            v-model="pricingForm.names.ar"
                                            label="اسم الباقة (AR)"
                                            variant="outlined"
                                            density="comfortable"
                                        />
                                    </v-col>
                                    <v-col cols="12" sm="4">
                                        <v-text-field
                                            v-model="pricingForm.names.en"
                                            label="Plan Name (EN)"
                                            dir="ltr"
                                            variant="outlined"
                                            density="comfortable"
                                        />
                                    </v-col>
                                    <v-col cols="12" sm="4">
                                        <v-text-field
                                            v-model="pricingForm.names.fr"
                                            label="Nom de la formule (FR)"
                                            dir="ltr"
                                            variant="outlined"
                                            density="comfortable"
                                        />
                                    </v-col>
                                </v-row>

                                <v-row dense>
                                    <v-col cols="6" sm="3">
                                        <v-text-field
                                            v-model.number="pricingForm.price_eur"
                                            type="number"
                                            label="Price (EUR €)"
                                            variant="outlined"
                                            density="comfortable"
                                        />
                                    </v-col>
                                    <v-col cols="6" sm="3">
                                        <v-text-field
                                            v-model.number="pricingForm.sessions_per_month"
                                            type="number"
                                            label="Sessions / Mo"
                                            variant="outlined"
                                            density="comfortable"
                                        />
                                    </v-col>
                                    <v-col cols="6" sm="3">
                                        <v-text-field
                                            v-model.number="pricingForm.group_size"
                                            type="number"
                                            label="Group Size"
                                            variant="outlined"
                                            density="comfortable"
                                        />
                                    </v-col>
                                    <v-col cols="6" sm="3">
                                        <v-text-field
                                            v-model.number="pricingForm.access_days"
                                            type="number"
                                            min="1"
                                            max="3650"
                                            label="Access Days"
                                            variant="outlined"
                                            density="comfortable"
                                        />
                                    </v-col>
                                </v-row>

                                <AppButton
                                    v-if="isAdmin"
                                    variant="gold"
                                    icon="solar:wallet-bold-duotone"
                                    :loading="savingPricing"
                                    @click="submitPricing"
                                >
                                    {{ t('common.save') }}
                                </AppButton>
                            </v-col>

                            <v-col cols="12" md="5">
                                <div class="af-field-label mb-2">
                                    Active Tuition Plans ({{ builderState.plans?.length || 0 }})
                                </div>
                                <div class="af-unit-lessons">
                                    <div
                                        v-for="pl in builderState.plans || []"
                                        :key="pl.id"
                                        class="af-unit-lesson-pill"
                                    >
                                        <AppIcon name="solar:wallet-bold-duotone" :size="18" class="text-gold" />
                                        <div class="flex-1-1">
                                            <div class="font-weight-bold">{{ pick(pl.names) }}</div>
                                            <div class="text-caption text-medium-emphasis">
                                                {{ pl.sessions_per_month }} sessions/mo · Group of {{ pl.group_size }}
                                            </div>
                                        </div>
                                        <span class="font-weight-bold text-gold">
                                            {{ formatEur(pl.price_cents) }}
                                        </span>
                                    </div>
                                </div>
                            </v-col>
                        </v-row>
                    </section>

                    <!-- TAB 5: EXTRAS (OUTCOMES, REQUIREMENTS, AUDIENCE, FAQS, PREREQUISITES, CERTIFICATE) -->
                    <section v-else-if="currentStep === 5" class="af-wizard-card">
                        <div class="d-flex flex-wrap align-center justify-space-between ga-3 mb-4">
                            <div>
                                <h3 class="text-h6 font-weight-bold">{{ t('studio.tab_extras') }}</h3>
                                <p class="text-body-2 text-medium-emphasis mb-0">{{ t('studio.outcomes_title') }}</p>
                            </div>
                            <div class="d-flex flex-wrap align-center ga-2">
                                <div class="af-lang-pills">
                                    <button
                                        v-for="l in ['ar', 'en', 'fr']"
                                        :key="l"
                                        type="button"
                                        class="af-lang-pill"
                                        :class="{ 'af-lang-pill--active': langTab === l }"
                                        @click="langTab = l"
                                    >
                                        {{ l.toUpperCase() }}
                                    </button>
                                </div>
                                <v-btn
                                    size="small"
                                    variant="tonal"
                                    color="primary"
                                    @click="copyBasicsToOtherLangs"
                                >
                                    {{ quickLabels.copyLangs }}
                                </v-btn>
                            </div>
                        </div>

                        <v-row>
                            <!-- Outcomes, Requirements, Audience -->
                            <v-col cols="12" md="6">
                                <div
                                    v-for="sec in [
                                        { key: 'outcomes', label: t('studio.outcomes_title') },
                                        { key: 'requirements', label: t('studio.requirements_title') },
                                        { key: 'audience', label: t('studio.audience_title') },
                                    ]"
                                    :key="sec.key"
                                    class="af-unit-card mb-4"
                                >
                                    <div class="d-flex align-center justify-space-between mb-2">
                                        <span class="font-weight-bold">{{ sec.label }} ({{ langTab.toUpperCase() }})</span>
                                        <AppButton
                                            size="sm"
                                            variant="ghost"
                                            icon="lucide:plus"
                                            @click="extrasForm[sec.key][langTab].push('')"
                                        >
                                            {{ t('studio.add_item_btn') }}
                                        </AppButton>
                                    </div>
                                    <div
                                        v-for="(_, idx) in extrasForm[sec.key][langTab]"
                                        :key="idx"
                                        class="d-flex align-center ga-2 mb-2"
                                    >
                                        <v-text-field
                                            v-model="extrasForm[sec.key][langTab][idx]"
                                            density="compact"
                                            variant="outlined"
                                            hide-details
                                            :dir="langTab === 'ar' ? 'rtl' : 'ltr'"
                                        />
                                        <v-btn
                                            v-if="extrasForm[sec.key][langTab].length > 1"
                                            icon
                                            size="x-small"
                                            variant="text"
                                            @click="extrasForm[sec.key][langTab].splice(idx, 1)"
                                        >
                                            <AppIcon name="lucide:trash-2" :size="15" />
                                        </v-btn>
                                    </div>
                                </div>
                            </v-col>

                            <!-- FAQs, Prerequisites & Certificate -->
                            <v-col cols="12" md="6">
                                <div class="af-unit-card mb-4">
                                    <div class="d-flex align-center justify-space-between mb-2">
                                        <span class="font-weight-bold">{{ t('studio.faqs_title') }} ({{ langTab.toUpperCase() }})</span>
                                        <AppButton
                                            size="sm"
                                            variant="ghost"
                                            icon="lucide:plus"
                                            @click="extrasForm.faqs[langTab].push({ question: '', answer: '' })"
                                        >
                                            {{ t('studio.add_faq_btn') }}
                                        </AppButton>
                                    </div>
                                    <div
                                        v-for="(faq, fIdx) in extrasForm.faqs[langTab]"
                                        :key="fIdx"
                                        class="pa-3 mb-2 rounded border"
                                    >
                                        <v-text-field
                                            v-model="faq.question"
                                            :label="t('studio.faq_question')"
                                            density="compact"
                                            variant="outlined"
                                            class="mb-2"
                                        />
                                        <v-textarea
                                            v-model="faq.answer"
                                            :label="t('studio.faq_answer')"
                                            rows="2"
                                            density="compact"
                                            variant="outlined"
                                            hide-details
                                        />
                                    </div>
                                </div>

                                <div class="af-unit-card mb-4">
                                    <v-text-field
                                        v-model="extrasForm.prerequisites_csv"
                                        :label="t('programs.prereq') + ' (Program codes, comma-separated)'"
                                        dir="ltr"
                                        variant="outlined"
                                        density="comfortable"
                                    />
                                    <v-switch
                                        v-model="extrasForm.certificate_enabled"
                                        color="primary"
                                        inset
                                        hide-details
                                        :label="t('studio.certificate_toggle')"
                                    />
                                </div>

                                <AppButton
                                    variant="gold"
                                    icon="solar:check-circle-bold-duotone"
                                    :loading="savingExtras"
                                    @click="submitExtras"
                                >
                                    {{ t('common.save') }}
                                </AppButton>
                            </v-col>
                        </v-row>
                    </section>

                    <!-- TAB 6: SEO & SHARE IMAGE -->
                    <section v-else-if="currentStep === 6" class="af-wizard-card">
                        <div class="d-flex flex-wrap align-center justify-space-between ga-3 mb-4">
                            <div>
                                <h3 class="text-h6 font-weight-bold">{{ t('studio.tab_seo') }}</h3>
                            </div>
                            <div class="d-flex flex-wrap align-center ga-2">
                                <div class="af-lang-pills">
                                    <button
                                        v-for="l in ['ar', 'en', 'fr']"
                                        :key="l"
                                        type="button"
                                        class="af-lang-pill"
                                        :class="{ 'af-lang-pill--active': langTab === l }"
                                        @click="langTab = l"
                                    >
                                        {{ l.toUpperCase() }}
                                    </button>
                                </div>
                                <v-btn
                                    size="small"
                                    variant="tonal"
                                    color="primary"
                                    @click="copyBasicsToOtherLangs"
                                >
                                    {{ quickLabels.copyLangs }}
                                </v-btn>
                            </div>
                        </div>

                        <v-row>
                            <v-col cols="12" md="8">
                                <v-text-field
                                    v-model="seoForm.slug"
                                    :label="t('studio.seo_slug_label')"
                                    dir="ltr"
                                    variant="outlined"
                                    density="comfortable"
                                    class="mb-2"
                                />
                                <v-text-field
                                    v-model="seoForm.meta_titles[langTab]"
                                    :label="`${t('studio.seo_title_label')} (${langTab.toUpperCase()})`"
                                    :dir="langTab === 'ar' ? 'rtl' : 'ltr'"
                                    variant="outlined"
                                    density="comfortable"
                                    class="mb-2"
                                />
                                <v-textarea
                                    v-model="seoForm.meta_descriptions[langTab]"
                                    :label="`${t('studio.seo_desc_label')} (${langTab.toUpperCase()})`"
                                    :dir="langTab === 'ar' ? 'rtl' : 'ltr'"
                                    rows="3"
                                    variant="outlined"
                                    density="comfortable"
                                    class="mb-3"
                                />
                                <AppButton
                                    variant="gold"
                                    icon="solar:check-circle-bold-duotone"
                                    :loading="savingSeo"
                                    @click="submitSeo"
                                >
                                    {{ t('common.save') }}
                                </AppButton>
                            </v-col>

                            <v-col cols="12" md="4">
                                <div class="af-cover-box">
                                    <div class="af-field-label mb-2">Social Share Image (OpenGraph)</div>
                                    <div v-if="builderState.program.share_image_url" class="text-caption text-success mb-2">
                                        ✓ Share image uploaded
                                    </div>
                                    <label class="af-upload-btn">
                                        <AppIcon name="solar:upload-bold-duotone" :size="18" />
                                        <span>Upload Share Image</span>
                                        <input
                                            type="file"
                                            accept="image/jpeg,image/png,image/webp"
                                            class="d-none"
                                            :disabled="uploadingShareImage"
                                            @change="onShareImageChange"
                                        />
                                    </label>
                                </div>
                            </v-col>
                        </v-row>
                    </section>

                    <!-- TAB 7: READINESS CHECKLIST, PREVIEW & PUBLISH -->
                    <section v-else-if="currentStep === 7" class="af-wizard-card">
                        <div class="d-flex flex-wrap align-center justify-space-between ga-3 mb-4">
                            <div>
                                <h3 class="text-h6 font-weight-bold">{{ t('wizard.readiness_title') }}</h3>
                                <p class="text-body-2 text-medium-emphasis mb-0">
                                    {{ readiness.ready ? t('wizard.readiness_ready') : t('wizard.readiness_missing') }}
                                </p>
                            </div>
                            <v-chip
                                :color="readiness.ready ? 'success' : 'warning'"
                                variant="flat"
                                size="large"
                            >
                                {{ (builderState.program.state || builderState.program.workflow_state || 'draft').toUpperCase() }}
                            </v-chip>
                        </div>

                        <!-- Interactive Readiness Checklist -->
                        <div v-if="readiness.missing?.length" class="af-readiness-list mb-6">
                            <button
                                v-for="item in readiness.missing"
                                :key="item.key"
                                type="button"
                                class="af-readiness-item"
                                @click="currentStep = stepNumberForKey(item.step)"
                            >
                                <AppIcon name="solar:danger-triangle-bold-duotone" :size="20" class="text-warning" />
                                <span class="flex-1-1 font-weight-bold text-start">
                                    {{ item.key }} — {{ te(item.message_key) ? t(item.message_key) : item.message_key }}
                                </span>
                                <span class="af-readiness-item__jump">
                                    {{ t('wizard.jump_to_step') }} ({{ item.step }}) →
                                </span>
                            </button>
                        </div>

                        <div v-else class="af-readiness-ready mb-6">
                            <AppIcon name="solar:check-circle-bold-duotone" :size="32" class="text-success" />
                            <div class="font-weight-bold text-h6">{{ t('wizard.readiness_ready') }}</div>
                        </div>

                        <!-- Workflow Action Bar -->
                        <div class="d-flex flex-wrap align-center ga-3">
                            <AppButton
                                variant="secondary"
                                icon="solar:eye-bold-duotone"
                                @click="openStudentPreview"
                            >
                                {{ t('wizard.preview_btn') }}
                            </AppButton>

                            <AppButton
                                v-if="!isLegacy"
                                variant="ghost"
                                :loading="transitioning"
                                @click="runTransition('submit')"
                            >
                                Submit for Review
                            </AppButton>

                            <AppButton
                                v-if="isAdmin && !isLegacy"
                                variant="gold"
                                icon="solar:diploma-bold-duotone"
                                :disabled="!readiness.ready"
                                :loading="transitioning"
                                @click="runTransition('publish')"
                            >
                                Publish & Open Registration
                            </AppButton>

                            <AppButton
                                v-if="isAdmin"
                                variant="ghost"
                                icon="solar:copy-bold-duotone"
                                :loading="transitioning"
                                @click="runDuplicate"
                            >
                                {{ t('wizard.duplicate_btn') }}
                            </AppButton>
                        </div>
                    </section>

                    <!-- Step Footer Navigation -->
                    <footer v-if="builderState?.program" class="af-wizard__footer">
                        <AppButton
                            variant="ghost"
                            :disabled="currentStep <= 1"
                            @click="currentStep = Math.max(1, currentStep - 1)"
                        >
                            ← {{ t('wizard.prev_step') }}
                        </AppButton>

                        <div class="text-caption text-medium-emphasis">
                            {{ currentStep }} / 7
                        </div>

                        <AppButton
                            v-if="currentStep < 7"
                            variant="gold"
                            @click="currentStep = Math.min(7, currentStep + 1)"
                        >
                            {{ t('wizard.next_step') }} →
                        </AppButton>
                    </footer>
                </div>

                <!-- Contextual Step Help Slide-Over Drawer -->
                <aside v-if="showHelpDrawer" class="af-wizard__help">
                    <div class="d-flex align-center justify-space-between mb-3">
                        <h4 class="font-weight-bold text-gold mb-0">{{ t('design.context_help') }}</h4>
                        <v-btn icon size="small" variant="text" @click="showHelpDrawer = false">
                            <AppIcon name="lucide:x" :size="16" />
                        </v-btn>
                    </div>
                    <p class="text-body-2 text-medium-emphasis">
                        {{ t('design.context_help_subtitle') }}
                    </p>
                    <div class="af-help-callout mb-3">
                        <div class="font-weight-bold text-gold mb-1">{{ t('design.why_we_ask') }}</div>
                        <div class="text-caption">{{ t('wizard.why_title') }}</div>
                    </div>
                    <div class="af-help-callout">
                        <div class="font-weight-bold text-gold mb-1">{{ t('design.example_label') }}</div>
                        <div class="text-caption">{{ t('wizard.example_title_ar') }}</div>
                    </div>
                </aside>
            </div>

            <!-- Student Preview Modal -->
            <v-dialog v-model="showPreview" max-width="760">
                <v-card v-if="previewData" class="pa-6 af-preview-card">
                    <div class="d-flex align-center justify-space-between mb-4">
                        <div>
                            <div class="text-caption text-gold font-weight-bold">
                                {{ t('wizard.preview_title') }}
                            </div>
                            <h3 class="text-h5 font-weight-bold">
                                {{ pick(previewData.titles) }}
                            </h3>
                        </div>
                        <v-btn icon variant="text" @click="showPreview = false">
                            <AppIcon name="lucide:x" :size="18" />
                        </v-btn>
                    </div>
                    <p class="text-body-2 text-medium-emphasis mb-4">
                        {{ pick(previewData.descriptions) || pick(previewData.summaries) }}
                    </p>
                    <div class="af-unit-lessons">
                        <div
                            v-for="(l, idx) in previewData.lessons || []"
                            :key="idx"
                            class="af-unit-lesson-pill"
                        >
                            <AppIcon name="solar:book-2-bold-duotone" :size="18" class="text-gold" />
                            <div class="flex-1-1">
                                <div class="font-weight-bold">{{ l.title }}</div>
                                <div class="text-caption text-medium-emphasis">{{ l.kind }}</div>
                            </div>
                        </div>
                    </div>
                </v-card>
            </v-dialog>
        </div>
    </v-dialog>
</template>

<style scoped>
.sp-step-guide {
    padding: 14px 18px;
    border-radius: 16px;
    background: linear-gradient(135deg, rgba(108, 99, 255, 0.14) 0%, rgba(0, 245, 212, 0.07) 100%);
    border: 1px solid rgba(139, 132, 255, 0.30);
}
.sp-step-guide__head {
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 0.94rem;
    margin-bottom: 4px;
}
.sp-step-guide__icon {
    color: #00F5D4;
}
.sp-step-guide__body {
    margin: 0 0 4px;
    font-size: 0.84rem;
    line-height: 1.6;
    color: var(--af-text);
}
.sp-step-guide__tip {
    margin: 0;
    font-size: 0.78rem;
    font-weight: 600;
    color: var(--af-amber-300);
}
.sp-preset-bar {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 8px;
    padding: 10px 12px;
    border-radius: 12px;
    background: rgba(108, 99, 255, 0.08);
    border: 1px dashed rgba(139, 132, 255, 0.32);
}
.sp-preset-bar__label {
    font-size: 0.78rem;
    font-weight: 700;
    color: var(--af-text-muted);
    margin-inline-end: 4px;
}
.sp-preset-btn {
    border: 1px solid var(--af-border-strong);
    background: var(--af-surface);
    color: var(--af-text);
    border-radius: 999px;
    padding: 6px 14px;
    font-size: 0.78rem;
    font-weight: 700;
    cursor: pointer;
    transition: all 0.16s ease;
}
.sp-preset-btn:hover {
    border-color: var(--sp-violet-bright, #8B84FF);
}
.sp-preset-btn.is-active {
    background: var(--grad-gold);
    border-color: transparent;
    color: #FFFFFF;
    box-shadow: var(--shadow-gold-btn);
}
.af-wizard {
    min-height: 100vh;
    background: var(--af-bg);
    color: var(--af-text-primary, #f6f3ea);
    display: flex;
    flex-direction: column;
}
.af-wizard__header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 12px;
    padding: 14px 24px;
    background: var(--af-light-control-bg, rgba(9, 34, 44, 0.94));
    border-bottom: 1px solid rgba(217, 164, 38, 0.22);
}
.af-wizard__badge-icon {
    width: 42px;
    height: 42px;
    border-radius: 12px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    background: rgba(217, 164, 38, 0.16);
    color: var(--af-amber-300);
}
.af-wizard__title {
    font-size: 1.1rem;
    font-weight: 800;
    margin: 0;
}
.af-wizard__subtitle {
    font-size: 0.8rem;
    color: var(--af-text-secondary, #c2d4da);
}
.af-wizard__close {
    width: 40px;
    height: 40px;
    border-radius: 10px;
    border: 1px solid rgba(255, 255, 255, 0.14);
    background: rgba(255, 255, 255, 0.04);
    color: inherit;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
}
.af-autosave-pill {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 6px 12px;
    border-radius: 999px;
    font-size: 0.78rem;
    font-weight: 600;
    background: rgba(255, 255, 255, 0.06);
}
.af-autosave-pill--saved {
    color: var(--af-success);
    background: rgba(16, 185, 129, 0.12);
}
.af-autosave-pill--saving {
    color: var(--af-amber-300);
    background: rgba(217, 164, 38, 0.14);
}
.af-autosave-pill--error {
    color: var(--af-error);
    background: rgba(244, 63, 94, 0.14);
}
.af-wizard__tour {
    padding: 12px 24px;
    background: rgba(217, 164, 38, 0.1);
    border-bottom: 1px solid rgba(217, 164, 38, 0.25);
}
.af-legacy-callout {
    padding: 16px 20px;
    border-radius: 14px;
    border: 1px solid rgba(217, 164, 38, 0.45);
    background: rgba(217, 164, 38, 0.12);
}
.af-wizard__rail {
    display: flex;
    overflow-x: auto;
    gap: 8px;
    padding: 12px 24px;
    background: var(--af-light-control-bg, rgba(7, 26, 34, 0.85));
    border-bottom: 1px solid rgba(255, 255, 255, 0.07);
}
.af-rail-step {
    display: inline-flex;
    align-items: center;
    gap: 10px;
    padding: 8px 14px;
    border-radius: 12px;
    border: 1px solid rgba(255, 255, 255, 0.08);
    background: rgba(255, 255, 255, 0.03);
    color: inherit;
    cursor: pointer;
    white-space: nowrap;
    min-height: 44px;
}
.af-rail-step--active {
    border-color: #d9a426;
    background: rgba(217, 164, 38, 0.14);
}
.af-rail-step--done {
    border-color: rgba(16, 185, 129, 0.35);
}
.af-rail-step__num {
    width: 26px;
    height: 26px;
    border-radius: 999px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-weight: 800;
    font-size: 0.78rem;
    background: rgba(217, 164, 38, 0.2);
    color: var(--af-amber-300);
}
.af-rail-step__copy {
    display: flex;
    flex-direction: column;
    text-align: start;
}
.af-rail-step__title {
    font-weight: 700;
    font-size: 0.84rem;
}
.af-rail-step__desc {
    font-size: 0.7rem;
    opacity: 0.7;
}
.af-wizard__body {
    flex: 1;
    display: flex;
    overflow: hidden;
}
.af-wizard__content {
    flex: 1;
    padding: 24px;
    overflow-y: auto;
    max-width: 1220px;
    margin: 0 auto;
    width: 100%;
}
.af-wizard-card {
    background: var(--af-light-control-bg, rgba(9, 34, 44, 0.75));
    border: 1px solid rgba(255, 255, 255, 0.08);
    border-radius: 18px;
    padding: 24px;
}
.af-field-label {
    display: block;
    font-weight: 700;
    font-size: 0.85rem;
    margin-bottom: 4px;
}
.af-lang-pills {
    display: inline-flex;
    gap: 6px;
}
.af-lang-pill {
    padding: 6px 14px;
    border-radius: 999px;
    border: 1px solid rgba(255, 255, 255, 0.14);
    background: rgba(255, 255, 255, 0.04);
    color: inherit;
    font-weight: 700;
    font-size: 0.8rem;
    cursor: pointer;
    min-height: 36px;
}
.af-lang-pill--active {
    background: #d9a426;
    border-color: #d9a426;
    color: #051319;
}
.af-template-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 12px;
}
.af-template-card {
    padding: 16px;
    border-radius: 14px;
    border: 1px solid rgba(255, 255, 255, 0.12);
    background: rgba(255, 255, 255, 0.03);
    color: inherit;
    text-align: start;
    cursor: pointer;
}
.af-template-card--active {
    border-color: #d9a426;
    background: rgba(217, 164, 38, 0.12);
}
.af-cover-box {
    padding: 16px;
    border-radius: 14px;
    border: 1px dashed rgba(217, 164, 38, 0.35);
    background: var(--af-light-control-bg, rgba(5, 19, 25, 0.45));
}
.af-upload-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    width: 100%;
    padding: 10px 14px;
    border-radius: 10px;
    background: rgba(217, 164, 38, 0.16);
    color: var(--af-amber-300);
    font-weight: 700;
    font-size: 0.85rem;
    cursor: pointer;
}
.af-unit-list {
    display: flex;
    flex-direction: column;
    gap: 12px;
}
.af-unit-card {
    padding: 16px;
    border-radius: 14px;
    border: 1px solid rgba(255, 255, 255, 0.09);
    background: var(--af-light-control-bg, rgba(5, 19, 25, 0.5));
}
.af-unit-card__badge {
    padding: 4px 10px;
    border-radius: 8px;
    background: rgba(217, 164, 38, 0.18);
    color: var(--af-amber-300);
    font-weight: 800;
    font-size: 0.8rem;
}
.af-unit-lessons {
    display: flex;
    flex-direction: column;
    gap: 8px;
}
.af-unit-lesson-pill {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 10px 12px;
    border-radius: 10px;
    border: 1px solid rgba(255, 255, 255, 0.07);
    background: rgba(255, 255, 255, 0.03);
}
.af-readiness-list {
    display: flex;
    flex-direction: column;
    gap: 8px;
}
.af-readiness-item {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 12px 16px;
    border-radius: 12px;
    border: 1px solid rgba(245, 158, 11, 0.35);
    background: rgba(245, 158, 11, 0.08);
    color: inherit;
    cursor: pointer;
}
.af-readiness-item__jump {
    font-size: 0.8rem;
    color: var(--af-amber-300);
    font-weight: 700;
}
.af-readiness-ready {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 18px;
    border-radius: 14px;
    border: 1px solid rgba(16, 185, 129, 0.35);
    background: rgba(16, 185, 129, 0.1);
}
.af-wizard__footer {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-top: 20px;
    padding-top: 16px;
    border-top: 1px solid rgba(255, 255, 255, 0.08);
}
.af-wizard__help {
    width: 320px;
    padding: 20px;
    background: var(--af-light-control-bg, rgba(9, 34, 44, 0.96));
    border-inline-start: 1px solid rgba(217, 164, 38, 0.22);
    overflow-y: auto;
}
.af-help-callout {
    padding: 12px;
    border-radius: 12px;
    background: rgba(255, 255, 255, 0.04);
    border: 1px solid rgba(255, 255, 255, 0.08);
}
.af-mini-select {
    padding: 8px;
    border-radius: 8px;
    border: 1px solid rgba(255, 255, 255, 0.15);
    background: var(--af-control-bg);
    color: inherit;
}
.text-gold {
    color: var(--af-amber-300);
}
</style>
