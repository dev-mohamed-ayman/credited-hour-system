<?php

use App\Livewire\Admin\Role\Form as RoleForm;
use App\Livewire\Admin\Role\Index as RoleIndex;
use App\Livewire\Admin\User\Form as UserForm;
use App\Livewire\Admin\User\Index as UserIndex;
use App\Models\User;
use App\Services\PermissionSyncService;
use App\Support\PermissionCatalog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

// ------------------------------------------------------------------ the catalog

test('the catalog names column permissions per module', function () {
    expect(PermissionCatalog::all())
        ->toContain('users.view', 'users.column.email', 'roles.view', 'course_registrations.delete')
        ->and(PermissionCatalog::forModule('users', PermissionCatalog::GROUP_COLUMNS))
        ->each->toStartWith('users.column.');
});

test('syncing creates every catalog permission', function () {
    app(PermissionSyncService::class)->sync();

    expect(Permission::query()->count())->toBe(count(PermissionCatalog::all()));
});

test('a new column permission is granted to whoever already sees the page', function () {
    Permission::create(['name' => 'users.view', 'guard_name' => 'web']);

    $direct = User::factory()->create();
    $direct->givePermissionTo('users.view');

    $role = Role::create(['name' => 'مشرف', 'guard_name' => 'web']);
    $role->givePermissionTo('users.view');
    $viaRole = User::factory()->create();
    $viaRole->assignRole($role);

    $outsider = User::factory()->create();

    app(PermissionSyncService::class)->sync();

    expect($direct->fresh()->can('users.column.email'))->toBeTrue()
        ->and($viaRole->fresh()->can('users.column.email'))->toBeTrue()
        ->and($role->fresh()->hasPermissionTo('users.column.email'))->toBeTrue()
        ->and($outsider->fresh()->can('users.column.email'))->toBeFalse();
});

test('a new action with default_from is granted to holders of its source', function () {
    Permission::create(['name' => 'users.edit', 'guard_name' => 'web']);
    $editor = User::factory()->create();
    $editor->givePermissionTo('users.edit');

    app(PermissionSyncService::class)->sync();

    expect($editor->fresh()->can('roles.edit'))->toBeTrue()
        ->and($editor->fresh()->can('roles.delete'))->toBeFalse();
});

test('re-syncing never gives back a permission that was taken away', function () {
    Permission::create(['name' => 'users.view', 'guard_name' => 'web']);
    $user = User::factory()->create();
    $user->givePermissionTo('users.view');

    app(PermissionSyncService::class)->sync();
    $user->revokePermissionTo('users.column.email');
    app(PermissionSyncService::class)->sync();

    expect($user->fresh()->can('users.column.email'))->toBeFalse();
});

// --------------------------------------------------------------------- roles

test('a role can be created with permissions', function () {
    app(PermissionSyncService::class)->sync();
    $admin = User::factory()->create();
    $admin->givePermissionTo(['roles.view', 'roles.create']);

    Livewire::actingAs($admin)
        ->test(RoleForm::class)
        ->set('name', 'محاسب')
        ->call('toggleModulePermissions', 'finance', true)
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect(route('roles.index'));

    $role = Role::findByName('محاسب', 'web');

    expect($role->permissions->pluck('name')->sort()->values()->all())
        ->toBe(collect(PermissionCatalog::forModule('finance'))->sort()->values()->all());
});

test('toggling one group of a module leaves the other group alone', function () {
    app(PermissionSyncService::class)->sync();
    $admin = User::factory()->superAdmin()->create();

    Livewire::actingAs($admin)
        ->test(RoleForm::class)
        ->call('toggleModulePermissions', 'users', true, PermissionCatalog::GROUP_COLUMNS)
        ->assertSet('selectedPermissions', PermissionCatalog::forModule('users', PermissionCatalog::GROUP_COLUMNS));
});

test('role names must be unique', function () {
    app(PermissionSyncService::class)->sync();
    Role::create(['name' => 'محاسب', 'guard_name' => 'web']);

    Livewire::actingAs(User::factory()->superAdmin()->create())
        ->test(RoleForm::class)
        ->set('name', 'محاسب')
        ->call('save')
        ->assertHasErrors(['name' => 'unique']);
});

