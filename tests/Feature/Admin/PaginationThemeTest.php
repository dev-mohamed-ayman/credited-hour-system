<?php

use App\Livewire\Admin\AcademicAdvisor\Index;
use App\Models\AcademicAdvisor;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

test('livewire pagination uses the bootstrap theme by default', function () {
    expect(config('livewire.pagination_theme'))->toBe('bootstrap');
});

test('paginated lists render bootstrap pagination links', function () {
    foreach (range(1, 12) as $number) {
        AcademicAdvisor::query()->create([
            'name' => "Advisor {$number}",
            'username' => "advisor{$number}",
            'password' => 'password',
            'max_students' => 50,
            'current_students' => 0,
            'is_active' => true,
        ]);
    }

    Livewire::actingAs(User::factory()->create())
        ->test(Index::class)
        ->assertSeeHtml('page-item')
        ->assertSeeHtml('page-link')
        ->assertDontSeeHtml('relative inline-flex items-center');
});
