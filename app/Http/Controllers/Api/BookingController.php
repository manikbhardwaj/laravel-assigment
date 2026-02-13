<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\BookingStoreRequest;
use App\Models\Booking;
use App\Models\Payment;
use App\Models\Ticket;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BookingController extends Controller
{
    use ApiResponse;

    public function store(BookingStoreRequest $request, Ticket $ticket)
    {
        $user = $request->user();
        $quantity = (int) $request->input('quantity');

        return DB::transaction(function () use ($ticket, $user, $quantity) {
            $lockedTicket = Ticket::query()->lockForUpdate()->find($ticket->id);

            if (! $lockedTicket || $lockedTicket->quantity < $quantity) {
                return $this->errorResponse('Not enough tickets available.', 409);
            }

            $booking = Booking::create([
                'user_id' => $user->id,
                'ticket_id' => $lockedTicket->id,
                'quantity' => $quantity,
                'status' => Booking::STATUS_PENDING,
            ]);

            $lockedTicket->decrement('quantity', $quantity);

            return $this->successResponse([
                'booking' => $booking,
            ], 'Booking created successfully.', 201);
        });
    }

    public function index(Request $request)
    {
        $bookings = Booking::query()
            ->with(['ticket.event', 'payment'])
            ->where('user_id', $request->user()->id)
            ->latest()
            ->get();

        return $this->successResponse([
            'bookings' => $bookings,
        ]);
    }

    public function cancel(Request $request, Booking $booking)
    {
        if ($booking->user_id !== $request->user()->id) {
            return $this->errorResponse('Forbidden.', 403);
        }

        if ($booking->status === Booking::STATUS_CANCELLED) {
            return $this->errorResponse('Booking already cancelled.', 409);
        }

        DB::transaction(function () use ($booking) {
            $booking->update([
                'status' => Booking::STATUS_CANCELLED,
            ]);

            $booking->ticket()->increment('quantity', $booking->quantity);

            if ($booking->payment && $booking->payment->status === Payment::STATUS_SUCCESS) {
                $booking->payment->update([
                    'status' => Payment::STATUS_REFUNDED,
                ]);
            }
        });

        return $this->successResponse([
            'booking' => $booking->refresh()->load(['ticket.event', 'payment']),
        ], 'Booking cancelled successfully.');
    }
}
