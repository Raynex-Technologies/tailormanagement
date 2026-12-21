<?php

namespace Tests\Feature\Messages;

use App\Livewire\Messages\Show;
use App\Services\Messaging\ConversationService;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use RuntimeException;
use Tests\TestCase;

class ConversationComposerTest extends TestCase
{
    public function test_draft_is_retained_after_failure_and_can_be_sent_when_the_service_recovers(): void
    {
        Notification::fake();
        $sender = $this->actingAsRole('branch_manager');
        $recipient = $this->createUserWithRole('tailor');
        $service = app(ConversationService::class);
        $conversation = $service->getOrCreateDirect($sender, $recipient->id);
        $draft = 'Confirm the next studio fitting.';

        $component = Livewire::test(Show::class, ['conversation' => $conversation])
            ->assertSee($this->branch->name)
            ->set('messageBody', '');
        $component->call('sendMessage')->assertHasErrors(['messageBody' => 'required']);

        $fake = $this->partialMock(ConversationService::class);
        $fake->expects('sendMessage')->andThrow(new RuntimeException('Simulated storage failure'));
        $component->set('messageBody', $draft)
            ->call('sendMessage')
            ->assertHasErrors(['messageBody'])
            ->assertSet('messageBody', $draft)
            ->assertSee('Your draft is still here')
            ->assertDontSee('Simulated storage failure');
        $this->assertDatabaseMissing('messages', ['conversation_id' => $conversation->id, 'body' => $draft]);

        $this->app->instance(ConversationService::class, $service);
        $component->call('sendMessage')
            ->assertHasNoErrors()
            ->assertSet('messageBody', '')
            ->assertDispatched('message-sent')
            ->assertSee($draft);
        $this->assertDatabaseHas('messages', ['conversation_id' => $conversation->id, 'body' => $draft]);
    }
}
