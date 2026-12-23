<?php

namespace App\Services;

use App\Enums\Student\ApplicationCategory;
use App\Enums\Student\StudentStatus;
use App\Enums\Student\StudyStatus;
use App\Models\CertificateType;
use App\Models\City;
use App\Models\Country;
use App\Models\Nationality;
use App\Models\Student;
use BackedEnum;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Reader\CSV\Reader as CsvReader;
use OpenSpout\Reader\XLSX\Reader as XlsxReader;
use OpenSpout\Writer\XLSX\Entity\SheetView;
use OpenSpout\Writer\XLSX\Writer as XlsxWriter;
use Throwable;

/**
 * Edits many students at once from a spreadsheet. The template carries the student code
 * plus only the columns the user picked; an uploaded sheet is checked in full and applied
 * only when every row is valid, so a bad row never leaves the batch half-written.
 */
class StudentBulkUpdateService
{
    public const CODE_HEADER = 'كود الطالب';

    /**
     * Editable columns. Department and level are left out on purpose: changing them moves the
     * student between advisors and specializations, which has its own screens and fee handling.
     *
     * @var array<string, array{label: string, type: string, rules: list<string>, source?: class-string}>
     */
    public const COLUMNS = [
        'name' => ['label' => 'الاسم', 'type' => 'text', 'rules' => ['string', 'max:255']],
        'national_id' => ['label' => 'الرقم القومي', 'type' => 'identifier', 'rules' => ['string', 'max:20']],
        'national_id_place' => ['label' => 'جهة إصدار البطاقة', 'type' => 'text', 'rules' => ['string', 'max:255']],
        'gender' => ['label' => 'النوع', 'type' => 'choice', 'rules' => []],
        'religion' => ['label' => 'الديانة', 'type' => 'choice', 'rules' => []],
        'birth_date' => ['label' => 'تاريخ الميلاد', 'type' => 'date', 'rules' => ['date']],
        'nationality_id' => ['label' => 'الجنسية', 'type' => 'lookup', 'source' => Nationality::class, 'rules' => []],
        'country_id' => ['label' => 'الدولة', 'type' => 'lookup', 'source' => Country::class, 'rules' => []],
        'city_id' => ['label' => 'المدينة', 'type' => 'lookup', 'source' => City::class, 'rules' => []],
        'address' => ['label' => 'العنوان', 'type' => 'text', 'rules' => ['string', 'max:500']],
        'is_foreign' => ['label' => 'وافد', 'type' => 'boolean', 'rules' => []],
        'email' => ['label' => 'البريد الإلكتروني', 'type' => 'text', 'rules' => ['email', 'max:255']],
        'phone' => ['label' => 'الهاتف', 'type' => 'phone', 'rules' => ['string', 'max:20']],
        'landline_phone' => ['label' => 'الهاتف الأرضي', 'type' => 'phone', 'rules' => ['string', 'max:20']],
        'guardian_job' => ['label' => 'وظيفة ولي الأمر', 'type' => 'text', 'rules' => ['string', 'max:255']],
        'guardian_phone_1' => ['label' => 'هاتف ولي الأمر 1', 'type' => 'phone', 'rules' => ['string', 'max:20']],
        'guardian_phone_2' => ['label' => 'هاتف ولي الأمر 2', 'type' => 'phone', 'rules' => ['string', 'max:20']],
        'certificate_type_id' => ['label' => 'نوع الشهادة', 'type' => 'lookup', 'source' => CertificateType::class, 'rules' => []],
        'graduation_date' => ['label' => 'تاريخ الحصول على الشهادة', 'type' => 'date', 'rules' => ['date']],
        'seat_number' => ['label' => 'رقم الجلوس', 'type' => 'identifier', 'rules' => ['string', 'max:50']],
        'score' => ['label' => 'المجموع', 'type' => 'number', 'rules' => ['numeric', 'min:0']],
        'application_category' => ['label' => 'فئة التقديم', 'type' => 'enum', 'source' => ApplicationCategory::class, 'rules' => []],
        'study_status' => ['label' => 'حالة الدراسة', 'type' => 'enum', 'source' => StudyStatus::class, 'rules' => []],
        'status' => ['label' => 'الحالة', 'type' => 'enum', 'source' => StudentStatus::class, 'rules' => []],
        'status_notes' => ['label' => 'ملاحظات الحالة', 'type' => 'text', 'rules' => ['string', 'max:1000']],
        'password' => ['label' => 'كلمة المرور', 'type' => 'identifier', 'rules' => ['string', 'min:8']],
    ];

