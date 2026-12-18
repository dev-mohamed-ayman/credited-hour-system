{{--
    Shared chat thread + composer for the student and advisor chat screens.

    @param \App\Models\ChatConversation|null $conversation
    @param \Illuminate\Support\Collection $messages
    @param bool $hasOlderMessages
    @param int $otherLastReadId
    @param string $attachmentRoute
    @param \App\Enums\ChatParticipant $participant
    @param array $limits
    @param \Livewire\Features\SupportFileUploads\TemporaryUploadedFile|null $upload
    @param string $emptyText
--}}
@php
    $currentUserId = $participant === \App\Enums\ChatParticipant::ADVISOR ? auth('advisor')->id() : auth('student')->id();
@endphp

<div class="chat-box"
     x-data="chatBox({
        conversationId: {{ $conversation?->id ?? 'null' }},
        role: @js($participant->value),
        maxSeconds: {{ $limits['voiceSeconds'] }},
        text: $wire.entangle('body'),
     })"
     x-on:chat-message-sent.window="scrollToBottom(true)"
     x-on:chat-message-received.window="scrollToBottom(false)">

    <div class="chat-messages" x-ref="messages" x-on:scroll.passive="onScroll()">
        @if($hasOlderMessages)
            <div class="text-center mb-3">
                <button type="button" class="btn btn-sm btn-label-secondary rounded-pill" wire:click="loadOlderMessages" wire:loading.attr="disabled" wire:target="loadOlderMessages" x-on:click="keepPosition()">
                    <span wire:loading.remove wire:target="loadOlderMessages"><i class="ti tabler-history me-1"></i> عرض الرسائل الأقدم</span>
                    <span wire:loading wire:target="loadOlderMessages"><span class="spinner-border spinner-border-sm"></span></span>
                </button>
            </div>
        @endif

        @forelse($messages as $message)
            @php
                $mine = $message->isFrom($participant);
                $previous = $loop->first ? null : $messages[$loop->index - 1];
                $url = $message->type->hasAttachment() ? route($attachmentRoute, $message) : null;
                $showAdvisorName = $message->sender_role === \App\Enums\ChatParticipant::ADVISOR
                    && $participant === \App\Enums\ChatParticipant::ADVISOR
                    && (int) $message->sender_id !== (int) $currentUserId;
            @endphp

            @if($previous === null || ! $message->created_at->isSameDay($previous->created_at))
                <div class="chat-day" wire:key="chat-day-{{ $message->id }}">
                    <span>{{ $message->created_at->isToday() ? 'اليوم' : ($message->created_at->isYesterday() ? 'أمس' : $message->created_at->locale('ar')->translatedFormat('j F Y')) }}</span>
                </div>
            @endif

            <div class="chat-row {{ $mine ? 'is-mine' : 'is-theirs' }}" wire:key="chat-message-{{ $message->id }}">
                <div class="chat-bubble chat-bubble--{{ $message->type->value }}">
                    @if($showAdvisorName)
                        <div class="chat-sender">{{ $message->advisorSender?->name ?? 'مرشد سابق' }}</div>
                    @endif

                    @switch($message->type)
                        @case(\App\Enums\ChatMessageType::IMAGE)
                            <a href="{{ $url }}" target="_blank" rel="noopener" class="chat-image">
                                <img src="{{ $url }}" alt="{{ $message->attachment_name }}" loading="lazy" x-on:load="onMediaLoaded()">
                            </a>
                            @break

                        @case(\App\Enums\ChatMessageType::VOICE)
                            <div class="chat-voice">
                                <i class="ti tabler-microphone"></i>
                                <audio controls preload="metadata" src="{{ $url }}"></audio>
                            </div>
                            @break

                        @case(\App\Enums\ChatMessageType::FILE)
                            <a href="{{ $url }}" class="chat-file">
                                <span class="chat-file__icon"><i class="ti tabler-file-download"></i></span>
                                <span class="chat-file__text">
                                    <strong dir="auto">{{ $message->attachment_name }}</strong>
                                    <small>{{ $message->humanSize() }}</small>
                                </span>
                            </a>
                            @break
                    @endswitch

                    @if(filled($message->body))
                        <div class="chat-text" dir="auto">{{ $message->body }}</div>
                    @endif

                    <div class="chat-meta">
                        <time datetime="{{ $message->created_at->toIso8601String() }}">{{ $message->created_at->locale('ar')->translatedFormat('h:i a') }}</time>
                        @if($mine)
                            @if($otherLastReadId >= $message->id)
                                <i class="ti tabler-checks chat-seen" title="تمت القراءة"></i>
                            @else
                                <i class="ti tabler-check" title="تم الإرسال"></i>
                            @endif
                        @endif
                    </div>
                </div>
            </div>
        @empty
            <div class="chat-empty">
                <i class="ti tabler-messages"></i>
                <p class="mb-0">{{ $emptyText }}</p>
            </div>
        @endforelse

        <div class="chat-typing" x-show="otherTyping" x-cloak x-transition.opacity>
            <span></span><span></span><span></span>
        </div>
    </div>

    @if($conversation)
        <div class="chat-composer">
            @if($errors->hasAny(['body', 'upload', 'voice']))
                <div class="chat-error">
                    <i class="ti tabler-alert-circle"></i>
                    {{ $errors->first('upload') ?: ($errors->first('voice') ?: $errors->first('body')) }}
                </div>
            @endif

            @if($upload)
                @php
                    $uploadIsImage = str_starts_with((string) $upload->getMimeType(), 'image/');
                @endphp
                <div class="chat-attachment-preview">
                    @if($uploadIsImage && $upload->isPreviewable())
                        <img src="{{ $upload->temporaryUrl() }}" alt="">
                    @else
                        <span class="chat-file__icon"><i class="ti tabler-file"></i></span>
                    @endif
                    <div class="flex-grow-1 text-truncate">
                        <strong class="d-block text-truncate" dir="auto">{{ $upload->getClientOriginalName() }}</strong>
                        <small class="text-muted">{{ \Illuminate\Support\Number::fileSize($upload->getSize(), precision: 1) }} · أضف تعليقًا (اختياري) ثم اضغط إرسال</small>
                    </div>
                    <button type="button" class="btn btn-sm btn-icon btn-text-secondary rounded-pill" wire:click="removeUpload" title="إزالة">
                        <i class="ti tabler-x"></i>
                    </button>
                </div>
            @endif

            <div class="chat-uploading" wire:loading.flex wire:target="upload">
                <span class="spinner-border spinner-border-sm"></span> جارٍ رفع الملف…
            </div>

            {{-- Recording bar --}}
            <div class="chat-recording" x-show="recording || sendingVoice" x-cloak>
                <template x-if="recording">
                    <div class="d-flex align-items-center gap-2 w-100">
                        <button type="button" class="btn btn-icon btn-text-danger rounded-pill" x-on:click="cancelRecording()" title="إلغاء">
                            <i class="ti tabler-trash"></i>
                        </button>
                        <span class="chat-recording__dot"></span>
                        <span class="fw-medium" x-text="formatSeconds(seconds)"></span>
                        <small class="text-muted">/ <span x-text="formatSeconds(maxSeconds)"></span></small>
                        <span class="flex-grow-1"></span>
                        <button type="button" class="btn btn-icon btn-primary rounded-pill" x-on:click="stopRecording()" title="إرسال التسجيل">
                            <i class="ti tabler-send"></i>
                        </button>
                    </div>
                </template>
                <template x-if="sendingVoice">
                    <div class="d-flex align-items-center gap-2 text-muted">
                        <span class="spinner-border spinner-border-sm"></span> جارٍ إرسال التسجيل الصوتي…
                    </div>
                </template>
            </div>

            <form class="chat-input" x-show="!recording && !sendingVoice" wire:submit="send">
                <div class="dropup">
                    <button type="button" class="btn btn-icon btn-text-secondary rounded-pill" data-bs-toggle="dropdown" aria-expanded="false" title="إرفاق">
                        <i class="ti tabler-paperclip"></i>
                    </button>
                    <ul class="dropdown-menu">
                        <li>
                            <button type="button" class="dropdown-item" x-on:click="$refs.imageInput.click()">
                                <i class="ti tabler-photo me-2 text-success"></i> صورة <small class="text-muted">(حتى {{ $limits['imageMb'] }} م.ب)</small>
                            </button>
                        </li>
                        <li>
                            <button type="button" class="dropdown-item" x-on:click="$refs.fileInput.click()">
                                <i class="ti tabler-file me-2 text-primary"></i> ملف <small class="text-muted">(PDF, Word, Excel… حتى {{ $limits['fileMb'] }} م.ب)</small>
                            </button>
                        </li>
                    </ul>
                </div>
                <input type="file" class="d-none" x-ref="imageInput" wire:model="upload" accept="image/jpeg,image/png,image/webp,image/gif">
                <input type="file" class="d-none" x-ref="fileInput" wire:model="upload" accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.txt,.zip,.rar,.jpg,.jpeg,.png,.webp">

                <textarea class="form-control chat-textarea" rows="1" placeholder="اكتب رسالتك…" dir="auto"
                          maxlength="{{ $limits['text'] }}"
                          x-model="text"
                          x-ref="textarea"
                          x-on:input="autoGrow(); notifyTyping()"
                          x-on:keydown.enter="submitOnEnter($event)"></textarea>

                @if($upload)
                    <button type="submit" class="btn btn-icon btn-primary rounded-pill" wire:loading.attr="disabled" wire:target="send,upload" title="إرسال">
                        <span wire:loading.remove wire:target="send"><i class="ti tabler-send"></i></span>
                        <span wire:loading wire:target="send"><span class="spinner-border spinner-border-sm"></span></span>
                    </button>
                @else
                    <button type="submit" class="btn btn-icon btn-primary rounded-pill" x-show="text && text.trim().length" wire:loading.attr="disabled" wire:target="send" title="إرسال">
                        <span wire:loading.remove wire:target="send"><i class="ti tabler-send"></i></span>
                        <span wire:loading wire:target="send"><span class="spinner-border spinner-border-sm"></span></span>
                    </button>
                    <button type="button" class="btn btn-icon btn-label-primary rounded-pill" x-show="!text || !text.trim().length" x-on:click="startRecording()" title="تسجيل رسالة صوتية">
                        <i class="ti tabler-microphone"></i>
                    </button>
                @endif
            </form>
        </div>
    @endif
