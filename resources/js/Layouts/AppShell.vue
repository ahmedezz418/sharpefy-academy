<script setup>
import { computed, defineAsyncComponent, nextTick, onBeforeUnmount, onMounted, reactive, ref, watch } from 'vue';
import { router, usePage } from '@inertiajs/vue3';
import { useDisplay, useTheme } from 'vuetify';
import { useI18n } from 'vue-i18n';
import Logo from '../Components/Brand/Logo.vue';
import AppIcon from '../Components/Design/AppIcon.vue';
import { navByRole, portalForRole } from '../nav';
import { useShellModals } from '../composables/useShellModals';

const CommandPalette = defineAsyncComponent(() =>
    import('../Components/Shell/CommandPalette.vue')
);
const AssistantPanel = defineAsyncComponent(() =>
    import('../Components/Assistant/AssistantPanel.vue')
);
const CourseCreationWizard = defineAsyncComponent(() =>
    import('../Components/CourseWizard/CourseCreationWizard.vue')
);
const IconGallery = defineAsyncComponent(() =>
    import('../Components/Design/IconGallery.vue')
);
const TypeComparison = defineAsyncComponent(() =>
    import('../Components/Design/TypeComparison.vue')
);
const CategoryManagerModal = defineAsyncComponent(() =>
    import('../Components/Categories/CategoryManagerModal.vue')
);
const TeacherProfileModal = defineAsyncComponent(() =>
    import('../Components/Instructor/TeacherProfileModal.vue')
);
const InstructorModerationModal = defineAsyncComponent(() =>
    import('../Components/Instructor/InstructorModerationModal.vue')
);
const AdminReviewsModal = defineAsyncComponent(() =>
    import('../Components/Reviews/AdminReviewsModal.vue')
);
const AdminSettingsModal = defineAsyncComponent(() =>
    import('../Components/Settings/AdminSettingsModal.vue')
);
const HomeSectionsEditorModal = defineAsyncComponent(() =>
    import('../Components/Editor/HomeSectionsEditorModal.vue')
);
const AdminReportsModal = defineAsyncComponent(() =>
    import('../Components/Reports/AdminReportsModal.vue')
);
const AdminRolesModal = defineAsyncComponent(() =>
    import('../Components/Roles/AdminRolesModal.vue')
);
const AdminPagesModal = defineAsyncComponent(() =>
    import('../Components/Pages/AdminPagesModal.vue')
);
const AdminTemplatesModal = defineAsyncComponent(() =>
    import('../Components/Templates/AdminTemplatesModal.vue')
);
const AdminAuditModal = defineAsyncComponent(() =>
    import('../Components/Audit/AdminAuditModal.vue')
);

defineProps({
    title: { type: String, default: '' },
});

const page = usePage();
const { t, te } = useI18n();
const { mdAndDown, smAndDown } = useDisplay();
const theme = useTheme();

const {
    assistantOpen,
    commandPaletteOpen,
    courseWizardOpen,
    courseWizardProgramId,
    designStudioOpen,
    categoryManagerOpen,
    teacherProfileOpen,
    instructorModerationOpen,
    reviewsModalOpen,
    settingsModalOpen,
    homeSectionsModalOpen,
    reportsModalOpen,
    rolesModalOpen,
    pagesModalOpen,
    templatesModalOpen,
    auditModalOpen,
    openAssistant,
    openCommandPalette,
    openCourseWizard,
    openDesignStudio,
    openCategoryManager,
    openTeacherProfile,
    openInstructorModeration,
    openReviewsModal,
    openSettingsModal,
    openHomeSectionsModal,
    openReportsModal,
    openRolesModal,
    openPagesModal,
    openTemplatesModal,
    openAuditModal,
} = useShellModals();

const user = computed(() => page.props.auth?.user);
const locale = computed(() => page.props.locale || 'ar');
const isMobile = computed(() => mdAndDown.value);
const isPhone = computed(() => smAndDown.value);
const isDark = computed(() => Boolean(theme.global.current.value.dark));
const canUseAssistant = computed(() => Boolean(user.value && !user.value.is_child && !page.props.impersonating));
const canCreateCourse = computed(() =>
    ['super_admin', 'admin', 'teacher'].includes(user.value?.role)
);

const GROUP_ICONS = {
    overview: 'solar:widget-2-bold-duotone',
    learning: 'solar:book-2-bold-duotone',
    people: 'solar:users-group-rounded-bold-duotone',
    money: 'solar:wallet-bold-duotone',
    communication: 'solar:letter-bold-duotone',
    insights: 'solar:chart-square-bold-duotone',
    system: 'solar:shield-check-bold-duotone',
};

// Build grouped navigation from server-shared `page.props.navigation`, with fallback to `navByRole`
const navGroups = computed(() => {
    const serverGroups = page.props.navigation;
    if (Array.isArray(serverGroups) && serverGroups.length > 0) {
        return serverGroups.map((group) => ({
            key: group.key,
            label: group.label || (te(`nav.groups.${group.key}`) ? t(`nav.groups.${group.key}`) : group.key),
            icon: GROUP_ICONS[group.key] || 'solar:widget-2-bold-duotone',
            items: (group.items || []).map((item) => ({
                ...item,
                label: item.label || (te(`nav.${item.key}`) ? t(`nav.${item.key}`) : item.key),
                badge: item.badge ?? (item.badge_source ? page.props[item.badge_source] || 0 : 0),
                exact: ['/admin', '/teacher', '/student', '/guardian'].includes(item.href),
            })),
        }));
    }

    const fallbackItems = (navByRole[user.value?.role] || [])
        .filter((i) => !(i.hideForChild && user.value?.is_child))
        .map((item) => ({
            ...item,
            label: te(`nav.${item.key}`) ? t(`nav.${item.key}`) : item.key,
            badge: item.badge ? page.props[item.badge] || 0 : 0,
        }));
    return [
        {
            key: 'overview',
            label: te('nav.groups.overview') ? t('nav.groups.overview') : 'Overview',
            icon: GROUP_ICONS.overview,
            items: fallbackItems,
        },
    ];
});

const currentPath = computed(() => (page.url || '/').split('?')[0]);

function isActive(item) {
    if (!item?.href || item.href === '/assistant') return false;
    if (item.exact || ['/admin', '/teacher', '/student', '/guardian'].includes(item.href)) {
        return currentPath.value === item.href;
    }
    return currentPath.value === item.href || currentPath.value.startsWith(`${item.href}/`);
}

