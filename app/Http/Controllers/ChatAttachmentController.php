<?php

namespace App\Http\Controllers;

use App\Models\ChatMessage;
use App\Services\Chat\ChatService;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Serves chat images, voice notes and files from the private disk to the conversation's participants only.
 */
class ChatAttachmentController extends Controller
{
    public function __construct(private ChatService $chat) {}

    public function student(Request $request, ChatMessage $message): BinaryFileResponse
    {
        return $this->serve($request, $request->user('student'), $message);
    }

    public function advisor(Request $request, ChatMessage $message): BinaryFileResponse
    {
        return $this->serve($request, $request->user('advisor'), $message);
    }

    private function serve(Request $request, Authenticatable $user, ChatMessage $message): BinaryFileResponse
    {
        abort_unless(Gate::forUser($user)->allows('participate', $message->conversation), 404);
        abort_unless($this->chat->attachmentExists($message), 404);

        return $this->chat->attachmentResponse($message, $request->boolean('download'));
    }
}
