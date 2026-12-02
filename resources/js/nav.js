// Navigation helpers and fallback grouped navigation matching config/navigation.php.
// Primary navigation comes from Inertia shared props: page.props.navigation (App\Navigation\Navigation).

const dashboard = (href) => ({ key: 'dashboard', href, icon: 'solar:widget-2-bold-duotone', exact: true });
const programs = { key: 'programs', href: '/programs', icon: 'solar:book-bold-duotone' };
const billing = { key: 'billing', href: '/billing', icon: 'solar:bill-list-bold-duotone', hideForChild: true };
const learning = { key: 'learning', href: '/learning', icon: 'solar:book-2-bold-duotone' };
const content = { key: 'content', href: '/teaching/content', icon: 'solar:folder-bold-duotone' };
const sessions = { key: 'sessions', href: '/teaching/sessions', icon: 'solar:calendar-bold-duotone' };
const assignments = { key: 'assignments', href: '/teaching/assignments', icon: 'solar:clipboard-check-bold-duotone' };

export const navByRole = {
    student: [
        dashboard('/student'),
        learning,
        programs,
        billing,
        { key: 'certificates', href: '/certificates', icon: 'solar:diploma-bold-duotone' },
        { key: 'requests', href: '/requests', icon: 'solar:inbox-bold-duotone', hideForChild: true },
    ],
    guardian: [
        dashboard('/guardian'),
        learning,
        programs,
        billing,
        { key: 'certificates', href: '/certificates', icon: 'solar:diploma-bold-duotone' },
        { key: 'requests', href: '/requests', icon: 'solar:inbox-bold-duotone' },
        { key: 'children', href: '/guardian/children', icon: 'solar:users-group-rounded-bold-duotone' },
    ],
    teacher: [dashboard('/teacher'), content, sessions, assignments],
    admin: [
        dashboard('/admin'),
        { key: 'forms', href: '/admin/forms', icon: 'solar:document-text-bold-duotone' },
        { key: 'certificates', href: '/certificates', icon: 'solar:diploma-bold-duotone' },
        { key: 'translations', href: '/admin/translations', icon: 'solar:global-bold-duotone' },
        content,
        sessions,
        assignments,
        { key: 'programs', href: '/admin/programs', icon: 'solar:book-bold-duotone' },
        { key: 'payments', href: '/admin/payments', icon: 'solar:wallet-bold-duotone', badge: 'awaitingTransfers' },
        { key: 'coupons', href: '/admin/coupons', icon: 'solar:ticket-bold-duotone' },
        { key: 'users', href: '/admin/users', icon: 'solar:users-group-rounded-bold-duotone', badge: 'pendingApprovals' },
    ],
};

for (const list of Object.values(navByRole)) {
    list.push({ key: 'messages', href: '/messages', icon: 'solar:letter-bold-duotone' });
    list.push({ key: 'security', href: '/account/security', icon: 'solar:shield-check-bold-duotone', hideForChild: true });
    list.push({ key: 'privacy', href: '/account/privacy', icon: 'solar:lock-bold-duotone', hideForChild: true });
}
navByRole.admin.push({ key: 'privacy_requests', href: '/admin/privacy', icon: 'solar:lock-bold-duotone' });
navByRole.super_admin = navByRole.admin;

export const groupIcons = {
    overview: 'solar:widget-2-bold-duotone',
    learning: 'solar:book-2-bold-duotone',
    people: 'solar:users-group-rounded-bold-duotone',
    money: 'solar:wallet-bold-duotone',
    communication: 'solar:letter-bold-duotone',
    insights: 'solar:chart-2-bold-duotone',
    system: 'solar:shield-check-bold-duotone',
};

export const portalForRole = (role) =>
    role === 'teacher' ? 'teacher' : role === 'admin' || role === 'super_admin' ? 'admin' : 'learner';