    /**
     * Fixed choices for columns that are plain strings in the database.
     *
     * @var array<string, array<string, string>>
     */
    private const CHOICES = [
        'gender' => ['ذكر' => 'male', 'انثي' => 'female', 'male' => 'male', 'female' => 'female'],
        'religion' => ['مسلم' => 'مسلم', 'مسيحي' => 'مسيحي'],
    ];

    /**
     * Statuses with their own workflow, which a sheet must not set directly.
     *
     * @var list<StudentStatus>
     */
    private const WORKFLOW_STATUSES = [StudentStatus::WITHDRAWN];

    /**
     * @return array<string, string> column key => Arabic header
     */
    public function columnLabels(): array
    {
        return array_map(fn (array $column) => $column['label'], self::COLUMNS);
    }

    /**
     * Writes an empty template: the code column, the chosen columns, and a second sheet
     * listing the accepted values for every column that takes a fixed list.
     *
     * @param  list<string>  $columns
     */
    public function writeTemplate(string $path, array $columns): void
    {
        $columns = array_values(array_intersect(array_keys(self::COLUMNS), $columns));
        $headerStyle = (new Style)->withFontBold(true)->withBackgroundColor('D9E1F2');

        $writer = new XlsxWriter;
        $writer->openToFile($path);

        $sheet = $writer->getCurrentSheet();
        $sheet->setName('تعديل الطلاب');
        $sheet->setSheetView((new SheetView)->withRightToLeft(true)->withFreezeRow(2));
        $sheet->setColumnWidthForRange(22, 1, count($columns) + 1);

        $writer->addRow(Row::fromValuesWithStyle(
            [self::CODE_HEADER, ...array_map(fn (string $key) => self::COLUMNS[$key]['label'], $columns)],
            $headerStyle,
        ));

        $lists = collect($columns)
            ->mapWithKeys(fn (string $key) => [self::COLUMNS[$key]['label'] => $this->acceptedValues($key)])
            ->filter();

        if ($lists->isNotEmpty()) {
            $valuesSheet = $writer->addNewSheetAndMakeItCurrent();
            $valuesSheet->setName('القيم المتاحة');
            $valuesSheet->setSheetView((new SheetView)->withRightToLeft(true));
            $valuesSheet->setColumnWidthForRange(25, 1, $lists->count());

            $writer->addRow(Row::fromValuesWithStyle($lists->keys()->all(), $headerStyle));

            for ($index = 0; $index < $lists->max(fn (array $values) => count($values)); $index++) {
                $writer->addRow(Row::fromValues($lists->map(fn (array $values) => $values[$index] ?? '')->values()->all()));
            }
        }

        $writer->close();
    }

    /**
     * @return array<int, array<int, mixed>>
     *
     * @throws \RuntimeException when the file cannot be read as a spreadsheet
     */
    public function readSheet(string $path, string $extension): array
    {
        $reader = strtolower($extension) === 'csv' ? new CsvReader : new XlsxReader;

        try {
            $reader->open($path);
            $rows = [];

            foreach ($reader->getSheetIterator() as $sheet) {
                foreach ($sheet->getRowIterator() as $row) {
                    /** @var Row $row */
                    $rows[] = $row->toArray();
                }

                break;
            }

            $reader->close();
        } catch (Throwable $exception) {
            throw new \RuntimeException('تعذر قراءة الملف، تأكد أنه ملف Excel (xlsx) أو CSV صالح.', previous: $exception);
        }

        return $rows;
    }

