<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;

uses(RefreshDatabase::class);

test('unauthenticated visitors are redirected to the student login on the root and the staff login under /admin', function () {
    $this->get('/')->assertRedirect('/login');
    $this->get('/admin')->assertRedirect('/admin/login');
});

test('authenticated users with permission can access dashboard', function () {
    $user = User::factory()->create();

    // Seed and grant permission
    Permission::firstOrCreate(['name' => 'dashboard.view', 'guard_name' => 'web']);
    $user->givePermissionTo('dashboard.view');

    $response = $this->actingAs($user)->get('/admin');
    $response->assertStatus(200);
});
