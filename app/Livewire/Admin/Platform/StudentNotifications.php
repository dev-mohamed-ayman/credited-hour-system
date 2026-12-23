<?php

namespace App\Livewire\Admin\Platform;

use App\Models\Announcement;
use App\Models\Department;
use App\Models\Level;
use App\Models\Specialization;
use App\Models\Student;
use App\Services\StudentNotifier;
use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Livewire\Component;
use Livewire\WithPagination;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * Administration → students broadcast (in-app + push) with audience filters.
 */
class StudentNotifications extends Component
{
    use WithPagination;

    public string $audience = 'filters';

    public ?string $levelId = null;

    public ?string $specializationId = null;

    public ?string $departmentId = null;

    public string $codes = '';

    public string $title = '';

    public string $body = '';

    public string $url = '';

    public function mount(): void
    {
        abort_unless(auth()->user()->can('student_notifications.view'), 403);
    }

    public function updatedSpecializationId(): void
    {
        $this->departmentId = null;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    protected function rules(): array
    {
        return [
            'audience' => ['required', 'in:filters,codes'],
            'levelId' => ['nullable', 'exists:levels,id'],
            'specializationId' => ['nullable', 'exists:specializations,id'],
            'departmentId' => ['nullable', 'exists:departments,id'],
            'codes' => ['required_if:audience,codes', 'nullable', 'string', 'max:20000'],
            'title' => ['required', 'string', 'max:120'],
            'body' => ['required', 'string', 'max:1000'],
            'url' => ['nullable', 'url', function (string $attribute, mixed $value, Closure $fail): void {
                if (! self::isStudentPlatformUrl((string) $value)) {
                    $fail('الرابط يجب أن يكون صفحة من منصة الطالب (مثال: '.route('student.exam-schedule').')');
                }
            }],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function messages(): array
    {
        return [
            'codes.required_if' => 'أدخل أكواد الطلاب',
            'title.required' => 'عنوان الإشعار مطلوب',
            'title.max' => 'العنوان لا يزيد عن 120 حرفًا',
            'body.required' => 'نص الإشعار مطلوب',
            'body.max' => 'النص لا يزيد عن 1000 حرف',
            'url.url' => 'الرابط غير صالح',
        ];
    }

    /**
     * True when the link opens a page of the student platform on this site.
     */
    public static function isStudentPlatformUrl(string $url): bool
    {
        $root = url('/');

        if ($url !== $root && ! Str::startsWith($url, [$root.'/', $root.'?'])) {
            return false;
        }

        try {
            $route = Route::getRoutes()->match(Request::create($url));
        } catch (HttpException) {
            return false;
        }

        return Str::startsWith((string) $route->getName(), 'student.');
    }

    public function send(StudentNotifier $notifier): void
    {
        abort_unless(auth()->user()->can('student_notifications.send'), 403);
        $this->validate();

        $recipients = $this->recipients();

        if ($recipients->doesntExist()) {
            $this->addError('audience', 'لا يوجد طلاب مطابقون لهذا الاختيار.');

            return;
        }

        $announcement = $notifier->announce(
            auth()->user(),
            $recipients,
            $this->audienceLabel(),
            trim($this->title),
            trim($this->body),
            $this->url ?: null,
            audience: array_filter([
                'level_id' => $this->levelId,
                'specialization_id' => $this->specializationId,
                'department_id' => $this->departmentId,
                'codes' => $this->audience === 'codes' ? $this->parsedCodes() : null,
            ]),
        );

        $this->reset(['title', 'body', 'url', 'codes']);
        $this->resetPage();
        $this->dispatch('toast', message: "تم إرسال الإشعار إلى {$announcement->recipients_count} طالب", type: 'success');
    }

    /**
     * @return Builder<Student>
     */
    private function recipients(): Builder
    {
        if ($this->audience === 'codes') {
            return Student::query()->whereIn('username', $this->parsedCodes());
        }

        return Student::query()
            ->active()
            ->when($this->levelId, fn ($query) => $query->where('level_id', $this->levelId))
            ->when($this->departmentId, fn ($query) => $query->where('department_id', $this->departmentId))
            ->when($this->specializationId && ! $this->departmentId, fn ($query) => $query->whereIn('department_id', Department::query()->where('specialization_id', $this->specializationId)->select('id')));
    }

    /**
     * @return list<string>
     */
    private function parsedCodes(): array
    {
        return array_values(array_unique(preg_split('/[\s,،]+/u', $this->codes, -1, PREG_SPLIT_NO_EMPTY) ?: []));
    }

    private function audienceLabel(): string
    {
        if ($this->audience === 'codes') {
            return count($this->parsedCodes()).' كود طالب';
        }

        $parts = array_filter([
            $this->levelId ? Level::find($this->levelId)?->name : null,
            $this->specializationId ? Specialization::find($this->specializationId)?->name : null,
            $this->departmentId ? Department::find($this->departmentId)?->name : null,
        ]);

        return $parts === [] ? 'كل الطلاب المقيدين' : implode(' · ', $parts);
    }

    public function render(): View
    {
        $previewCount = $this->audience === 'codes' && trim($this->codes) === '' ? 0 : $this->recipients()->count();

        return view('livewire.admin.platform.student-notifications', [
            'levels' => Level::query()->orderBy('id')->pluck('name', 'id'),
            'specializations' => Specialization::query()->orderBy('name')->pluck('name', 'id'),
            'departments' => Department::query()->when($this->specializationId, fn ($query) => $query->where('specialization_id', $this->specializationId))->orderBy('name')->pluck('name', 'id'),
            'previewCount' => $previewCount,
            'history' => Announcement::query()->with(['sender', 'course:id,code,name'])->latest()->paginate(15),
        ])->extends('admin.layouts.app')->section('content');
    }
}
