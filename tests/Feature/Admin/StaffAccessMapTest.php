<?php

use App\Models\AcademicAdvisor;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

test('any signed-in user can open the staff access map and find it in the sidebar', function () {
    $viewer = User::factory()->create();

    $this->actingAs($viewer)
        ->get(route('staff-access-map'))
        ->assertOk()
        ->assertSee('خريطة صلاحيات الموظفين')
        ->assertSee(route('staff-access-map'), false);
});

test('the page has a print button and print mode opens every account', function () {
    User::factory()->create(['name' => 'موظف']);

    $viewer = User::factory()->create();
    $openCard = '/<details class="sam-user"[^>]*\sopen\s*>/u';

    $normal = $this->actingAs($viewer)->get(route('staff-access-map'))->assertSee('id="sam-print"', false);
    expect(preg_match($openCard, $normal->getContent()))->toBe(0);

    $print = $this->actingAs($viewer)->get(route('staff-access-map', ['print' => 1]))->assertOk();
    expect(preg_match($openCard, $print->getContent()))->toBe(1);
});

test('guests are sent to the login page', function () {
    $this->get(route('staff-access-map'))->assertRedirect(route('login'));
});

test('each account shows its roles and what every role opens', function () {
    Permission::create(['name' => 'dashboard.view', 'guard_name' => 'web']);
    Permission::create(['name' => 'discounts.view', 'guard_name' => 'web']);
    $role = Role::create(['name' => 'المالية - الخصومات المالية', 'guard_name' => 'web']);
    $role->givePermissionTo(['dashboard.view', 'discounts.view']);

    User::factory()->create(['name' => 'موظف المالية', 'email' => 'cashier@example.com'])->assignRole($role);
    User::factory()->create(['name' => 'المدير', 'is_super_admin' => true]);
    AcademicAdvisor::query()->create(['name' => 'مرشد تجريبي', 'username' => 'advisor-x', 'password' => 'secret123', 'max_students' => 10]);

    $this->actingAs(User::factory()->create())
        ->get(route('staff-access-map'))
        ->assertOk()
        ->assertSee('cashier@example.com')
        ->assertSee('الخصومات المالية')
        ->assertSee('discounts.view')
        ->assertSee('كل الشاشات والإجراءات')
        ->assertSee('advisor-x');
});
