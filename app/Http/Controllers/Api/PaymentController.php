<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\PaymentStoreRequest;
use App\Models\Booking;
use App\Models\Payment;
use App\Models\User;
use App\Notifications\BookingConfirmedNotification;
use App\Services\PaymentService;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PaymentController extends Controller
{
    use ApiResponse;

    public function store(PaymentStoreRequest $request, Booking $booking, PaymentService $paymentService)
    {
        $user = $request->user();

        if ($booking->user_id !== $user->id) {
            return $this->errorResponse('Forbidden.', 403);
        }

        if ($booking->status === Booking::STATUS_CANCELLED) {
            return $this->errorResponse('Cannot pay for a cancelled booking.', 409);
        }

        if ($booking->payment) {
            return $this->errorResponse('Payment already exists for this booking.', 409);
        }

        $result = $paymentService->process(
            $booking->load('ticket.event'),
            (float) $request->input('amount'),
            $request->input('simulate')
        );

        $payment = null;

        DB::transaction(function () use ($booking, $result, &$payment) {
            $payment = Payment::create([
                'booking_id' => $booking->id,
                'amount' => $result['amount'],
                'status' => $result['status'],
            ]);

            if ($result['status'] === Payment::STATUS_SUCCESS) {
                $booking->update([
                    'status' => Booking::STATUS_CONFIRMED,
                ]);
            }
        });

        if ($result['status'] === Payment::STATUS_SUCCESS) {
            $booking->user->notify(new BookingConfirmedNotification($booking));
        }

        return $this->successResponse([
            'payment' => $payment,
            'booking' => $booking->refresh(),
            'expected_amount' => $result['expected'],
        ], $result['status'] === Payment::STATUS_SUCCESS ? 'Payment successful.' : 'Payment failed.');
    }

    public function show(Request $request, Payment $payment)
    {
        $user = $request->user();

        if ($user->role !== User::ROLE_ADMIN && $payment->booking->user_id !== $user->id) {
            return $this->errorResponse('Forbidden.', 403);
        }

        return $this->successResponse([
            'payment' => $payment->load('booking.ticket.event'),
        ]);
    }
}
