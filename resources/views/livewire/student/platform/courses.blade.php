<div>
    <div class="pf-page-head">
        <div>
            <h1>موادي</h1>
            <p>{{ $term ? $term->label() : 'لا يوجد ترم دراسي مفعّل حاليًا' }}</p>
        </div>
        @if($terms->count() > 1)
            <div class="d-flex align-items-center gap-2">
                <label for="termSwitcher" class="text-muted small text-nowrap">الترم:</label>
                <select id="termSwitcher" wire:model.live="termKey" class="form-select" style="min-width: 13rem">
                    @foreach($terms as $option)
                        <option value="{{ $option->key() }}" @selected($term && $option->equals($term))>{{ $option->label() }}{{ $loop->first && $isCurrent ? ' (الحالي)' : '' }}</option>
                    @endforeach
                </select>
            </div>
        @endif
    </div>

    @if($term && ! $isCurrent)
        <div class="alert alert-info d-flex align-items-center gap-2 mb-4">
            <i class="ti tabler-archive fs-4"></i>
            <span>أنت تتصفح أرشيف {{ $term->label() }} — المحتوى متاح للمذاكرة فقط.</span>
        </div>
    @endif

    <div wire:loading.flex wire:target="termKey" class="pf-course-grid" style="display: none">
        @foreach(range(1, 3) as $placeholder)
            <div class="pf-card" style="height: 15rem"><div class="pf-skeleton h-100"></div></div>
        @endforeach
    </div>

    <div wire:loading.remove wire:target="termKey">
        @if($cards->isEmpty())
            <div class="pf-card">
                <div class="pf-empty">
                    <div class="pf-empty__icon"><i class="ti tabler-books-off"></i></div>
                    @if($isCurrent && $registrationStatus === \App\Enums\RegistrationStatus::PENDING)
                        <h3>تسجيلك قيد المراجعة</h3>
                        <p>ستظهر موادك هنا تلقائيًا فور اعتماد تسجيل المقررات من الإرشاد الأكاديمي والشؤون المالية.</p>
                        <a href="{{ route('student.registration-records.index') }}" class="btn btn-primary mt-3">متابعة حالة التسجيل</a>
                    @elseif($isCurrent && $registrationStatus === null)
                        <h3>لم تسجّل مواد هذا الترم بعد</h3>
                        <p>سجّل مقرراتك أولًا، وبعد اعتماد التسجيل ستجد هنا محتوى كل مادة وامتحاناتها.</p>
                        <a href="{{ route('student.course-registrations.index') }}" class="btn btn-primary mt-3">تسجيل المقررات</a>
                    @else
                        <h3>لا توجد مواد</h3>
                        <p>لا توجد مواد معتمدة في هذا الترم.</p>
                    @endif
                </div>
            </div>
        @else
            <div class="pf-course-grid">
                @foreach($cards as $card)
                    @php($course = $card['course'])
                    <a href="{{ route('student.courses.show', [$course->id, 'term' => $term->key()]) }}" class="pf-course" wire:key="course-card-{{ $course->id }}" style="--course-color: {{ \App\Support\CourseColor::for($course->code) }}">
                        @if($card['new_count'] > 0)
                            <span class="pf-new-dot">{{ $card['new_count'] }} جديد</span>
                        @endif
                        <div class="pf-course__band">
                            <span class="pf-course__code">{{ $course->code }}</span>
                            <i class="ti tabler-book-2 fs-3 opacity-75"></i>
                        </div>
                        <div class="pf-course__body">
                            <h2 class="pf-course__name">{{ $course->name }}</h2>
                            <div class="pf-course__meta">
                                <span class="pf-chip pf-chip--muted"><i class="ti tabler-clock-hour-3"></i> {{ $course->hours }} ساعات</span>
                                <span class="pf-chip"><i class="ti tabler-file-type-pdf"></i> {{ $card['materials_count'] }} ملف</span>
                                @if($card['next_exam'])
                                    <span class="pf-chip {{ $card['next_exam']->isOpen() ? 'pf-chip--danger' : 'pf-chip--gold' }}">
                                        <i class="ti tabler-checklist"></i> {{ $card['next_exam']->isOpen() ? 'امتحان متاح الآن' : 'امتحان قادم' }}
                                    </span>
                                @endif
                            </div>
                            <div class="pf-course__foot">
                                <span class="text-truncate">
                                    <i class="ti tabler-user"></i>
                                    {{ $card['instructors']->map->displayName()->implode('، ') ?: 'لم يُحدد الدكتور بعد' }}
                                </span>
                                <i class="ti tabler-chevron-left"></i>
                            </div>
                        </div>
                    </a>
                @endforeach
            </div>
        @endif
    </div>
</div>
