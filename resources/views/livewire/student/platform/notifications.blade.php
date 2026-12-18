<div>
    <div class="pf-page-head">
        <div>
            <h1>الإشعارات</h1>
            <p>{{ $unreadCount > 0 ? "لديك {$unreadCount} إشعار غير مقروء" : 'كل إشعاراتك مقروءة' }}</p>
        </div>
        @if($unreadCount > 0)
            <button type="button" class="btn btn-label-primary" wire:click="markAllRead"><i class="ti tabler-checks"></i> تعليم الكل كمقروء</button>
        @endif
    </div>

    <div class="row g-4">
        <div class="col-lg-8">
            <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
                <button type="button" class="btn btn-sm rounded-pill {{ $category === '' ? 'btn-primary' : 'btn-label-secondary' }}" wire:click="$set('category', '')">الكل</button>
                @foreach($filterCategories as $type)
                    <button type="button" class="btn btn-sm rounded-pill {{ $category === $type->value ? 'btn-primary' : 'btn-label-secondary' }}" wire:click="$set('category', '{{ $type->value }}')">
                        <i class="ti {{ $type->icon() }}"></i> {{ $type->label() }}
                    </button>
                @endforeach
                <div class="form-check form-switch ms-auto mb-0">
                    <input class="form-check-input" type="checkbox" id="unreadOnly" wire:model.live="unreadOnly">
                    <label class="form-check-label small" for="unreadOnly">غير المقروء فقط</label>
                </div>
            </div>

            <div class="pf-card">
                @forelse($notifications as $notification)
                    @php($type = \App\Enums\StudentNotificationCategory::tryFrom($notification->data['category'] ?? '') ?? \App\Enums\StudentNotificationCategory::ANNOUNCEMENTS)
                    <div class="pf-notice pf-notice--row {{ $notification->read_at ? '' : 'is-unread' }}" wire:key="notification-{{ $notification->id }}">
                        <span class="pf-notice__icon bg-label-{{ $type->color() }}"><i class="ti {{ $type->icon() }}"></i></span>
                        <a href="{{ route('student.notifications.open', $notification->id) }}" class="pf-notice__text">
                            <strong>{{ $notification->data['title'] ?? '' }}</strong>
                            <small style="white-space: pre-line">{{ $notification->data['body'] ?? '' }}</small>
                            <time title="{{ arDate($notification->created_at) }}">{{ $type->label() }} · {{ $notification->created_at->locale('ar')->diffForHumans() }}</time>
                        </a>
                        <div class="dropdown">
                            <button class="btn btn-icon btn-sm btn-text-secondary rounded-pill" type="button" data-bs-toggle="dropdown" aria-label="خيارات"><i class="ti tabler-dots-vertical"></i></button>
                            <ul class="dropdown-menu dropdown-menu-end">
                                @unless($notification->read_at)
                                    <li><button type="button" class="dropdown-item" wire:click="markRead('{{ $notification->id }}')"><i class="ti tabler-check"></i> تعليم كمقروء</button></li>
                                @endunless
                                <li><button type="button" class="dropdown-item text-danger" wire:click="delete('{{ $notification->id }}')"><i class="ti tabler-trash"></i> حذف</button></li>
                            </ul>
                        </div>
                    </div>
                @empty
                    <div class="pf-empty">
                        <div class="pf-empty__icon"><i class="ti tabler-bell-off"></i></div>
                        <h3>لا توجد إشعارات</h3>
                        <p>{{ $category !== '' || $unreadOnly ? 'لا توجد إشعارات بهذا التصنيف.' : 'هنا ستجد مواعيد الامتحانات، المحتوى الجديد، والإعلانات.' }}</p>
                    </div>
                @endforelse
                @if($notifications->hasPages())
                    <div class="pf-card__body border-top">{{ $notifications->links() }}</div>
                @endif
            </div>
        </div>

        <aside class="col-lg-4">
            <div class="pf-card" style="position: sticky; top: 5.5rem">
                <div class="pf-card__head"><h2><i class="ti tabler-settings"></i> إعدادات الإشعارات</h2></div>
                <div class="pf-card__body d-grid gap-3">
                    @include('livewire.student.platform.partials.push-prompt')
                    <div>
                        <p class="small text-muted mb-2">إشعارات الجهاز حسب النوع (الإشعارات داخل المنصة تصلك دائمًا):</p>
                        <div class="d-grid gap-2">
                            @foreach($categories as $type)
                                <label class="d-flex align-items-start gap-2 border rounded-3 p-2 cursor-pointer" for="push-{{ $type->value }}" wire:key="pref-{{ $type->value }}">
                                    <i class="ti {{ $type->icon() }} fs-5 text-{{ $type->color() }} mt-1"></i>
                                    <span class="flex-grow-1">
                                        <span class="fw-medium d-block">{{ $type->label() }}</span>
                                        <small class="text-muted">{{ $type->description() }}</small>
                                    </span>
                                    <span class="form-check form-switch mb-0">
                                        <input class="form-check-input" type="checkbox" id="push-{{ $type->value }}" @checked($student->wantsPushFor($type)) wire:click="togglePush('{{ $type->value }}')">
                                    </span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        </aside>
    </div>
</div>
