<?php

namespace App\Support;

use App\Enums\Semester;
use App\Models\Year;

/**
 * An academic term: a year plus one of its semesters.
 */
final readonly class AcademicTerm
{
    public function __construct(public int $yearId, public Semester $semester, public string $yearLabel = '') {}

    public static function current(): ?self
    {
        $year = Year::current();
        $semester = $year?->getCurrentSemester();

        if ($year === null || $semester === null) {
            return null;
        }

        return new self($year->id, $semester, (string) $year->year);
    }

    public static function fromKey(?string $key): ?self
    {
        if ($key === null || ! str_contains($key, ':')) {
            return null;
        }

        [$yearId, $semester] = explode(':', $key, 2);
        $semester = Semester::tryFrom($semester);
        $year = ctype_digit($yearId) ? Year::find((int) $yearId) : null;

        if ($year === null || $semester === null) {
            return null;
        }

        return new self($year->id, $semester, (string) $year->year);
    }

    /**
     * Every term of every academic year, newest first, as key => label.
     *
     * @return array<string, string>
     */
    public static function options(): array
    {
        $options = [];

        foreach (Year::query()->orderByDesc('id')->get(['id', 'year']) as $year) {
            foreach (array_reverse(Semester::cases()) as $semester) {
                $term = new self($year->id, $semester, (string) $year->year);
                $options[$term->key()] = $term->label();
            }
        }

        return $options;
    }

    /**
     * The term just before this one (summer → second → first → previous year's summer).
     */
    public function previous(): ?self
    {
        $order = [Semester::FIRST, Semester::SECOND, Semester::SUMMER];
        $index = array_search($this->semester, $order, true);

        if ($index > 0) {
            return new self($this->yearId, $order[$index - 1], $this->yearLabel);
        }

        $year = Year::query()->where('id', '<', $this->yearId)->orderByDesc('id')->first();

        return $year ? new self($year->id, Semester::SUMMER, (string) $year->year) : null;
    }

    public function key(): string
    {
        return $this->yearId.':'.$this->semester->value;
    }

    public function label(): string
    {
        return trim($this->semester->label().' '.$this->yearLabel);
    }

    public function equals(?self $other): bool
    {
        return $other !== null && $other->yearId === $this->yearId && $other->semester === $this->semester;
    }
}
