{{--
    Mobile bottom tab bar + "more" sheet.
    @param array $tabs  up to 4 [['label','icon','url','active']]
    @param array $moreItems [['label','icon','url','active', 'target'?]]
    @param string $logoutUrl
--}}
@php($moreActive = collect($moreItems)->contains(fn ($item) => $item['active']))
<nav class="pf-bottomnav pf-no-print" aria-label="التنقل السريع" style="grid-template-columns: repeat({{ count($tabs) + 1 }}, 1fr)">
    @foreach($tabs as $tab)
        <a href="{{ $tab['url'] }}" class="pf-bottomnav__item {{ $tab['active'] ? 'active' : '' }}" @if($tab['active']) aria-current="page" @endif>
            <i class="ti {{ $tab['icon'] }}"></i>
            <span>{{ $tab['label'] }}</span>
        </a>
    @endforeach
    <button type="button" class="pf-bottomnav__item {{ $moreActive ? 'active' : '' }}" data-bs-toggle="offcanvas" data-bs-target="#pfMoreSheet" aria-controls="pfMoreSheet">
        <i class="ti tabler-dots-circle-horizontal"></i>
        <span>المزيد</span>
    </button>
</nav>

<div class="offcanvas offcanvas-bottom pf-no-print" tabindex="-1" id="pfMoreSheet" aria-labelledby="pfMoreSheetLabel" style="height: auto; max-height: 85vh; border-radius: 1.25rem 1.25rem 0 0;">
    <div class="offcanvas-header pb-2">
        <h5 class="offcanvas-title fw-bold" id="pfMoreSheetLabel">المزيد</h5>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="إغلاق"></button>
    </div>
    <div class="offcanvas-body pt-0" style="padding-bottom: calc(1rem + env(safe-area-inset-bottom))">
        <div class="list-group list-group-flush">
            @foreach($moreItems as $item)
                <a href="{{ $item['url'] }}" @if(! empty($item['target'])) target="{{ $item['target'] }}" @endif
                   class="list-group-item list-group-item-action d-flex align-items-center gap-3 py-3 {{ $item['active'] ? 'active' : '' }}">
                    <i class="ti {{ $item['icon'] }} fs-4"></i> <span class="fw-semibold">{{ $item['label'] }}</span>
                </a>
            @endforeach
            <form method="POST" action="{{ $logoutUrl }}" class="list-group-item p-0">
                @csrf
                <button type="submit" class="btn w-100 text-start d-flex align-items-center gap-3 py-3 px-4 text-danger rounded-0"><i class="ti tabler-logout fs-4"></i> <span class="fw-semibold">تسجيل الخروج</span></button>
            </form>
        </div>
    </div>
</div>
