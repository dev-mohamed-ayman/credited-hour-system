<?php

namespace App\Livewire\Admin\AdditionalFee;

use App\Enums\Semester;
use App\Models\AdditionalFee;
use App\Models\Department;
use App\Models\Level;
use App\Models\Specialization;
use App\Models\Year;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class Index extends Component
{
    use WithPagination;

    public $name;

    public $amount = 0;

    public $gender = 'both';

    public $is_one_time = true;

    public $items = [];

    public $selectedSpecializations = [];

    public $selectedLevels = [];

    public $selectedDepartments = [];

    #[Locked]
    public $semester = null;

    public $editingFeeId = null;

    #[Locked]
    public ?string $editingYearLabel = null;

    public $showForm = false;

    #[Url(except: '')]
    public string $search = '';

    #[Url(except: '')]
    public string $filterGender = '';

    #[Url(except: '')]
    public string $filterSemester = '';

    public string $sortField = 'created_at';

    public string $sortDirection = 'desc';

    public int $perPage = 10;

    protected $rules = [
        'name' => 'required|string|max:255',
        'amount' => 'required|numeric|min:0',
        'gender' => 'required|in:male,female,both',
        'is_one_time' => 'required|boolean',
        'items.*.name' => 'required|string|max:255',
        'items.*.amount' => 'required|numeric|min:0',
        'selectedSpecializations' => 'array',
        'selectedLevels' => 'array',
        'selectedDepartments' => 'array',
        'semester' => 'nullable|in:first,second,summer',
    ];

    public function mount()
    {
        $this->resetForm();
    }

    public function resetForm()
    {
        $this->name = '';
        $this->amount = 0;
        $this->gender = 'both';
        $this->is_one_time = true;
        $this->items = [];
        $this->semester = Year::currentSemester()?->value;

        // Default to all selected
        $this->selectedSpecializations = Specialization::pluck('id')->map(fn ($id) => (string) $id)->toArray();
        $this->selectedLevels = Level::pluck('id')->map(fn ($id) => (string) $id)->toArray();
        $this->selectedDepartments = Department::pluck('id')->map(fn ($id) => (string) $id)->toArray();

        $this->editingFeeId = null;
        $this->editingYearLabel = null;
        $this->showForm = false;
        $this->resetErrorBag();
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function sortBy(string $field): void
    {
        if ($this->sortField === $field) {
            $this->sortDirection = $this->sortDirection === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sortField = $field;
            $this->sortDirection = 'asc';
        }
    }

    public function resetSearchFilters(): void
    {
        $this->reset(['search', 'filterGender', 'filterSemester']);
        $this->resetPage();
    }

    public function toggleBoolean(int $id, string $column): void
    {
        abort_unless(auth()->user()->can('additional_fees.edit'), 403);

        $allowedColumns = ['is_one_time'];

        if (! in_array($column, $allowedColumns)) {
            return;
        }

        $fee = AdditionalFee::findOrFail($id);
        $fee->update([$column => ! $fee->{$column}]);

        $this->dispatch('success', 'تم التحديث بنجاح.');
    }

    public function addItem()
    {
        $this->items[] = ['name' => '', 'amount' => 0];
    }

    public function removeItem($index)
    {
        unset($this->items[$index]);
        $this->items = array_values($this->items);
        $this->calculateTotal();
    }

    public function updatedItems()
    {
        $this->calculateTotal();
    }

    public function calculateTotal()
    {
        if (! empty($this->items)) {
            $this->amount = array_sum(array_column($this->items, 'amount'));
        }
    }

    public function create()
    {
        $this->resetForm();
        $this->showForm = true;
    }

    public function edit($id)
    {
        $fee = AdditionalFee::with(['specializations', 'levels', 'departments', 'items', 'year'])->findOrFail($id);

        $this->editingFeeId = $fee->id;
        $this->name = $fee->name;
        $this->amount = $fee->amount;
        $this->gender = $fee->gender;
        $this->is_one_time = $fee->is_one_time;
        $this->semester = $fee->semester?->value;
        $this->editingYearLabel = $fee->year?->year;
        $this->items = $fee->items->map(fn ($item) => [
            'id' => $item->id,
            'name' => $item->name,
            'amount' => $item->amount,
        ])->toArray();

        $this->selectedSpecializations = $fee->specializations->pluck('id')->map(fn ($id) => (string) $id)->toArray();
        $this->selectedLevels = $fee->levels->pluck('id')->map(fn ($id) => (string) $id)->toArray();
        $this->selectedDepartments = $fee->departments->pluck('id')->map(fn ($id) => (string) $id)->toArray();

        $this->showForm = true;
    }

    public function save()
    {
        if ($this->editingFeeId) {
            abort_unless(auth()->user()->can('additional_fees.edit'), 403);
        } else {
            abort_unless(auth()->user()->can('additional_fees.create'), 403);
        }

        $this->calculateTotal();
        $this->validate();

        $data = [
            'name' => $this->name,
            'amount' => $this->amount,
            'gender' => $this->gender,
            'is_one_time' => $this->is_one_time,
        ];

        if ($this->editingFeeId) {
            $fee = AdditionalFee::findOrFail($this->editingFeeId);
            $fee->update($data);
            $this->dispatch('success', 'تم تحديث المصروف بنجاح.');
        } else {
            $fee = AdditionalFee::create($data + [
                'year_id' => Year::current()?->id,
                'semester' => Year::currentSemester()?->value,
            ]);
            $this->dispatch('success', 'تم إضافة المصروف بنجاح.');
        }

        // Handle items
        $fee->items()->delete();
        foreach ($this->items as $item) {
            $fee->items()->create([
                'name' => $item['name'],
                'amount' => $item['amount'],
            ]);
        }

        $fee->specializations()->sync($this->selectedSpecializations);
        $fee->levels()->sync($this->selectedLevels);
        $fee->departments()->sync($this->selectedDepartments);

        $this->resetForm();
    }

    public function delete($id)
    {
        abort_unless(auth()->user()->can('additional_fees.delete'), 403);

        $fee = AdditionalFee::findOrFail($id);

        if ($fee->hasBlockingRelations()) {
            $this->dispatch('error', $fee->getBlockingRelationsMessage());

            return;
        }

        $fee->delete();
        $this->dispatch('success', 'تم حذف المصروف بنجاح.');
    }

    public function selectAllSpecializations()
    {
        $allIds = Specialization::pluck('id')->map(fn ($id) => (string) $id)->toArray();

        if (count($this->selectedSpecializations) === count($allIds)) {
            $this->selectedSpecializations = [];
        } else {
            $this->selectedSpecializations = $allIds;
        }
    }

    public function selectAllLevels()
    {
        $allIds = Level::pluck('id')->map(fn ($id) => (string) $id)->toArray();

        if (count($this->selectedLevels) === count($allIds)) {
            $this->selectedLevels = [];
        } else {
            $this->selectedLevels = $allIds;
        }
    }

    public function selectAllDepartments()
    {
        $allIds = Department::pluck('id')->map(fn ($id) => (string) $id)->toArray();

        if (count($this->selectedDepartments) === count($allIds)) {
            $this->selectedDepartments = [];
        } else {
            $this->selectedDepartments = $allIds;
        }
    }

    public function render()
    {
        return view('livewire.admin.additional-fee.index', [
            'additionalFees' => AdditionalFee::with(['items', 'specializations', 'levels', 'departments', 'year'])
                ->when($this->search, function ($query) {
                    $query->where('name', 'like', '%'.$this->search.'%');
                })
                ->when($this->filterGender, function ($query) {
                    $query->where('gender', $this->filterGender);
                })
                ->when($this->filterSemester, function ($query) {
                    $query->where('semester', $this->filterSemester);
                })
                ->orderBy($this->sortField, $this->sortDirection)
                ->paginate($this->perPage),
            'specializations' => Specialization::all(),
            'levels' => Level::all(),
            'departments' => Department::all(),
            'currentYear' => Year::current(),
            'semesters' => Semester::cases(),
        ])->extends('admin.layouts.app')->section('content');
    }
}