    /**
     * Checks every row without writing anything. Blank cells mean "leave as is".
     *
     * @param  array<int, array<int, mixed>>  $sheetRows  raw rows, header first
     * @return array{errors: list<array{row: int, message: string}>, updates: array<int, array<string, mixed>>, columns: list<string>, rows: int}
     */
    public function analyze(array $sheetRows): array
    {
        $result = ['errors' => [], 'updates' => [], 'columns' => [], 'rows' => 0];

        $header = array_map(fn ($cell) => $this->normalizeHeader((string) $this->normalizeCell($cell)), array_shift($sheetRows) ?? []);
        $codePosition = array_search($this->normalizeHeader(self::CODE_HEADER), $header, true);

        if ($codePosition === false) {
            $result['errors'][] = ['row' => 1, 'message' => 'عمود «'.self::CODE_HEADER.'» غير موجود في الشيت.'];

            return $result;
        }

        $labels = collect(self::COLUMNS)->mapWithKeys(fn (array $column, string $key) => [$this->normalizeHeader($column['label']) => $key]);
        $positions = [];

        foreach ($header as $position => $label) {
            if ($position === $codePosition || $label === '') {
                continue;
            }

            if (! $labels->has($label)) {
                $result['errors'][] = ['row' => 1, 'message' => "العمود «{$label}» غير معروف أو غير قابل للتعديل."];

                continue;
            }

            $positions[$labels[$label]] = $position;
        }

        if ($result['errors'] !== []) {
            return $result;
        }

        if ($positions === []) {
            $result['errors'][] = ['row' => 1, 'message' => 'الشيت لا يحتوي على أي عمود للتعديل.'];

            return $result;
        }

        $result['columns'] = array_keys($positions);

        $rows = collect($sheetRows)
            ->map(fn (array $cells, int $index) => ['row' => $index + 2, 'cells' => $cells, 'code' => $this->asIdentifier($this->normalizeCell($cells[$codePosition] ?? null))])
            ->reject(fn (array $row) => $row['code'] === '' && collect($row['cells'])->every(fn ($cell) => $this->normalizeCell($cell) === null));

        $students = Student::query()->whereIn('username', $rows->pluck('code')->filter()->unique())->get()->keyBy('username');
        $lookups = $this->lookupMaps(array_keys($positions));
        $seenCodes = [];
        $seenUnique = ['national_id' => [], 'email' => []];

        foreach ($rows as $row) {
            $result['rows']++;
            $line = $row['row'];

            if ($row['code'] === '') {
                $result['errors'][] = ['row' => $line, 'message' => 'كود الطالب فارغ.'];

                continue;
            }

            if (isset($seenCodes[$row['code']])) {
                $result['errors'][] = ['row' => $line, 'message' => "الكود {$row['code']} مكرر في الشيت (الصف {$seenCodes[$row['code']]})."];

                continue;
            }

            $seenCodes[$row['code']] = $line;
            $student = $students->get($row['code']);

            if (! $student) {
                $result['errors'][] = ['row' => $line, 'message' => "لا يوجد طالب بالكود {$row['code']}."];

                continue;
            }

            $values = [];
            $rowErrors = [];

            foreach ($positions as $key => $position) {
                $raw = $this->normalizeCell($row['cells'][$position] ?? null);

                if ($raw === null) {
                    continue;
                }

                $parsed = $this->parse($key, $raw, $lookups);

                if ($parsed['error'] !== null) {
                    $rowErrors[] = $parsed['error'];

                    continue;
                }

                $values[$key] = $parsed['value'];
            }

            $validator = Validator::make($values, $this->rulesFor($student, array_keys($values)), [], $this->columnLabels());

            foreach ($validator->errors()->all() as $message) {
                $rowErrors[] = $message;
            }

            foreach (array_keys($seenUnique) as $uniqueKey) {
                if (isset($values[$uniqueKey])) {
                    $normalized = mb_strtolower((string) $values[$uniqueKey]);

                    if (isset($seenUnique[$uniqueKey][$normalized])) {
                        $rowErrors[] = self::COLUMNS[$uniqueKey]['label'].' مكرر في الشيت (الصف '.$seenUnique[$uniqueKey][$normalized].').';
                    }

                    $seenUnique[$uniqueKey][$normalized] = $line;
                }
            }

            foreach ($rowErrors as $message) {
                $result['errors'][] = ['row' => $line, 'message' => "{$row['code']}: {$message}"];
            }

            if ($rowErrors === [] && $values !== []) {
                $result['updates'][$student->id] = $values;
            }
        }

        return $result;
    }

