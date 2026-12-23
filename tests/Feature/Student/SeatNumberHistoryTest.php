<?php

use App\Enums\Semester;
use App\Livewire\Admin\Student\Show;
use App\Models\ExamCommittee;
use App\Models\ExamCommitteeStudent;
use App\Models\User;
use App\Models\Year;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

it('keeps the seat number of every term and shows them on the student profile', function () {
    $world = billingWorld();
    $nextYear = Year::create(['year' => '2026-2027']);

    $seats = [
        [$world['year']->id, Semester::FIRST, 'لجنة أ', 101],
        [$world['year']->id, Semester::SECOND, 'لجنة ب', 205],
        [$nextYear->id, Semester::FIRST, 'لجنة ج', 101],
    ];

    foreach ($seats as [$yearId, $semester, $name, $seatNumber]) {
        $committee = ExamCommittee::factory()->create(['name' => $name, 'year_id' => $yearId, 'semester' => $semester]);
        ExamCommitteeStudent::create(['exam_committee_id' => $committee->id, 'student_id' => $world['student']->id, 'seat_number' => $seatNumber]);
    }

    Livewire::actingAs(User::factory()->create(['is_super_admin' => true]))
        ->test(Show::class, ['student' => $world['student']])
        ->assertSee('أرقام الجلوس في كل ترم')
        ->assertViewHas('examSeats', fn ($examSeats) => $examSeats->count() === 3
            && $examSeats->first()->committee->year->year === '2026-2027'
            && $examSeats->pluck('seat_number')->sort()->values()->all() === [101, 101, 205])
        ->assertSeeInOrder(['2026-2027', 'لجنة ج', '2025-2026', 'لجنة ب', 'لجنة أ']);
});
