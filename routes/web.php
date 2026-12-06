<?php

require __DIR__.'/exams.php';
require __DIR__.'/academics.php';

use App\Http\Controllers\Admin\CohortController;
use App\Http\Controllers\Admin\CouponController;
use App\Http\Controllers\Admin\PaymentController;
use App\Http\Controllers\Admin\PlanController;
use App\Http\Controllers\Admin\ProgramController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\AssignmentController;
use App\Http\Controllers\CertificateController;
use App\Http\Controllers\CommunicationController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FakeCheckoutController;
use App\Http\Controllers\FormController;
use App\Http\Controllers\Guardian\ChildController;
use App\Http\Controllers\ImpersonationController;
use App\Http\Controllers\Learner\BillingController;
use App\Http\Controllers\Learner\CatalogController;
use App\Http\Controllers\LearningController;
use App\Http\Controllers\PortalController;
use App\Http\Controllers\PrivacyController;
use App\Http\Controllers\TeachingController;
use App\Http\Controllers\TranslationController;
use App\Http\Controllers\WebhookController;
use App\Models\User;
use App\Services\DashboardStats;
use App\Services\OperationsHealth;
use App\Support\Portal;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

// Minimal external-monitor probe; detailed failures are available only to the local operator CLI.
Route::get('/ops/health', function (OperationsHealth $health) {
    $healthy = $health->problems() === [];

    return response()->json(['status' => $healthy ? 'ok' : 'unavailable'], $healthy ? 200 : 503)->header('Cache-Control', 'no-store');
})->middleware('throttle:60,1');

Route::middleware(['auth', 'approved'])->group(function () {
    Route::get('/dashboard/stats', fn (Request $request, DashboardStats $stats) => response()->json($stats->for($request->user()))->header('Cache-Control', 'no-store'))->name('dashboard.stats');
    Route::get('/account/privacy', [PrivacyController::class, 'index']);
    Route::post('/account/privacy', [PrivacyController::class, 'store'])->middleware(['password.confirm', 'throttle:3,60']);
    Route::get('/account/privacy/{privacyRequest}/download', [PrivacyController::class, 'download'])->middleware('password.confirm');
    Route::get('/admin/privacy', [PrivacyController::class, 'inbox'])->middleware('role:admin|super_admin');
    Route::post('/admin/privacy/{privacyRequest}', [PrivacyController::class, 'review'])->middleware(['role:admin|super_admin', 'throttle:30,1']);
});

Route::get('/account/security', fn () => Inertia::render('Account/Security', [
    'enabled' => request()->user()->hasEnabledTwoFactorAuthentication(),
    'pending' => (bool) request()->user()->two_factor_secret && ! request()->user()->hasEnabledTwoFactorAuthentication(),
    'required' => request()->user()->needsStaffTwoFactor(),
]))->middleware(['auth', 'approved'])->name('account.security');

// Public URLs have an explicit locale; private dashboard URLs stay unchanged.
Route::redirect('/', '/fr');
Route::redirect('/ar', '/fr');
Route::get('/ar/{any}', fn () => redirect('/fr'))->where('any', '.*');
require __DIR__.'/completeness.php';
require __DIR__.'/academy.php';
require __DIR__.'/public.php';
require __DIR__.'/memberships.php';
require __DIR__.'/workspace.php';
require __DIR__.'/redesign.php';
require __DIR__.'/course-discovery.php';

// Gateways call this. No session, no CSRF; the driver verifies the sender.
Route::post('/webhooks/{gateway}', [WebhookController::class, 'handle'])->middleware('throttle:120,1')->name('webhooks.handle');
Route::post('/webhooks/meetings/{provider}', [TeachingController::class, 'webhook'])->middleware('throttle:120,1');

// Stand-in hosted checkout, only reachable while the fake gateway is enabled outside production.
Route::middleware('signed')->group(function () {
    Route::get('/payments/fake/{payment}', [FakeCheckoutController::class, 'show'])->name('payments.fake');
    Route::post('/payments/fake/{payment}', [FakeCheckoutController::class, 'complete'])->name('payments.fake.complete');
});

Route::post('/locale', [PortalController::class, 'locale'])->name('locale');

// Extra entry points. /login itself is registered by Fortify.
Route::middleware('guest')->group(function () {
    Route::get('/teacher/login', fn () => app(PortalController::class)->login(Portal::TEACHER))->name('teacher.login');
    Route::get('/admin/login', fn () => app(PortalController::class)->login(Portal::ADMIN))->name('admin.login');
});

