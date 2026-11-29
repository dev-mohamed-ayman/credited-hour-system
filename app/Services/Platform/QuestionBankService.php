<?php

namespace App\Services\Platform;

use App\Enums\QuestionType;
use App\Models\Course;
use App\Models\Instructor;
use App\Models\Question;
use Illuminate\Support\Facades\DB;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Reader\CSV\Reader as CsvReader;
use OpenSpout\Reader\XLSX\Reader as XlsxReader;
use OpenSpout\Writer\XLSX\Entity\SheetView;
use OpenSpout\Writer\XLSX\Writer as XlsxWriter;
use Throwable;

/**
 * Creates questions (one by one or from an Excel sheet) for a course's bank.
 */
class QuestionBankService
{
    public const MAX_OPTIONS = 6;

    public const TRUE_LABEL = 'صح';

    public const FALSE_LABEL = 'خطأ';

    /**
     * @var list<string>
     */
    public const HEADERS = ['السؤال', 'النوع (اختيار / صح وخطأ)', 'الموضوع (اختياري)', 'رقم الإجابة الصحيحة (أو صح / خطأ)', 'اختيار 1', 'اختيار 2', 'اختيار 3', 'اختيار 4', 'اختيار 5', 'اختيار 6'];

    /**
     * @param  list<string>  $options  option bodies in display order
     */
    public function create(Course $course, Instructor $instructor, QuestionType $type, string $body, ?string $topic, array $options, int $correctIndex): Question
    {
        return DB::transaction(function () use ($course, $instructor, $type, $body, $topic, $options, $correctIndex) {
            $question = Question::create([
                'course_id' => $course->id,
                'instructor_id' => $instructor->id,
                'type' => $type,
                'body' => trim($body),
                'topic' => $topic !== null && trim($topic) !== '' ? trim($topic) : null,
                'is_active' => true,
            ]);

            $this->syncOptions($question, $type, $options, $correctIndex);

            return $question;
        });
    }

    /**
     * @param  list<string>  $options
     */
    public function update(Question $question, QuestionType $type, string $body, ?string $topic, array $options, int $correctIndex): Question
    {
        return DB::transaction(function () use ($question, $type, $body, $topic, $options, $correctIndex) {
            $question->update([
                'type' => $type,
                'body' => trim($body),
                'topic' => $topic !== null && trim($topic) !== '' ? trim($topic) : null,
            ]);

            $question->options()->delete();
            $this->syncOptions($question, $type, $options, $correctIndex);

            return $question;
        });
    }

    /**
     * @param  list<string>  $options
     */
    private function syncOptions(Question $question, QuestionType $type, array $options, int $correctIndex): void
    {
        if ($type === QuestionType::TRUE_FALSE) {
            $options = [self::TRUE_LABEL, self::FALSE_LABEL];
        }

        foreach (array_values($options) as $index => $body) {
            $question->options()->create([
                'body' => trim($body),
                'is_correct' => $index === $correctIndex,
                'sort_order' => $index + 1,
            ]);
        }
    }

    public function writeTemplate(string $path): void
    {
        $headerStyle = (new Style)->withFontBold(true)->withBackgroundColor('DCEBE3');

        $writer = new XlsxWriter;
        $writer->openToFile($path);

        $sheet = $writer->getCurrentSheet();
        $sheet->setName('الأسئلة');
        $sheet->setSheetView((new SheetView)->withRightToLeft(true)->withFreezeRow(2));
        $sheet->setColumnWidth(60, 1);
        $sheet->setColumnWidthForRange(22, 2, count(self::HEADERS));

        $writer->addRow(Row::fromValuesWithStyle(self::HEADERS, $headerStyle));
        $writer->addRow(Row::fromValues(['ما ناتج 2 + 2 ؟', 'اختيار', 'الفصل الأول', 2, '3', '4', '5', '6']));
        $writer->addRow(Row::fromValues(['الشمس تشرق من الغرب', 'صح وخطأ', 'الفصل الأول', 'خطأ']));
        $writer->close();
    }

    /**
     * Import a sheet. Valid rows are created; invalid ones are reported by row number.
     *
     * @return array{created: int, errors: list<string>}
     */
    public function import(Course $course, Instructor $instructor, string $path, string $extension): array
    {
        $rows = $this->readSheet($path, $extension);
        $created = 0;
        $errors = [];

        foreach ($rows as $index => $row) {
            $rowNumber = $index + 1;

            if ($index === 0 && $this->isHeaderRow($row)) {
                continue;
            }

            $cells = array_map(fn ($cell) => trim((string) ($cell instanceof \DateTimeInterface ? $cell->format('Y-m-d') : $cell)), $row);

            if (implode('', $cells) === '') {
                continue;
            }

            $parsed = $this->parseRow($cells);

            if (is_string($parsed)) {
                $errors[] = "صف {$rowNumber}: {$parsed}";

                continue;
            }

            $this->create($course, $instructor, $parsed['type'], $parsed['body'], $parsed['topic'], $parsed['options'], $parsed['correct']);
            $created++;
        }

        return ['created' => $created, 'errors' => $errors];
    }

    /**
     * @param  list<string>  $cells
     * @return array{type: QuestionType, body: string, topic: ?string, options: list<string>, correct: int}|string
     */
    private function parseRow(array $cells): array|string
    {
        $body = $cells[0] ?? '';
        $typeCell = mb_strtolower($cells[1] ?? '');
        $topic = ($cells[2] ?? '') !== '' ? mb_substr($cells[2], 0, 120) : null;
        $answer = $cells[3] ?? '';

        if ($body === '') {
            return 'نص السؤال فارغ';
        }

        $isTrueFalse = str_contains($typeCell, 'صح') || str_contains($typeCell, 'true') || $typeCell === 'tf';

        if ($isTrueFalse) {
            $normalized = str_replace(['أ', 'إ'], 'ا', $answer);

            return match (true) {
                in_array($normalized, ['صح', 'صحيح', 'true', 'True', 'TRUE', '1'], true) => ['type' => QuestionType::TRUE_FALSE, 'body' => $body, 'topic' => $topic, 'options' => [], 'correct' => 0],
                in_array($normalized, ['خطا', 'خطأ', 'غلط', 'false', 'False', 'FALSE', '2'], true) => ['type' => QuestionType::TRUE_FALSE, 'body' => $body, 'topic' => $topic, 'options' => [], 'correct' => 1],
                default => 'الإجابة الصحيحة لسؤال الصح والخطأ يجب أن تكون "صح" أو "خطأ"',
            };
        }

        $options = array_values(array_filter(array_slice($cells, 4, self::MAX_OPTIONS), fn (string $option) => $option !== ''));

        if (count($options) < 2) {
            return 'يجب إدخال اختيارين على الأقل';
        }

        if (! ctype_digit($answer) || (int) $answer < 1 || (int) $answer > count($options)) {
            return 'رقم الإجابة الصحيحة غير صحيح (يجب أن يكون بين 1 و '.count($options).')';
        }

        return ['type' => QuestionType::SINGLE_CHOICE, 'body' => $body, 'topic' => $topic, 'options' => $options, 'correct' => (int) $answer - 1];
    }

    /**
     * @param  array<int, mixed>  $row
     */
    private function isHeaderRow(array $row): bool
    {
        return str_contains((string) ($row[0] ?? ''), 'السؤال');
    }

    /**
     * @return array<int, array<int, mixed>>
     */
    private function readSheet(string $path, string $extension): array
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
}