    /**
     * Applies validated updates in one transaction and returns how many students actually changed.
     *
     * @param  array<int, array<string, mixed>>  $updates  student id => attributes
     */
    public function apply(array $updates): int
    {
        return DB::transaction(function () use ($updates) {
            $changed = 0;

            foreach (Student::query()->whereKey(array_keys($updates))->lockForUpdate()->get() as $student) {
                $attributes = $updates[$student->id];

                if (isset($attributes['password'])) {
                    $attributes['plain_password'] = $attributes['password'];
                }

                $student->fill($attributes);

                if ($student->isDirty()) {
                    $student->save();
                    $changed++;
                }
            }

            return $changed;
        });
    }

    /**
     * @param  list<string>  $keys
     * @return array<string, list<string>|string>
     */
    private function rulesFor(Student $student, array $keys): array
    {
        $rules = [];

        foreach ($keys as $key) {
            $rules[$key] = [...self::COLUMNS[$key]['rules']];
        }

        if (isset($rules['national_id'])) {
            $rules['national_id'][] = Rule::unique('students', 'national_id')->ignore($student->id);
        }

        if (isset($rules['email'])) {
            $rules['email'][] = Rule::unique('students', 'email')->ignore($student->id);
        }

        return $rules;
    }

    /**
     * @param  array<string, array<string, int>>  $lookups
     * @return array{value: mixed, error: string|null}
     */
    private function parse(string $key, mixed $raw, array $lookups): array
    {
        $column = self::COLUMNS[$key];
        $label = $column['label'];
        $invalid = fn () => ['value' => null, 'error' => "قيمة «{$this->asIdentifier($raw)}» غير صحيحة في عمود {$label}."];

        return match ($column['type']) {
            'identifier' => ['value' => $this->asIdentifier($raw), 'error' => null],
            'phone' => ['value' => $this->asPhone($raw), 'error' => null],
            'number' => is_numeric($raw) ? ['value' => (float) $raw, 'error' => null] : $invalid(),
            'date' => ['value' => (string) $raw, 'error' => null],
            'boolean' => match ($this->normalizeHeader((string) $raw)) {
                'نعم', '1', 'yes', 'true' => ['value' => true, 'error' => null],
                'لا', '0', 'no', 'false' => ['value' => false, 'error' => null],
                default => $invalid(),
            },
            'choice' => array_key_exists($choice = $this->normalizeHeader((string) $raw), $this->normalizedChoices($key))
                ? ['value' => $this->normalizedChoices($key)[$choice], 'error' => null]
                : $invalid(),
            'enum' => $this->parseEnum($key, $raw) ?? $invalid(),
            'lookup' => isset($lookups[$key][$this->normalizeHeader((string) $raw)])
                ? ['value' => $lookups[$key][$this->normalizeHeader((string) $raw)], 'error' => null]
                : $invalid(),
            default => ['value' => is_string($raw) ? $raw : $this->asIdentifier($raw), 'error' => null],
        };
    }

