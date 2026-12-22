<div>
    <div class="pf-page-head">
        <div>
            <h1>المرشد الأكاديمي</h1>
            <p>{{ $advisor ? 'تواصل مع مرشدك الأكاديمي مباشرةً: رسائل، صور، ملفات ورسائل صوتية.' : 'لم يتم تعيين مرشد أكاديمي لك بعد.' }}</p>
        </div>
    </div>

    @if($advisor)
        <div class="card chat-card">
            <div class="card-header d-flex align-items-center gap-3 py-3 border-bottom">
                <div class="avatar">
                    <span class="avatar-initial rounded-circle bg-label-primary"><i class="ti tabler-user-star"></i></span>
                </div>
                <div class="min-w-0">
                    <h6 class="mb-0 text-truncate">{{ $advisor->name }}</h6>
                    <small class="text-muted">المرشد الأكاديمي</small>
                </div>
            </div>

            @include('partials.chat.thread', ['emptyText' => 'ابدأ المحادثة مع مرشدك الأكاديمي — اكتب سؤالك أو أرسل ملفًا أو رسالة صوتية.'])
        </div>
    @else
        <div class="card">
            <div class="card-body text-center py-5">
                <i class="ti tabler-user-question display-6 text-muted"></i>
                <p class="mt-3 mb-0 text-muted">عند تعيين مرشد أكاديمي لك ستتمكن من مراسلته من هنا.</p>
            </div>
        </div>
    @endif

    <style>
        .chat-card { display: flex; flex-direction: column; height: calc(100dvh - var(--pf-topbar-h, 4rem) - 13rem); min-height: 420px; overflow: hidden; }
        @media (max-width: 767.98px) { .chat-card { height: calc(100dvh - var(--pf-topbar-h, 4rem) - 12rem); } }
    </style>
</div>
