@php
    $questionsPayload = $items->map(fn ($item) => [
        'id' => $item->id,
        'body' => $item->body(),
        'options' => collect($item->options())->map(fn ($option) => ['id' => (int) $option['id'], 'body' => $option['body']])->values(),
    ])->values();
    $answersPayload = $items->mapWithKeys(fn ($item) => [$item->id => $item->selected_option_id])->all();
    $flagsPayload = $items->mapWithKeys(fn ($item) => [$item->id => (bool) $item->flagged])->all();
    $watermarkSvg = '<svg xmlns="http://www.w3.org/2000/svg" width="340" height="190"><g transform="rotate(-22 170 95)" font-family="Tahoma, Arial, sans-serif" text-anchor="middle" fill="#144935" fill-opacity="0.08">'
        .'<text x="170" y="92" font-size="17" font-weight="700">'.e($student->name).'</text>'
        .'<text x="170" y="116" font-size="13" direction="ltr">'.e($student->username.' · #'.$attempt->id.' · '.$attempt->started_at->format('Y-m-d H:i')).'</text>'
        .'</g></svg>';
@endphp
<div class="pf-exam" x-data="examRoom({
        remaining: {{ $remaining }},
        questions: @js($questionsPayload),
        answers: @js((object) $answersPayload),
        flags: @js((object) $flagsPayload),
        locked: @js(! $ownsDevice),
        violations: {{ (int) $attempt->focus_lost_count }},
        limit: @js($exam->max_violations),
        requireFullscreen: @js($exam->require_fullscreen),
        storageKey: 'exam-{{ $attempt->id }}-current',
    })" :class="{ 'is-shielded': shield }" x-cloak>
    <style>
        [x-cloak] { display: none !important; }
        .pf-exam { min-height: 100vh; display: flex; flex-direction: column; }
        .pfx-head { position: sticky; top: 0; z-index: 30; background: var(--pf-green-dark); color: #fff; box-shadow: 0 2px 12px rgba(0,0,0,.2); }
        .pfx-head__inner { display: flex; align-items: center; gap: .75rem; min-height: 4rem; }
        .pfx-head__title { flex: 1; min-width: 0; }
        .pfx-head__title strong { display: block; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .pfx-head__title small { color: rgba(255,255,255,.7); }
        .pfx-timer { display: inline-flex; align-items: center; gap: .4rem; font-weight: 700; font-size: 1.15rem; padding: .4rem .9rem; border-radius: 999px; background: rgba(255,255,255,.12); direction: ltr; font-variant-numeric: tabular-nums; }
        .pfx-timer.is-warning { background: #f59e0b; color: #1f1300; }
        .pfx-timer.is-danger { background: #dc2626; color: #fff; animation: pfx-pulse 1s infinite; }
        @keyframes pfx-pulse { 50% { opacity: .75; } }
        .pfx-progress { height: 4px; background: rgba(255,255,255,.15); }
        .pfx-progress > div { height: 100%; background: linear-gradient(90deg, #ffd700, var(--pf-gold)); transition: width .3s; }
        .pfx-main { flex: 1; padding: 1.25rem 0 7rem; }
        .pfx-question { position: relative; overflow: hidden; }
        .pfx-watermark { position: fixed; inset: 0; z-index: 40; pointer-events: none; background-image: url("data:image/svg+xml;base64,{{ base64_encode($watermarkSvg) }}"); background-repeat: repeat; }
        .pfx-shield { position: fixed; inset: 0; z-index: 60; background: var(--pf-green-dark); color: #fff; display: flex; align-items: center; justify-content: center; padding: 1.5rem; text-align: center; }
        .pfx-shield__box { max-width: 32rem; }
        .pfx-shield__icon { width: 4.5rem; height: 4.5rem; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; font-size: 2.2rem; background: rgba(255,255,255,.12); margin-bottom: 1rem; }
        .pfx-shield__icon.is-danger { background: #dc2626; }
        .pfx-shield h3 { color: #fff; font-weight: 700; }
        .pfx-shield p { color: rgba(255,255,255,.8); line-height: 1.9; }
        .pf-exam.is-shielded .pfx-head, .pf-exam.is-shielded .pfx-main, .pf-exam.is-shielded .pfx-foot { visibility: hidden; }
        .pfx-qnum { color: var(--pf-gold); font-weight: 700; font-size: .9rem; }
        .pfx-qbody { font-size: 1.15rem; font-weight: 700; line-height: 1.9; white-space: pre-line; overflow-wrap: anywhere; }
        .pfx-option { display: flex; align-items: center; gap: .85rem; width: 100%; text-align: start; padding: .95rem 1rem; border: 2px solid var(--pf-border); border-radius: .9rem; background: #fff; font-size: 1rem; transition: border-color .15s, background .15s; min-height: 3.5rem; }
        .pfx-option:hover { border-color: color-mix(in srgb, var(--pf-green) 40%, #fff); }
        .pfx-option.is-selected { border-color: var(--pf-green); background: var(--pf-green-soft); }
        .pfx-option__mark { width: 1.9rem; height: 1.9rem; border-radius: 50%; border: 2px solid #c9cec9; display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0; font-weight: 700; font-size: .85rem; color: var(--pf-muted); }
        .pfx-option.is-selected .pfx-option__mark { background: var(--pf-green); border-color: var(--pf-green); color: #fff; }
        .pfx-option span:last-child { overflow-wrap: anywhere; }
        .pfx-nav { display: grid; grid-template-columns: repeat(auto-fill, minmax(2.6rem, 1fr)); gap: .45rem; }
        .pfx-nav button { height: 2.6rem; border-radius: .6rem; border: 1.5px solid var(--pf-border); background: #fff; font-weight: 700; color: var(--pf-muted); position: relative; }
        .pfx-nav button.is-answered { background: var(--pf-green); border-color: var(--pf-green); color: #fff; }
        .pfx-nav button.is-current { box-shadow: 0 0 0 3px rgba(218,165,32,.55); }
        .pfx-nav button.is-flagged::after { content: ""; position: absolute; top: -4px; inset-inline-end: -4px; width: .7rem; height: .7rem; border-radius: 50%; background: var(--pf-gold); border: 2px solid #fff; }
        .pfx-foot { position: fixed; bottom: 0; inset-inline: 0; z-index: 30; background: rgba(255,255,255,.97); backdrop-filter: blur(8px); border-top: 1px solid var(--pf-border); padding: .65rem 0 calc(.65rem + env(safe-area-inset-bottom)); }
        .pfx-legend span { display: inline-flex; align-items: center; gap: .3rem; font-size: .78rem; color: var(--pf-muted); }
        .pfx-legend i { width: .8rem; height: .8rem; border-radius: .25rem; display: inline-block; }
        @media (min-width: 992px) { .pfx-foot { display: none; } .pfx-main { padding-bottom: 2rem; } }
        @media (max-width: 991.98px) { .pfx-side { display: none; } }
        @media print { body * { display: none !important; } }
    </style>

    <div class="pfx-watermark" aria-hidden="true"></div>

    <div class="pfx-shield" x-show="shield" role="alertdialog" aria-modal="true" @click="shield === 'blurred' && resume()">
        <div class="pfx-shield__box">
            <template x-if="shield === 'fullscreen'">
                <div>
                    <div class="pfx-shield__icon"><i class="ti tabler-arrows-maximize"></i></div>
                    <h3>الامتحان يعمل في وضع ملء الشاشة</h3>
                    <p>لن تظهر الأسئلة إلا في وضع ملء الشاشة. الخروج من الصفحة أو التبديل لتطبيق آخر يُسجَّل كمخالفة.</p>
                    <button type="button" class="btn btn-gold btn-lg mt-2" @click="resume()"><i class="ti tabler-arrows-maximize"></i> متابعة الامتحان</button>
                </div>
            </template>
            <template x-if="shield === 'away'">
                <div>
                    <div class="pfx-shield__icon is-danger"><i class="ti tabler-alert-triangle"></i></div>
                    <h3>تم تسجيل خروجك من صفحة الامتحان</h3>
                    <p x-text="warningText"></p>
                    <button type="button" class="btn btn-gold btn-lg mt-2" @click="resume()"><i class="ti tabler-arrow-back-up"></i> الرجوع للامتحان</button>
                </div>
            </template>
            <template x-if="shield === 'blurred'">
                <div>
                    <div class="pfx-shield__icon"><i class="ti tabler-eye-off"></i></div>
                    <h3>الأسئلة مخفية</h3>
                    <p>اضغط في أي مكان للرجوع إلى الامتحان. البقاء خارج نافذة الامتحان يُسجَّل كمخالفة.</p>
                </div>
            </template>
        </div>
    </div>

    <header class="pfx-head">
        <div class="pf-container pfx-head__inner">
            <img src="{{ asset('images/logo-icon.png') }}" alt="" style="height: 2.2rem">
            <div class="pfx-head__title">
                <strong>{{ $exam->title }}</strong>
                <small>{{ $exam->course?->name }}</small>
            </div>
            <div class="pfx-timer" :class="{ 'is-warning': left <= 300 && left > 60, 'is-danger': left <= 60 }" role="timer" aria-live="off">
                <i class="ti tabler-clock"></i> <span x-text="clock"></span>
            </div>
        </div>
        <div class="pfx-progress"><div :style="`width: ${answeredCount / questions.length * 100}%`"></div></div>
    </header>

    <main class="pfx-main">
        <div class="pf-container">
            <template x-if="locked">
                <div class="pf-card mb-3">
                    <div class="pf-empty">
                        <div class="pf-empty__icon" style="background:#fdecec;color:#c62828"><i class="ti tabler-devices-off"></i></div>
                        <h3>الامتحان مفتوح على جهاز أو متصفح آخر</h3>
                        <p>لا يمكن حل الامتحان من مكانين في نفس الوقت. يمكنك المتابعة هنا وسيتوقف الجهاز الآخر (الوقت مستمر ولا يتوقف).</p>
                        <button class="btn btn-primary mt-3" wire:click="continueHere" wire:loading.attr="disabled">متابعة الامتحان على هذا الجهاز</button>
                    </div>
                </div>
            </template>

            <div class="row g-4" x-show="!locked">
                <div class="col-lg-8">
                    <template x-for="(question, index) in questions" :key="question.id">
                        <section class="pf-card pfx-question" x-show="current === index">
                            <div class="pf-card__body">
                                <div class="d-flex align-items-center justify-content-between mb-2">
                                    <span class="pfx-qnum">السؤال <span x-text="index + 1"></span> من <span x-text="questions.length"></span></span>
                                    <button type="button" class="btn btn-sm" :class="flags[question.id] ? 'btn-warning' : 'btn-label-secondary'" @click="toggleFlag(question.id)">
                                        <i class="ti" :class="flags[question.id] ? 'tabler-flag-filled' : 'tabler-flag'"></i>
                                        <span x-text="flags[question.id] ? 'معلّم للمراجعة' : 'علّم للمراجعة'"></span>
                                    </button>
                                </div>
                                <p class="pfx-qbody mb-4" x-text="question.body"></p>
                                <div class="d-grid gap-2" role="radiogroup">
                                    <template x-for="(option, optionIndex) in question.options" :key="option.id">
                                        <button type="button" class="pfx-option" role="radio" :aria-checked="answers[question.id] === option.id"
                                                :class="{ 'is-selected': answers[question.id] === option.id }" @click="choose(question.id, option.id)">
                                            <span class="pfx-option__mark" x-text="letters[optionIndex] ?? (optionIndex + 1)"></span>
                                            <span x-text="option.body"></span>
                                        </button>
                                    </template>
                                </div>
                                <div class="d-flex align-items-center justify-content-between mt-3 small">
                                    <button type="button" class="btn btn-link btn-sm text-muted p-0" x-show="answers[question.id]" @click="choose(question.id, null)"><i class="ti tabler-eraser"></i> مسح الإجابة</button>
                                    <span class="ms-auto" :class="pending[question.id] !== undefined ? 'text-warning' : 'text-success'" x-show="answers[question.id] || pending[question.id] !== undefined">
                                        <template x-if="pending[question.id] !== undefined"><span><span class="spinner-border spinner-border-sm"></span> جاري الحفظ...</span></template>
                                        <template x-if="pending[question.id] === undefined"><span><i class="ti tabler-cloud-check"></i> تم الحفظ</span></template>
                                    </span>
                                </div>
                            </div>
                        </section>
                    </template>

                    <div class="d-none d-lg-flex justify-content-between mt-3">
                        <button type="button" class="btn btn-label-secondary btn-icon-text" @click="go(current - 1)" :disabled="current === 0"><i class="ti tabler-arrow-right"></i> السابق</button>
                        <button type="button" class="btn btn-primary btn-icon-text" @click="go(current + 1)" x-show="current < questions.length - 1">التالي <i class="ti tabler-arrow-left"></i></button>
                        <button type="button" class="btn btn-gold btn-icon-text" @click="confirmSubmit()" x-show="current === questions.length - 1"><i class="ti tabler-send"></i> تسليم الامتحان</button>
                    </div>
                </div>

                <aside class="col-lg-4 pfx-side">
                    <div class="pf-card" style="position: sticky; top: 5.5rem">
                        <div class="pf-card__head">
                            <h2><i class="ti tabler-layout-grid"></i> الأسئلة</h2>
                            <span class="small text-muted"><span x-text="answeredCount"></span> / <span x-text="questions.length"></span> مجاب</span>
                        </div>
                        <div class="pf-card__body">
                            <div class="pfx-nav mb-3">
                                <template x-for="(question, index) in questions" :key="'nav-' + question.id">
                                    <button type="button" @click="go(index)" x-text="index + 1"
                                            :class="{ 'is-answered': answers[question.id], 'is-current': current === index, 'is-flagged': flags[question.id] }"></button>
                                </template>
                            </div>
                            <div class="pfx-legend d-flex flex-wrap gap-3 mb-3">
                                <span><i style="background: var(--pf-green)"></i> مجاب</span>
                                <span><i style="border: 1.5px solid var(--pf-border)"></i> لم يُجب</span>
                                <span><i style="background: var(--pf-gold); border-radius: 50%"></i> للمراجعة</span>
                            </div>
                            <button type="button" class="btn btn-gold w-100 btn-icon-text justify-content-center" @click="confirmSubmit()" :disabled="submitting">
                                <i class="ti tabler-send"></i> تسليم الامتحان
                            </button>
                        </div>
                    </div>
                </aside>
            </div>
        </div>
    </main>

    <footer class="pfx-foot" x-show="!locked">
        <div class="pf-container d-flex align-items-center gap-2">
            <button type="button" class="btn btn-label-secondary btn-icon" @click="go(current - 1)" :disabled="current === 0" aria-label="السابق"><i class="ti tabler-arrow-right"></i></button>
            <button type="button" class="btn btn-label-primary flex-grow-1" data-bs-toggle="offcanvas" data-bs-target="#pfxNavSheet">
                <i class="ti tabler-layout-grid"></i> <span x-text="current + 1"></span> / <span x-text="questions.length"></span>
                <small class="opacity-75">(<span x-text="answeredCount"></span> مجاب)</small>
            </button>
            <button type="button" class="btn btn-primary btn-icon" @click="go(current + 1)" x-show="current < questions.length - 1" aria-label="التالي"><i class="ti tabler-arrow-left"></i></button>
            <button type="button" class="btn btn-gold" @click="confirmSubmit()" x-show="current === questions.length - 1" :disabled="submitting"><i class="ti tabler-send"></i> تسليم</button>
        </div>
    </footer>

    <div class="offcanvas offcanvas-bottom" tabindex="-1" id="pfxNavSheet" style="height: auto; max-height: 80vh; border-radius: 1.25rem 1.25rem 0 0;" wire:ignore.self>
        <div class="offcanvas-header pb-2">
            <h5 class="offcanvas-title fw-bold">الأسئلة (<span x-text="answeredCount"></span> / <span x-text="questions.length"></span> مجاب)</h5>
            <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="إغلاق"></button>
        </div>
        <div class="offcanvas-body pt-0" style="padding-bottom: calc(1rem + env(safe-area-inset-bottom))">
            <div class="pfx-nav mb-3">
                <template x-for="(question, index) in questions" :key="'sheet-' + question.id">
                    <button type="button" data-bs-dismiss="offcanvas" @click="go(index)" x-text="index + 1"
                            :class="{ 'is-answered': answers[question.id], 'is-current': current === index, 'is-flagged': flags[question.id] }"></button>
                </template>
            </div>
            <button type="button" class="btn btn-gold w-100" data-bs-dismiss="offcanvas" @click="confirmSubmit()"><i class="ti tabler-send"></i> تسليم الامتحان</button>
        </div>
    </div>
</div>

@push('page-scripts')
<script>
    document.addEventListener('alpine:init', () => {
        Alpine.data('examRoom', (config) => ({
            questions: config.questions,
            answers: config.answers,
            flags: config.flags,
            locked: config.locked,
            pending: {},
            current: 0,
            left: config.remaining,
            deadline: Date.now() + config.remaining * 1000,
            warned: {five: config.remaining <= 300, one: config.remaining <= 60},
            ending: false,
            submitting: false,
            violations: config.violations,
            limit: config.limit,
            shield: null,
            away: false,
            awayTimer: null,
            graceUntil: 0,
            lastCountedReport: 0,
            fullscreenFailed: false,
            letters: ['أ', 'ب', 'ج', 'د', 'هـ', 'و', 'ز', 'ح'],

            get answeredCount() {
                return this.questions.filter((question) => this.answers[question.id]).length;
            },
            get fullscreenRequired() {
                const root = document.documentElement;
                const supported = (document.fullscreenEnabled || document.webkitFullscreenEnabled) && (root.requestFullscreen || root.webkitRequestFullscreen);
                return config.requireFullscreen && Boolean(supported) && !this.fullscreenFailed;
            },
            get isFullscreen() {
                return Boolean(document.fullscreenElement || document.webkitFullscreenElement);
            },
            get warningText() {
                if (this.limit) {
                    return `هذه المخالفة رقم ${this.violations} من ${this.limit}. عند الوصول إلى ${this.limit} مخالفات يُسلَّم امتحانك تلقائيًا بالإجابات الحالية.`;
                }
                return `تم تسجيل ${this.violations} مخالفة وتظهر لدكتور المادة مع توقيت كل مرة.`;
            },
            get clock() {
                const hours = Math.floor(this.left / 3600);
                const minutes = Math.floor((this.left % 3600) / 60);
                const seconds = this.left % 60;
                const pad = (value) => String(value).padStart(2, '0');
                return (hours > 0 ? pad(hours) + ':' : '') + pad(minutes) + ':' + pad(seconds);
            },

            init() {
                const saved = Number(localStorage.getItem(config.storageKey));
                if (Number.isInteger(saved) && saved >= 0 && saved < this.questions.length) { this.current = saved; }

                this.tick();
                setInterval(() => this.tick(), 1000);
                setInterval(() => this.retryPending(), 5000);

                if (!this.locked && this.needsFullscreen()) { this.shield = 'fullscreen'; }

                document.addEventListener('visibilitychange', () => {
                    if (document.visibilityState === 'hidden') {
                        if (this.leave()) { this.report('tab_hidden'); }
                    } else {
                        this.resync();
                        this.comeBack();
                    }
                });
                window.addEventListener('blur', () => {
                    if (!this.leave()) { return; }
                    clearTimeout(this.awayTimer);
                    this.awayTimer = setTimeout(() => { if (!document.hasFocus()) { this.report('window_blur'); } }, 2000);
                });
                window.addEventListener('focus', () => this.comeBack());
                ['fullscreenchange', 'webkitfullscreenchange'].forEach((name) => document.addEventListener(name, () => {
                    this.graceUntil = Date.now() + 1500;
                    if (this.isFullscreen || !this.watching() || !this.fullscreenRequired) { return; }
                    if (this.shield !== 'away') { this.shield = 'fullscreen'; }
                    this.report('fullscreen_exit');
                }));
                if (window.screen && window.screen.isExtended === true && !this.locked) {
                    this.report('multiple_screens');
                    window.toast('warning', 'يبدو أنك تستخدم أكثر من شاشة — تم تسجيل ذلك وسيظهر لدكتور المادة.', {timer: 8000});
                }
                window.addEventListener('online', () => { this.resync(); this.retryPending(); });
                window.addEventListener('beforeunload', (event) => {
                    if (!this.submitting && !this.ending && Object.keys(this.pending).length > 0) {
                        event.preventDefault();
                        event.returnValue = '';
                    }
                });
                document.addEventListener('keydown', (event) => {
                    const key = event.key.toLowerCase();
                    const modifier = event.ctrlKey || event.metaKey;
                    const devtools = event.key === 'F12' || (modifier && (event.shiftKey || event.altKey) && ['KeyI', 'KeyJ', 'KeyC'].includes(event.code));
                    if (event.metaKey && event.shiftKey && ['3', '4', '5', 's'].includes(key)) {
                        event.preventDefault();
                        this.screenshotAttempt();
                        return;
                    }
                    if (devtools || (modifier && ['c', 'x', 'p', 's', 'a', 'u'].includes(key))) {
                        event.preventDefault();
                    }
                });
                document.addEventListener('keyup', (event) => {
                    if (event.key === 'PrintScreen') { this.screenshotAttempt(); }
                });
                ['copy', 'cut', 'contextmenu', 'selectstart', 'dragstart'].forEach((name) => document.addEventListener(name, (event) => event.preventDefault()));
            },

            go(index) {
                if (index < 0 || index >= this.questions.length) { return; }
                this.current = index;
                localStorage.setItem(config.storageKey, String(index));
                window.scrollTo({top: 0, behavior: 'smooth'});
            },

            tick() {
                this.left = Math.max(0, Math.round((this.deadline - Date.now()) / 1000));
                if (this.left <= 300 && !this.warned.five) {
                    this.warned.five = true;
                    window.toast('warning', 'تبقّى 5 دقائق على انتهاء الامتحان', {timer: 6000});
                }
                if (this.left <= 60 && !this.warned.one) {
                    this.warned.one = true;
                    window.toast('error', 'تبقّت دقيقة واحدة! راجع إجاباتك', {timer: 6000});
                }
                if (this.left === 0 && !this.ending) {
                    this.ending = true;
                    window.toast('info', 'انتهى الوقت — جاري تسليم إجاباتك...', {timer: 8000});
                    this.$wire.timeUp();
                }
            },

            async resync() {
                try {
                    const seconds = await this.$wire.remaining();
                    if (Number.isFinite(seconds)) {
                        this.deadline = Date.now() + seconds * 1000;
                        this.tick();
                    }
                } catch (error) { /* offline: keep local countdown */ }
            },

            async choose(questionId, optionId) {
                if (this.locked || this.ending) { return; }
                const previous = this.answers[questionId] ?? null;
                this.answers[questionId] = optionId;
                this.pending[questionId] = optionId;
                await this.save(questionId, optionId, previous);
            },

            async save(questionId, optionId, previous) {
                try {
                    const result = await this.$wire.select(questionId, optionId);
                    if (result && result.ok) {
                        if (this.pending[questionId] === optionId) { delete this.pending[questionId]; }
                        return;
                    }
                    delete this.pending[questionId];
                    this.answers[questionId] = previous;
                    this.handleFailure(result);
                } catch (error) {
                    // Network problem: keep the choice queued and retry.
                }
            },

            retryPending() {
                if (!navigator.onLine || this.locked) { return; }
                Object.entries(this.pending).forEach(([questionId, optionId]) => {
                    this.save(Number(questionId), optionId, this.answers[questionId]);
                });
            },

            async toggleFlag(questionId) {
                if (this.locked) { return; }
                this.flags[questionId] = !this.flags[questionId];
                try {
                    const result = await this.$wire.toggleFlag(questionId);
                    if (!result || !result.ok) {
                        this.flags[questionId] = !this.flags[questionId];
                        this.handleFailure(result);
                    }
                } catch (error) {
                    this.flags[questionId] = !this.flags[questionId];
                }
            },

            handleFailure(result) {
                if (!result) { return; }
                if (result.locked) { this.locked = true; }
                if (result.message) { window.toast('error', result.message); }
                if (result.finished) { setTimeout(() => window.location.reload(), 1500); }
            },

            watching() {
                return !this.locked && !this.ending && !this.submitting && Date.now() >= this.graceUntil;
            },

            needsFullscreen() {
                return this.fullscreenRequired && !this.isFullscreen;
            },

            leave() {
                if (!this.watching()) { return false; }
                this.away = true;
                if (!this.shield) { this.shield = 'blurred'; }
                return true;
            },

            comeBack() {
                if (!this.away || document.visibilityState !== 'visible' || !document.hasFocus()) { return; }
                this.away = false;
                clearTimeout(this.awayTimer);
                if (this.shield === 'blurred') { this.shield = this.needsFullscreen() ? 'fullscreen' : null; }
            },

            async resume() {
                this.shield = null;
                if (!this.needsFullscreen()) { return; }
                this.graceUntil = Date.now() + 1500;
                const root = document.documentElement;
                try {
                    await (root.requestFullscreen ? root.requestFullscreen({navigationUI: 'hide'}) : root.webkitRequestFullscreen());
                } catch (error) {
                    this.fullscreenFailed = true;
                }
            },

            screenshotAttempt() {
                if (navigator.clipboard) { navigator.clipboard.writeText('').catch(() => {}); }
                if (this.locked || this.ending || this.submitting) { return; }
                this.shield = 'blurred';
                this.report('screenshot_key');
            },

            async report(type) {
                if (this.locked || this.ending || this.submitting) { return; }
                const counted = ['tab_hidden', 'window_blur', 'screenshot_key'].includes(type);
                if (counted) {
                    if (Date.now() - this.lastCountedReport < 3000) { return; }
                    this.lastCountedReport = Date.now();
                }
                try {
                    const result = await this.$wire.reportViolation(type);
                    if (!result) { return; }
                    if (result.finished) {
                        this.ending = true;
                        window.location.reload();
                        return;
                    }
                    if (!result.ok || !counted) { return; }
                    this.violations = result.violations;
                    this.limit = result.limit;
                    this.shield = 'away';
                } catch (error) { /* offline: nothing to record */ }
            },

            confirmSubmit() {
                const pendingCount = Object.keys(this.pending).length;
                if (pendingCount > 0) {
                    window.toast('warning', 'بعض الإجابات لم تُحفظ بعد، تأكد من اتصالك بالإنترنت ثم حاول مرة أخرى.');
                    this.retryPending();
                    return;
                }
                const unanswered = this.questions.length - this.answeredCount;
                const text = unanswered > 0
                    ? `لديك ${unanswered} سؤال بدون إجابة. لن تتمكن من التعديل بعد التسليم.`
                    : 'أجبت على كل الأسئلة. لن تتمكن من التعديل بعد التسليم.';
                window.confirmAction('تسليم الامتحان؟', text, () => {
                    this.submitting = true;
                    this.$wire.submit();
                }, unanswered > 0, 'تسليم نهائي');
            },
        }));
    });
</script>
@endpush
