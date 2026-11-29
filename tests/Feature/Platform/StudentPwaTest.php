<?php

use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('ships a valid installable manifest scoped to the student portal', function () {
    $manifest = json_decode(file_get_contents(public_path('student.webmanifest')), true, flags: JSON_THROW_ON_ERROR);

    expect($manifest)->toMatchArray(['display' => 'standalone', 'scope' => '/student', 'dir' => 'rtl'])
        ->and($manifest['start_url'])->toStartWith('/student')
        ->and(collect($manifest['icons'])->pluck('sizes')->all())->toContain('192x192', '512x512')
        ->and(collect($manifest['icons'])->pluck('purpose')->all())->toContain('maskable');

    foreach ([...collect($manifest['icons'])->pluck('src'), '/images/pwa/apple-touch-icon.png', '/offline.html', '/student-sw.js'] as $path) {
        expect(file_exists(public_path(ltrim($path, '/'))))->toBeTrue("Missing {$path}");
    }
});

it('links the manifest and service worker on student pages only', function () {
    $this->get(route('student.login'))->assertSuccessful()->assertSee('student.webmanifest', false)->assertSee('student-sw.js', false);

    $world = platformWorld();

    $this->actingAs($world['student'], 'student')
        ->get(route('student.courses.index'))
        ->assertSuccessful()
        ->assertSee('student.webmanifest', false)
        ->assertSee('pfInstall', false);

    $this->get(route('instructor.login'))->assertSuccessful()->assertDontSee('student.webmanifest', false);
});
