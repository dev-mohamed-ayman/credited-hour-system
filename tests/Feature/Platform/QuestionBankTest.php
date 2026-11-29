<?php

use App\Enums\QuestionType;
use App\Livewire\Instructor\Course\Questions;
use App\Models\Question;
use App\Services\Platform\QuestionBankService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->world = platformWorld();
});

it('adds multiple-choice and true/false questions', function () {
    $component = Livewire::actingAs($this->world['instructor'], 'instructor')
        ->test(Questions::class, ['course' => $this->world['course']->id]);

    $component->call('create')
        ->set('body', 'عاصمة مصر؟')
        ->set('options', ['الإسكندرية', 'القاهرة', 'أسوان'])
        ->set('correct', 1)
        ->call('save')
        ->assertHasNoErrors();

    $component->call('create')
        ->set('type', 'true_false')
        ->set('body', 'النيل أطول نهر')
        ->set('correct', 0)
        ->call('save')
        ->assertHasNoErrors();

    $mcq = Question::where('body', 'عاصمة مصر؟')->firstOrFail();
    $tf = Question::where('type', QuestionType::TRUE_FALSE->value)->firstOrFail();

    expect($mcq->options()->where('is_correct', true)->value('body'))->toBe('القاهرة')
        ->and($tf->options()->pluck('body')->all())->toBe(['صح', 'خطأ'])
        ->and($tf->options()->where('is_correct', true)->value('body'))->toBe('صح');
});

it('rejects empty and duplicate options', function () {
    Livewire::actingAs($this->world['instructor'], 'instructor')
        ->test(Questions::class, ['course' => $this->world['course']->id])
        ->call('create')
        ->set('body', 'سؤال')
        ->set('options', ['أ', 'أ', ''])
        ->call('save')
        ->assertHasErrors(['options.0', 'options.2']);
});

it('imports questions from Excel and reports bad rows', function () {
    $path = tempnam(sys_get_temp_dir(), 'q').'.xlsx';
    $writer = new Writer;
    $writer->openToFile($path);
    $writer->addRow(Row::fromValues(QuestionBankService::HEADERS));
    $writer->addRow(Row::fromValues(['2 + 2 = ؟', 'اختيار', 'حساب', 2, '3', '4', '5']));
    $writer->addRow(Row::fromValues(['الأرض مسطحة', 'صح وخطأ', 'علوم', 'خطأ']));
    $writer->addRow(Row::fromValues(['سؤال ناقص', 'اختيار', '', 1, 'وحيد']));
    $writer->addRow(Row::fromValues(['إجابة خارج المدى', 'اختيار', '', 9, 'أ', 'ب']));
    $writer->close();

    $report = app(QuestionBankService::class)->import($this->world['course'], $this->world['instructor'], $path, 'xlsx');

    expect($report['created'])->toBe(2)
        ->and($report['errors'])->toHaveCount(2)
        ->and(Question::where('body', '2 + 2 = ؟')->first()->options()->where('is_correct', true)->value('body'))->toBe('4')
        ->and(Question::where('body', 'الأرض مسطحة')->first()->options()->where('is_correct', true)->value('body'))->toBe('خطأ');
});
