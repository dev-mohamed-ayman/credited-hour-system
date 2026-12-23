<?php

namespace App\Livewire\Admin\StudentWithdrawal;

use App\Enums\Student\WithdrawalRefundStatus;
use App\Exceptions\StudentWithdrawalException;
use App\Models\Student;
use App\Models\StudentWithdrawal;
use App\Services\StudentWithdrawalService;
use App\Support\PermissionCatalog;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class Index extends Component
{
    use WithPagination;

    protected $paginationTheme = 'bootstrap';

    #[Url(except: '')]
    public string $search = '';

    #[Url(except: '')]
    public string $refundStatus = '';

    public string $studentCode = '';

    /** Student looked up for the new withdrawal form. */
    public ?Student $student = null;

    /**
     * @var array{registrations: int, courses: int, registration_refund: float, wallet_balance: float, expected_refund: float, cancelled_tickets: int, exam_committees: int}|null
     */
    public ?array $preview = null;

    public string $reason = '';

    public ?int $confirmingId = null;

    public string $confirmationNotes = '';

    public function mount(): void
    {
        abort_unless(auth()->user()->can('student_withdrawals.view'), 403);
    }

    public function updating(string $property): void
    {
        if (in_array($property, ['search', 'refundStatus'], true)) {
            $this->resetPage();
        }
    }

    public function clearFilters(): void
    {
        $this->reset(['search', 'refundStatus']);
        $this->resetPage();
    }

    public function searchStudent(StudentWithdrawalService $service): void
    {
        $this->validate(
            ['studentCode' => 'required|string'],
            ['studentCode.required' => 'يجب إدخال كود الطالب'],
        );

        $this->reset(['student', 'preview']);

        $student = Student::query()
            ->where('username', trim($this->studentCode))
            ->with(['level', 'department.specialization'])
            ->first();

        if (! $student) {
            $this->dispatch('alert', ['type' => 'error', 'message' => 'لم يتم العثور على طالب بهذا الكود']);

            return;
        }

        try {
            $service->assertCanWithdraw($student);
        } catch (StudentWithdrawalException $exception) {
            $this->dispatch('alert', ['type' => 'error', 'message' => $exception->getMessage()]);

            return;
        }

        $this->student = $student;
        $this->preview = $service->preview($student);
    }

    public function withdraw(StudentWithdrawalService $service): void
    {
        abort_unless(auth()->user()->can('student_withdrawals.create'), 403);

        if (! $this->student) {
            $this->dispatch('alert', ['type' => 'error', 'message' => 'يجب البحث عن الطالب أولاً']);

            return;
        }

        $this->validate(
            ['reason' => 'nullable|string|max:1000'],
            ['reason.max' => 'سبب السحب لا يزيد عن 1000 حرف'],
        );

        try {
            $withdrawal = $service->withdraw($this->student->fresh(), $this->reason ?: null, auth()->user());
        } catch (StudentWithdrawalException $exception) {
            $this->dispatch('alert', ['type' => 'error', 'message' => $exception->getMessage()]);

            return;
        }

        $this->reset(['student', 'studentCode', 'preview', 'reason']);
        $this->dispatch('close-modal', id: 'createWithdrawalModal');

        $message = $withdrawal->isAwaitingRefund()
            ? 'تم سحب الملف. للطالب مستحقات '.number_format((float) $withdrawal->refund_amount, 2).' ج.م في انتظار تأكيد الصرف.'
            : 'تم سحب الملف. لا توجد مستحقات للطالب.';

        $this->dispatch('alert', ['type' => 'success', 'message' => $message]);
    }

    public function startConfirm(int $withdrawalId): void
    {
        abort_unless(auth()->user()->can('student_withdrawals.confirm_refund'), 403);

        $this->confirmingId = $withdrawalId;
        $this->confirmationNotes = '';
    }

    public function confirmRefund(StudentWithdrawalService $service): void
    {
        abort_unless(auth()->user()->can('student_withdrawals.confirm_refund'), 403);

        $this->validate(
            ['confirmationNotes' => 'nullable|string|max:1000'],
            ['confirmationNotes.max' => 'الملاحظات لا تزيد عن 1000 حرف'],
        );

        $withdrawal = StudentWithdrawal::findOrFail($this->confirmingId);

        try {
            $service->confirmRefund($withdrawal, auth()->user(), $this->confirmationNotes ?: null);
        } catch (StudentWithdrawalException $exception) {
            $this->dispatch('alert', ['type' => 'error', 'message' => $exception->getMessage()]);

            return;
        }

        $this->reset(['confirmingId', 'confirmationNotes']);
        $this->dispatch('close-modal', id: 'confirmRefundModal');
        $this->dispatch('alert', ['type' => 'success', 'message' => 'تم تأكيد استلام الطالب لمستحقاته.']);
    }

    public function render(): View
    {
        $withdrawals = StudentWithdrawal::query()
            ->with(['student:id,name,username,deleted_at', 'student.wallet', 'createdBy:id,name', 'confirmedBy:id,name', 'year:id,year'])
            ->when($this->search !== '', fn (Builder $query) => $query->whereHas(
                'student',
                fn (Builder $student) => $student->where(fn (Builder $match) => $match
                    ->where('name', 'like', "%{$this->search}%")
                    ->orWhere('username', 'like', "%{$this->search}%")
                    ->orWhere('national_id', 'like', "%{$this->search}%")),
            ))
            ->when($this->refundStatus !== '', fn (Builder $query) => $query->where('refund_status', $this->refundStatus))
            ->latest('id')
            ->paginate(15);

        return view('livewire.admin.student-withdrawal.index', [
            'withdrawalColumns' => PermissionCatalog::visibleColumns('student_withdrawals'),
            'withdrawals' => $withdrawals,
            'statuses' => WithdrawalRefundStatus::cases(),
            'pendingCount' => StudentWithdrawal::query()->where('refund_status', WithdrawalRefundStatus::PENDING->value)->count(),
            'confirming' => $this->confirmingId ? $withdrawals->firstWhere('id', $this->confirmingId) ?? StudentWithdrawal::with('student.wallet')->find($this->confirmingId) : null,
        ])->extends('admin.layouts.app')->section('content');
    }
}
