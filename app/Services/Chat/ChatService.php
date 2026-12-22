<?php

namespace App\Services\Chat;

use App\Enums\ChatMessageType;
use App\Enums\ChatParticipant;
use App\Events\ChatConversationRead;
use App\Events\ChatMessageSent;
use App\Models\ChatConversation;
use App\Models\ChatMessage;
use App\Models\Student;
use App\Notifications\AdvisorChatMessage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Student ↔ academic advisor messaging: storing messages and attachments,
 * unread counters, read receipts and the realtime / push fan-out.
 */
class ChatService
{
    public const DISK = 'local';

    public const MAX_TEXT_LENGTH = 4000;

    public const MAX_IMAGE_KB = 5120;

    public const MAX_FILE_KB = 10240;

    public const MAX_VOICE_KB = 5120;

    public const MAX_VOICE_SECONDS = 300;

    /** @var array<int, string> */
    public const IMAGE_EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp', 'gif'];

    /** @var array<int, string> */
    public const FILE_EXTENSIONS = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'txt', 'zip', 'rar', 'jpg', 'jpeg', 'png', 'webp'];

    /** @var array<int, string> */
    public const VOICE_MIME_TYPES = ['audio/webm', 'video/webm', 'audio/ogg', 'audio/mp4', 'video/mp4', 'audio/x-m4a', 'audio/m4a', 'audio/aac', 'audio/mpeg'];

    public function conversationFor(Student $student): ChatConversation
    {
        return ChatConversation::query()->firstOrCreate(['student_id' => $student->id]);
    }

    public function sendText(ChatConversation $conversation, ChatParticipant $sender, int $senderId, string $body): ChatMessage
    {
        return $this->store($conversation, $sender, $senderId, [
            'type' => ChatMessageType::TEXT,
            'body' => trim($body),
        ]);
    }

    /**
     * Store an image, document or voice note, with an optional caption.
     */
    public function sendAttachment(
        ChatConversation $conversation,
        ChatParticipant $sender,
        int $senderId,
        ChatMessageType $type,
        UploadedFile $file,
        ?string $caption = null,
        ?int $duration = null,
    ): ChatMessage {
        $path = $file->store('chat/'.$conversation->id, self::DISK);

        try {
            return $this->store($conversation, $sender, $senderId, [
                'type' => $type,
                'body' => filled($caption) ? trim($caption) : null,
                'attachment_path' => $path,
                'attachment_name' => $this->attachmentName($file, $type),
                'attachment_mime' => $file->getMimeType(),
                'attachment_size' => $file->getSize(),
                'duration' => $type === ChatMessageType::VOICE ? min(max((int) $duration, 1), self::MAX_VOICE_SECONDS) : null,
            ]);
        } catch (\Throwable $exception) {
            Storage::disk(self::DISK)->delete($path);

            throw $exception;
        }
    }

    /**
     * The reader has seen everything the other side sent so far.
     */
    public function markRead(ChatConversation $conversation, ChatParticipant $reader): void
    {
        $latestFromOtherSide = $conversation->messages()->where('sender_role', $reader->other())->max('id');

        if ($latestFromOtherSide === null) {
            return;
        }

        $alreadyRead = $conversation->lastReadMessageIdOf($reader) >= $latestFromOtherSide && $conversation->unreadCountFor($reader) === 0;

        if ($alreadyRead) {
            return;
        }

        $conversation->update([
            $reader->value.'_unread_count' => 0,
            $reader->value.'_last_read_message_id' => $latestFromOtherSide,
        ]);

        rescue(fn () => broadcast(new ChatConversationRead($conversation->id, $reader, (int) $latestFromOtherSide)), report: false);
    }

    /**
     * Images and voice notes are shown in the page; documents always download.
     */
    public function attachmentResponse(ChatMessage $message, bool $download = false): BinaryFileResponse
    {
        $absolutePath = Storage::disk(self::DISK)->path($message->attachment_path);

        if ($download || $message->type === ChatMessageType::FILE) {
            return response()->download($absolutePath, $message->attachment_name);
        }

        return response()->file($absolutePath, [
            'Content-Type' => $message->attachment_mime ?? 'application/octet-stream',
            'Cache-Control' => 'private, max-age=86400',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function attachmentExists(ChatMessage $message): bool
    {
        return $message->attachment_path !== null && Storage::disk(self::DISK)->exists($message->attachment_path);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function store(ChatConversation $conversation, ChatParticipant $sender, int $senderId, array $attributes): ChatMessage
    {
        $message = DB::transaction(function () use ($conversation, $sender, $senderId, $attributes) {
            $message = $conversation->messages()->create([
                ...$attributes,
                'sender_role' => $sender,
                'sender_id' => $senderId,
            ]);

            $conversation->increment($sender->other()->value.'_unread_count', 1, [
                'last_message_at' => $message->created_at,
                $sender->value.'_last_read_message_id' => $message->id,
            ]);

            return $message;
        });

        $message->setRelation('conversation', $conversation);
        $student = $conversation->student;

        rescue(fn () => broadcast(new ChatMessageSent($message, $student->academic_advisor_id)), report: false);

        if ($sender === ChatParticipant::ADVISOR) {
            $student->notify(new AdvisorChatMessage($message));
        }

        return $message;
    }

    private function attachmentName(UploadedFile $file, ChatMessageType $type): string
    {
        if ($type === ChatMessageType::VOICE) {
            return 'voice-'.now()->format('Ymd-His').'.'.($file->guessExtension() ?? 'webm');
        }

        return str($file->getClientOriginalName())->limit(180, '')->toString() ?: $type->label();
    }
}
