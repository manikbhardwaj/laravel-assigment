<?php

namespace Database\Seeders;

use App\Models\Booking;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Database\Seeder;

class BookingSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $customerIds = User::query()
            ->where('role', User::ROLE_CUSTOMER)
            ->pluck('id');

        if ($customerIds->isEmpty()) {
            $customerIds = User::factory()->count(10)->create()->pluck('id');
        }

        $tickets = Ticket::query()->get();

        if ($tickets->isEmpty()) {
            $tickets = Ticket::factory()->count(15)->create();
        }

        $statuses = [
            Booking::STATUS_PENDING,
            Booking::STATUS_CONFIRMED,
            Booking::STATUS_CANCELLED,
        ];

        $created = 0;
        while ($created < 20) {
            $ticket = $tickets->random();
            if ($ticket->quantity < 1) {
                continue;
            }

            $quantity = fake()->numberBetween(1, min(5, $ticket->quantity));
            $status = fake()->randomElement($statuses);

            Booking::create([
                'user_id' => $customerIds->random(),
                'ticket_id' => $ticket->id,
                'quantity' => $quantity,
                'status' => $status,
            ]);

            if ($status !== Booking::STATUS_CANCELLED) {
                $ticket->decrement('quantity', $quantity);
            }

            $created++;
        }
    }
}
