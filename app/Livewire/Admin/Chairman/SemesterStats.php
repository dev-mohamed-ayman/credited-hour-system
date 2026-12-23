<?php

namespace App\Livewire\Admin\Chairman;

use App\Enums\Semester;
use App\Models\Level;
use App\Models\Specialization;
use App\Models\Year;
use App\Services\ChairmanStatsService;
use Illuminate\Contracts\View\View;
use Livewire\Component;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SemesterStats extends Component
{
    public const GROUPS = ['students_stats', 'registration_stats', 'fees_stats'];

    public const ALL_LEVELS = 'all';

    public ?int $yearId = null;

    public ?string $semester = null;

    public ?int $specializationId = null;

    /**
     * Either "all" (one column per level) or a level id (columns per specialization and study status).
     */
    public string $levelTab = self::ALL_LEVELS;

    /**
     * Split each specialization into study status columns (مستجد / باقي / من الخارج) like chs.
     */
    public bool $byStudyStatus = true;

    public function mount(): void
    {
        $this->authorizeView();

        $this->yearId = Year::current()?->id ?? Year::query()->latest('id')->value('id');
        $this->semester = (Year::currentSemester() ?? Semester::FIRST)->value;
    }

    public function selectLevel(string $levelTab): void
    {
        $this->levelTab = $levelTab === self::ALL_LEVELS || Level::query()->whereKey($levelTab)->exists()
            ? $levelTab
            : self::ALL_LEVELS;
    }

    /**
     * @return array<int, string>
     */
    public function allowedGroups(): array
    {
        return array_values(array_filter(
            self::GROUPS,
            fn (string $group) => auth()->user()->can("chairman_reports.{$group}")
        ));
    }

    /**
     * @return array{
     *     levels: array<int, string>,
     *     columns: array<int, array{key: string, group: ?string, label: string, cells: array<int, string>}>,
     *     rows: array<string, array{label: string, format: string, group: string, cells: array<string, float>, total: float}>
     * }
     */
    public function table(): array
    {
        $service = app(ChairmanStatsService::class);
        $groups = $this->allowedGroups();
        $semester = Semester::tryFrom((string) $this->semester) ?? Semester::FIRST;

        $values = $this->yearId ? $service->semesterMatrix($this->yearId, $semester, $groups) : [];

        $levels = Level::query()->orderBy('id')->pluck('name', 'id')->all();
        $specializations = Specialization::query()
            ->when($this->specializationId, fn ($q) => $q->whereKey($this->specializationId))
            ->orderBy('name')
            ->pluck('name', 'id')
            ->all();

        $statuses = $service->studyStatusColumns();
        $hasUnspecified = collect($values)->flatMap(fn (array $cells) => array_keys($cells))
            ->contains(fn (string $key) => str_ends_with($key, '|'.ChairmanStatsService::UNSPECIFIED));

        if (! $hasUnspecified) {
            unset($statuses[ChairmanStatsService::UNSPECIFIED]);
        }

        $cellsFor = function (int $levelId, ?int $specializationId = null, ?string $status = null) use ($specializations, $statuses): array {
            $keys = [];

            foreach ($specializationId !== null ? [$specializationId] : array_keys($specializations) as $specialization) {
                foreach ($status !== null ? [$status] : array_keys($statuses) as $statusKey) {
                    $keys[] = ChairmanStatsService::cellKey($levelId, $specialization, $statusKey);
                }
            }

            return $keys;
        };

        $columns = [];

        if ($this->levelTab === self::ALL_LEVELS || ! isset($levels[(int) $this->levelTab])) {
            foreach ($levels as $levelId => $levelName) {
                $columns[] = ['key' => "L{$levelId}", 'group' => null, 'label' => $levelName, 'cells' => $cellsFor($levelId)];
            }
        } else {
            $levelId = (int) $this->levelTab;

            foreach ($specializations as $specializationId => $specializationName) {
                if (! $this->byStudyStatus) {
                    $columns[] = ['key' => "D{$specializationId}", 'group' => null, 'label' => $specializationName, 'cells' => $cellsFor($levelId, $specializationId)];

                    continue;
                }

                foreach ($statuses as $statusKey => $statusLabel) {
                    $columns[] = [
                        'key' => "D{$specializationId}-{$statusKey}",
                        'group' => $specializationName,
                        'label' => $statusLabel,
                        'cells' => $cellsFor($levelId, $specializationId, $statusKey),
                    ];
                }
            }
        }

        $rows = [];

        foreach (ChairmanStatsService::METRICS as $metric => $definition) {
            if (! in_array($definition['group'], $groups, true)) {
                continue;
            }

            $metricValues = $values[$metric] ?? [];
            $cells = [];

            foreach ($columns as $column) {
                $cells[$column['key']] = array_sum(array_map(fn (string $key) => $metricValues[$key] ?? 0, $column['cells']));
            }

            $rows[$metric] = [...$definition, 'cells' => $cells, 'total' => array_sum($cells)];
        }

        return ['levels' => $levels, 'columns' => $columns, 'rows' => $rows];
    }

    public function exportCsv(): StreamedResponse
    {
        $this->authorizeView();
        abort_unless(auth()->user()->can('chairman_reports.export'), 403);

        $table = $this->table();
        $yearName = Year::query()->whereKey($this->yearId)->value('year') ?? '';
        $semesterLabel = Semester::tryFrom((string) $this->semester)?->label() ?? '';
        $levelName = $table['levels'][(int) $this->levelTab] ?? 'كل الفرق';

        $filename = 'chairman-semester-stats-'.now()->format('Y-m-d-H-i-s').'.csv';

        return response()->streamDownload(function () use ($table, $yearName, $semesterLabel, $levelName) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, ['إحصائيات الترم', $yearName, $semesterLabel, $levelName]);
            fputcsv($handle, [
                'البيان',
                ...array_map(fn (array $column) => trim(($column['group'] ? $column['group'].' - ' : '').$column['label']), $table['columns']),
                'الإجمالي',
            ]);

            foreach ($table['rows'] as $row) {
                fputcsv($handle, [
                    $row['label'],
                    ...array_map(fn (float $value) => $this->formatForCsv($value, $row['format']), array_values($row['cells'])),
                    $this->formatForCsv($row['total'], $row['format']),
                ]);
            }

            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function render(): View
    {
        $this->authorizeView();

        return view('livewire.admin.chairman.semester-stats', [
            'table' => $this->table(),
            'years' => Year::query()->latest('id')->get(),
            'allSpecializations' => Specialization::query()->orderBy('name')->get(),
            'canExport' => auth()->user()->can('chairman_reports.export'),
        ])
            ->extends('admin.layouts.app')
            ->section('content');
    }

    private function authorizeView(): void
    {
        abort_if($this->allowedGroups() === [], 403);
    }

    private function formatForCsv(float $value, string $format): string
    {
        return $format === 'money' ? number_format($value, 2, '.', '') : (string) (int) round($value);
    }
}
