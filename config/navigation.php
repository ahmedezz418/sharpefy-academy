<?php

// Destinations have authorized GET contracts; A supplies the matching Inertia components.
$staff = ['admin', 'super_admin'];
$all = ['admin', 'super_admin', 'teacher', 'student', 'guardian'];
$item = fn ($key, $href, $roles, $icon, $badge = null, $adult = false) => compact('key', 'href', 'roles', 'icon', 'badge', 'adult');
$screen = fn ($key, $href, $roles, $icon, $permission, $keywords, $badge = null) => $item($key, $href, $roles, $icon, $badge) + compact('permission', 'keywords');

return [
    'overview' => [
        $item('academy_launch', '/admin/academy-launch', $staff, 'solar:rocket-bold-duotone'),
        $item('sharp_passport', '/passport', ['student'], 'solar:medal-star-bold-duotone'),
        $item('admin_dashboard', '/admin', $staff, 'solar:widget-2-bold-duotone'),
        $item('teacher_dashboard', '/teacher', ['teacher'], 'solar:widget-2-bold-duotone'),
        $item('student_dashboard', '/student', ['student'], 'solar:widget-2-bold-duotone'),
        $item('guardian_dashboard', '/guardian', ['guardian'], 'solar:widget-2-bold-duotone'),
        $item('assistant', '/assistant', $all, 'solar:magic-stick-3-bold-duotone', null, true),
    ],
    'learning' => [
        $item('programs', '/admin/programs', $staff, 'solar:book-bold-duotone'),
        $screen('categories', '/admin/categories', $staff, 'solar:folder-bold-duotone', 'categories.manage', ['ar' => 'التصنيفات ترتيب الأقسام', 'en' => 'categories tree reorder', 'fr' => 'catégories arborescence ordre']),
        $screen('reviews', '/admin/reviews', $staff, 'solar:star-bold-duotone', 'reviews.manage', ['ar' => 'التقييمات مراجعة اعتماد', 'en' => 'reviews moderation ratings', 'fr' => 'avis modération notes'], 'pending_reviews'),
        $item('catalog', '/programs', ['student', 'guardian'], 'solar:book-bold-duotone'),
        $item('memberships', '/memberships', ['student'], 'solar:wallet-bold-duotone', null, true),
        $item('manage_memberships', '/admin/memberships', $staff, 'solar:wallet-bold-duotone'),
        $item('my_learning', '/learning', ['student', 'guardian'], 'solar:book-2-bold-duotone'),
        $item('content', '/teaching/content', [...$staff, 'teacher'], 'solar:folder-bold-duotone'),
        $item('sessions', '/teaching/sessions', [...$staff, 'teacher'], 'solar:calendar-bold-duotone'),
        $item('assignments', '/teaching/assignments', [...$staff, 'teacher'], 'solar:clipboard-check-bold-duotone'),
        $item('academics', '/academics', $all, 'solar:book-2-bold-duotone'),
        $item('academic_schedule', '/academic-schedule', $all, 'solar:calendar-bold-duotone'),
        $item('academic_operations', '/academic-operations', [...$staff, 'teacher'], 'solar:chart-bold-duotone'),
        $item('question_bank', '/teaching/question-bank', [...$staff, 'teacher'], 'solar:clipboard-check-bold-duotone'),
        $item('certificate_readiness', '/academic-certificates', $staff, 'solar:diploma-bold-duotone') + ['strict_roles'=>true],
        $item('exams', '/exams', $all, 'solar:clipboard-check-bold-duotone'),
        $item('certificates', '/certificates', $all, 'solar:diploma-bold-duotone'),
    ],
    'people' => [
        $item('people', '/admin/users', $staff, 'solar:users-group-rounded-bold-duotone', 'pending_approvals'),
        $screen('instructor_profiles', '/admin/instructor-profiles', $staff, 'solar:user-check-bold-duotone', 'instructors.manage', ['ar' => 'ملفات المعلمين مراجعة اعتماد', 'en' => 'instructor teacher profiles moderation', 'fr' => 'profils enseignants modération'], 'pending_instructor_profiles'),
        $screen('users_import', '/admin/users/import', $staff, 'solar:import-bold-duotone', 'users.transfer', ['ar' => 'المستخدمون استيراد تصدير', 'en' => 'users import export CSV', 'fr' => 'utilisateurs import export CSV']),
        $item('children', '/guardian/children', ['guardian'], 'solar:users-group-rounded-bold-duotone'),
        $item('requests', '/requests', ['student', 'guardian'], 'solar:inbox-bold-duotone', null, true),
    ],
    'money' => [
        $item('payments', '/admin/payments', $staff, 'solar:wallet-bold-duotone', 'awaiting_transfers'),
        $item('coupons', '/admin/coupons', $staff, 'solar:ticket-bold-duotone'),
        $item('billing', '/billing', ['student', 'guardian'], 'solar:bill-list-bold-duotone', null, true),
    ],
    'communication' => [
        $screen('home_sections', '/admin/home-sections', $staff, 'solar:widget-bold-duotone', 'home.manage', ['ar' => 'أقسام الرئيسية ترتيب', 'en' => 'home sections blocks reorder', 'fr' => 'accueil sections blocs ordre']),
        $screen('notification_templates', '/admin/notification-templates', $staff, 'solar:letter-bold-duotone', 'templates.manage', ['ar' => 'قوالب الإشعارات معاينة', 'en' => 'notification templates preview', 'fr' => 'modèles notifications aperçu']),
        $screen('pages', '/admin/pages', $staff, 'solar:document-text-bold-duotone', 'pages.manage', ['ar' => 'الصفحات تحرير إصدارات نشر', 'en' => 'pages editor versions publish', 'fr' => 'pages éditeur versions publication']),
        $item('forms', '/admin/forms', $staff, 'solar:document-text-bold-duotone', 'open_requests'),
        $item('messages', '/messages', $all, 'solar:letter-bold-duotone', 'unread_messages'),
        $item('translations', '/admin/translations', $staff, 'solar:global-bold-duotone'),
    ],
    'insights' => [
        $screen('reports', '/admin/reports', $staff, 'solar:chart-bold-duotone', 'reports.view', ['ar' => 'التقارير إحصاءات تصدير', 'en' => 'reports metrics export', 'fr' => 'rapports statistiques export']),
    ],
    'system' => [
        $screen('settings', '/admin/settings', $staff, 'solar:settings-bold-duotone', 'settings.manage', ['ar' => 'إعدادات الموقع هوية لغات', 'en' => 'site settings identity languages', 'fr' => 'paramètres site identité langues']),
        $screen('roles', '/admin/roles', ['super_admin'], 'solar:shield-user-bold-duotone', null, ['ar' => 'الأدوار الصلاحيات الموظفون', 'en' => 'roles permissions staff', 'fr' => 'rôles permissions personnel']),
        $screen('audit', '/admin/audit', $staff, 'solar:history-bold-duotone', 'audit.view', ['ar' => 'سجل التدقيق نشاط تصدير', 'en' => 'audit activity log export', 'fr' => 'audit activité journal export']),
        $item('security', '/account/security', $all, 'solar:shield-check-bold-duotone'),
        $item('privacy', '/account/privacy', $all, 'solar:lock-bold-duotone', null, true),
        $item('privacy_requests', '/admin/privacy', $staff, 'solar:lock-bold-duotone'),
    ],
];