const activeGroupKey = computed(() => {
    for (const g of navGroups.value) {
        if (g.items.some((item) => isActive(item))) return g.key;
    }
    return navGroups.value[0]?.key || 'overview';
});

const activeGroupObj = computed(() =>
    navGroups.value.find((g) => g.key === activeGroupKey.value) || navGroups.value[0] || null
);

// Collapsible group state persisted in localStorage
const openGroups = reactive({
    overview: true,
    learning: true,
    people: true,
    money: true,
    communication: true,
    insights: true,
    system: true,
});

try {
    const saved = JSON.parse(localStorage.getItem('afiidah-nav-groups') || '{}');
    for (const [k, v] of Object.entries(saved)) {
        if (typeof v === 'boolean') openGroups[k] = v;
    }
} catch {
    // ignore storage errors
}

watch(
    activeGroupKey,
    (key) => {
        if (key) openGroups[key] = true;
    },
    { immediate: true }
);

function toggleGroup(key) {
    openGroups[key] = !openGroups[key];
    try {
        localStorage.setItem('afiidah-nav-groups', JSON.stringify(openGroups));
    } catch {
        // ignore
    }
}

function groupBadgeTotal(group) {
    return (group.items || []).reduce((acc, item) => acc + (Number(item.badge) || 0), 0);
}

// Desktop rail + mobile drawer + dropdown menus state
const rail = ref(false);
const drawer = ref(false);
const langMenuOpen = ref(false);
const userMenuOpen = ref(false);
const toggleButton = ref(null);
const drawerEl = ref(null);

try {
    rail.value = localStorage.getItem('afiidah-rail') === '1';
} catch {
    // storage blocked
}

watch(
    isMobile,
    (mobile) => {
        drawer.value = !mobile;
    },
    { immediate: true }
);

watch(rail, (v) => {
    try {
        localStorage.setItem('afiidah-rail', v ? '1' : '0');
    } catch {
        // ignore
    }
});

function toggleMenu() {
    if (isMobile.value) {
        drawer.value = !drawer.value;
    } else {
        rail.value = !rail.value;
    }
}

function closeDrawer() {
    if (isMobile.value && drawer.value) {
        drawer.value = false;
        nextTick(() => toggleButton.value?.focus?.());
    }
}

function closeMenus() {
    langMenuOpen.value = false;
    userMenuOpen.value = false;
}

function onDocumentClick(e) {
    if (!e.target?.closest?.('.af-dropdown-wrap')) {
        closeMenus();
    }
}

function onKeydown(e) {
    if ((e.metaKey || e.ctrlKey) && e.key.toLowerCase() === 'k') {
        e.preventDefault();
        commandPaletteOpen.value = !commandPaletteOpen.value;
        return;
    }
    if (e.key === 'Escape' && (langMenuOpen.value || userMenuOpen.value)) {
        closeMenus();
        return;
    }
    if (!isMobile.value || !drawer.value) return;
    if (e.key === 'Escape') {
        closeDrawer();
        return;
    }
    if (e.key !== 'Tab') return;
    const nodes = document
        .querySelector('.af-sidebar')
        ?.querySelectorAll('a[href], button:not([disabled])');
    if (!nodes?.length) return;
    const first = nodes[0];
    const last = nodes[nodes.length - 1];
    if (e.shiftKey && document.activeElement === first) {
        e.preventDefault();
        last.focus();
    } else if (!e.shiftKey && document.activeElement === last) {
        e.preventDefault();
        first.focus();
    }
}

onMounted(() => {
    document.addEventListener('keydown', onKeydown);
    document.addEventListener('click', onDocumentClick);
});
onBeforeUnmount(() => {
    document.removeEventListener('keydown', onKeydown);
    document.removeEventListener('click', onDocumentClick);
});

watch(drawer, (open) => {
    if (open && isMobile.value) {
        setTimeout(() => {
            document.querySelector('.af-sidebar')?.querySelector('a[href], button')?.focus();
        }, 80);
    }
});

function go(item) {
    if (!item) return;
    closeDrawer();
    closeMenus();
    if (item.key === 'assistant' || item.href === '/assistant') {
        if (canUseAssistant.value) openAssistant();
        return;
    }
    router.visit(item.href);
}

function setLocale(code) {
    closeMenus();
    router.post('/locale', { locale: code }, { onSuccess: () => window.location.reload() });
}

function toggleTheme() {
    const next = isDark.value ? 'light' : 'dark';
    window.AfiidahTheme.set(next);
}

const logout = () => {
    closeMenus();
    router.post('/logout', { portal: portalForRole(user.value?.role) });
};
const stopImpersonation = () => {
    closeMenus();
    router.post('/impersonate/stop');
};

