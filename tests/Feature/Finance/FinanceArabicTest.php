<?php

use App\Livewire\Admin\Finance\FeePayment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->world = billingWorld();

    foreach (['finance.view', 'finance.edit', 'discounts.view'] as $permission) {
        Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']);
    }
    $this->world['admin']->givePermissionTo(['finance.view', 'finance.edit', 'discounts.view']);
});

it('labels the finance menu in arabic, including the keys the template translates from', function () {
    $response = $this->actingAs($this->world['admin'])->get(route('admin.finance.fee-payment'))->assertSuccessful();

    foreach (['مراجعة اليوميات', 'مراجعة الطلاب', 'موقف الطالب المالي', 'محفظة الطالب', 'تقرير الحافظات', 'خصومات الطلاب'] as $label) {
        $response->assertSee('data-i18n="'.$label.'"', false);
    }

    foreach (['Daily Payments Review', 'Students Payments Review', 'Student Financial Status', 'Student Wallet', 'Wallets Report', 'Student Discounts'] as $english) {
        $response->assertDontSee($english);
    }
});

it('names the fields in arabic in validation messages', function () {
    Livewire::actingAs($this->world['admin'])->test(FeePayment::class)
        ->set('ticketNumber', '')
        ->call('searchTicket')
        ->assertSee('رقم الحافظة')
        ->assertDontSee('ticketNumber مطلوب');
});
