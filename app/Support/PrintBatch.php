<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\View\View;

/**
 * Splits a bulk print into batches of a size the user chooses. When the selection is larger
 * than one batch and no batch was picked yet, the user is shown the batches to print one by one.
 */
final class PrintBatch
{
    public const DEFAULT_SIZE = 100;

    public const MAX_SIZE = 1000;

    public function __construct(public readonly int $size, public readonly ?int $number) {}

    public static function fromRequest(Request $request): self
    {
        $data = $request->validate([
            'batch_size' => ['nullable', 'integer', 'min:1', 'max:'.self::MAX_SIZE],
            'batch' => ['nullable', 'integer', 'min:1'],
        ], [
            'batch_size.integer' => 'عدد الطلاب في الباتش يجب أن يكون رقماً صحيحاً.',
            'batch_size.min' => 'عدد الطلاب في الباتش يجب ألا يقل عن 1.',
            'batch_size.max' => 'عدد الطلاب في الباتش يجب ألا يزيد عن '.self::MAX_SIZE.'.',
        ]);

        return new self(
            (int) ($data['batch_size'] ?? self::DEFAULT_SIZE),
            isset($data['batch']) ? (int) $data['batch'] : null,
        );
    }

    /**
     * Whether the user has to pick a batch first: more students than one batch and none picked.
     */
    public function needsChoice(int $total): bool
    {
        return $this->number === null && $total > $this->size;
    }

    public function offset(): int
    {
        return (($this->number ?? 1) - 1) * $this->size;
    }

    /**
     * The students of the picked batch out of an already built collection.
     *
     * @template TValue
     *
     * @param  Collection<int, TValue>  $items
     * @return Collection<int, TValue>
     */
    public function slice(Collection $items): Collection
    {
        return $items->slice($this->offset(), $this->size)->values();
    }

    /**
     * The page listing every batch, each one printing the same selection with its batch number.
     */
    public function chooser(Request $request, int $total, string $title, string $action): View
    {
        $batches = collect(range(1, (int) ceil($total / $this->size)))->map(fn (int $number) => [
            'number' => $number,
            'from' => ($number - 1) * $this->size + 1,
            'to' => min($number * $this->size, $total),
        ]);

        return view('admin.pages.print-batches', [
            'title' => $title,
            'action' => $action,
            'total' => $total,
            'size' => $this->size,
            'batches' => $batches,
            'fields' => self::hiddenFields($request),
        ]);
    }

    /**
     * The request's input as name/value pairs for hidden inputs, without the token and batch.
     *
     * @return array<int, array{name: string, value: string}>
     */
    private static function hiddenFields(Request $request): array
    {
        $fields = [];

        foreach (Arr::dot($request->except(['_token', 'batch'])) as $key => $value) {
            if ($value === null || is_array($value)) {
                continue;
            }

            $segments = explode('.', (string) $key);
            $name = array_shift($segments).implode('', array_map(fn (string $segment) => "[{$segment}]", $segments));

            $fields[] = ['name' => $name, 'value' => (string) $value];
        }

        return $fields;
    }
}