    /**
     * @return array{value: string, error: string|null}|null
     */
    private function parseEnum(string $key, mixed $raw): ?array
    {
        /** @var class-string<BackedEnum> $enum */
        $enum = self::COLUMNS[$key]['source'];
        $needle = $this->normalizeHeader((string) $raw);

        foreach ($enum::cases() as $case) {
            if ($needle !== $this->normalizeHeader($case->label()) && $needle !== $case->value) {
                continue;
            }

            if (in_array($case, self::WORKFLOW_STATUSES, true)) {
                return ['value' => $case->value, 'error' => "لا يمكن تعيين الحالة «{$case->label()}» من الشيت، استخدم صفحة سحب الملفات."];
            }

            return ['value' => $case->value, 'error' => null];
        }

        return null;
    }

    /**
     * @param  list<string>  $keys
     * @return array<string, array<string, int>> column key => normalized name => id
     */
    private function lookupMaps(array $keys): array
    {
        $maps = [];

        foreach ($keys as $key) {
            if (self::COLUMNS[$key]['type'] !== 'lookup') {
                continue;
            }

            /** @var class-string<Model> $model */
            $model = self::COLUMNS[$key]['source'];

            $maps[$key] = $model::query()->get(['id', 'name'])
                ->mapWithKeys(fn (Model $record) => [
                    $this->normalizeHeader((string) $record->getAttribute('name')) => $record->getKey(),
                    (string) $record->getKey() => $record->getKey(),
                ])
                ->all();
        }

        return $maps;
    }

    /**
     * @return list<string>
     */
    private function acceptedValues(string $key): array
    {
        $column = self::COLUMNS[$key];

        return match ($column['type']) {
            'boolean' => ['نعم', 'لا'],
            'choice' => $key === 'gender' ? ['ذكر', 'أنثى'] : array_keys(self::CHOICES[$key]),
            'enum' => collect($column['source']::cases())
                ->reject(fn (BackedEnum $case) => in_array($case, self::WORKFLOW_STATUSES, true))
                ->map(fn (BackedEnum $case) => $case->label())
                ->values()
                ->all(),
            'lookup' => $column['source']::query()->orderBy('name')->pluck('name')->all(),
            default => [],
        };
    }

    /**
     * @return array<string, string>
     */
    private function normalizedChoices(string $key): array
    {
        return collect(self::CHOICES[$key])->mapWithKeys(fn (string $value, string $label) => [$this->normalizeHeader($label) => $value])->all();
    }

    /**
     * Trims text, converts Arabic-Indic digits to Latin ones, and turns blanks into null.
     */
    private function normalizeCell(mixed $cell): mixed
    {
        if ($cell instanceof DateTimeInterface) {
            return $cell->format('Y-m-d');
        }

        if (is_string($cell)) {
            $cell = trim(strtr($cell, ['٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9', '٫' => '.']));
            $cell = preg_replace('/^\x{FEFF}|[\x{200E}\x{200F}]/u', '', $cell);

            return $cell === '' ? null : $cell;
        }

        return $cell === '' ? null : $cell;
    }

    /**
     * Codes and ids may arrive as numbers (1001.0) from Excel; render them as plain text.
     */
    private function asIdentifier(mixed $value): string
    {
        if (is_float($value) && floor($value) === $value) {
            return number_format($value, 0, '', '');
        }

        return trim((string) $value);
    }

    /**
     * Excel drops the leading zero of a phone typed into a number cell (01001234567 → 1001234567).
     */
    private function asPhone(mixed $value): string
    {
        $phone = $this->asIdentifier($value);

        return (is_int($value) || is_float($value)) && ! str_starts_with($phone, '0') ? '0'.$phone : $phone;
    }

    private function normalizeHeader(string $header): string
    {
        $header = str_replace(['أ', 'إ', 'آ'], 'ا', $header);
        $header = str_replace(['ى', 'ة'], ['ي', 'ه'], $header);

        return mb_strtolower(preg_replace('/\s+/u', ' ', trim($header)));
    }
}
