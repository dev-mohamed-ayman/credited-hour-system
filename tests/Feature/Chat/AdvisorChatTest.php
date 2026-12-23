<?php

use App\Enums\ChatMessageType;
use App\Enums\ChatParticipant;
use App\Events\ChatConversationRead;
use App\Events\ChatMessageSent;
use App\Livewire\Advisor\Chat\Index as AdvisorInbox;
use App\Livewire\Advisor\Chat\UnreadBadge;
use App\Livewire\Student\Platform\AdvisorChat;
use App\Livewire\Student\Platform\ChatButton;
use App\Models\AcademicAdvisor;
use App\Models\ChatConversation;
use App\Models\ChatMessage;
use App\Models\Student;
use App\Notifications\AdvisorChatMessage;
use App\Services\Chat\ChatService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    Storage::fake('local');
    Event::fake([ChatMessageSent::class, ChatConversationRead::class]);
    Notification::fake();

    $this->world = billingWorld();
    $this->advisor = $this->world['advisor'];
    $this->student = $this->world['student'];
    $this->student->update(['academic_advisor_id' => $this->advisor->id]);
});

it('lets the student open the chat page and send a text message', function () {
    $this->actingAs($this->student, 'student')
        ->get(route('student.chat'))
        ->assertSuccessful()
        ->assertSee($this->advisor->name)
        ->assertSeeLivewire(AdvisorChat::class);

    Livewire::actingAs($this->student, 'student')
        ->test(AdvisorChat::class)
        ->set('body', '  عندي سؤال عن التسجيل  ')
        ->call('send')
        ->assertHasNoErrors()
        ->assertSet('body', '')
        ->assertSee('عندي سؤال عن التسجيل');

    $conversation = ChatConversation::firstWhere('student_id', $this->student->id);
    $message = $conversation->messages()->sole();

    expect($message->body)->toBe('عندي سؤال عن التسجيل')
        ->and($message->sender_role)->toBe(ChatParticipant::STUDENT)
        ->and($message->type)->toBe(ChatMessageType::TEXT)
        ->and($conversation->advisor_unread_count)->toBe(1)
        ->and($conversation->student_unread_count)->toBe(0)
        ->and($conversation->last_message_at)->not->toBeNull();

    Event::assertDispatched(ChatMessageSent::class, function (ChatMessageSent $event) {
        $channels = collect($event->broadcastOn())->map->name->all();

        return $channels === ['private-chat.student.'.$this->student->id, 'private-chat.advisor.'.$this->advisor->id];
    });
});

it('rejects an empty message', function () {
    Livewire::actingAs($this->student, 'student')
        ->test(AdvisorChat::class)
        ->set('body', '')
        ->call('send')
        ->assertHasErrors(['body' => 'required']);

    expect(ChatMessage::count())->toBe(0);
});

it('shows an empty state to a student without an advisor', function () {
    $this->student->update(['academic_advisor_id' => null]);

    $this->actingAs($this->student, 'student')
        ->get(route('student.chat'))
        ->assertSuccessful()
        ->assertSee('لم يتم تعيين مرشد أكاديمي لك بعد');

    Livewire::actingAs($this->student, 'student')
        ->test(AdvisorChat::class)
        ->set('body', 'مرحبا')
        ->call('send')
        ->assertForbidden();
});

it('sends images and documents as attachments with a caption', function () {
    $component = Livewire::actingAs($this->student, 'student')->test(AdvisorChat::class);

    $component->set('upload', UploadedFile::fake()->image('receipt.jpg'))
        ->set('body', 'إيصال الدفع')
        ->call('send')
        ->assertHasNoErrors();

    $component->set('upload', UploadedFile::fake()->create('transcript.pdf', 300, 'application/pdf'))
        ->call('send')
        ->assertHasNoErrors();

    [$image, $document] = ChatMessage::orderBy('id')->get();

    expect($image->type)->toBe(ChatMessageType::IMAGE)
        ->and($image->body)->toBe('إيصال الدفع')
        ->and($image->attachment_name)->toBe('receipt.jpg')
        ->and($document->type)->toBe(ChatMessageType::FILE)
        ->and($document->attachment_name)->toBe('transcript.pdf');

    Storage::disk('local')->assertExists([$image->attachment_path, $document->attachment_path]);
});

