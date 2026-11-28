<?php

namespace App\Livewire\Admin\Reports;

use App\Models\StudentFeeTicket;
use Illuminate\Support\Carbon;

/**
 * تحليل المتحصلات اليومي: paid tickets per day split by fee type and payment method, like chs "تحليل الفترة".
 */
class DailyCollectionsReport extends TableReport
{
    public const FEE_TYPES = [
        'registration' => 'الدراسية',
        'additional' => 'الإضافية',
        'military_education' => 'التربية العسكرية',
        'other' => 'أخرى',
    ];

    public static function permission(): string
    {
        return 'daily_collections';
    }

    public function title(): string
    {
        return 'تحليل المتحصلات اليومي';
    }

    public function description(): string
    {
        return 'المتحصلات لكل يوم في الفترة موزعة على نوع المصاريف وطريقة السداد.';
    }

    protected function filters(): array
    {
        return ['dates'];
    }

    protected function requiredFilters(): array
    {
        return ['dates'];
    }

    public function columns(): array
    {
        $columns = ['date' => 'التاريخ', 'day' => 'اليوم', 'n_count' => 'عدد الحوافظ'];

        foreach (self::FEE_TYPES as $type => $label) {
            $columns['n_'.$type] = $label;
        }

        return $columns + ['n_cash' => 'نقدي', 'n_credit' => 'فيزا / مختلط', 'n_total' => 'الإجمالي'];
    }

    public function rows(): array
    {
        return StudentFeeTicket::query()
            ->where('status', 'paid')
            ->whereBetween('paid_at', [Carbon::parse($this->fromDate)->startOfDay(), Carbon::parse($this->toDate)->endOfDay()])
            ->orderBy('paid_at')
            ->get(['fee_type', 'payment_method', 'amount', 'paid_at'])
            ->groupBy(fn (StudentFeeTicket $ticket) => $ticket->paid_at->toDateString())
            ->map(function ($tickets, string $date) {
                $row = [
                    '_id' => $date,
                    'date' => $date,
                    'day' => Carbon::parse($date)->locale('ar')->dayName,
                    'n_count' => $tickets->count(),
                ];

                foreach (array_keys(self::FEE_TYPES) as $type) {
                    $amount = $tickets->filter(fn ($ticket) => $ticket->fee_type === $type
                        || ($type === 'other' && ! array_key_exists($ticket->fee_type, self::FEE_TYPES)))->sum('amount');
                    $row['n_'.$type] = $amount > 0 ? self::formatDecimal($amount) : '';
                }

                $cash = $tickets->filter(fn ($ticket) => ($ticket->payment_method ?: 'cash') === 'cash')->sum('amount');
                $total = $tickets->sum('amount');

                return $row + [
                    'n_cash' => self::formatDecimal($cash),
                    'n_credit' => self::formatDecimal($total - $cash),
                    'n_total' => self::formatDecimal($total),
                ];
            })
            ->values()
            ->all();
    }

    public function summary(array $rows): array
    {
        $rows = collect($rows);
        $summary = [
            'عدد الأيام' => number_format($rows->count()),
            'عدد الحوافظ' => number_format($rows->sum('n_count')),
            'الإجمالي' => number_format((float) $rows->sum('n_total'), 2),
        ];

        foreach (self::FEE_TYPES as $type => $label) {
            $summary[$label] = number_format((float) $rows->sum(fn ($row) => (float) $row['n_'.$type]), 2);
        }

        return $summary;
    }
}
