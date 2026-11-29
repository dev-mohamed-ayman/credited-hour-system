<!doctype html>
<html lang="ar" dir="rtl" data-bs-theme="light" data-assets-path="/assets/" data-template="vertical-menu-template">
<head>
    @include('partials.platform.head', ['portalName' => 'منصة الطالب', 'title' => $title ?? 'الامتحان'])
    @include('partials.student.pwa-head')
</head>
<body class="pf-body pf-exam-body pf-noselect" oncontextmenu="return false">
    @yield('content')
    @include('partials.platform.scripts')
</body>
</html>
