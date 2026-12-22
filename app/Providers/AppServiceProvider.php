<?php

namespace App\Providers;

use App\Http\Middleware\EnsureInstructorAccountIsActive;
use App\Http\Middleware\EnsureStudentAccountIsActive;
use App\Http\Middleware\EnsureStudentCompletedSurveys;
use App\Models\Grade;
use App\Models\MilitaryEducationCourse;
use App\Observers\GradeObserver;
use App\Observers\MilitaryEducationCourseObserver;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;
use Symfony\Component\HttpFoundation\Response;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        MilitaryEducationCourse::observe(MilitaryEducationCourseObserver::class);
        Grade::observe(GradeObserver::class);

        Livewire::addPersistentMiddleware([
            EnsureStudentAccountIsActive::class,
            EnsureInstructorAccountIsActive::class,
            EnsureStudentCompletedSurveys::class,
        ]);

        Gate::before(function ($user, $ability) {
            return $user->is_super_admin ? true : null;
        });

        $this->configureRateLimiting();
    }

    /**
     * Every request is limited per signed-in account (or per address for guests), with
     * tighter limits on the heavy endpoints: bulk prints and exports.
     */
    protected function configureRateLimiting(): void
    {
        RateLimiter::for('web', fn (Request $request) => Limit::perMinute(240)->by('web|'.self::requester($request))
            ->response(fn () => self::tooManyRequests()));

        RateLimiter::for('prints', fn (Request $request) => Limit::perMinute(15)->by('prints|'.self::requester($request))
            ->response(fn () => self::tooManyRequests()));

        RateLimiter::for('push-subscriptions', fn (Request $request) => Limit::perMinute(10)->by('push|'.self::requester($request)));
    }

    /**
     * The signed-in account on any portal, or the address for guests.
     */
    public static function requester(Request $request): string
    {
        foreach (array_keys(config('auth.guards')) as $guard) {
            if ($id = Auth::guard($guard)->id()) {
                return "{$guard}:{$id}";
            }
        }

        return 'ip:'.$request->ip();
    }

    private static function tooManyRequests(): Response
    {
        return response('طلبات كثيرة في وقت قصير. انتظر دقيقة ثم حاول مرة أخرى.', 429);
    }
}