Route::middleware(['auth', 'approved'])->group(function () {
    Route::get('/teaching/assignments', [AssignmentController::class, 'index']);
    Route::post('/teaching/assignments', [AssignmentController::class, 'create']);
    Route::get('/teaching/assignments/{assignment}', [AssignmentController::class, 'reviews']);
    Route::post('/teaching/submissions/{submission}', [AssignmentController::class, 'review']);
    Route::get('/work/{assignment}', [AssignmentController::class, 'show'])->middleware('role:student|guardian');
    Route::post('/work/{assignment}', [AssignmentController::class, 'submit'])->middleware('role:student');
    Route::get('/submission-files/{submission}', [AssignmentController::class, 'file'])->middleware('signed')->name('submission.file');
    Route::get('/teaching/sessions', [TeachingController::class, 'index']);
    Route::get('/teaching/sessions/{session}', [TeachingController::class, 'show']);
    Route::post('/teaching/sessions/{session}', [TeachingController::class, 'track']);
    Route::post('/teaching/sessions/{session}/schedule', [TeachingController::class, 'schedule']);
    Route::get('/sessions/{session}/join', [TeachingController::class, 'join']);
    Route::get('/sessions/{session}/recording', [TeachingController::class, 'recording']);
    Route::get('/sessions/{session}/fake', [TeachingController::class, 'fake'])->name('meetings.fake');
    Route::get('/teaching/content', [LearningController::class, 'library']);
    Route::get('/teaching/content/{program}', [LearningController::class, 'edit']);
    Route::post('/teaching/content/{program}', [LearningController::class, 'save']);
    Route::post('/teaching/content/{program}/lessons/{lesson}', [LearningController::class, 'save']);
    Route::post('/teaching/content/{program}/reorder', [LearningController::class, 'reorder']);
    Route::get('/learning', [LearningController::class, 'index'])->middleware('role:student|guardian');
    Route::post('/learning/{program}/progress', [LearningController::class, 'progress'])->middleware('role:student');
    Route::get('/learning/files/{file}', [LearningController::class, 'file'])->middleware('signed')->name('learning.file');
    Route::get('/dashboard', [PortalController::class, 'dashboard'])->name('dashboard');
    Route::post('/impersonate/stop', [ImpersonationController::class, 'stop'])->name('impersonate.stop');

    Route::get('/student', [DashboardController::class, 'student'])->middleware('role:student')->name('student.dashboard');

    Route::middleware('role:guardian')->prefix('guardian')->group(function () {
        Route::get('/', [DashboardController::class, 'guardian'])->name('guardian.dashboard');
        Route::get('/children', [ChildController::class, 'index'])->name('guardian.children');
        Route::post('/children', [ChildController::class, 'store'])->name('guardian.children.store');
        Route::delete('/children/{child}', [ChildController::class, 'destroy'])->name('guardian.children.destroy');
    });

    // The catalogue is the same screen for a student (for themselves) and a guardian (for their children).
    Route::middleware('role:student|guardian')->group(function () {
        Route::get('/programs', [CatalogController::class, 'index'])->name('programs');
        Route::post('/cohorts/{cohort}/enroll', [CatalogController::class, 'enroll'])->name('cohorts.enroll');
        Route::post('/programs/{program}/waitlist', [CatalogController::class, 'waitlist'])->name('programs.waitlist');
    });

    Route::middleware('role:student|guardian')->group(function () {
        Route::get('/billing', [BillingController::class, 'index'])->name('billing');
        Route::get('/billing/{invoice}', [BillingController::class, 'show'])->name('billing.show');
        Route::get('/billing/{invoice}/return', [BillingController::class, 'returned'])->name('billing.return');
        Route::post('/billing/{invoice}/coupon', [BillingController::class, 'coupon'])->name('billing.coupon');
        Route::post('/billing/{invoice}/pay', [BillingController::class, 'pay'])->name('billing.pay');
    });

    Route::get('/teacher', [DashboardController::class, 'teacher'])->middleware('role:teacher')->name('teacher.dashboard');

    Route::middleware('role:admin|super_admin')->prefix('admin')->group(function () {
        Route::get('/', fn () => Inertia::render('Admin/Dashboard', [
            'counts' => [
                'pending' => User::where('status', 'pending')->count(),
                'users' => User::count(),
                'teachers' => User::role('teacher')->count(),
            ],
        ]))->name('admin.dashboard');

        Route::get('/users', [UserController::class, 'index'])->name('admin.users');
        Route::post('/users/teachers', [UserController::class, 'storeTeacher'])->name('admin.users.teacher');
        Route::post('/users/{user}/approve', [UserController::class, 'approve'])->name('admin.users.approve');
        Route::post('/users/{user}/reject', [UserController::class, 'reject'])->name('admin.users.reject');
        Route::post('/users/{user}/suspend', [UserController::class, 'suspend'])->name('admin.users.suspend');
        Route::post('/users/{user}/reactivate', [UserController::class, 'reactivate'])->name('admin.users.reactivate');
        Route::post('/users/{user}/impersonate', [ImpersonationController::class, 'start'])->name('admin.users.impersonate');

        Route::get('/programs', [ProgramController::class, 'index'])->name('admin.programs');
        Route::get('/programs/{program}', [ProgramController::class, 'show'])->name('admin.programs.show');

        Route::get('/ai-queue', [\App\Http\Controllers\Admin\AiAgentQueueController::class, 'index'])->name('admin.ai-queue');
        Route::post('/ai-queue/test-draft', [\App\Http\Controllers\Admin\AiAgentQueueController::class, 'testDraft'])->name('admin.ai-queue.test');
        Route::post('/ai-queue/{review}/approve', [\App\Http\Controllers\Admin\AiAgentQueueController::class, 'approve'])->name('admin.ai-queue.approve');
        Route::post('/ai-queue/{review}/escalate', [\App\Http\Controllers\Admin\AiAgentQueueController::class, 'escalate'])->name('admin.ai-queue.escalate');
        Route::post('/ai-queue/agents/{agent}', [\App\Http\Controllers\Admin\AiAgentQueueController::class, 'updateAgent'])->name('admin.ai-queue.agent.update');
        Route::put('/programs/{program}', [ProgramController::class, 'update'])->name('admin.programs.update');
        Route::post('/programs/{program}/state', [ProgramController::class, 'transition'])->name('admin.programs.state');
        Route::post('/programs/{program}/cohorts', [CohortController::class, 'store'])->name('admin.cohorts.store');
        Route::get('/cohorts/{cohort}', [CohortController::class, 'show'])->name('admin.cohorts.show');
        Route::post('/cohorts/{cohort}/enroll', [CohortController::class, 'enroll'])->name('admin.cohorts.enroll');
        Route::post('/programs/{program}/plans', [PlanController::class, 'store'])->name('admin.plans.store');
        Route::put('/plans/{plan}', [PlanController::class, 'update'])->name('admin.plans.update');
        Route::put('/cohorts/{cohort}/plan', [PlanController::class, 'assign'])->name('admin.cohorts.plan');

        Route::get('/payments', [PaymentController::class, 'index'])->name('admin.payments');
        Route::post('/payments/{payment}/confirm', [PaymentController::class, 'confirm'])->name('admin.payments.confirm');
        Route::post('/payments/{payment}/reject', [PaymentController::class, 'reject'])->name('admin.payments.reject');
        Route::post('/payments/{payment}/refund', [PaymentController::class, 'refund'])->name('admin.payments.refund');
        Route::get('/coupons', [CouponController::class, 'index'])->name('admin.coupons');
        Route::post('/coupons', [CouponController::class, 'store'])->name('admin.coupons.store');
        Route::post('/coupons/{coupon}/toggle', [CouponController::class, 'toggle'])->name('admin.coupons.toggle');

        Route::patch('/enrollments/{enrollment}', [CohortController::class, 'updateEnrollment'])->name('admin.enrollments.update');
    });
});