// Command palette quick actions
const quickActions = computed(() => {
    const list = [];
    if (canCreateCourse.value) {
        list.push({
            key: 'create_course',
            label: t('wizard.launch_cta'),
            subtitle: t('wizard.subtitle'),
            icon: 'solar:magic-stick-3-bold-duotone',
            keywords: ['course', 'wizard', 'program', 'create', 'دورة', 'إنشاء', 'برنامج'],
        });
    }
    if (canUseAssistant.value) {
        list.push({
            key: 'open_assistant',
            label: t('assistant.title'),
            subtitle: t('assistant.subtitle'),
            icon: 'solar:chat-round-dots-bold-duotone',
            keywords: ['ai', 'assistant', 'help', 'مساعد', 'ذكي'],
        });
    }
    const isAdmin = ['super_admin', 'admin'].includes(user.value?.role);
    if (isAdmin) {
        list.push({
            key: 'admin_reviews',
            label: t('reviews.moderation_title', 'Reviews & Ratings'),
            subtitle: t('reviews.moderation_sub', 'Moderate course student reviews'),
            icon: 'solar:stars-minimalistic-bold-duotone',
            keywords: ['reviews', 'ratings', 'تقييمات', 'مراجعات'],
        });
        list.push({
            key: 'admin_settings',
            label: t('settings.title', 'Academy Settings'),
            subtitle: t('settings.subtitle', 'Platform identity, SEO, contact, languages'),
            icon: 'solar:settings-bold-duotone',
            keywords: ['settings', 'config', 'إعدادات', 'هوية'],
        });
        list.push({
            key: 'admin_home_sections',
            label: t('home_sections.title', 'Home Page Sections'),
            subtitle: t('home_sections.subtitle', 'Configure and reorder home page blocks'),
            icon: 'solar:slider-minimalistic-horizontal-bold-duotone',
            keywords: ['home', 'sections', 'blocks', 'أقسام', 'الرئيسية'],
        });
        list.push({
            key: 'admin_reports',
            label: t('reports.title', 'Reports & Analytics'),
            subtitle: t('reports.subtitle', 'Revenue, enrolments, completion and teacher load'),
            icon: 'solar:chart-square-bold-duotone',
            keywords: ['reports', 'analytics', 'تقارير', 'إحصائيات', 'إيرادات'],
        });
        list.push({
            key: 'admin_pages',
            label: t('pages.title', 'Content Pages & Policies'),
            subtitle: t('pages.subtitle', 'About, methodology, terms, privacy, refunds'),
            icon: 'solar:document-text-bold-duotone',
            keywords: ['pages', 'policies', 'terms', 'privacy', 'صفحات', 'سياسات'],
        });
        list.push({
            key: 'admin_templates',
            label: t('templates.title', 'Notification Templates'),
            subtitle: t('templates.subtitle', 'Trilingual email and notification templates'),
            icon: 'solar:letter-bold-duotone',
            keywords: ['templates', 'notifications', 'قوالب', 'إشعارات'],
        });
        list.push({
            key: 'admin_audit',
            label: t('audit.title', 'Audit & Activity Log'),
            subtitle: t('audit.subtitle', 'Security events and administrative actions'),
            icon: 'solar:shield-warning-bold-duotone',
            keywords: ['audit', 'log', 'security', 'سجل', 'أمان'],
        });
        if (user.value?.role === 'super_admin') {
            list.push({
                key: 'admin_roles',
                label: t('roles.title', 'Staff Roles & Permissions'),
                subtitle: t('roles.subtitle', 'Custom staff permissions matrix'),
                icon: 'solar:shield-keyhole-bold-duotone',
                keywords: ['roles', 'permissions', 'أدوار', 'صلاحيات'],
            });
        }
    }
    list.push({
        key: 'toggle_theme',
        label: isDark.value ? t('common.theme_light') : t('common.theme_dark'),
        subtitle: t('shell.command_quick_actions'),
        icon: isDark.value ? 'solar:sun-2-bold-duotone' : 'solar:moon-stars-bold-duotone',
        keywords: ['theme', 'dark', 'light', 'مظهر', 'ليلي', 'نهاري'],
    });
    list.push({
        key: 'design_studio',
        label: t('design.icon_gallery_title'),
        subtitle: t('design.type_test_title'),
        icon: 'solar:pallete-2-bold-duotone',
        keywords: ['icons', 'typography', 'design', 'brand', 'أيقونات', 'خطوط'],
    });
    return list;
});

function onSelectAction(action) {
    if (!action) return;
    if (action.key === 'create_course') openCourseWizard(null);
    else if (action.key === 'open_assistant') openAssistant();
    else if (action.key === 'toggle_theme') toggleTheme();
    else if (action.key === 'design_studio') openDesignStudio();
    else if (action.key === 'admin_reviews') router.visit('/admin/reviews');
    else if (action.key === 'admin_settings') router.visit('/admin/settings');
    else if (action.key === 'admin_home_sections') router.visit('/admin/home-sections');
    else if (action.key === 'admin_reports') router.visit('/admin/reports');
    else if (action.key === 'admin_roles') router.visit('/admin/roles');
    else if (action.key === 'admin_pages') router.visit('/admin/pages');
    else if (action.key === 'admin_templates') router.visit('/admin/notification-templates');
    else if (action.key === 'admin_audit') router.visit('/admin/audit');
}

// Mobile bottom bar items (first 4 non-assistant items)
const mobileQuickItems = computed(() => {
    const flat = [];
    for (const group of navGroups.value) {
        for (const item of group.items || []) {
            if (item.key !== 'assistant' && item.href !== '/assistant') {
                flat.push(item);
            }
        }
    }
    return flat.slice(0, 4);
});

const unreadMessages = computed(() => Number(page.props.unread_messages) || 0);

const snack = ref(false);
const snackText = ref('');
let snackTimer = null;
watch(
    () => page.props.flash?.status,
    (status) => {
        if (!status) return;
        snackText.value = te(`flash.${status}`) ? t(`flash.${status}`) : status;
        snack.value = true;
        if (snackTimer) clearTimeout(snackTimer);
        snackTimer = setTimeout(() => {
            snack.value = false;
        }, 4000);
    },
    { immediate: true }
);

const locales = [
    { code: 'ar', label: 'العربية' },
    { code: 'en', label: 'English' },
    { code: 'fr', label: 'Français' },
];
const studioTab = ref('icons');
</script>

