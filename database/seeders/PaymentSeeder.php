<?php

namespace Database\Seeders;

use App\Models\Booking;
use App\Models\Payment;
use Illuminate\Database\Seeder;

class PaymentSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $bookings = Booking::query()
            ->with('ticket')
            ->doesntHave('payment')
            ->get();

        $bookings->take(15)->each(function (Booking $booking): void {
            $amount = $booking->ticket ? $booking->ticket->price * $booking->quantity : 0;
            $status = $booking->status === Booking::STATUS_CONFIRMED
                ? Payment::STATUS_SUCCESS
                : Payment::STATUS_FAILED;

            Payment::create([
                'booking_id' => $booking->id,
                'amount' => $amount,
                'status' => $status,
            ]);
        });
    }
}
