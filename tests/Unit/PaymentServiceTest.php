<?php

namespace Tests\Unit;

use App\Models\Booking;
use App\Models\Event;
use App\Models\Ticket;
use App\Models\User;
use App\Models\Payment;
use App\Services\PaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaymentServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_payment_service_marks_success_for_matching_amount(): void
    {
        $user = User::factory()->create();
        $event = Event::factory()->create();
        $ticket = Ticket::factory()->create([
            'event_id' => $event->id,
            'price' => 25,
        ]);

        $booking = Booking::create([
            'user_id' => $user->id,
            'ticket_id' => $ticket->id,
            'quantity' => 2,
            'status' => Booking::STATUS_PENDING,
        ]);

        $service = new PaymentService();
        $result = $service->process($booking->load('ticket'), 50.00);

        $this->assertSame(Payment::STATUS_SUCCESS, $result['status']);
    }

    public function test_payment_service_marks_failed_for_mismatch(): void
    {
        $user = User::factory()->create();
        $event = Event::factory()->create();
        $ticket = Ticket::factory()->create([
            'event_id' => $event->id,
            'price' => 40,
        ]);

        $booking = Booking::create([
            'user_id' => $user->id,
            'ticket_id' => $ticket->id,
            'quantity' => 1,
            'status' => Booking::STATUS_PENDING,
        ]);

        $service = new PaymentService();
        $result = $service->process($booking->load('ticket'), 10.00);

        $this->assertSame(Payment::STATUS_FAILED, $result['status']);
    }
}