<template>
    <v-app
        class="af-shell"
        :class="{
            'af-shell--rail': !isMobile && rail,
            'af-shell--mobile': isMobile,
        }"
    >
        <a class="skip-link" href="#main">{{ t('common.skip_to_content') }}</a>

        <!-- Mobile Backdrop -->
        <div
            v-if="isMobile && drawer"
            class="af-sidebar-scrim"
            aria-hidden="true"
            @click="closeDrawer"
        />

        <!-- Grouped Collapsible Navigation Drawer -->
        <aside
            ref="drawerEl"
            class="af-sidebar"
            :class="{
                'af-sidebar--rail': !isMobile && rail,
                'af-sidebar--mobile': isMobile,
                'af-sidebar--open': isMobile ? drawer : true,
            }"
            aria-label="Main navigation"
        >
            <!-- Brand Header -->
            <div class="af-sidebar__brand" :class="{ 'af-sidebar__brand--rail': !isMobile && rail }">
                <Logo
                    variant="gold"
                    :size="!isMobile && rail ? 36 : 38"
                    :show-wordmark="isMobile || !rail"
                    :show-tagline="isMobile || !rail"
                    :tagline="t(`roles.${user?.role || 'student'}`)"
                />
            </div>

            <!-- Quick Search Pill inside Sidebar (when expanded) -->
            <div v-if="isMobile || !rail" class="px-3 pb-2">
                <button
                    type="button"
                    class="af-sidebar__search-btn"
                    @click="openCommandPalette"
                >
                    <AppIcon name="lucide:search" :size="16" class="text-gold" />
                    <span class="af-sidebar__search-text">{{ t('shell.search_trigger') }}</span>
                    <kbd class="af-sidebar__kbd">⌘K</kbd>
                </button>
            </div>

            <!-- Grouped Navigation List -->
            <nav class="af-sidebar__groups" :aria-label="t('shell.navigation_label')">
                <section
                    v-for="group in navGroups"
                    :key="group.key"
                    class="af-nav-group"
                >
                    <!-- Group Collapsible Header (Expanded Mode) -->
                    <button
                        v-if="isMobile || !rail"
                        type="button"
                        class="af-nav-group__header"
                        :aria-expanded="Boolean(openGroups[group.key])"
                        @click="toggleGroup(group.key)"
                    >
                        <span class="af-nav-group__title">
                            <AppIcon :name="group.icon" :size="15" class="af-nav-group__icon" />
                            <span>{{ group.label }}</span>
                        </span>
                        <span class="d-flex align-center ga-2">
                            <span
                                v-if="!openGroups[group.key] && groupBadgeTotal(group) > 0"
                                class="af-nav-badge"
                            >
                                {{ groupBadgeTotal(group) }}
                            </span>
                            <AppIcon
                                :name="openGroups[group.key] ? 'lucide:chevron-down' : 'lucide:chevron-right'"
                                :size="14"
                                class="af-nav-group__chevron"
                            />
                        </span>
                    </button>

                    <!-- Rail Divider -->
                    <div v-else class="af-nav-group__rail-divider" :title="group.label" />

                    <!-- Group Items -->
                    <div
                        v-show="(isMobile || !rail) ? openGroups[group.key] : true"
                        class="af-nav-group__items"
                    >
                        <a
                            v-for="item in group.items"
                            :key="item.key"
                            :href="item.href"
                            :title="!isMobile && rail ? item.label : undefined"
                            class="af-nav-item"
                            :class="{
                                'af-nav-item--active': isActive(item),
                                'af-nav-item--rail': !isMobile && rail,
                            }"
                            :aria-current="isActive(item) ? 'page' : undefined"
                            @click.prevent="go(item)"
                        >
                            <span class="af-nav-item__indicator" aria-hidden="true" />
                            <span class="af-nav-item__icon">
                                <AppIcon :name="item.icon" :size="20" />
                            </span>
                            <span v-if="isMobile || !rail" class="af-nav-item__label">
                                {{ item.label }}
                            </span>
                            <span
                                v-if="(isMobile || !rail) && item.badge > 0"
                                class="af-nav-badge"
                            >
                                {{ item.badge }}
                            </span>
                            <span
                                v-else-if="!isMobile && rail && item.badge > 0"
                                class="af-nav-item__rail-dot"
                            />
                        </a>
                    </div>
                </section>
            </nav>

            <!-- Sidebar Footer: Create Course CTA -->
            <div v-if="(isMobile || !rail) && canCreateCourse" class="af-sidebar__footer pa-3">
                <button
                    type="button"
                    class="af-sidebar__wizard-cta"
                    @click="openCourseWizard(null)"
                >
                    <span class="af-sidebar__wizard-icon">
                        <AppIcon name="solar:magic-stick-3-bold-duotone" :size="20" />
                    </span>
                    <span class="af-sidebar__wizard-copy">
                        <span class="af-sidebar__wizard-title">{{ t('wizard.launch_cta') }}</span>
                        <span class="af-sidebar__wizard-sub">{{ t('wizard.launch_sub') }}</span>
                    </span>
                </button>
            </div>
        </aside>

        <!-- Top Application Bar -->
        <header class="af-topbar">
            <button
                ref="toggleButton"
                type="button"
                class="af-icon-btn ms-2"
                :aria-label="
                    isMobile
                        ? drawer
                            ? t('common.menu_close')
                            : t('common.menu_open')
                        : rail
                          ? t('common.menu_expand')
                          : t('common.menu_collapse')
                "
                @click="toggleMenu"
            >
                <AppIcon
                    :name="isMobile || rail ? 'lucide:panel-left-open' : 'lucide:panel-left-close'"
                    :size="20"
                />
            </button>

            <!-- Breadcrumb + Title -->
            <div class="af-topbar__heading ms-3">
                <div v-if="activeGroupObj" class="af-topbar__crumb">
                    <span>{{ activeGroupObj.label }}</span>
                    <AppIcon name="lucide:chevron-right" :size="12" />
                </div>
                <h1 class="af-topbar__title">{{ title }}</h1>
            </div>

            <div class="af-topbar__spacer" />

            <!-- Command Palette Trigger (Top Bar) -->
            <button
                type="button"
                class="af-topbar__cmd-btn d-none d-sm-inline-flex me-2"
                :aria-label="t('shell.search_trigger')"
                @click="openCommandPalette"
            >
                <AppIcon name="lucide:search" :size="16" class="text-gold" />
                <span>{{ t('shell.search_short') }}</span>
                <kbd>Ctrl K</kbd>
            </button>

            <!-- AI Assistant Button -->
            <button
                v-if="canUseAssistant"
                type="button"
                class="af-topbar__ai-btn me-2"
                :aria-label="t('assistant.title')"
                @click="openAssistant"
            >
                <AppIcon name="solar:magic-stick-3-bold-duotone" :size="18" />
                <span class="d-none d-md-inline">{{ t('assistant.trigger_short') }}</span>
            </button>

            <!-- Notifications / Messages Bell -->
            <a
                href="/messages"
                class="af-icon-btn me-1 position-relative"
                :aria-label="t('nav.messages')"
                @click.prevent="router.visit('/messages')"
            >
                <AppIcon name="solar:bell-bing-bold-duotone" :size="20" />
                <span v-if="unreadMessages > 0" class="af-topbar__badge">
                    {{ unreadMessages > 99 ? '99+' : unreadMessages }}
                </span>
            </a>

            <!-- Language Switcher -->
            <div class="af-dropdown-wrap me-1">
                <button
                    type="button"
                    class="af-icon-btn"
                    :aria-label="t('common.language')"
                    :aria-expanded="langMenuOpen"
                    @click="langMenuOpen = !langMenuOpen; userMenuOpen = false"
                >
                    <AppIcon name="solar:global-bold-duotone" :size="20" />
                </button>
                <div v-if="langMenuOpen" class="af-dropdown-menu" role="menu">
                    <button
                        v-for="l in locales"
                        :key="l.code"
                        type="button"
                        role="menuitem"
                        class="af-dropdown-item"
                        :class="{ 'af-dropdown-item--active': l.code === locale }"
                        @click="setLocale(l.code)"
                    >
                        <span>{{ l.label }}</span>
                    </button>
                </div>
            </div>

            <!-- Dark / Light Theme Switcher -->
            <button
                type="button"
                class="af-icon-btn me-1"
                :aria-label="isDark ? t('common.theme_light') : t('common.theme_dark')"
                @click="toggleTheme"
            >
                <AppIcon
                    :name="isDark ? 'solar:sun-2-bold-duotone' : 'solar:moon-stars-bold-duotone'"
                    :size="20"
                />
            </button>

            <!-- User Profile Menu -->
            <div class="af-dropdown-wrap me-3">
                <button
                    type="button"
                    class="af-user-pill"
                    :aria-label="user?.name"
                    :aria-expanded="userMenuOpen"
                    @click="userMenuOpen = !userMenuOpen; langMenuOpen = false"
                >
                    <span class="af-user-pill__avatar">
                        {{ (user?.name || 'أ').slice(0, 1).toUpperCase() }}
                    </span>
                    <span class="d-none d-lg-flex flex-column text-start">
                        <span class="af-user-pill__name">{{ user?.name }}</span>
                        <span class="af-user-pill__role">{{ t(`roles.${user?.role || 'student'}`) }}</span>
                    </span>
                </button>

                <div v-if="userMenuOpen" class="af-dropdown-menu af-dropdown-menu--user" role="menu">
                    <div class="af-dropdown-header">
                        <div class="font-weight-bold text-body-2">{{ user?.name }}</div>
                        <div class="text-caption text-gold">{{ t(`roles.${user?.role || 'student'}`) }}</div>
                    </div>
                    <div class="af-dropdown-divider" />
                    <button
                        v-if="user?.role === 'teacher'"
                        type="button"
                        role="menuitem"
                        class="af-dropdown-item"
                        @click="closeMenus(); openTeacherProfile()"
                    >
                        <AppIcon name="solar:map-point-wave-bold-duotone" :size="18" class="text-gold" />
                        <span>{{ t('instructors.set_city_btn') }}</span>
                    </button>
                    <button
                        v-if="['super_admin', 'admin'].includes(user?.role)"
                        type="button"
                        role="menuitem"
                        class="af-dropdown-item"
                        @click="closeMenus(); openCategoryManager()"
                    >
                        <AppIcon name="solar:widget-5-bold-duotone" :size="18" class="text-gold" />
                        <span>{{ t('categories.manage_btn') }}</span>
                    </button>
                    <button
                        v-if="['super_admin', 'admin'].includes(user?.role)"
                        type="button"
                        role="menuitem"
                        class="af-dropdown-item"
                        @click="closeMenus(); openInstructorModeration()"
                    >
                        <AppIcon name="solar:shield-user-bold-duotone" :size="18" class="text-gold" />
                        <span>{{ t('instructors.moderate_btn') }}</span>
                    </button>
                    <button
                        type="button"
                        role="menuitem"
                        class="af-dropdown-item"
                        @click="closeMenus(); router.visit('/account/security')"
                    >
                        <AppIcon name="solar:shield-check-bold-duotone" :size="18" class="text-gold" />
                        <span>{{ t('nav.security') }}</span>
                    </button>
                    <button
                        type="button"
                        role="menuitem"
                        class="af-dropdown-item"
                        @click="closeMenus(); openDesignStudio()"
                    >
                        <AppIcon name="solar:pallete-2-bold-duotone" :size="18" class="text-gold" />
                        <span>{{ t('design.icon_gallery_title') }}</span>
                    </button>
                    <button
                        v-if="page.props.impersonating"
                        type="button"
                        role="menuitem"
                        class="af-dropdown-item"
                        @click="stopImpersonation"
                    >
                        <AppIcon name="solar:user-check-rounded-bold-duotone" :size="18" class="text-warning" />
                        <span>{{ t('impersonation.stop') }}</span>
                    </button>
                    <div class="af-dropdown-divider" />
                    <button
                        type="button"
                        role="menuitem"
                        class="af-dropdown-item text-error"
                        @click="logout"
                    >
                        <AppIcon name="lucide:log-out" :size="18" class="text-error" />
                        <span>{{ t('common.logout') }}</span>
                    </button>
                </div>
            </div>
        </header>

        <!-- Main Workspace Content -->
        <v-main id="main" tabindex="-1" class="af-main">
            <div
                v-if="page.props.impersonating"
                class="impersonation-banner"
                role="status"
            >
                <span>{{ t('impersonation.banner', { name: user?.name }) }}</span>
                <button type="button" class="impersonation-banner__btn" @click="stopImpersonation">
                    {{ t('impersonation.stop') }}
                </button>
            </div>

            <div class="page-container" :class="{ 'pb-16': isPhone }">
                <slot />
            </div>
        </v-main>

        <!-- Mobile Bottom Quick Bar -->
        <nav
            v-if="isPhone"
            class="af-mobile-bar"
            :aria-label="t('shell.mobile_quick_nav')"
        >
            <a
                v-for="item in mobileQuickItems"
                :key="item.key"
                :href="item.href"
                class="af-mobile-bar__item"
                :class="{ 'af-mobile-bar__item--active': isActive(item) }"
                @click.prevent="go(item)"
            >
                <AppIcon :name="item.icon" :size="20" />
                <span>{{ item.label }}</span>
            </a>
            <button
                v-if="canUseAssistant"
                type="button"
                class="af-mobile-bar__item af-mobile-bar__item--ai"
                @click="openAssistant"
            >
                <AppIcon name="solar:magic-stick-3-bold-duotone" :size="20" />
                <span>{{ t('assistant.trigger_short') }}</span>
            </button>
        </nav>

        <!-- Command Palette (Ctrl/Cmd+K) -->
        <CommandPalette
            v-if="commandPaletteOpen"
            v-model="commandPaletteOpen"
            :groups="navGroups"
            :actions="quickActions"
            @select-item="go"
            @select-action="onSelectAction"
        />

        <!-- AI Personal Assistant Slide-Over Panel (WP8b) -->
        <AssistantPanel
            v-if="canUseAssistant && assistantOpen"
            v-model="assistantOpen"
        />

        <!-- Course Creation Wizard Fullscreen Modal (WP7c / WP5) -->
        <CourseCreationWizard
            v-if="courseWizardOpen"
            v-model="courseWizardOpen"
            :initial-program-id="courseWizardProgramId"
        />

        <!-- Category Manager Modal (Spec 009 WP6) -->
        <CategoryManagerModal
            v-if="categoryManagerOpen"
            v-model="categoryManagerOpen"
        />

        <!-- Teacher Public Profile & City Picker Modal (Spec 009 WP7) -->
        <TeacherProfileModal
            v-if="teacherProfileOpen"
            v-model="teacherProfileOpen"
        />

        <!-- Admin Instructor Moderation Modal (Spec 009 WP7) -->
        <InstructorModerationModal
            v-if="instructorModerationOpen"
            v-model="instructorModerationOpen"
        />

        <!-- Spec 010 Completeness Modals (Lazy Loaded) -->
        <AdminReviewsModal
            v-if="reviewsModalOpen"
            v-model="reviewsModalOpen"
        />
        <AdminSettingsModal
            v-if="settingsModalOpen"
            v-model="settingsModalOpen"
        />
        <HomeSectionsEditorModal
            v-if="homeSectionsModalOpen"
            v-model="homeSectionsModalOpen"
        />
        <AdminReportsModal
            v-if="reportsModalOpen"
            v-model="reportsModalOpen"
        />
        <AdminRolesModal
            v-if="rolesModalOpen"
            v-model="rolesModalOpen"
        />
        <AdminPagesModal
            v-if="pagesModalOpen"
            v-model="pagesModalOpen"
        />
        <AdminTemplatesModal
            v-if="templatesModalOpen"
            v-model="templatesModalOpen"
        />
        <AdminAuditModal
            v-if="auditModalOpen"
            v-model="auditModalOpen"
        />

        <!-- Design & Icon Studio Modal (WP1/WP2 Verification) -->
        <div v-if="designStudioOpen" class="af-studio-backdrop" role="dialog" aria-modal="true" @click.self="designStudioOpen = false">
            <div class="af-studio-modal">
                <div class="d-flex align-center justify-space-between pb-3 border-b">
                    <div class="d-flex align-center ga-2">
                        <button
                            type="button"
                            class="af-topbar__ai-btn"
                            @click="studioTab = 'icons'"
                        >
                            {{ t('design.icon_gallery_title') }}
                        </button>
                        <button
                            type="button"
                            class="af-topbar__cmd-btn d-inline-flex"
                            @click="studioTab = 'type'"
                        >
                            {{ t('design.type_test_title') }}
                        </button>
                    </div>
                    <button type="button" class="af-icon-btn" @click="designStudioOpen = false">
                        <AppIcon name="lucide:x" :size="18" />
                    </button>
                </div>
                <div class="pt-4" style="max-height: 75vh; overflow-y: auto">
                    <IconGallery v-if="studioTab === 'icons'" />
                    <TypeComparison v-else />
                </div>
            </div>
        </div>

        <!-- Status Toast -->
        <div v-if="snack" class="af-snack" role="status">
            <span>{{ snackText }}</span>
            <button type="button" class="af-snack__close" @click="snack = false">
                {{ t('common.close') }}
            </button>
        </div>
    </v-app>
