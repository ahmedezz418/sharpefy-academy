<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Http\Request;

/** One explicit permission per protected screen, including old routes without model policies. */
class StaffPermissions
{
    public const ALL = ['dashboard.view', 'users.manage', 'users.transfer', 'courses.manage', 'teaching.manage', 'payments.manage', 'forms.manage', 'certificates.manage', 'privacy.manage', 'translations.manage', 'categories.manage', 'instructors.manage', 'reviews.manage', 'questions.manage', 'settings.manage', 'home.manage', 'reports.view', 'templates.manage', 'pages.manage', 'audit.view'];

    public const SCREENS = [
            'admin/academy-launch' => 'courses.manage', 'admin/ai-queue' => 'courses.manage',
            'academics' => 'teaching.manage', 'academic-schedule' => 'teaching.manage', 'academic-operations' => 'teaching.manage',
            'academic-certificates' => 'certificates.manage', 'academic-providers' => 'settings.manage', 'exams' => 'teaching.manage',
            'admin/users/import' => 'users.transfer', 'admin/users/export' => 'users.transfer',
            'admin/users' => 'users.manage', 'admin/people' => 'users.manage',
            'admin/course-builder' => 'courses.manage', 'admin/programs' => 'courses.manage', 'admin/cohorts' => 'courses.manage', 'admin/enrollments' => 'courses.manage', 'admin/plans' => 'payments.manage',
            'admin/memberships' => 'courses.manage',
            'admin/payments' => 'payments.manage', 'admin/coupons' => 'payments.manage',
            'admin/forms' => 'forms.manage', 'admin/form-submissions' => 'forms.manage', 'admin/certificates' => 'certificates.manage', 'admin/privacy' => 'privacy.manage',
            'admin/translations' => 'translations.manage', 'admin/categories' => 'categories.manage', 'admin/instructor-profiles' => 'instructors.manage',
            'admin/reviews' => 'reviews.manage', 'admin/settings' => 'settings.manage', 'admin/home-sections' => 'home.manage', 'admin/reports' => 'reports.view',
            'admin/notification-templates' => 'templates.manage', 'admin/pages' => 'pages.manage', 'admin/audit' => 'audit.view',
            'teaching/content' => 'courses.manage', 'teaching' => 'teaching.manage',
        ];

    public static function custom(User $u): bool { return $u->roles->contains(fn ($r) => ! in_array($r->name, \App\Enums\Role::values(), true)); }

    public static function screen(string $path): ?string
    {
        $path = trim($path, '/');
        foreach (self::SCREENS as $prefix => $permission) {
            if ($path === $prefix || str_starts_with($path, $prefix.'/')) return $permission;
        }
        if ($path === 'admin' || $path === 'dashboard/stats') return 'dashboard.view';
        if (preg_match('~^courses/[0-9]+/questions~', $path) || str_starts_with($path, 'course-questions/')) return 'questions.manage';
        return null;
    }

    public static function model(string $model): ?string
    {
        return match (class_basename($model)) {
            'Program', 'Lesson', 'LessonFile', 'CourseUnit' => 'courses.manage',
            'AcademicSkill', 'SkillObservation', 'LearningPlan', 'AcademicReport', 'AcademicIntervention', 'QuestionBankItem', 'Exam', 'ExamAttempt', 'Assignment', 'Submission', 'ClassSession', 'Attendance', 'LearningLog', 'MeetingEvent' => 'teaching.manage',
            'User' => 'users.manage', 'Coupon' => 'payments.manage',
            'FormDefinition', 'FormSubmission' => 'forms.manage', 'Certificate' => 'certificates.manage',
            'PrivacyRequest' => 'privacy.manage', 'TranslationDraft' => 'translations.manage', 'Category' => 'categories.manage', 'InstructorProfile' => 'instructors.manage',
            'CourseReview' => 'reviews.manage', 'CourseQuestion' => 'questions.manage',
            'Setting' => 'settings.manage', 'HomeSection' => 'home.manage', 'ContentPage' => 'pages.manage', 'NotificationTemplate' => 'templates.manage',
            default => null,
        };
    }
}
