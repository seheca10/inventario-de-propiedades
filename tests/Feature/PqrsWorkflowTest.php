<?php

namespace Tests\Feature;

use App\Exceptions\InvalidPqrsTransition;
use App\Models\PqrsTicket;
use App\Models\PqrstLog;
use App\Services\Pqrs\PqrsWorkflow;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class PqrsWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private PqrsWorkflow $workflow;

    protected function setUp(): void
    {
        parent::setUp();

        $this->workflow = new PqrsWorkflow();
    }

    private function newTicket(): PqrsTicket
    {
        return PqrsTicket::create([
            'category' => 'Plomeria',
            'issue_type' => 'Fuga de agua',
            'priority' => 'medium',
        ])->fresh();
    }

    private function advance(PqrsTicket $ticket, array $transitions): PqrsTicket
    {
        foreach ($transitions as $transition) {
            $ticket = $this->workflow->apply($ticket, $transition);
        }

        return $ticket;
    }

    public function test_new_ticket_gets_sequential_number_and_secret_token(): void
    {
        $first = $this->newTicket();
        $second = $this->newTicket();

        $this->assertSame(sprintf('PQRS-%s-%06d', now()->format('Y'), $first->id), $first->ticket_number);
        $this->assertNotSame($first->ticket_number, $second->ticket_number);

        $this->assertSame(64, strlen($first->public_token));
        $this->assertNotSame($first->public_token, $second->public_token);
        $this->assertSame(PqrsWorkflow::CREATED, $first->status);
    }

    public function test_status_cannot_be_mass_assigned(): void
    {
        $ticket = PqrsTicket::create([
            'category' => 'Plomeria',
            'issue_type' => 'Fuga de agua',
            'status' => PqrsWorkflow::CLOSED,
        ])->fresh();

        $this->assertSame(PqrsWorkflow::CREATED, $ticket->status);
    }

    public function test_full_lifecycle_reaches_closed_and_logs_every_step(): void
    {
        $steps = [
            'validate', 'assign', 'accept', 'propose_visit', 'choose_visit',
            'report_diagnosis', 'submit_quote', 'approve_quote', 'propose_work',
            'choose_work', 'start_work', 'finish_work', 'close',
        ];

        $ticket = $this->advance($this->newTicket(), $steps);

        $this->assertSame(PqrsWorkflow::CLOSED, $ticket->status);
        $this->assertNotNull($ticket->assigned_at);
        $this->assertNotNull($ticket->completed_at);
        $this->assertNotNull($ticket->closed_at);
        $this->assertSame($steps, PqrstLog::where('ticket_id', $ticket->id)->orderBy('id')->pluck('event_type')->all());
    }

    public function test_out_of_order_step_is_rejected_and_changes_nothing(): void
    {
        $ticket = $this->newTicket();

        try {
            $this->workflow->apply($ticket, 'approve_quote');
            $this->fail('Debió rechazar aprobar una cotización de un ticket recién creado.');
        } catch (InvalidPqrsTransition $exception) {
            $this->assertStringContainsString('Creado', $exception->getMessage());
        }

        $this->assertSame(PqrsWorkflow::CREATED, $ticket->fresh()->status);
        $this->assertSame(0, PqrstLog::where('ticket_id', $ticket->id)->count());
    }

    public function test_same_step_cannot_be_applied_twice(): void
    {
        $ticket = $this->advance($this->newTicket(), ['validate', 'assign', 'accept', 'propose_visit', 'choose_visit',
            'report_diagnosis', 'submit_quote', 'approve_quote']);

        $this->expectException(InvalidPqrsTransition::class);
        $this->workflow->apply($ticket, 'approve_quote');
    }

    public function test_rejected_quote_lets_operator_request_requote_or_reassign(): void
    {
        $toRejected = ['validate', 'assign', 'accept', 'propose_visit', 'choose_visit',
            'report_diagnosis', 'submit_quote', 'reject_quote'];

        $requoted = $this->advance($this->newTicket(), array_merge($toRejected, ['request_requote']));
        $this->assertSame(PqrsWorkflow::DIAGNOSED, $requoted->status);
        $this->assertTrue($this->workflow->can($requoted, 'submit_quote'));

        $reassigned = $this->advance($this->newTicket(), array_merge($toRejected, ['assign']));
        $this->assertSame(PqrsWorkflow::ASSIGNED_PENDING_ACCEPT, $reassigned->status);
    }

    public function test_cancel_is_allowed_while_open_but_not_after_closing(): void
    {
        $open = $this->advance($this->newTicket(), ['validate', 'assign']);
        $cancelled = $this->workflow->apply($open, 'cancel', null, ['reason' => 'Duplicado']);
        $this->assertSame(PqrsWorkflow::CANCELLED, $cancelled->status);
        $this->assertNotNull($cancelled->cancelled_at);

        $this->assertFalse($this->workflow->can($cancelled, 'cancel'));
        $this->assertSame([], $this->workflow->availableTransitions($cancelled));
    }

    public function test_failed_side_effect_rolls_back_the_step(): void
    {
        $ticket = $this->newTicket();

        try {
            $this->workflow->apply($ticket, 'validate', null, [], function () {
                throw new RuntimeException('falló el efecto');
            });
        } catch (RuntimeException $exception) {
            // esperado
        }

        $this->assertSame(PqrsWorkflow::CREATED, $ticket->fresh()->status);
        $this->assertSame(0, PqrstLog::where('ticket_id', $ticket->id)->count());
    }

    public function test_available_transitions_are_filtered_by_actor(): void
    {
        $ticket = $this->newTicket();

        $this->assertSame(['validate', 'cancel'], $this->workflow->availableTransitions($ticket, PqrsWorkflow::ACTOR_OPERATOR));
        $this->assertSame([], $this->workflow->availableTransitions($ticket, PqrsWorkflow::ACTOR_CONTRACTOR));

        $quoted = $this->advance($ticket, ['validate', 'assign', 'accept', 'propose_visit', 'choose_visit',
            'report_diagnosis', 'submit_quote']);
        $this->assertSame(['approve_quote', 'reject_quote'], $this->workflow->availableTransitions($quoted, PqrsWorkflow::ACTOR_OWNER));
    }
}
