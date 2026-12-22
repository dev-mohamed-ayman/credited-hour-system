<?php

namespace App\Services\Platform;

use App\Models\Exam;
use App\Models\ExamAttempt;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Entity\SheetView;
use OpenSpout\Writer\XLSX\Writer as XlsxWriter;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ExamExportService
{
    public function __construct(private ExamReportService $reports) {}

    public function download(Exam $exam): BinaryFileResponse
    {
        $exam->loadMissing('course:id,code,name');
        $this->reports->refresh($exam);

        $path = tempnam(sys_get_temp_dir(), 'exam').'.xlsx';
        $headerStyle = (new Style)->withFontBold(true)->withBackgroundColor('DCEBE3');

        $writer = new XlsxWriter;
        $writer->openToFile($path);

        $sheet = $writer->getCurrentSheet();
        $sheet->setName('النتائج');
        $sheet->setSheetView((new SheetView)->withRightToLeft(true)->withFreezeRow(2));
        $sheet->setColumnWidth(32, 1);
        $sheet->setColumnWidthForRange(16, 2, 10);

        $writer->addRow(Row::fromValuesWithStyle(['اسم الطالب', 'الكود', 'السكشن', 'الحالة', 'الدرجة', 'من', 'إجابات صحيحة', 'عدد الأسئلة', 'المدة (دقيقة)', 'المخالفات', 'تغيير الجهاز', 'عدد المحاولات'], $headerStyle));

        foreach ($this->reports->attemptsByStudent($exam) as $studentAttempts) {
            /** @var ExamAttempt $attempt */
            $attempt = ExamAttemptService::countedAttempt($studentAttempts);
            $writer->addRow(Row::fromValues([
                $attempt->student?->name ?? '',
                $attempt->student?->username ?? '',
                $attempt->student?->section_number ?? '',
                $attempt->status->label(),
                $attempt->isFinished() ? (float) $attempt->score : '',
                (float) $exam->total_marks,
                $attempt->correct_count,
                $exam->questions_count,
                $attempt->durationInMinutes() ?? '',
                $attempt->focus_lost_count,
                $attempt->device_switches,
                $studentAttempts->count(),
            ]));
        }

        foreach ($this->reports->absentees($exam) as $student) {
            $writer->addRow(Row::fromValues([$student->name, $student->username, $student->section_number ?? '', 'لم يدخل', '', (float) $exam->total_marks, '', '', '', '', '', 0]));
        }

        $writer->close();

        $fileName = 'نتائج-'.preg_replace('/[\\\\\/:*?"<>|]+/u', ' ', $exam->course?->code.'-'.$exam->title).'.xlsx';

        return response()->download($path, $fileName)->deleteFileAfterSend();
    }
}
