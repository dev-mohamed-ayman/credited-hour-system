<?php

namespace App\Providers;

use App\Http\Middleware\EnsureAdvisorAccountIsActive;
use App\Http\Middleware\EnsureInstructorAccountIsActive;
use App\Http\Middleware\EnsureStudentAccountIsActive;
use App\Http\Middleware\EnsureStudentCompletedSurveys;
use App\Models\Grade;
use App\Observers\GradeObserver;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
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
        Grade::observe(GradeObserver::class);

        Livewire::addPersistentMiddleware([
            EnsureStudentAccountIsActive::class,
            EnsureInstructorAccountIsActive::class,
            EnsureAdvisorAccountIsActive::class,
            EnsureStudentCompletedSurveys::class,
        ]);

        Gate::before(function ($user, $ability) {
            return $user->is_super_admin ? true : null;
        });

        $this->configureRateLimiting();
        $this->preventNPlusOneQueries();
    }

    /**
     * Loading a relation inside a loop of models (an N+1 query) fails the tests, and is
     * logged while developing; production is left untouched.
     */
    protected function preventNPlusOneQueries(): void
    {
        Model::preventLazyLoading(! $this->app->isProduction());

        if (! $this->app->runningUnitTests()) {
            Model::handleLazyLoadingViolationUsing(fn (Model $model, string $relation) => Log::warning('N+1 query: lazy loading '.$model::class.'::'.$relation));
        }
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
