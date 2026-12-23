<?php

use App\Models\User;
use App\Support\SettingsNavigation;
use Database\Seeders\PermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(PermissionsSeeder::class);
});

function settingsUser(array $permissions): User
{
    $user = User::factory()->create();
    $user->givePermissionTo($permissions);

    return $user;
}

test('every settings page shows the shared settings tabs with its section and page marked', function () {
    $this->actingAs(User::factory()->create(['is_super_admin' => true]))
        ->get(route('additional-fees.index'))
        ->assertOk()
        ->assertSee('data-settings-shell', false)
        ->assertSeeInOrder(['عام', 'العام الدراسي', 'المصروفات', 'التسجيل والنتائج', 'البيانات الأساسية'])
        ->assertSeeInOrder(['مصروفات التسجيل', 'رسوم إضافية', 'قوالب المصاريف']);
});

test('pages outside settings do not show the settings tabs', function () {
    $this->actingAs(User::factory()->create(['is_super_admin' => true]))
        ->get(route('staff-access-map'))
        ->assertOk()
        ->assertDontSee('data-settings-shell', false);
});

test('the settings tabs only list the pages the user may open', function () {
    $user = settingsUser(['countries.view', 'cities.view']);

    $this->actingAs($user)
        ->get(route('countries.index'))
        ->assertOk()
        ->assertSee('data-settings-shell', false)
        ->assertSee('المدن')
        ->assertDontSee('مصروفات التسجيل')
        ->assertDontSee('التخصصات');

    expect(SettingsNavigation::firstRouteFor($user))->toBe('countries.index');
});

test('the sidebar has one settings entry leading to the first page the user may open', function () {
    $this->actingAs(settingsUser(['grades.view']))
        ->get(route('grades.index'))
        ->assertOk()
        ->assertSee('href="'.route('grades.index').'" class="menu-link"', false)
        ->assertDontSee('إعدادات النظام');

    expect(SettingsNavigation::firstRouteFor(settingsUser([])))->toBeNull();
});

test('every settings page is registered behind its permission', function () {
    foreach (SettingsNavigation::sections() as $section) {
        foreach ($section['pages'] as $page) {
            expect(Route::has($page['route']))->toBeTrue("missing route {$page['route']}");
        }
    }

    expect(SettingsNavigation::permissions())->toContain('settings.view', 'grades.view', 'results.signatures');
});
