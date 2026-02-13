<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Payment;

class PaymentService
{
    /**
     * @return array{status:string, amount:float, expected:float}
     */
    public function process(Booking $booking, float $amount, ?string $simulate = null): array
    {
        $expected = (float) $booking->ticket->price * $booking->quantity;

        if ($simulate === Payment::STATUS_FAILED) {
            $status = Payment::STATUS_FAILED;
        } elseif ($simulate === Payment::STATUS_SUCCESS) {
            $status = Payment::STATUS_SUCCESS;
        } else {
            $status = $this->amountMatches($amount, $expected)
                ? Payment::STATUS_SUCCESS
                : Payment::STATUS_FAILED;
        }

        return [
            'status' => $status,
            'amount' => $amount,
            'expected' => $expected,
        ];
    }

    private function amountMatches(float $amount, float $expected): bool
    {
        return abs($amount - $expected) < 0.01;
    }
}