</div>

@once
    @push('vendor-scripts')
        <script>
            function chatBox(config) {
                return {
                    ...config,
                    recording: false,
                    sendingVoice: false,
                    seconds: 0,
                    otherTyping: false,
                    stickToBottom: true,
                    recorder: null,
                    stream: null,
                    chunks: [],
                    cancelled: false,
                    timer: null,
                    typingTimer: null,
                    lastTypingSentAt: 0,
                    channel: null,

                    init() {
                        this.$nextTick(() => this.scrollToBottom(true));

                        if (this.conversationId && window.Echo) {
                            this.channel = window.Echo.private('chat.conversation.' + this.conversationId);
                            this.channel.listenForWhisper('typing', (event) => {
                                if (event.role === this.role) { return; }
                                this.otherTyping = true;
                                if (this.stickToBottom) { this.scrollToBottom(false); }
                                clearTimeout(this.typingTimer);
                                this.typingTimer = setTimeout(() => this.otherTyping = false, 3500);
                            });
                        }
                    },

                    destroy() {
                        this.cancelRecording();
                    },

                    onScroll() {
                        const box = this.$refs.messages;
                        this.stickToBottom = box.scrollHeight - box.scrollTop - box.clientHeight < 120;
                    },

                    scrollToBottom(force) {
                        setTimeout(() => {
                            const box = this.$refs.messages;
                            if (box && (force || this.stickToBottom)) {
                                box.scrollTop = box.scrollHeight;
                                this.stickToBottom = true;
                            }
                        }, 60);
                    },

                    onMediaLoaded() {
                        if (this.stickToBottom) { this.scrollToBottom(false); }
                    },

                    keepPosition() {
                        const box = this.$refs.messages;
                        const fromBottom = box.scrollHeight - box.scrollTop;
                        this.stickToBottom = false;
                        setTimeout(() => box.scrollTop = box.scrollHeight - fromBottom, 300);
                    },

                    autoGrow() {
                        const area = this.$refs.textarea;
                        area.style.height = 'auto';
                        area.style.height = Math.min(area.scrollHeight, 140) + 'px';
                    },

                    submitOnEnter(event) {
                        if (event.shiftKey || event.isComposing || window.matchMedia('(pointer: coarse)').matches) { return; }
                        event.preventDefault();
                        if (this.text && this.text.trim().length) {
                            this.$wire.send().then(() => this.autoGrow());
                        }
                    },

                    notifyTyping() {
                        const now = Date.now();
                        if (!this.channel || now - this.lastTypingSentAt < 2500) { return; }
                        this.lastTypingSentAt = now;
                        this.channel.whisper('typing', {role: this.role});
                    },

                    formatSeconds(total) {
                        const minutes = Math.floor(total / 60);
                        const seconds = total % 60;
                        return minutes + ':' + String(seconds).padStart(2, '0');
                    },

                    preferredMimeType() {
                        const candidates = ['audio/mp4', 'audio/webm;codecs=opus', 'audio/webm', 'audio/ogg;codecs=opus'];
                        return candidates.find((type) => MediaRecorder.isTypeSupported(type)) || '';
                    },

                    async startRecording() {
                        if (!navigator.mediaDevices?.getUserMedia || typeof MediaRecorder === 'undefined') {
                            window.toast('error', 'المتصفح لا يدعم تسجيل الصوت. جرّب متصفحًا أحدث.');
                            return;
                        }

                        try {
                            this.stream = await navigator.mediaDevices.getUserMedia({audio: true});
                        } catch (error) {
                            window.toast('error', 'لم يتم السماح باستخدام الميكروفون. فعّل الإذن من إعدادات المتصفح.');
                            return;
                        }

                        const mimeType = this.preferredMimeType();
                        this.recorder = new MediaRecorder(this.stream, mimeType ? {mimeType} : {});
                        this.chunks = [];
                        this.cancelled = false;
                        this.recorder.ondataavailable = (event) => { if (event.data.size) { this.chunks.push(event.data); } };
                        this.recorder.onstop = () => this.finishRecording();
                        this.recorder.start(250);

                        this.seconds = 0;
                        this.recording = true;
                        this.timer = setInterval(() => {
                            this.seconds++;
                            if (this.seconds >= this.maxSeconds) { this.stopRecording(); }
                        }, 1000);
                    },

                    stopRecording() {
                        if (this.recorder && this.recorder.state !== 'inactive') {
                            this.recorder.stop();
                        }
                    },

                    cancelRecording() {
                        this.cancelled = true;
                        this.stopRecording();
                        this.releaseMicrophone();
                    },

                    releaseMicrophone() {
                        clearInterval(this.timer);
                        this.recording = false;
                        this.stream?.getTracks().forEach((track) => track.stop());
                        this.stream = null;
                    },

                    finishRecording() {
                        const duration = Math.max(this.seconds, 1);
                        const type = this.recorder?.mimeType || 'audio/webm';
                        this.releaseMicrophone();

                        if (this.cancelled || !this.chunks.length) { return; }

                        const extension = type.includes('mp4') ? 'm4a' : (type.includes('ogg') ? 'ogg' : 'webm');
                        const file = new File([new Blob(this.chunks, {type})], 'voice.' + extension, {type: type.split(';')[0]});

                        this.sendingVoice = true;
                        this.$wire.upload('voice', file,
                            () => this.$wire.sendVoice(duration).finally(() => this.sendingVoice = false),
                            () => {
                                this.sendingVoice = false;
                                window.toast('error', 'تعذر رفع التسجيل الصوتي، حاول مرة أخرى.');
                            }
                        );
                    },
                };
            }
        </script>
    @endpush

    @push('vendor-styles')
        <style>
            .chat-box { display: flex; flex-direction: column; height: 100%; min-height: 0; }
            .chat-messages { flex: 1 1 auto; overflow-y: auto; padding: 1rem; background: var(--bs-body-bg); overscroll-behavior: contain; }
            .chat-row { display: flex; margin-bottom: .5rem; }
            .chat-row.is-mine { justify-content: flex-start; }
            .chat-row.is-theirs { justify-content: flex-end; }
            .chat-bubble { max-width: min(78%, 520px); padding: .5rem .75rem .35rem; border-radius: 1rem; box-shadow: 0 1px 2px rgba(0,0,0,.06); word-wrap: break-word; }
            .is-mine .chat-bubble { background: var(--bs-primary); color: #fff; border-start-start-radius: .3rem; }
            .is-theirs .chat-bubble { background: var(--bs-paper-bg, #fff); color: var(--bs-heading-color, inherit); border: 1px solid var(--bs-border-color); border-start-end-radius: .3rem; }
            .chat-sender { font-size: .75rem; font-weight: 600; color: var(--bs-primary); margin-bottom: .15rem; }
            .chat-text { white-space: pre-wrap; line-height: 1.6; }
            .chat-meta { display: flex; gap: .25rem; align-items: center; justify-content: flex-end; font-size: .7rem; opacity: .75; margin-top: .15rem; }
            .chat-meta .ti { font-size: .95rem; }
            .is-mine .chat-seen { color: #9fe8c9; opacity: 1; }
            .chat-image img { display: block; max-width: 100%; max-height: 320px; border-radius: .75rem; margin-bottom: .25rem; object-fit: cover; }
            .chat-voice { display: flex; align-items: center; gap: .5rem; }
            .chat-voice audio { height: 38px; max-width: 240px; }
            .chat-file { display: flex; align-items: center; gap: .6rem; color: inherit; text-decoration: none; padding: .25rem 0; }
            .chat-file__icon { width: 40px; height: 40px; flex: 0 0 40px; display: inline-flex; align-items: center; justify-content: center; border-radius: .6rem; background: rgba(0,0,0,.08); font-size: 1.3rem; }
            .chat-file__text { display: flex; flex-direction: column; min-width: 0; }
            .chat-file__text strong { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; max-width: 220px; }
            .chat-file__text small { opacity: .8; }
            .chat-day { text-align: center; margin: .75rem 0; }
            .chat-day span { display: inline-block; font-size: .75rem; padding: .2rem .75rem; border-radius: 1rem; background: rgba(0,0,0,.06); }
            .chat-empty { height: 100%; min-height: 220px; display: flex; flex-direction: column; align-items: center; justify-content: center; text-align: center; color: var(--bs-secondary-color); gap: .5rem; }
            .chat-empty .ti { font-size: 2.5rem; opacity: .5; }
            .chat-typing { display: inline-flex; gap: 4px; padding: .6rem .8rem; border-radius: 1rem; background: rgba(0,0,0,.06); margin-inline-start: auto; }
            .chat-typing span { width: 6px; height: 6px; border-radius: 50%; background: currentColor; opacity: .5; animation: chat-typing 1s infinite; }
            .chat-typing span:nth-child(2) { animation-delay: .15s; }
            .chat-typing span:nth-child(3) { animation-delay: .3s; }
            @keyframes chat-typing { 0%, 100% { transform: translateY(0); } 50% { transform: translateY(-4px); } }
            .chat-composer { border-top: 1px solid var(--bs-border-color); padding: .6rem .75rem; background: var(--bs-paper-bg, #fff); }
            .chat-input { display: flex; align-items: flex-end; gap: .4rem; }
            .chat-textarea { resize: none; min-height: 40px; max-height: 140px; border-radius: 1.25rem; padding-block: .5rem; }
            .chat-error { color: var(--bs-danger); font-size: .8rem; margin-bottom: .4rem; display: flex; gap: .3rem; align-items: center; }
            .chat-uploading { align-items: center; gap: .5rem; font-size: .8rem; color: var(--bs-secondary-color); margin-bottom: .4rem; }
            .chat-attachment-preview { display: flex; align-items: center; gap: .6rem; padding: .5rem; margin-bottom: .5rem; border: 1px dashed var(--bs-border-color); border-radius: .75rem; }
            .chat-attachment-preview img { width: 52px; height: 52px; object-fit: cover; border-radius: .5rem; }
            .chat-recording { display: flex; align-items: center; min-height: 42px; }
            .chat-recording__dot { width: 10px; height: 10px; border-radius: 50%; background: var(--bs-danger); animation: chat-pulse 1s infinite; }
            @keyframes chat-pulse { 50% { opacity: .3; } }
            [x-cloak] { display: none !important; }
        </style>
    @endpush
@endonce
