<?php

namespace App\Livewire\Concerns;

use App\Enums\ChatMessageType;
use App\Enums\ChatParticipant;
use App\Models\ChatConversation;
use App\Models\ChatMessage;
use App\Services\Chat\ChatService;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

/**
 * The message thread and composer shared by the student and advisor chat screens.
 */
trait InteractsWithChat
{
    use WithFileUploads;

    public const MESSAGES_PAGE = 40;

    public const MESSAGES_PER_MINUTE = 20;

    public string $body = '';

    /** @var TemporaryUploadedFile|null */
    public $upload = null;

    /** @var TemporaryUploadedFile|null */
    public $voice = null;

    public int $messagesLimit = self::MESSAGES_PAGE;

    abstract protected function chatConversation(): ?ChatConversation;

    abstract protected function chatParticipant(): ChatParticipant;

    abstract protected function chatUser(): Authenticatable;

    abstract protected function attachmentRouteName(): string;

    public function send(): void
    {
        if ($this->sendingTooFast()) {
            return;
        }

        $chat = $this->chatService();
        $conversation = $this->authorizedConversation();

        if ($this->upload !== null) {
            $type = $this->uploadIsImage() ? ChatMessageType::IMAGE : ChatMessageType::FILE;

            $this->validate([
                'upload' => $type === ChatMessageType::IMAGE
                    ? ['image', 'mimes:'.implode(',', ChatService::IMAGE_EXTENSIONS), 'max:'.ChatService::MAX_IMAGE_KB]
                    : ['file', 'mimes:'.implode(',', ChatService::FILE_EXTENSIONS), 'max:'.ChatService::MAX_FILE_KB],
                'body' => ['nullable', 'string', 'max:'.ChatService::MAX_TEXT_LENGTH],
            ], $this->chatValidationMessages());

            $chat->sendAttachment($conversation, $this->chatParticipant(), $this->chatUser()->getAuthIdentifier(), $type, $this->upload, $this->body);
        } else {
            $this->validate(['body' => ['required', 'string', 'max:'.ChatService::MAX_TEXT_LENGTH]], $this->chatValidationMessages());

            if (blank(trim($this->body))) {
                return;
            }

            $chat->sendText($conversation, $this->chatParticipant(), $this->chatUser()->getAuthIdentifier(), $this->body);
        }

        $this->reset('body', 'upload');
        $this->dispatch('chat-message-sent');
    }

    public function sendVoice(int $duration): void
    {
        if ($this->sendingTooFast()) {
            return;
        }

        $chat = $this->chatService();
        $conversation = $this->authorizedConversation();

        $this->validate([
            'voice' => ['required', 'file', 'mimetypes:'.implode(',', ChatService::VOICE_MIME_TYPES), 'max:'.ChatService::MAX_VOICE_KB],
        ], $this->chatValidationMessages());

        $chat->sendAttachment($conversation, $this->chatParticipant(), $this->chatUser()->getAuthIdentifier(), ChatMessageType::VOICE, $this->voice, duration: $duration);

        $this->reset('voice');
        $this->dispatch('chat-message-sent');
    }

    /**
     * Allows MESSAGES_PER_MINUTE messages a minute per person; beyond that the message is refused.
     */
    protected function sendingTooFast(): bool
    {
        $allowed = RateLimiter::attempt(
            'chat-send:'.$this->chatParticipant()->value.':'.$this->chatUser()->getAuthIdentifier(),
            self::MESSAGES_PER_MINUTE,
            fn () => true,
        );

        if (! $allowed) {
            $this->addError('body', 'أرسلت رسائل كثيرة في وقت قصير. انتظر دقيقة ثم حاول مرة أخرى.');
        }

        return ! $allowed;
    }

    public function removeUpload(): void
    {
        $this->reset('upload');
        $this->resetValidation('upload');
    }

    public function loadOlderMessages(): void
    {
        $this->messagesLimit += self::MESSAGES_PAGE;
    }

    /**
     * Echo: a new message arrived in one of this user's conversations.
     *
     * @param  array{conversation_id?: int}  $event
     */
    public function onChatMessage(array $event = []): void
    {
        $chat = $this->chatService();
        $conversation = $this->chatConversation();

        if ($conversation !== null && (int) ($event['conversation_id'] ?? 0) === $conversation->id) {
            $chat->markRead($conversation, $this->chatParticipant());
            $this->dispatch('chat-message-received');
        }
    }

    /**
     * Echo: the other side read the conversation; re-rendering refreshes the seen ticks.
     */
    public function onConversationRead(): void {}

    /**
     * @return array<string, string>
     */
    protected function conversationListeners(?ChatConversation $conversation): array
    {
        if ($conversation === null) {
            return [];
        }

        return ["echo-private:chat.conversation.{$conversation->id},ChatConversationRead" => 'onConversationRead'];
    }

    /**
     * @return array{messages: Collection<int, ChatMessage>, hasOlderMessages: bool, otherLastReadId: int, attachmentRoute: string, participant: ChatParticipant, conversation: ?ChatConversation, limits: array<string, int>}
     */
    protected function threadData(): array
    {
        $conversation = $this->chatConversation();
        $messages = collect();
        $total = 0;

        if ($conversation !== null) {
            $messages = $conversation->messages()->with('advisorSender:id,name')->latest('id')->limit($this->messagesLimit)->get()->reverse()->values();
            $total = $messages->count() < $this->messagesLimit ? $messages->count() : $conversation->messages()->count();
        }

        return [
            'conversation' => $conversation,
            'messages' => $messages,
            'hasOlderMessages' => $total > $messages->count(),
            'otherLastReadId' => (int) $conversation?->lastReadMessageIdOf($this->chatParticipant()->other()),
            'attachmentRoute' => $this->attachmentRouteName(),
            'participant' => $this->chatParticipant(),
            'limits' => [
                'text' => ChatService::MAX_TEXT_LENGTH,
                'voiceSeconds' => ChatService::MAX_VOICE_SECONDS,
                'imageMb' => intdiv(ChatService::MAX_IMAGE_KB, 1024),
                'fileMb' => intdiv(ChatService::MAX_FILE_KB, 1024),
            ],
        ];
    }

    protected function chatService(): ChatService
    {
        return app(ChatService::class);
    }

    private function authorizedConversation(): ChatConversation
    {
        $conversation = $this->chatConversation();

        abort_if($conversation === null, 403);
        abort_unless(Gate::forUser($this->chatUser())->allows('participate', $conversation), 403);

        return $conversation;
    }

    private function uploadIsImage(): bool
    {
        return $this->upload instanceof TemporaryUploadedFile
            && str_starts_with((string) $this->upload->getMimeType(), 'image/')
            && in_array(strtolower($this->upload->getClientOriginalExtension()), ChatService::IMAGE_EXTENSIONS, true);
    }

    /**
     * @return array<string, string>
     */
    private function chatValidationMessages(): array
    {
        return [
            'body.required' => 'اكتب رسالتك أولًا.',
            'body.max' => 'الرسالة طويلة جدًا (الحد الأقصى :max حرف).',
            'upload.image' => 'الملف المختار ليس صورة صالحة.',
            'upload.mimes' => 'نوع الملف غير مسموح. المسموح: :values.',
            'upload.max' => 'حجم الملف أكبر من المسموح.',
            'voice.required' => 'تعذر رفع التسجيل الصوتي، حاول مرة أخرى.',
            'voice.mimetypes' => 'صيغة التسجيل الصوتي غير مدعومة.',
            'voice.max' => 'التسجيل الصوتي أطول من المسموح.',
        ];
    }
}
