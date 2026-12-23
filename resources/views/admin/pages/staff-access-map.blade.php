@extends('admin.layouts.app')

@section('title', 'خريطة صلاحيات الموظفين')

@push('vendor-styles')
<style>
    .sam { --sam-line: var(--bs-border-color); --sam-muted: var(--bs-secondary-color); }
    .sam [data-d="sa"]  { --c: #3651c9; --cs: rgba(54, 81, 201, .12); }
    .sam [data-d="fin"] { --c: #18794e; --cs: rgba(24, 121, 78, .12); }
    .sam [data-d="ctl"] { --c: #a35c00; --cs: rgba(163, 92, 0, .13); }
    .sam [data-d="chr"] { --c: #8a3a8f; --cs: rgba(138, 58, 143, .12); }
    .sam [data-d="sup"] { --c: #4b5866; --cs: rgba(75, 88, 102, .14); }
    .sam [data-d="adv"] { --c: #0f6c7a; --cs: rgba(15, 108, 122, .13); }
    .sam [data-d="none"] { --c: #8a8f96; --cs: rgba(138, 143, 150, .14); }
    [data-bs-theme="dark"] .sam [data-d="sa"]  { --c: #93a6ff; }
    [data-bs-theme="dark"] .sam [data-d="fin"] { --c: #6fd3a0; }
    [data-bs-theme="dark"] .sam [data-d="ctl"] { --c: #f0b45c; }
    [data-bs-theme="dark"] .sam [data-d="chr"] { --c: #e3a0e8; }
    [data-bs-theme="dark"] .sam [data-d="sup"] { --c: #c4ced8; }
    [data-bs-theme="dark"] .sam [data-d="adv"] { --c: #5cc3cf; }
    .sam code.sam-code { direction: ltr; unicode-bidi: isolate; font-size: .72rem; color: var(--sam-muted); }
    .sam-map { display: grid; grid-template-columns: minmax(140px, 1fr) 32px minmax(200px, 1.4fr) 32px minmax(200px, 1.6fr); row-gap: .6rem; min-width: 700px; }
    .sam-node { border: 1px solid var(--sam-line); border-radius: .5rem; padding: .55rem .75rem; display: grid; }
    .sam-node.dept { border-inline-start: 4px solid var(--c); }
    .sam-node small { color: var(--sam-muted); }
    .sam-arrow { display: grid; place-items: center; color: var(--sam-muted); }
    .sam-colhead { font-size: .75rem; font-weight: 600; color: var(--sam-muted); }
    .sam-user { border: 1px solid var(--sam-line); border-radius: .6rem; background: var(--bs-paper-bg, var(--bs-body-bg)); }
    .sam-user > summary { list-style: none; cursor: pointer; padding: .85rem 1rem; display: grid; grid-template-columns: auto 1fr auto; gap: .2rem .9rem; align-items: center; }
    .sam-user > summary::-webkit-details-marker { display: none; }
    .sam-avatar { width: 2.5rem; height: 2.5rem; border-radius: 50%; background: var(--cs); color: var(--c); display: grid; place-items: center; font-weight: 700; grid-row: span 2; }
    .sam-badge { font-size: .74rem; font-weight: 600; color: var(--c); background: var(--cs); border-radius: 999px; padding: .1rem .65rem; white-space: nowrap; }
    .sam-meta { grid-row: span 2; display: grid; justify-items: end; gap: .2rem; font-size: .78rem; color: var(--sam-muted); }
    .sam-login { font-size: .82rem; color: var(--sam-muted); min-width: 0; }
    .sam-peek { grid-column: 2 / -1; display: flex; flex-wrap: wrap; gap: .25rem; }
    .sam-peek span { font-size: .72rem; border: 1px solid var(--sam-line); border-radius: .25rem; padding: 0 .4rem; color: var(--sam-muted); }
    .sam-user[open] .sam-peek { display: none; }
    .sam-chev { transition: transform .15s; }
    .sam-user[open] .sam-chev { transform: rotate(180deg); }
    .sam-flow { border-top: 1px solid var(--sam-line); padding: 1rem; display: grid; gap: .6rem; }
    .sam-row { display: grid; grid-template-columns: minmax(160px, 220px) 28px 1fr; align-items: start; gap: 0 .35rem; }
    .sam-role { background: var(--cs); color: var(--c); border-radius: .4rem; padding: .35rem .65rem; font-weight: 600; font-size: .85rem; }
    .sam-caps { display: flex; flex-wrap: wrap; gap: .4rem; min-width: 0; }
    .sam-cap { border: 1px solid var(--sam-line); border-radius: .4rem; padding: .25rem .55rem; font-size: .82rem; display: grid; }
    .sam-toolbar { position: sticky; top: 0; z-index: 5; background: var(--bs-body-bg); }
    @media (max-width: 640px) {
        .sam-row { grid-template-columns: 1fr; gap: .35rem; }
        .sam-row .sam-arrow { display: none; }
        .sam-user > summary { grid-template-columns: auto 1fr; }
        .sam-meta { grid-row: auto; grid-column: 2; justify-items: start; }
    }
    @media (prefers-reduced-motion: reduce) { .sam-chev { transition: none; } }
    .sam-print-head { display: none; }
    @page { size: A4; margin: 12mm 10mm; }
    @media print {
        body, .layout-page, .content-wrapper { background: #fff !important; }
        .layout-menu, .layout-navbar, .content-footer, .menu-mobile-toggler, .layout-overlay, .drag-target, .sam-toolbar, .sam-chev, .sam-peek { display: none !important; }
        .layout-page { padding: 0 !important; margin: 0 !important; }
        .layout-container, .layout-wrapper, .container-xxl, .sam { max-width: none !important; padding: 0 !important; margin: 0 !important; }
        .sam { gap: 1rem !important; color: #111; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        .sam-print-head { display: flex; justify-content: space-between; align-items: end; border-bottom: 2px solid #222; padding-bottom: .4rem; }
        .sam .card { box-shadow: none !important; border: 1px solid #ccc; break-inside: avoid; }
        .sam-map { min-width: 0; }
        .sam .overflow-auto { overflow: visible !important; }
        .sam-user { break-inside: avoid; border-color: #bbb; }
        .sam-user > summary { cursor: default; padding: .55rem .8rem; }
        .sam-flow { padding: .6rem .8rem; }
        .sam-cap { border-color: #ccc; }
        .sam-heading { break-before: page; }
    }
</style>
@endpush

@php
    $arrow = '<svg width="26" height="12" viewBox="0 0 28 12" aria-hidden="true"><path d="M27 6H3M8 1L2 6l6 5" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg>';
    $shortRole = fn (string $role) => preg_replace('/^[^-]+ - /u', '', $role);
    $migration = [
        ['sup', 'owner / admin', 'مدير نظام', 'is_super_admin', 'كل الشاشات من غير أدوار'],
        ['chr', 'chairman', 'دور واحد', 'رئيس مجلس الإدارة', 'تقارير رئيس مجلس الإدارة'],
        ['sa', 'student_affairs', 'دور لكل صلاحية قديمة', '«شئون الطلاب - …»', 'الطلاب، الحوافظ، التقارير، الطباعة'],
        ['fin', 'finance', 'دور لكل صلاحية قديمة', '«المالية - …»', 'السداد، اليوميات، الخصومات'],
        ['ctl', 'control', 'دور لكل صلاحية قديمة', '«الكنترول - …»', 'أرقام الجلوس، النتائج، التوقيعات'],
        ['adv', 'academic_advising', 'بوابة المرشد', 'academic_advisors', 'مراجعة وتأكيد تسجيل الطلاب'],
    ];
    $advisorCaps = [['label' => 'لوحة المرشد', 'code' => '/advisor'], ['label' => 'مراجعة وتأكيد تسجيل المواد', 'code' => 'advisor.course-registrations'], ['label' => 'سجلات التسجيل', 'code' => 'advisor.registration-records']];
@endphp

@section('content')
<div class="sam container-xxl flex-grow-1 container-p-y d-grid gap-4">

    <div class="sam-print-head">
        <span class="fw-semibold">معاهد أبوقير العليا · نظام الساعات المعتمدة</span>
        <span class="small">تاريخ الطباعة: {{ now()->format('Y-m-d H:i') }}</span>
    </div>

    <div>
        <h4 class="mb-1">خريطة صلاحيات الموظفين</h4>
        <p class="text-body-secondary mb-2">كل حساب في النظام: بيدخل بإيه، الأدوار اللي معاه، والشاشات والإجراءات اللي كل دور بيفتحها. الصفحة بتتحدث لوحدها من الأدوار والصلاحيات الحالية.</p>
        <div class="d-flex flex-wrap gap-3 small text-body-secondary">
            <span><b class="text-body">{{ $accounts->count() }}</b> حساب</span>
            <span><b class="text-body">{{ $staffCount }}</b> في لوحة الإدارة</span>
            <span><b class="text-body">{{ $advisorCount }}</b> مرشد أكاديمي</span>
            <span><b class="text-body">{{ $roles->count() }}</b> دور</span>
        </div>
    </div>

    <div class="card">
        <div class="card-header pb-2"><h5 class="mb-0">مسار الترحيل من النظام القديم (chs)</h5></div>
        <div class="card-body">
            <div class="overflow-auto">
                <div class="sam-map">
                    <div class="sam-colhead">الدور في chs</div><div></div><div class="sam-colhead">بيتحول إلى</div><div></div><div class="sam-colhead">بيفتح</div>
                    @foreach ($migration as [$d, $old, $kind, $target, $opens])
                        <div class="sam-node dept" data-d="{{ $d }}"><code class="sam-code fw-semibold">{{ $old }}</code><small>{{ $specializationCounts[$d] ?? 0 }} حساب</small></div>
                        <div class="sam-arrow">{!! $arrow !!}</div>
                        <div class="sam-node"><span class="fw-semibold">{{ $kind }}</span><small>{{ $target }}</small></div>
                        <div class="sam-arrow">{!! $arrow !!}</div>
                        <div class="sam-node"><span class="fw-semibold">{{ $opens }}</span></div>
                    @endforeach
                </div>
            </div>
            <p class="small text-body-secondary mt-3 mb-0">كلمات السر اتنقلت زي ما هي. لوحة الإدارة بتدخّل بالإيميل، وبوابة المرشد بتدخّل بالـ username. الطلاب ليهم بوابة الطالب وجدول منفصل. كل دور فيه كمان الصفحة الرئيسية (<code class="sam-code">dashboard.view</code>).</p>
        </div>
    </div>

    <div class="d-grid gap-3">
        <h5 class="mb-0 sam-heading">فلو كل موظف</h5>
        <div class="sam-toolbar d-flex flex-wrap gap-2 align-items-center py-2" role="toolbar" aria-label="تصفية">
            <div class="d-flex flex-wrap gap-2" id="sam-filters">
                <button type="button" class="btn btn-sm btn-dark rounded-pill" data-k="all">الكل {{ $accounts->count() }}</button>
                @foreach ($specializations as $key => $label)
                    @if ($specializationCounts[$key] ?? 0)
                        <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill" data-k="{{ $key }}">{{ $label }} {{ $specializationCounts[$key] }}</button>
                    @endif
                @endforeach
            </div>
            <input id="sam-q" type="search" class="form-control form-control-sm flex-grow-1" style="min-width: 0; flex-basis: 200px" placeholder="ابحث بالاسم أو الإيميل أو الـ username" aria-label="بحث">
            <button type="button" class="btn btn-sm btn-outline-primary" id="sam-toggle">فتح الكل</button>
            <button type="button" class="btn btn-sm btn-primary" id="sam-print">
                <i class="icon-base ti tabler-printer me-1"></i> طباعة
            </button>
        </div>

        <div class="d-grid gap-2" id="sam-users">
            @foreach ($accounts as $account)
                @php
                    $dept = $account['specialization'];
                    $initial = mb_substr(trim(preg_replace('/^(م\/|د\/|أ\.د\.|ا\.)\s*/u', '', $account['name'])), 0, 1);
                    $hay = mb_strtolower($account['name'].' '.$account['login'].' '.$specializations[$dept]);
                @endphp
                <details class="sam-user" data-d="{{ $dept }}" data-hay="{{ $hay }}" @if ($printMode) open @endif>
                    <summary>
                        <span class="sam-avatar" aria-hidden="true">{{ $initial }}</span>
                        <span class="fw-semibold">{{ $account['name'] }}</span>
                        <span class="sam-meta">
                            <span class="sam-badge">{{ $specializations[$dept] }}</span>
                            <span>
                                @if ($dept === 'sup') كل الصلاحيات
                                @elseif ($dept === 'adv') بوابة المرشد
                                @else {{ count($account['roles']) }} {{ count($account['roles']) >= 3 && count($account['roles']) <= 10 ? 'أدوار' : 'دور' }}
                                @endif
                                <span class="sam-chev">▾</span>
                            </span>
                        </span>
                        <span class="sam-login">
                            {{ $dept === 'adv' ? 'username' : 'الإيميل' }}: <code class="sam-code">{{ $account['login'] }}</code>
                            @if ($dept === 'adv' && ! ($account['is_active'] ?? true)) · <span class="text-danger">موقوف</span> @endif
                        </span>
                        @if ($account['roles'])
                            <span class="sam-peek">
                                @foreach ($account['roles'] as $role)<span>{{ $shortRole($role) }}</span>@endforeach
                            </span>
                        @endif
                    </summary>
                    <div class="sam-flow overflow-auto">
                        @if ($dept === 'sup')
                            <div class="sam-row">
                                <div class="sam-role">مدير نظام</div><div class="sam-arrow pt-1">{!! $arrow !!}</div>
                                <div class="sam-caps"><div class="sam-cap"><span>كل الشاشات والإجراءات</span><code class="sam-code">is_super_admin</code></div></div>
                            </div>
                        @elseif ($dept === 'adv')
                            <div class="sam-row">
                                <div class="sam-role">مرشد أكاديمي</div><div class="sam-arrow pt-1">{!! $arrow !!}</div>
                                <div class="sam-caps">
                                    @foreach ($advisorCaps as $cap)<div class="sam-cap"><span>{{ $cap['label'] }}</span><code class="sam-code">{{ $cap['code'] }}</code></div>@endforeach
                                </div>
                            </div>
                        @elseif ($account['roles'] === [])
                            <p class="text-body-secondary small mb-0">الحساب ده مالوش أدوار، فمش هيفتح أي شاشة.</p>
                        @else
                            @foreach ($account['roles'] as $role)
                                <div class="sam-row">
                                    <div class="sam-role">{{ $shortRole($role) }}</div><div class="sam-arrow pt-1">{!! $arrow !!}</div>
                                    <div class="sam-caps">
                                        @foreach ($roles[$role]['items'] ?? [] as $cap)
                                            <div class="sam-cap"><span>{{ $cap['label'] }}</span><code class="sam-code">{{ $cap['code'] }}</code></div>
                                        @endforeach
                                        @if (($roles[$role]['parts'] ?? 0) > 0)
                                            <div class="sam-cap text-body-secondary"><span>+ {{ $roles[$role]['parts'] }} عمود / قسم في الصفحة</span></div>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        @endif

                        @if ($account['unmapped'])
                            <div class="alert alert-warning py-2 px-3 mb-0 small">كانت معاه في chs ومالهاش شاشة تقابلها في النظام الجديد: {{ implode('، ', $account['unmapped']) }}</div>
                        @endif
                    </div>
                </details>
            @endforeach
            <p class="text-center text-body-secondary py-4 mb-0" id="sam-none" hidden>مفيش حساب بالاسم ده.</p>
        </div>
    </div>
</div>
@endsection

@push('page-scripts')
<script>
    (() => {
        const filters = document.getElementById('sam-filters');
        const search = document.getElementById('sam-q');
        const cards = [...document.querySelectorAll('.sam-user')];
        let dept = 'all';

        const apply = () => {
            const q = search.value.trim().toLowerCase();
            let shown = 0;
            cards.forEach(card => {
                const ok = (dept === 'all' || card.dataset.d === dept) && (!q || card.dataset.hay.includes(q));
                card.hidden = !ok;
                shown += ok ? 1 : 0;
            });
            document.getElementById('sam-none').hidden = shown !== 0;
        };

        filters.addEventListener('click', event => {
            const button = event.target.closest('button');
            if (!button) { return; }
            dept = button.dataset.k;
            filters.querySelectorAll('button').forEach(b => {
                b.classList.toggle('btn-dark', b === button);
                b.classList.toggle('btn-outline-secondary', b !== button);
            });
            apply();
        });
        search.addEventListener('input', apply);

        const toggle = document.getElementById('sam-toggle');
        toggle.addEventListener('click', () => {
            const visible = cards.filter(c => !c.hidden);
            const openAll = visible.some(c => !c.open);
            visible.forEach(c => { c.open = openAll; });
            toggle.textContent = openAll ? 'قفل الكل' : 'فتح الكل';
        });

        let openedForPrint = [];
        const openForPrint = () => {
            openedForPrint = cards.filter(c => !c.hidden && !c.open);
            openedForPrint.forEach(c => { c.open = true; });
        };
        const restoreAfterPrint = () => {
            openedForPrint.forEach(c => { c.open = false; });
            openedForPrint = [];
        };
        window.addEventListener('beforeprint', openForPrint);
        window.addEventListener('afterprint', restoreAfterPrint);
        document.getElementById('sam-print').addEventListener('click', () => {
            openForPrint();
            window.print();
        });
    })();
</script>
@endpush