it('refuses oversized and disallowed files', function (UploadedFile $file) {
    Livewire::actingAs($this->student, 'student')
        ->test(AdvisorChat::class)
        ->set('upload', $file)
        ->call('send')
        ->assertHasErrors('upload');

    expect(ChatMessage::count())->toBe(0);
})->with([
    'too large' => fn () => UploadedFile::fake()->create('big.pdf', ChatService::MAX_FILE_KB + 1, 'application/pdf'),
    'executable' => fn () => UploadedFile::fake()->create('virus.exe', 10, 'application/x-msdownload'),
    'html' => fn () => UploadedFile::fake()->createWithContent('page.html', '<script>alert(1)</script>'),
]);

it('sends a voice note with its duration', function () {
    Livewire::actingAs($this->student, 'student')
        ->test(AdvisorChat::class)
        ->set('voice', UploadedFile::fake()->create('voice.webm', 40, 'audio/webm'))
        ->call('sendVoice', 17)
        ->assertHasNoErrors();

    $message = ChatMessage::sole();

    expect($message->type)->toBe(ChatMessageType::VOICE)
        ->and($message->duration)->toBe(17)
        ->and($message->preview())->toContain('0:17');
});

it('rejects a voice note that is not audio', function () {
    Livewire::actingAs($this->student, 'student')
        ->test(AdvisorChat::class)
        ->set('voice', UploadedFile::fake()->create('voice.pdf', 40, 'application/pdf'))
        ->call('sendVoice', 5)
        ->assertHasErrors('voice');
});

it('lists the advisor students and lets the advisor reply, pushing the reply to the student', function () {
    $this->student->updatePushSubscription('https://push.example.test/device-1', 'public-key', 'auth-token');
    $chat = app(ChatService::class);
    $conversation = $chat->conversationFor($this->student);
    $chat->sendText($conversation, ChatParticipant::STUDENT, $this->student->id, 'السلام عليكم');

    $this->actingAs($this->advisor, 'advisor')
        ->get(route('advisor.chat.index'))
        ->assertSuccessful()
        ->assertSee($this->student->name)
        ->assertSee('السلام عليكم');

    Livewire::actingAs($this->advisor, 'advisor')
        ->test(UnreadBadge::class)
        ->assertSee('رسائل الطلاب')
        ->assertSeeHtml('badge bg-danger');

    Livewire::actingAs($this->advisor, 'advisor')
        ->withQueryParams(['student' => $this->student->id])
        ->test(AdvisorInbox::class)
        ->assertSee('السلام عليكم')
        ->set('body', 'وعليكم السلام')
        ->call('send')
        ->assertHasNoErrors();

    $conversation->refresh();

    expect($conversation->advisor_unread_count)->toBe(0)
        ->and($conversation->student_unread_count)->toBe(1)
        ->and($conversation->messages()->latest('id')->first()->advisorSender->is($this->advisor))->toBeTrue();

    Notification::assertSentTo($this->student, AdvisorChatMessage::class);
    Event::assertDispatched(ChatConversationRead::class, fn (ChatConversationRead $event) => $event->reader === ChatParticipant::ADVISOR);
});

it('marks messages read when the student opens the chat and shows the unread count before that', function () {
    $chat = app(ChatService::class);
    $conversation = $chat->conversationFor($this->student);
    $message = $chat->sendText($conversation, ChatParticipant::ADVISOR, $this->advisor->id, 'تم قبول تسجيلك');

    Livewire::actingAs($this->student, 'student')
        ->test(ChatButton::class)
        ->assertSeeHtml('pf-bell__count');

    Livewire::actingAs($this->student, 'student')->test(AdvisorChat::class)->assertSee('تم قبول تسجيلك');

    expect($conversation->refresh()->student_unread_count)->toBe(0)
        ->and($conversation->student_last_read_message_id)->toBe($message->id);
});

