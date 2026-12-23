<?php

namespace App\Livewire\Admin\Reports;

use App\Enums\Semester;
use App\Models\Level;
use App\Models\Specialization;
use App\Models\Year;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Url;
use Livewire\Component;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Shared shell of every tabular report: standard filters, authorization,
 * an on-screen table, CSV export and a print layout.
 */
abstract class TableReport extends Component
{
    #[Url(except: null)]
    public ?int $yearId = null;

    #[Url(except: null)]
    public ?string $semester = null;

    #[Url(except: null)]
    public ?int $levelId = null;

    #[Url(except: null)]
    public ?int $specializationId = null;

    #[Url(except: '')]
    public string $fromDate = '';

    #[Url(except: '')]
    public string $toDate = '';

    /**
     * The permission action under the "reports" module, e.g. "enlistment" for reports.enlistment.
     */
    abstract public static function permission(): string;

    abstract public function title(): string;

    /**
     * @return array<string, string> column key => heading
     */
    abstract public function columns(): array;

    /**
     * Rows keyed by column key. Keys starting with "_" are metadata and never displayed.
     *
     * @return array<int, array<string, mixed>>
     */
    abstract public function rows(): array;

    public function description(): string
    {
        return '';
    }

    /**
     * Standard filters this report uses: year, semester, level, specialization, dates.
     *
     * @return array<int, string>
     */
    protected function filters(): array
    {
        return ['level', 'specialization'];
    }

    /**
     * Standard filters that must be chosen before the report runs.
     *
     * @return array<int, string>
     */
    protected function requiredFilters(): array
    {
        return [];
    }

    /**
     * Report specific select filters bound to public properties.
     *
     * @return array<string, array{label: string, options: array<string, string>}>
     */
    protected function extraFilters(): array
    {
        return [];
    }

    /**
     * Headline numbers shown above the table.
     *
     * @param  array<int, array<string, mixed>>  $rows
     * @return array<string, string>
     */
    public function summary(array $rows): array
    {
        return ['عدد السجلات' => number_format(count($rows))];
    }

    public function hasRowAction(): bool
    {
        return false;
    }

    public function mount(): void
    {
        $this->authorizeReport();

        if (in_array('year', $this->filters(), true) && $this->yearId === null) {
            $this->yearId = Year::current()?->id ?? Year::query()->latest('id')->value('id');
        }

        if (in_array('semester', $this->filters(), true) && $this->semester === null) {
            $this->semester = (Year::currentSemester() ?? Semester::FIRST)->value;
        }

        if (in_array('dates', $this->filters(), true) && $this->fromDate === '') {
            $this->fromDate = now()->startOfMonth()->toDateString();
            $this->toDate = now()->toDateString();
        }
    }

    public function missingFilters(): array
    {
        $labels = ['year' => 'السنة الدراسية', 'semester' => 'الترم', 'level' => 'الفرقة', 'specialization' => 'التخصص', 'dates' => 'الفترة'];

        return collect($this->requiredFilters())
            ->filter(fn (string $filter) => match ($filter) {
                'year' => ! $this->yearId,
                'semester' => ! $this->selectedSemester(),
                'level' => ! $this->levelId,
                'specialization' => ! $this->specializationId,
                'dates' => ! $this->datesAreValid(),
                default => false,
            })
            ->map(fn (string $filter) => $labels[$filter])
            ->values()
            ->all();
    }

    public function exportCsv(): ?StreamedResponse
    {
        $this->authorizeReport();
        abort_unless(auth()->user()->can('reports.export'), 403);

        if ($this->missingFilters() !== []) {
            return null;
        }

        $columns = $this->columns();
        $rows = $this->rows();
        $filename = static::permission().'-report-'.now()->format('Y-m-d-H-i-s').'.csv';

        return response()->streamDownload(function () use ($columns, $rows) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [$this->title(), $this->filterSummary()]);
            fputcsv($handle, ['م', ...array_values($columns)]);

            foreach ($rows as $index => $row) {
                fputcsv($handle, [$index + 1, ...array_map(fn (string $key) => $row[$key] ?? '', array_keys($columns))]);
            }

            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function filterSummary(): string
    {
        $parts = [];
        $filters = $this->filters();

        if (in_array('year', $filters, true) && $this->yearId) {
            $parts[] = 'العام '.Year::query()->whereKey($this->yearId)->value('year');
        }

        if (in_array('semester', $filters, true) && $this->selectedSemester()) {
            $parts[] = 'الترم '.$this->selectedSemester()->label();
        }

        if (in_array('level', $filters, true)) {
            $parts[] = $this->levelId ? Level::query()->whereKey($this->levelId)->value('name') : 'كل الفرق';
        }

        if (in_array('specialization', $filters, true)) {
            $parts[] = $this->specializationId ? 'تخصص '.Specialization::query()->whereKey($this->specializationId)->value('name') : 'كل التخصصات';
        }

        if (in_array('dates', $filters, true)) {
            $parts[] = "من {$this->fromDate} إلى {$this->toDate}";
        }

        foreach ($this->extraFilters() as $property => $filter) {
            $value = (string) $this->{$property};

            if ($value !== '' && isset($filter['options'][$value])) {
                $parts[] = $filter['options'][$value];
            }
        }

        return implode(' · ', array_filter($parts));
    }

    public function render(): View
    {
        $this->authorizeReport();

        $missing = $this->missingFilters();
        $rows = $missing === [] ? $this->rows() : [];

        return view($this->view(), [
            'reportTitle' => $this->title(),
            'reportDescription' => $this->description(),
            'columns' => $missing === [] ? $this->columns() : [],
            'rows' => $rows,
            'summary' => $missing === [] ? $this->summary($rows) : [],
            'missing' => $missing,
            'filters' => $this->filters(),
            'extraFilters' => $this->extraFilters(),
            'years' => in_array('year', $this->filters(), true) ? Year::query()->latest('id')->get() : collect(),
            'levels' => Level::query()->orderBy('id')->get(),
            'specializations' => Specialization::query()->orderBy('name')->get(),
            'canExport' => auth()->user()->can('reports.export'),
        ])
            ->extends('admin.layouts.app')
            ->section('content');
    }

    protected function view(): string
    {
        return 'livewire.admin.reports.table-report';
    }

    protected function selectedSemester(): ?Semester
    {
        return Semester::tryFrom((string) $this->semester);
    }

    /**
     * Apply the level and specialization filters to a students query.
     *
     * @param  Builder<\App\Models\Student>  $query
     * @return Builder<\App\Models\Student>
     */
    protected function filterStudents(Builder $query): Builder
    {
        return $query
            ->when($this->levelId, fn (Builder $q) => $q->where('students.level_id', $this->levelId))
            ->when($this->specializationId, fn (Builder $q) => $q->whereHas('department', fn (Builder $s) => $s->where('specialization_id', $this->specializationId)));
    }

    protected function datesAreValid(): bool
    {
        return validator(
            ['from' => $this->fromDate, 'to' => $this->toDate],
            ['from' => ['required', 'date_format:Y-m-d', 'before_or_equal:to'], 'to' => ['required', 'date_format:Y-m-d']],
        )->passes();
    }

    protected function authorizeReport(): void
    {
        abort_unless(auth()->user()->can('reports.'.static::permission()), 403);
    }

    protected static function formatDecimal(float|int|string|null $value, int $decimals = 2): string
    {
        return number_format((float) $value, $decimals, '.', '');
    }
}
