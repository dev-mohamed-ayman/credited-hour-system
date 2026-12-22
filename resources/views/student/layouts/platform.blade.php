@php
    /** @var \App\Models\Student $platformStudent */
    $platformStudent = auth('student')->user();
    $readOnly = $platformStudent->isPortalReadOnly();
    $is = fn (string|array $patterns) => request()->routeIs($patterns);

    $servicesChildren = array_values(array_filter([
        $readOnly ? null : ['label' => 'تسجيل المقررات', 'icon' => 'tabler-clipboard-plus', 'url' => route('student.course-registrations.index'), 'active' => $is('student.course-registrations.*')],
        $readOnly ? null : ['label' => 'سجلات التسجيل', 'icon' => 'tabler-history', 'url' => route('student.registration-records.index'), 'active' => $is('student.registration-records.*')],
        $readOnly ? null : ['label' => 'المرشد الأكاديمي', 'icon' => 'tabler-message-circle', 'url' => route('student.chat'), 'active' => $is('student.chat')],
        ['label' => 'بيان الحالة', 'icon' => 'tabler-file-certificate', 'url' => route('student.status-statement'), 'active' => $is('student.status-statement')],
        $readOnly ? null : ['label' => 'جدول الامتحانات النهائية', 'icon' => 'tabler-calendar-event', 'url' => route('student.exam-schedule'), 'active' => $is('student.exam-schedule')],
        $readOnly ? null : ['label' => 'طباعة رقم الجلوس', 'icon' => 'tabler-id-badge-2', 'url' => route('student.print-seat-number'), 'active' => false, 'target' => '_blank'],
    ]));

    $navItems = array_values(array_filter([
        ['label' => 'الرئيسية', 'icon' => 'tabler-smart-home', 'url' => route('student.dashboard'), 'active' => $is('student.dashboard')],
        $readOnly ? null : ['label' => 'موادي', 'icon' => 'tabler-books', 'url' => route('student.courses.index'), 'active' => $is(['student.courses.*', 'student.materials.*'])],
        $readOnly ? null : ['label' => 'جدولي', 'icon' => 'tabler-calendar-time', 'url' => route('student.timetable'), 'active' => $is('student.timetable')],
        $readOnly ? null : ['label' => 'الامتحانات', 'icon' => 'tabler-checklist', 'url' => route('student.exams.index'), 'active' => $is('student.exams.*')],
        ['label' => 'الخدمات الأكاديمية', 'icon' => 'tabler-building-community', 'url' => '#', 'active' => collect($servicesChildren)->contains('active', true), 'children' => $servicesChildren],
    ]));

    $tabs = $readOnly
        ? [
            ['label' => 'الرئيسية', 'icon' => 'tabler-smart-home', 'url' => route('student.dashboard'), 'active' => $is('student.dashboard')],
            ['label' => 'بيان الحالة', 'icon' => 'tabler-file-certificate', 'url' => route('student.status-statement'), 'active' => $is('student.status-statement')],
        ]
        : [
            ['label' => 'الرئيسية', 'icon' => 'tabler-smart-home', 'url' => route('student.dashboard'), 'active' => $is('student.dashboard')],
            ['label' => 'موادي', 'icon' => 'tabler-books', 'url' => route('student.courses.index'), 'active' => $is(['student.courses.*', 'student.materials.*'])],
            ['label' => 'جدولي', 'icon' => 'tabler-calendar-time', 'url' => route('student.timetable'), 'active' => $is('student.timetable')],
            ['label' => 'الامتحانات', 'icon' => 'tabler-checklist', 'url' => route('student.exams.index'), 'active' => $is('student.exams.*')],
        ];

    $moreItems = $readOnly ? [] : $servicesChildren;
    array_unshift($moreItems, ['label' => 'الإشعارات', 'icon' => 'tabler-bell', 'url' => route('student.notifications'), 'active' => $is('student.notifications')]);
    if (! $readOnly) {
        $moreItems[] = ['label' => 'تغيير كلمة المرور', 'icon' => 'tabler-lock', 'url' => route('student.change-password'), 'active' => $is('student.change-password')];
        if ($platformStudent->canChangePhoto()) {
            $moreItems[] = ['label' => 'تغيير الصورة الشخصية', 'icon' => 'tabler-camera', 'url' => route('student.change-photo'), 'active' => $is('student.change-photo')];
        }
    }

    $userMenu = $readOnly ? [] : [['label' => 'تغيير كلمة المرور', 'icon' => 'tabler-lock', 'url' => route('student.change-password')]];
    if ($platformStudent->canChangePhoto()) {
        $userMenu[] = ['label' => 'تغيير الصورة الشخصية', 'icon' => 'tabler-camera', 'url' => route('student.change-photo')];
    }
    $portalName = 'منصة الطالب';
@endphp
<!doctype html>
<html lang="ar" dir="rtl" data-bs-theme="light" data-assets-path="/assets/" data-template="vertical-menu-template">
<head>
    @include('partials.platform.head', ['portalName' => $portalName, 'title' => $title ?? trim($__env->yieldContent('title'))])
    @include('partials.student.pwa-head')
    @vite('resources/js/app.js')
</head>
<body class="pf-body">
    @include('partials.platform.topbar', [
        'navItems' => $navItems,
        'portalName' => $portalName,
        'homeUrl' => route('student.dashboard'),
        'userName' => $platformStudent->name,
        'userSubtitle' => 'طالب · '.$platformStudent->username,
        'userMenu' => $userMenu,
        'logoutUrl' => route('student.logout'),
        'notificationBell' => true,
        'chatButton' => ! $readOnly,
    ])

    <main class="pf-main">
        <div class="pf-container">
            @yield('content')
        </div>
    </main>

    @include('partials.platform.bottomnav', ['tabs' => $tabs, 'moreItems' => $moreItems, 'logoutUrl' => route('student.logout')])

    @include('partials.platform.scripts')
    @include('partials.student.install-prompt')
    @include('partials.student.app-script')
</body>
</html>
