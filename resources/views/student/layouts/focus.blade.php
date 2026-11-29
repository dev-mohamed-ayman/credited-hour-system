<!doctype html>
<html lang="ar" dir="rtl" data-bs-theme="light" data-assets-path="/assets/" data-template="vertical-menu-template">
<head>
    @include('partials.platform.head', ['portalName' => 'منصة الطالب', 'title' => $title ?? ''])
    @include('partials.student.pwa-head')
</head>
<body class="pf-body">
    <header class="pf-topbar">
        <div class="pf-container pf-topbar__inner">
            <span class="pf-brand">
                <img src="{{ asset('images/aboukir-logo.png') }}" alt="معاهد أبوقير العليا" class="pf-brand__full">
                <img src="{{ asset('images/logo-icon.png') }}" alt="" class="pf-brand__icon">
                <span class="pf-brand__label">منصة الطالب</span>
            </span>
            <form method="POST" action="{{ route('student.logout') }}" class="ms-auto">
                @csrf
                <button type="submit" class="pf-user__btn" style="padding: .35rem .9rem"><i class="ti tabler-logout"></i> <span>خروج</span></button>
            </form>
        </div>
    </header>
    <main class="pf-main" style="padding-bottom: 3rem">
        <div class="pf-container">
            @yield('content')
        </div>
    </main>
    @include('partials.platform.scripts')
</body>
</html>