</template>

<style scoped>
.af-shell {
    --af-sidebar-width: 284px;
}
.af-shell--rail {
    --af-sidebar-width: 76px;
}
.af-shell--mobile {
    --af-sidebar-width: 0px;
}

.af-sidebar-scrim {
    position: fixed;
    inset: 0;
    z-index: 1004;
    background: rgba(2, 9, 13, 0.65);
    backdrop-filter: blur(4px);
}

.af-sidebar {
    position: fixed;
    inset-block: 0;
    inset-inline-start: 0;
    z-index: 1005;
    inline-size: 284px;
    display: flex;
    flex-direction: column;
    background: var(--af-surface-1, #09202C);
    border-inline-end: 1px solid var(--af-border-subtle, rgba(245, 242, 235, 0.08));
    transition: inline-size 200ms cubic-bezier(0.22, 1, 0.36, 1), transform 200ms cubic-bezier(0.22, 1, 0.36, 1);
}
.af-sidebar--rail {
    inline-size: 76px;
}
.af-sidebar--mobile {
    transform: translateX(-100%);
}
.v-locale--is-rtl.af-shell .af-sidebar--mobile {
    transform: translateX(100%);
}
.af-sidebar--mobile.af-sidebar--open {
    transform: translateX(0);
}

.af-sidebar__brand {
    display: flex;
    align-items: center;
    min-block-size: 68px;
    padding: 12px 16px;
    border-block-end: 1px solid var(--af-border-subtle, rgba(245, 242, 235, 0.07));
    flex-shrink: 0;
}
.af-sidebar__brand--rail {
    justify-content: center;
    padding-inline: 8px;
}
.af-sidebar__search-btn {
    display: flex;
    align-items: center;
    gap: 10px;
    inline-size: 100%;
    min-block-size: 42px;
    margin-block-start: 10px;
    padding: 8px 12px;
    border-radius: 12px;
    background: var(--af-light-control-bg, rgba(5, 22, 31, 0.55));
    border: 1px solid var(--af-border-subtle, rgba(245, 242, 235, 0.1));
    color: var(--af-text-secondary, #C2CCD1);
    font-size: 0.85rem;
    font-weight: 600;
    cursor: pointer;
    transition: border-color 120ms ease, background 120ms ease;
}
.af-sidebar__search-btn:hover {
    border-color: rgba(229, 169, 60, 0.45);
    background: rgba(229, 169, 60, 0.08);
}
.af-sidebar__search-text {
    flex: 1;
    text-align: start;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}
.af-sidebar__kbd {
    padding: 2px 6px;
    border-radius: 6px;
    font-size: 0.7rem;
    font-weight: 700;
    background: rgba(245, 242, 235, 0.08);
    border: 1px solid rgba(245, 242, 235, 0.12);
}

.af-sidebar__groups {
    flex: 1;
    overflow-y: auto;
    padding: 8px 10px 16px;
    display: flex;
    flex-direction: column;
    gap: 8px;
}
.af-sidebar__footer {
    flex-shrink: 0;
    border-block-start: 1px solid var(--af-border-subtle, rgba(245, 242, 235, 0.07));
}
.af-nav-group__header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    inline-size: 100%;
    min-block-size: 36px;
    padding: 6px 10px;
    border: 0;
    border-radius: 8px;
    background: transparent;
    color: var(--af-text-muted, #8A9BA5);
    font-size: 0.76rem;
    font-weight: 800;
    letter-spacing: 0.03em;
    text-transform: uppercase;
    cursor: pointer;
    transition: color 120ms ease, background 120ms ease;
}
.af-nav-group__header:hover {
    color: var(--af-amber-300, #EFC270);
    background: rgba(245, 242, 235, 0.04);
}
.af-nav-group__title {
    display: inline-flex;
    align-items: center;
    gap: 8px;
}
.af-nav-group__icon {
    color: var(--af-amber-400, #E5A93C);
    opacity: 0.85;
}
.af-nav-group__rail-divider {
    block-size: 1px;
    margin: 6px 12px;
    background: var(--af-border-subtle, rgba(245, 242, 235, 0.1));
}
.af-nav-group__items {
    display: flex;
    flex-direction: column;
    gap: 3px;
    margin-block-start: 2px;
}
.af-nav-item {
    position: relative;
    display: flex;
    align-items: center;
    gap: 12px;
    min-block-size: 44px;
    padding: 8px 12px;
    border-radius: 12px;
    color: var(--af-text-secondary, #C2CCD1);
    text-decoration: none;
    font-size: 0.92rem;
    font-weight: 600;
    transition: background 120ms ease, color 120ms ease, transform 120ms ease;
}
.af-nav-item:hover {
    background: rgba(245, 242, 235, 0.06);
    color: var(--af-text-primary, #F5F2EB);
}
.af-nav-item--rail {
    justify-content: center;
    padding-inline: 0;
}
.af-nav-item__indicator {
    position: absolute;
    inset-inline-start: 0;
    inset-block: 8px;
    inline-size: 3.5px;
    border-radius: 999px;
    background: transparent;
    transition: background 160ms ease;
}
.af-nav-item--active {
    background: linear-gradient(90deg, rgba(229, 169, 60, 0.18) 0%, rgba(229, 169, 60, 0.05) 100%);
    color: var(--af-amber-200, #F7D399);
    font-weight: 700;
}
.af-nav-item--active .af-nav-item__indicator {
    background: var(--af-amber-400, #E5A93C);
    box-shadow: 0 0 10px rgba(229, 169, 60, 0.65);
}
.af-nav-item__icon {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    color: inherit;
    flex-shrink: 0;
}
.af-nav-item--active .af-nav-item__icon {
    color: var(--af-amber-300, #EFC270);
}
.af-nav-item__label {
    flex: 1;
    min-inline-size: 0;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}
.af-nav-badge {
    padding: 2px 8px;
    border-radius: 999px;
    background: var(--af-gradient-gold);
    color: #05161F;
    font-size: 0.72rem;
    font-weight: 800;
    line-height: 1.2;
}
.af-nav-item__rail-dot {
    position: absolute;
    inset-block-start: 8px;
    inset-inline-end: 14px;
    inline-size: 8px;
    block-size: 8px;
    border-radius: 999px;
    background: var(--af-amber-400, #E5A93C);
}

.af-sidebar__wizard-cta {
    display: flex;
    align-items: center;
    gap: 12px;
    inline-size: 100%;
    padding: 12px 14px;
    border-radius: 16px;
    border: 1px solid rgba(229, 169, 60, 0.4);
    background: linear-gradient(135deg, rgba(229, 169, 60, 0.18), rgba(14, 46, 63, 0.9));
    color: var(--af-text-primary, #F5F2EB);
    text-align: start;
    cursor: pointer;
    transition: transform 150ms ease, border-color 150ms ease;
}
.af-sidebar__wizard-cta:hover {
    transform: translateY(-1px);
    border-color: var(--af-amber-300, #EFC270);
}
.af-sidebar__wizard-icon {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    inline-size: 38px;
    block-size: 38px;
    border-radius: 12px;
    background: var(--af-gradient-gold);
    color: #05161F;
    flex-shrink: 0;
}
.af-sidebar__wizard-copy {
    display: flex;
    flex-direction: column;
    min-inline-size: 0;
}
.af-sidebar__wizard-title {
    font-size: 0.88rem;
    font-weight: 800;
    color: var(--af-amber-200, #F7D399);
}
.af-sidebar__wizard-sub {
    font-size: 0.74rem;
    color: var(--af-text-secondary, #C2CCD1);
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.af-topbar {
    position: fixed;
    inset-block-start: 0;
    inset-inline-start: var(--af-sidebar-width, 284px);
    inset-inline-end: 0;
    z-index: 1002;
    block-size: 68px;
    display: flex;
    align-items: center;
    background: var(--af-glass-bg, rgba(9, 32, 44, 0.82));
    backdrop-filter: blur(16px);
    border-block-end: 1px solid var(--af-border-subtle, rgba(245, 242, 235, 0.08));
    transition: inset-inline-start 200ms cubic-bezier(0.22, 1, 0.36, 1);
}
.af-topbar__spacer {
    flex: 1;
}
.af-topbar__heading {
    display: flex;
    flex-direction: column;
    min-inline-size: 0;
}
.af-topbar__crumb {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    font-size: 0.72rem;
    font-weight: 700;
    color: var(--af-amber-300, #EFC270);
    text-transform: uppercase;
    letter-spacing: 0.03em;
}
.af-topbar__title {
    font-size: 1.08rem;
    font-weight: 800;
    line-height: 1.25;
    margin: 0;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}
.af-main {
    padding-block-start: 68px !important;
    padding-inline-start: var(--af-sidebar-width, 284px) !important;
    transition: padding-inline-start 200ms cubic-bezier(0.22, 1, 0.36, 1);
}

.af-icon-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    inline-size: 44px;
    block-size: 44px;
    border-radius: 12px;
    border: 1px solid transparent;
    background: transparent;
    color: var(--af-text-primary, #F5F2EB);
    text-decoration: none;
    cursor: pointer;
    transition: background 120ms ease, border-color 120ms ease;
}
.af-icon-btn:hover {
    background: rgba(245, 242, 235, 0.06);
    border-color: rgba(245, 242, 235, 0.12);
}
.af-topbar__cmd-btn {
    align-items: center;
    gap: 8px;
    min-block-size: 40px;
    padding: 6px 12px;
    border-radius: 12px;
    border: 1px solid var(--af-border-subtle, rgba(245, 242, 235, 0.12));
    background: var(--af-light-control-bg, rgba(5, 22, 31, 0.55));
    color: var(--af-text-secondary, #C2CCD1);
    font-size: 0.84rem;
    font-weight: 600;
    cursor: pointer;
}
.af-topbar__cmd-btn kbd {
    padding: 2px 6px;
    border-radius: 6px;
    font-size: 0.7rem;
    background: rgba(245, 242, 235, 0.08);
}
.af-topbar__ai-btn {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    min-block-size: 40px;
    padding: 6px 14px;
    border-radius: 999px;
    border: 1px solid rgba(229, 169, 60, 0.45);
    background: linear-gradient(135deg, rgba(229, 169, 60, 0.2), rgba(229, 169, 60, 0.06));
    color: var(--af-amber-200, #F7D399);
    font-size: 0.85rem;
    font-weight: 700;
    cursor: pointer;
    transition: transform 120ms ease, box-shadow 120ms ease;
}
.af-topbar__ai-btn:hover {
    transform: translateY(-1px);
    box-shadow: 0 4px 16px rgba(229, 169, 60, 0.22);
}
.af-topbar__badge {
    position: absolute;
    inset-block-start: 6px;
    inset-inline-end: 6px;
    min-inline-size: 18px;
    block-size: 18px;
    padding-inline: 4px;
    border-radius: 999px;
    background: var(--af-gradient-gold);
    color: #05161F;
    font-size: 0.68rem;
    font-weight: 800;
    display: inline-flex;
    align-items: center;
    justify-content: center;
}

.af-dropdown-wrap {
    position: relative;
}
.af-dropdown-menu {
    position: absolute;
    inset-block-start: calc(100% + 8px);
    inset-inline-end: 0;
    z-index: 1010;
    min-inline-size: 180px;
    padding: 6px;
    border-radius: 14px;
    background: var(--af-surface-2, #0E2E3F);
    border: 1px solid rgba(229, 169, 60, 0.28);
    box-shadow: 0 16px 36px rgba(2, 9, 13, 0.6);
}
.af-dropdown-menu--user {
    min-inline-size: 240px;
}
.af-dropdown-header {
    padding: 8px 12px;
}
.af-dropdown-divider {
    block-size: 1px;
    margin: 4px 6px;
    background: var(--af-border-subtle, rgba(245, 242, 235, 0.1));
}
.af-dropdown-item {
    display: flex;
    align-items: center;
    gap: 10px;
    inline-size: 100%;
    min-block-size: 40px;
    padding: 8px 12px;
    border: 0;
    border-radius: 10px;
    background: transparent;
    color: var(--af-text-primary, #F5F2EB);
    font-size: 0.88rem;
    font-weight: 600;
    text-align: start;
    cursor: pointer;
    transition: background 120ms ease;
}
.af-dropdown-item:hover,
.af-dropdown-item--active {
    background: rgba(229, 169, 60, 0.14);
    color: var(--af-amber-200, #F7D399);
}

.af-user-pill {
    display: inline-flex;
    align-items: center;
    gap: 10px;
    min-block-size: 44px;
    padding: 4px 10px 4px 6px;
    border-radius: 999px;
    border: 1px solid var(--af-border-subtle, rgba(245, 242, 235, 0.12));
    background: var(--af-light-control-bg, rgba(5, 22, 31, 0.45));
    color: inherit;
    cursor: pointer;
}
.af-user-pill__avatar {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    inline-size: 32px;
    block-size: 32px;
    border-radius: 999px;
    background: var(--af-gradient-gold);
    color: #05161F;
    font-weight: 800;
    font-size: 0.9rem;
}
.af-user-pill__name {
    font-size: 0.84rem;
    font-weight: 700;
    line-height: 1.15;
}
.af-user-pill__role {
    font-size: 0.7rem;
    color: var(--af-amber-300, #EFC270);
}

.af-mobile-bar {
    position: fixed;
    inset-inline: 0;
    inset-block-end: 0;
    z-index: 1004;
    display: flex;
    align-items: center;
    justify-content: space-around;
    block-size: 64px;
    padding-inline: 8px;
    background: var(--af-light-control-bg, rgba(5, 22, 31, 0.94));
    backdrop-filter: blur(16px);
    border-block-start: 1px solid rgba(229, 169, 60, 0.24);
}
.af-mobile-bar__item {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 3px;
    min-inline-size: 56px;
    min-block-size: 48px;
    padding: 4px 8px;
    border-radius: 10px;
    border: 0;
    background: transparent;
    color: var(--af-text-secondary, #C2CCD1);
    text-decoration: none;
    font-size: 0.68rem;
    font-weight: 700;
    cursor: pointer;
}
.af-mobile-bar__item--active,
.af-mobile-bar__item--ai {
    color: var(--af-amber-300, #EFC270);
}

.impersonation-banner {
    position: sticky;
    inset-block-start: 68px;
    z-index: 5;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    padding: 10px 20px;
    background: rgba(242, 178, 76, 0.18);
    border-block-end: 1px solid rgba(242, 178, 76, 0.45);
    color: var(--af-amber-200, #F7D399);
    font-weight: 700;
}
.impersonation-banner__btn {
    padding: 6px 14px;
    border-radius: 8px;
    border: 1px solid rgba(242, 178, 76, 0.6);
    background: var(--af-light-control-bg, rgba(5, 22, 31, 0.6));
    color: inherit;
    font-weight: 700;
    cursor: pointer;
}

.af-snack {
    position: fixed;
    inset-block-end: 24px;
    inset-inline-end: 24px;
    z-index: 2100;
    display: flex;
    align-items: center;
    gap: 14px;
    padding: 12px 18px;
    border-radius: 14px;
    background: var(--af-surface-2, #0E2E3F);
    border: 1px solid rgba(229, 169, 60, 0.45);
    box-shadow: 0 12px 32px rgba(2, 9, 13, 0.6);
    color: var(--af-text-primary, #F5F2EB);
    font-weight: 700;
}
.af-snack__close {
    border: 0;
    background: transparent;
    color: var(--af-amber-300, #EFC270);
    font-weight: 800;
    cursor: pointer;
}

.af-studio-backdrop {
    position: fixed;
    inset: 0;
    z-index: 2000;
    background: rgba(2, 9, 13, 0.78);
    backdrop-filter: blur(8px);
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 20px;
}
.af-studio-modal {
    inline-size: min(1040px, 100%);
    padding: 20px;
    border-radius: 20px;
    background: var(--af-surface-1, #09202C);
    border: 1px solid rgba(229, 169, 60, 0.35);
    box-shadow: var(--af-shadow-lg);
}
</style>