test('a role in use cannot be deleted', function () {
    app(PermissionSyncService::class)->sync();
    $role = Role::create(['name' => 'محاسب', 'guard_name' => 'web']);
    User::factory()->create()->assignRole($role);

    Livewire::actingAs(User::factory()->superAdmin()->create())
        ->test(RoleIndex::class)
        ->call('delete', $role->id);

    expect(Role::find($role->id))->not->toBeNull();
});

test('an unused role can be deleted', function () {
    app(PermissionSyncService::class)->sync();
    $role = Role::create(['name' => 'محاسب', 'guard_name' => 'web']);

    Livewire::actingAs(User::factory()->superAdmin()->create())
        ->test(RoleIndex::class)
        ->call('delete', $role->id);

    expect(Role::find($role->id))->toBeNull();
});

test('the roles screen needs the roles permission', function () {
    app(PermissionSyncService::class)->sync();

    $this->actingAs(User::factory()->create())->get(route('roles.index'))->assertForbidden();
});

// ------------------------------------------------------------- user + roles

test('a user gets a role plus extra direct permissions, without duplicating the role ones', function () {
    app(PermissionSyncService::class)->sync();
    $role = Role::create(['name' => 'شئون طلاب', 'guard_name' => 'web']);
    $role->givePermissionTo(['students.view', 'students.edit']);

    $admin = User::factory()->create();
    $admin->givePermissionTo(['users.view', 'users.edit']);
    $target = User::factory()->create();

    Livewire::actingAs($admin)
        ->test(UserForm::class, ['user' => $target])
        ->set('selectedRoles', [(string) $role->id])
        ->set('selectedPermissions', ['students.view', 'finance.view'])
        ->call('save')
        ->assertHasNoErrors();

    $target = $target->fresh();

    expect($target->hasRole('شئون طلاب'))->toBeTrue()
        ->and($target->getDirectPermissions()->pluck('name')->all())->toBe(['finance.view'])
        ->and($target->can('students.edit'))->toBeTrue()
        ->and($target->can('finance.view'))->toBeTrue();
});

test('copying from another user copies roles and direct permissions', function () {
    app(PermissionSyncService::class)->sync();
    $role = Role::create(['name' => 'محاسب', 'guard_name' => 'web']);
    $source = User::factory()->create();
    $source->assignRole($role);
    $source->givePermissionTo('reports.export');

    Livewire::actingAs(User::factory()->superAdmin()->create())
        ->test(UserForm::class)
        ->set('selectedUserIdToCopyFrom', (string) $source->id)
        ->assertSet('selectedRoles', [(string) $role->id])
        ->assertSet('selectedPermissions', ['reports.export']);
});

test('a non super admin cannot promote anyone to super admin', function () {
    app(PermissionSyncService::class)->sync();
    $admin = User::factory()->create();
    $admin->givePermissionTo(['users.view', 'users.edit']);
    $target = User::factory()->create();

    Livewire::actingAs($admin)
        ->test(UserIndex::class)
        ->call('toggleBoolean', $target->id, 'is_super_admin')
        ->assertForbidden();

    Livewire::actingAs($admin)
        ->test(UserForm::class, ['user' => $target])
        ->set('is_super_admin', true)
        ->call('save');

    expect($target->fresh()->is_super_admin)->toBeFalse();
});

// ------------------------------------------------------------ column visibility

test('users list only shows the columns the viewer may see', function () {
    app(PermissionSyncService::class)->sync();
    $viewer = User::factory()->create();
    $viewer->givePermissionTo(['users.view', 'users.column.name']);
    User::factory()->create(['name' => 'Visible Person', 'email' => 'hidden@example.com']);

    Livewire::actingAs($viewer)
        ->test(UserIndex::class)
        ->assertSee('Visible Person')
        ->assertDontSee('hidden@example.com')
        ->assertDontSee('البريد الإلكتروني');
});
