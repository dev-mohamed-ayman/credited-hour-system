@php
    /** @var \App\Models\Instructor $platformInstructor */
    $platformInstructor = auth('instructor')->user();
    $is = fn (string|array $patterns) => request()->routeIs($patterns);

    $navItems = [
        ['label' => 'موادي', 'icon' => 'tabler-books', 'url' => route('instructor.home'), 'active' => $is(['instructor.home', 'instructor.courses.*', 'instructor.exams.*', 'instructor.attempts.*'])],
        ['label' => 'جدولي', 'icon' => 'tabler-calendar-time', 'url' => route('instructor.timetable'), 'active' => $is('instructor.timetable')],
        ['label' => 'حسابي', 'icon' => 'tabler-user-circle', 'url' => route('instructor.change-password'), 'active' => $is('instructor.change-password')],
    ];

    $portalName = 'منصة عضو هيئة التدريس';
@endphp
<!doctype html>
<html lang="ar" dir="rtl" data-bs-theme="light" data-assets-path="/assets/" data-template="vertical-menu-template">
<head>
    @include('partials.platform.head', ['portalName' => $portalName, 'title' => $title ?? trim($__env->yieldContent('title'))])
</head>
<body class="pf-body">
    @include('partials.platform.topbar', [
        'navItems' => $navItems,
        'portalName' => 'منصة الدكتور',
        'homeUrl' => route('instructor.home'),
        'userName' => $platformInstructor->displayName(),
        'userSubtitle' => ($platformInstructor->title?->label() ?? 'عضو هيئة التدريس').' · '.$platformInstructor->username,
        'userMenu' => [['label' => 'تغيير كلمة المرور', 'icon' => 'tabler-lock', 'url' => route('instructor.change-password')]],
        'logoutUrl' => route('instructor.logout'),
    ])

    <main class="pf-main">
        <div class="pf-container">
            @yield('content')
        </div>
    </main>

    @include('partials.platform.bottomnav', [
        'tabs' => array_slice($navItems, 0, 2),
        'moreItems' => [['label' => 'تغيير كلمة المرور', 'icon' => 'tabler-lock', 'url' => route('instructor.change-password'), 'active' => $is('instructor.change-password')]],
        'logoutUrl' => route('instructor.logout'),
    ])

    @include('partials.platform.scripts')
</body>
</html>