it('keeps the history with the student when the advisor changes', function () {
    $chat = app(ChatService::class);
    $conversation = $chat->conversationFor($this->student);
    $chat->sendText($conversation, ChatParticipant::ADVISOR, $this->advisor->id, 'رسالة من المرشد السابق');

    $newAdvisor = AcademicAdvisor::factory()->create();
    $this->student->update(['academic_advisor_id' => $newAdvisor->id]);

    Livewire::actingAs($newAdvisor, 'advisor')
        ->withQueryParams(['student' => $this->student->id])
        ->test(AdvisorInbox::class)
        ->assertSee('رسالة من المرشد السابق')
        ->assertSee($this->advisor->name);

    Livewire::actingAs($this->advisor, 'advisor')
        ->withQueryParams(['student' => $this->student->id])
        ->test(AdvisorInbox::class)
        ->assertSet('student', null)
        ->assertDontSee('رسالة من المرشد السابق');
});

it('does not let an advisor open another advisor student conversation', function () {
    $otherStudent = Student::factory()->create(['academic_advisor_id' => AcademicAdvisor::factory()->create()->id]);
    $conversation = app(ChatService::class)->conversationFor($otherStudent);
    app(ChatService::class)->sendText($conversation, ChatParticipant::STUDENT, $otherStudent->id, 'سر');

    Livewire::actingAs($this->advisor, 'advisor')
        ->withQueryParams(['student' => $otherStudent->id])
        ->test(AdvisorInbox::class)
        ->assertSet('student', null)
        ->assertDontSee('سر');
});

it('serves attachments only to the conversation participants', function () {
    $chat = app(ChatService::class);
    $conversation = $chat->conversationFor($this->student);
    $message = $chat->sendAttachment($conversation, ChatParticipant::STUDENT, $this->student->id, ChatMessageType::IMAGE, UploadedFile::fake()->image('photo.png'));

    $this->actingAs($this->student, 'student')->get(route('student.chat.attachment', $message))->assertSuccessful();
    $this->actingAs($this->advisor, 'advisor')->get(route('advisor.chat.attachment', $message))->assertSuccessful();

    $outsider = Student::factory()->create();
    $this->actingAs($outsider, 'student')->get(route('student.chat.attachment', $message))->assertNotFound();

    $otherAdvisor = AcademicAdvisor::factory()->create();
    $this->actingAs($otherAdvisor, 'advisor')->get(route('advisor.chat.attachment', $message))->assertNotFound();
});

it('downloads documents instead of displaying them inline', function () {
    $chat = app(ChatService::class);
    $conversation = $chat->conversationFor($this->student);
    $message = $chat->sendAttachment($conversation, ChatParticipant::STUDENT, $this->student->id, ChatMessageType::FILE, UploadedFile::fake()->create('plan.pdf', 50, 'application/pdf'));

    $this->actingAs($this->advisor, 'advisor')
        ->get(route('advisor.chat.attachment', $message))
        ->assertSuccessful()
        ->assertDownload('plan.pdf');
});

it('authorizes the private broadcast channels per guard', function () {
    $conversation = app(ChatService::class)->conversationFor($this->student);
    $policy = new \App\Policies\ChatConversationPolicy;

    expect($policy->participate($this->student, $conversation))->toBeTrue()
        ->and($policy->participate($this->advisor, $conversation))->toBeTrue()
        ->and($policy->participate(Student::factory()->create(), $conversation))->toBeFalse()
        ->and($policy->participate(AcademicAdvisor::factory()->create(), $conversation))->toBeFalse()
        ->and($policy->participate(AcademicAdvisor::factory()->create(['is_active' => false]), $conversation))->toBeFalse();
});

it('refuses a student swapping the conversation id to read another student\'s chat', function () {
    $otherStudent = Student::factory()->create(['academic_advisor_id' => $this->advisor->id]);
    $otherConversation = app(ChatService::class)->conversationFor($otherStudent);
    app(ChatService::class)->sendText($otherConversation, ChatParticipant::ADVISOR, $this->advisor->id, 'رسالة خاصة بطالب آخر');

    Livewire::actingAs($this->student, 'student')
        ->test(AdvisorChat::class)
        ->assertDontSee('رسالة خاصة بطالب آخر')
        ->set('conversationId', $otherConversation->id);
})->throws(CannotUpdateLockedPropertyException::class);

it('refuses an advisor swapping the conversation id', function () {
    $conversation = app(ChatService::class)->conversationFor($this->student);

    Livewire::actingAs($this->advisor, 'advisor')
        ->test(AdvisorInbox::class)
        ->set('conversationId', $conversation->id);
})->throws(CannotUpdateLockedPropertyException::class);
