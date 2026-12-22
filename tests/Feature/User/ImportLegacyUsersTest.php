<?php

use App\Models\AcademicAdvisor;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

beforeEach(function () {
    config(['database.connections.legacy_chs' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']]);

    $schema = Schema::connection('legacy_chs');
    $schema->create('users', function (Blueprint $table) {
        $table->string('username')->primary();
        $table->string('name');
        $table->string('role');
        $table->string('email');
        $table->string('password');
    });
    $schema->create('permissions', function (Blueprint $table) {
        $table->string('role');
        $table->string('action');
        $table->string('route');
    });
    $schema->create('has_permissions', function (Blueprint $table) {
        $table->string('username');
        $table->string('action');
    });

    $this->legacyPassword = Hash::make('old-secret');
    $legacy = DB::connection('legacy_chs');

    $legacy->table('users')->insert([
        ['username' => 'boss', 'name' => 'Owner', 'role' => 'owner', 'email' => 'Boss@Example.com', 'password' => $this->legacyPassword],
        ['username' => 'cashier', 'name' => 'Cashier', 'role' => 'finance', 'email' => 'cashier@example.com', 'password' => $this->legacyPassword],
        ['username' => 'auditor', 'name' => 'Auditor', 'role' => 'finance', 'email' => 'auditor@example.com', 'password' => $this->legacyPassword],
        ['username' => 'clerk', 'name' => 'Clerk', 'role' => 'student_affairs', 'email' => 'clerk@example.com', 'password' => $this->legacyPassword],
        ['username' => 'head', 'name' => 'Chairman', 'role' => 'chairman', 'email' => 'head@example.com', 'password' => $this->legacyPassword],
        ['username' => 'advisor', 'name' => 'Advisor', 'role' => 'academic_advising', 'email' => 'advisor@example.com', 'password' => $this->legacyPassword],
        ['username' => '2020001', 'name' => 'Student', 'role' => 'student', 'email' => 'student@example.com', 'password' => $this->legacyPassword],
    ]);

    $legacy->table('permissions')->insert([
        ['role' => 'finance', 'action' => '3-سداد الحافظة', 'route' => 'pay'],
        ['role' => 'finance', 'action' => '9-الخصومات المالية', 'route' => 'discount.index'],
        ['role' => 'finance', 'action' => '6-التقارير', 'route' => 'finance.reports'],
        ['role' => 'finance', 'action' => '13-التقارير', 'route' => 'student.reports'],
        ['role' => 'student_affairs', 'action' => '6-بيان حالة الطالب', 'route' => 'student.status'],
        ['role' => 'student_affairs', 'action' => '19-الكارنيهات الجديدة', 'route' => 'smartId.index'],
    ]);

    $legacy->table('has_permissions')->insert([
        ['username' => 'cashier', 'action' => '3-سداد الحافظة'],
        ['username' => 'auditor', 'action' => '6-التقارير'],
        ['username' => 'auditor', 'action' => '13-التقارير'],
        ['username' => 'clerk', 'action' => '6-بيان حالة الطالب'],
        ['username' => 'clerk', 'action' => '19-الكارنيهات الجديدة'],
        ['username' => 'clerk', 'action' => '9-الخصومات المالية'],
    ]);
});

test('it migrates legacy staff with matching permissions and keeps their passwords', function () {
    $this->artisan('users:import-legacy', ['--connection' => 'legacy_chs'])->assertSuccessful();

    $owner = User::query()->where('email', 'boss@example.com')->firstOrFail();
    expect($owner->is_super_admin)->toBeTrue()
        ->and(Hash::check('old-secret', $owner->password))->toBeTrue();

    $cashier = User::query()->where('email', 'cashier@example.com')->firstOrFail();
    expect($cashier->is_super_admin)->toBeFalse()
        ->and($cashier->getRoleNames()->all())->toBe(['المالية - سداد الحافظة'])
        ->and($cashier->getDirectPermissions())->toBeEmpty()
        ->and($cashier->can('finance.edit'))->toBeTrue()
        ->and($cashier->can('dashboard.view'))->toBeTrue()
        ->and($cashier->can('discounts.view'))->toBeFalse();

    $auditor = User::query()->where('email', 'auditor@example.com')->firstOrFail();
    expect($auditor->getRoleNames()->sort()->values()->all())->toBe(collect(['المالية - التقارير', 'المالية - تقارير الطلاب'])->sort()->values()->all())
        ->and($auditor->can('reports.daily_collections'))->toBeTrue()
        ->and($auditor->can('reports.enlistment'))->toBeTrue();

    $clerk = User::query()->where('email', 'clerk@example.com')->firstOrFail();
    expect($clerk->can('student_status.view'))->toBeTrue()
        ->and($clerk->can('student_status.column.grade'))->toBeTrue()
        ->and($clerk->can('discounts.view'))->toBeFalse()
        ->and($clerk->can('students.view'))->toBeFalse();

    $chairman = User::query()->where('email', 'head@example.com')->firstOrFail();
    expect($chairman->hasRole('رئيس مجلس الإدارة'))->toBeTrue()
        ->and($chairman->can('chairman_reports.students_stats'))->toBeTrue()
        ->and($chairman->can('finance.view'))->toBeFalse();

    $advisor = AcademicAdvisor::query()->where('username', 'advisor')->firstOrFail();
    expect(Hash::check('old-secret', $advisor->password))->toBeTrue()
        ->and($advisor->is_active)->toBeTrue()
        ->and(User::query()->where('email', 'advisor@example.com')->exists())->toBeFalse()
        ->and(User::query()->where('email', 'student@example.com')->exists())->toBeFalse();
});

test('running the import twice does not duplicate accounts', function () {
    $this->artisan('users:import-legacy', ['--connection' => 'legacy_chs'])->assertSuccessful();
    $this->artisan('users:import-legacy', ['--connection' => 'legacy_chs'])->assertSuccessful();

    expect(User::query()->count())->toBe(5)
        ->and(AcademicAdvisor::query()->count())->toBe(1)
        ->and(Role::query()->pluck('name')->sort()->values()->all())
        ->toBe(collect(['المالية - سداد الحافظة', 'المالية - التقارير', 'المالية - تقارير الطلاب', 'رئيس مجلس الإدارة', 'شئون الطلاب - بيان حالة الطالب'])->sort()->values()->all());
});
