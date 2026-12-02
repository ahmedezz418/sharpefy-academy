<?php

namespace App\Providers;

use App\Contracts\DatabaseDumper;
use App\Events\SubmissionReviewed;
use App\Models\Cohort;
use App\Models\Department;
use App\Models\Enrollment;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\Program;
use App\Models\Submission;
use App\Models\User;
use App\Observers\CommunicationObserver;
use App\Observers\PublicSiteObserver;
use App\Services\CommunicationService;
use App\Services\MySqlDumper;
use App\Support\PublicPageCache;
use App\Translation\TranslationDrafter;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(\App\Geocoding\Geocoder::class, function () {
            $class = config('geocoding.drivers.'.config('geocoding.driver'));
            if (! $class) throw new \InvalidArgumentException('Unknown geocoder driver');
            return app($class);
        });
        $this->app->bind(DatabaseDumper::class, MySqlDumper::class);
        $this->app->bind(TranslationDrafter::class, function () {
            $class = config('translation.drivers.'.config('translation.driver'));
            if (! $class) {
                throw new \InvalidArgumentException('Unknown translation driver');
            }

            return app($class);
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        foreach ([\App\Models\SkillObservation::class, \App\Models\LearningPlan::class, \App\Models\AcademicReport::class, \App\Models\AcademicIntervention::class] as $model) \Illuminate\Support\Facades\Gate::policy($model, \App\Policies\AcademicRecordPolicy::class);
        \Illuminate\Support\Facades\Gate::policy(\Spatie\Permission\Models\Role::class, \App\Policies\StaffRolePolicy::class);
        \Illuminate\Support\Facades\Gate::policy(\Spatie\Activitylog\Models\Activity::class, \App\Policies\ActivityPolicy::class);
        \Illuminate\Support\Facades\View::composer(['public.*', 'layouts.public'], function ($view) {
            $view->with('siteSettings', app(\App\Services\SiteSettings::class)->publicData());
        });
        \Illuminate\Support\Facades\Gate::before(function (User $u, string $ability, array $arguments) {
            if (! \App\Support\StaffPermissions::custom($u)) return null;
            $subject = $arguments[0] ?? null;
            if (($subject instanceof \App\Models\PrivacyRequest || $subject === \App\Models\PrivacyRequest::class) && in_array($ability, ['create', 'view'], true)) return null;
            $permission = $subject ? \App\Support\StaffPermissions::model(is_object($subject) ? get_class($subject) : (string) $subject) : null;
            if ($permission && ! $u->staffCan($permission)) return false;
            return null;
        });
        foreach ([User::class, Enrollment::class, Invoice::class, Payment::class] as $model) {
            $model::observe(CommunicationObserver::class);
        }
        foreach ([Program::class, Plan::class, Cohort::class, Enrollment::class, Department::class, \App\Models\Category::class, \App\Models\HomeSection::class, \App\Models\InstructorProfile::class, \App\Models\Lesson::class, \App\Models\LessonFile::class, \App\Models\CourseUnit::class, \App\Models\CourseReview::class, \App\Models\CourseQuestion::class] as $model) {
            $model::observe(PublicSiteObserver::class);
        }
        // Child deletion can cascade an enrollment without firing its model observer.
        User::saved(fn () => PublicPageCache::invalidate());
        User::deleted(fn () => PublicPageCache::invalidate());
        Event::listen(SubmissionReviewed::class, function ($event) {
            $submission = Submission::find($event->submissionId);
            if ($submission) {
                app(CommunicationService::class)->send(User::findOrFail($submission->student_id), 'feedback_ready', '/work/'.$submission->assignment_id, 'feedback:'.$submission->id.':'.$submission->updated_at->format('Uu'));
            }
        });
    }
}
