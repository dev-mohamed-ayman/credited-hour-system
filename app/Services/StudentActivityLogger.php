<?php

namespace App\Services;

use App\Enums\Student\StudentActivityEvent;
use App\Models\Student;
use App\Models\StudentActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Livewire\Livewire;

/**
 * Records every change made to a student or to one of the student's records,
 * together with who made it, from which screen and from which device.
 */
class StudentActivityLogger
{
    /**
     * @var list<string>
     */
    private const IGNORED_ATTRIBUTES = ['created_at', 'updated_at', 'deleted_at', 'remember_token'];

    /**
     * @var list<string>
     */
    private const SENSITIVE_ATTRIBUTES = ['password', 'plain_password'];

    /**
     * Guards checked in order to find who is acting.
     *
     * @var list<string>
     */
    private const GUARDS = ['web', 'advisor', 'student'];

    public function log(Model $subject, StudentActivityEvent $event): void
    {
        if (! method_exists($subject, 'activityStudentId')) {
            return;
        }

        if ($subject instanceof Student && $event === StudentActivityEvent::DELETED && $subject->isForceDeleting()) {
            return;
        }

        $studentId = $subject->activityStudentId();

        if (! $studentId) {
            return;
        }

        $properties = $this->properties($subject, $event);

        if ($event === StudentActivityEvent::UPDATED && $properties === null) {
            return;
        }

        StudentActivity::create([
            'student_id' => $studentId,
            'event' => $event,
            'subject_type' => $subject->getMorphClass(),
            'subject_id' => $subject->getKey(),
            'properties' => $properties,
            ...$this->causer(),
            ...$this->origin(),
        ]);
    }

    /**
     * @return array{old?: array<string, mixed>, attributes?: array<string, mixed>}|null
     */
    private function properties(Model $subject, StudentActivityEvent $event): ?array
    {
        return match ($event) {
            StudentActivityEvent::CREATED => ['attributes' => $this->clean(array_filter($subject->getAttributes(), fn ($value) => $value !== null))],
            StudentActivityEvent::DELETED => ['old' => $this->clean($subject->getAttributes())],
            StudentActivityEvent::RESTORED => null,
            StudentActivityEvent::UPDATED => $this->updatedProperties($subject),
        };
    }

    /**
     * @return array{old: array<string, mixed>, attributes: array<string, mixed>}|null
     */
    private function updatedProperties(Model $subject): ?array
    {
        $changes = $this->clean($subject->getChanges());

        if ($changes === []) {
            return null;
        }

        $old = array_map(fn (string $attribute) => $subject->getRawOriginal($attribute), array_combine(array_keys($changes), array_keys($changes)));

        return ['old' => $this->clean($old), 'attributes' => $changes];
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @return array<string, mixed>
     */
    private function clean(array $attributes): array
    {
        $attributes = array_diff_key($attributes, array_flip(self::IGNORED_ATTRIBUTES));

        foreach (self::SENSITIVE_ATTRIBUTES as $attribute) {
            if (array_key_exists($attribute, $attributes) && $attributes[$attribute] !== null) {
                $attributes[$attribute] = StudentActivity::HIDDEN_VALUE;
            }
        }

        return $attributes;
    }

    /**
     * @return array{causer_type: string|null, causer_id: int|null, causer_name: string|null}
     */
    private function causer(): array
    {
        foreach (self::GUARDS as $guard) {
            $user = Auth::guard($guard)->user();

            if ($user instanceof Model) {
                return [
                    'causer_type' => $user->getMorphClass(),
                    'causer_id' => $user->getKey(),
                    'causer_name' => $user->getAttribute('name') ?? $user->getAttribute('username'),
                ];
            }
        }

        return ['causer_type' => null, 'causer_id' => null, 'causer_name' => null];
    }

    /**
     * Where the change came from: the Livewire screen or route, the page URL and the device.
     *
     * @return array{source: string|null, url: string|null, ip_address: string|null, user_agent: string|null}
     */
    private function origin(): array
    {
        $component = Livewire::current() ?: null;
        $route = request()->route();

        $source = match (true) {
            $component !== null => 'screen:'.$component->getName(),
            $route !== null && $route->getName() !== null => 'route:'.$route->getName(),
            app()->runningInConsole() => 'console:'.implode(' ', array_slice($_SERVER['argv'] ?? [], 1, 1)),
            default => null,
        };

        $isConsole = app()->runningInConsole() && $component === null && $route === null;

        return [
            'source' => $source,
            'url' => $isConsole ? null : Str::limit(Livewire::originalUrl(), 497),
            'ip_address' => $isConsole ? null : request()->ip(),
            'user_agent' => $isConsole ? null : Str::limit((string) request()->userAgent(), 497),
        ];
    }
}
