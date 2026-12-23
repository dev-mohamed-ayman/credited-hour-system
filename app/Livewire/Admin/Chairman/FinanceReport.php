<?php

namespace App\Livewire\Admin\Chairman;

use App\Services\ChairmanStatsService;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Livewire\Component;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FinanceReport extends Component
{
    public string $fromDate = '';

    public string $toDate = '';

    /**
     * The pivot shown in the main table: "overall" or a fee category key.
     */
    public string $category = 'overall';

    public function mount(): void
    {
        $this->authorizeView();

        $this->fromDate = now()->startOfMonth()->toDateString();
        $this->toDate = now()->toDateString();
    }

    /**
     * @return array<string, string>
     */
    protected function rules(): array
    {
        return [
            'fromDate' => ['required', 'date_format:Y-m-d', 'before_or_equal:toDate'],
            'toDate' => ['required', 'date_format:Y-m-d', 'after_or_equal:fromDate'],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function messages(): array
    {
        return [
            'fromDate.required' => 'تاريخ البداية مطلوب.',
            'fromDate.before_or_equal' => 'تاريخ البداية يجب أن يكون قبل أو يساوي تاريخ النهاية.',
            'toDate.required' => 'تاريخ النهاية مطلوب.',
            'toDate.after_or_equal' => 'تاريخ النهاية يجب أن يكون بعد أو يساوي تاريخ البداية.',
            '*.date_format' => 'صيغة التاريخ غير صحيحة.',
        ];
    }

    public function updated(string $property): void
    {
        if (in_array($property, ['fromDate', 'toDate'], true)) {
            $this->validate();
        }
    }

    public function selectCategory(string $category): void
    {
        $this->category = array_key_exists($category, ChairmanStatsService::FEE_CATEGORIES) ? $category : 'overall';
    }

    public function setRange(string $preset): void
    {
        [$from, $to] = match ($preset) {
            'today' => [now(), now()],
            'yesterday' => [now()->subDay(), now()->subDay()],
            'week' => [now()->startOfWeek(Carbon::SATURDAY), now()],
            'year' => [now()->startOfYear(), now()],
            default => [now()->startOfMonth(), now()],
        };

        $this->fromDate = $from->toDateString();
        $this->toDate = $to->toDateString();
        $this->resetErrorBag();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function report(): ?array
    {
        if (! $this->datesAreValid()) {
            return null;
        }

        return app(ChairmanStatsService::class)->collectionsReport(
            Carbon::parse($this->fromDate),
            Carbon::parse($this->toDate),
        );
    }

    public function exportCsv(): ?StreamedResponse
    {
        $this->authorizeView();
        abort_unless(auth()->user()->can('chairman_reports.export'), 403);

        $this->validate();
        $report = $this->report();

        if ($report === null) {
            return null;
        }

        $filename = 'chairman-collections-'.$this->fromDate.'-to-'.$this->toDate.'.csv';

        return response()->streamDownload(function () use ($report) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, ['تقرير المتحصلات المالية', 'من '.$this->fromDate, 'إلى '.$this->toDate]);

            foreach ([...$report['categories'], 'overall' => $report['overall']] as $category) {
                fputcsv($handle, []);
                fputcsv($handle, [$category['label'], 'عدد الحوافظ: '.$category['count']]);
                fputcsv($handle, ['التخصص \\ الفرقة', ...array_values($report['levels']), 'الإجمالي']);

                foreach ($report['specializations'] as $specializationId => $specializationName) {
                    $line = [$specializationName];

                    foreach (array_keys($report['levels']) as $levelId) {
                        $line[] = number_format($category['cells'][$specializationId][$levelId] ?? 0, 2, '.', '');
                    }

                    $line[] = number_format($category['row_totals'][$specializationId], 2, '.', '');
                    fputcsv($handle, $line);
                }

                fputcsv($handle, [
                    'الإجمالي',
                    ...array_map(fn (float $value) => number_format($value, 2, '.', ''), array_values($category['column_totals'])),
                    number_format($category['total'], 2, '.', ''),
                ]);
            }

            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function render(): View
    {
        $this->authorizeView();

        return view('livewire.admin.chairman.finance-report', [
            'report' => $this->report(),
            'canExport' => auth()->user()->can('chairman_reports.export'),
        ])
            ->extends('admin.layouts.app')
            ->section('content');
    }

    private function datesAreValid(): bool
    {
        return validator(
            ['fromDate' => $this->fromDate, 'toDate' => $this->toDate],
            $this->rules(),
        )->passes();
    }

    private function authorizeView(): void
    {
        abort_unless(auth()->user()->can('chairman_reports.finance_report'), 403);
    }
}
