<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('the sidebar groups follow the order staff know from the legacy system', function () {
    $this->actingAs(User::factory()->create(['is_super_admin' => true]))
        ->get(route('staff-access-map'))
        ->assertOk()
        ->assertSeeInOrder([
            'إحصائيات الترم',
            'تقرير المتحصلات المالية',
            'الإدارة',
            'شئون الطلبه',
            'التقارير',
            'المالية',
            'الإرشاد الأكاديمي',
            'الكنترول',
            'الشئون الأكاديمية',
            'المنصة التعليمية',
            'البيانات الأساسية',
            'إعدادات النظام',
        ]);
});

test('the sidebar items sit inside the menu list the template script scrolls', function () {
    $html = $this->actingAs(User::factory()->create(['is_super_admin' => true]))
        ->get(route('staff-access-map'))
        ->assertOk()
        ->getContent();

    expect($html)->toMatch('/<div class="menu-inner-shadow"><\/div>\s*<ul class="menu-inner py-1">\s*<li class="menu-item/u');
});

test('student affairs items follow the legacy order', function () {
    $this->actingAs(User::factory()->create(['is_super_admin' => true]))
        ->get(route('staff-access-map'))
        ->assertOk()
        ->assertSeeInOrder([
            'اضافه طالب',
            'البحث عن طالب',
            'قائمة الطلاب',
            'موقف الطالب',
            'تنبيه الطلاب',
            'معادلة المحولين',
            'الأعذار ووقف القيد',
            'إصدار حافظة مصاريف',
            'طباعة الكارنيهات',
            'طباعة شهادات التخرج',
            'طباعة أرقام الجلوس',
            'لجان الامتحانات',
        ]);
});