Route::middleware('auth')->group(function () {
    Route::get('/messages', [CommunicationController::class, 'index']);
    Route::post('/messages/{message}/read', [CommunicationController::class, 'read']);
    Route::put('/messages/preferences', [CommunicationController::class, 'preferences']);
});

Route::get('/forms/{form:slug}', [FormController::class, 'show']);
Route::post('/forms/{form:slug}', [FormController::class, 'submit'])->middleware('throttle:5,1');
Route::middleware(['auth'])->group(function () {
    Route::get('/requests', [FormController::class, 'requests']);
    Route::get('/requests/{submission}', [FormController::class, 'result']);
    Route::get('/form-files/{submission}/{field}', [FormController::class, 'file'])->name('forms.file');
    Route::middleware(['approved', 'role:admin|super_admin'])->prefix('admin')->group(function () {
        Route::get('/forms', [FormController::class, 'index']);
        Route::get('/forms/create', [FormController::class, 'create']);
        Route::post('/forms', [FormController::class, 'save']);
        Route::get('/forms/{form}/edit', [FormController::class, 'edit']);
        Route::post('/forms/{form}', [FormController::class, 'save']);
        Route::get('/forms/{form}/preview', [FormController::class, 'preview']);
        Route::get('/forms/{form}/submissions', [FormController::class, 'inbox']);
        Route::get('/forms/{form}/export', [FormController::class, 'export']);
        Route::post('/form-submissions/{submission}', [FormController::class, 'review']);
    });
});

Route::get('/verify/{code}', [CertificateController::class, 'verify'])->middleware('throttle:30,1');
Route::middleware(['auth', 'approved'])->group(function () {
    Route::get('/certificates', [CertificateController::class, 'index']);
    Route::get('/certificates/{certificate}', [CertificateController::class, 'show']);
    Route::get('/certificates/{certificate}/pdf', [CertificateController::class, 'download'])->name('certificates.download');
    Route::post('/admin/certificates', [CertificateController::class, 'issue'])->middleware('role:admin|super_admin');
    Route::post('/admin/certificates/{certificate}/revoke', [CertificateController::class, 'revoke'])->middleware('role:admin|super_admin');
});

Route::middleware(['auth', 'approved', 'role:admin|super_admin'])->group(function () {
    Route::get('/admin/people', [CouponController::class, 'people']);
    Route::post('/admin/form-submissions/{submission}/support', [CouponController::class, 'support']);
});

Route::middleware(['auth', 'approved', 'role:admin|super_admin'])->prefix('admin')->group(function () {
    Route::get('/translations', [TranslationController::class, 'index']);
    Route::post('/translations', [TranslationController::class, 'store']);
    Route::post('/translations/{draft}/approve', [TranslationController::class, 'approve']);
});
