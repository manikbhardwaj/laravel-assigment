<?php

namespace Database\Seeders;

use App\Models\Event;
use App\Models\Ticket;
use Illuminate\Database\Seeder;

class TicketSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $eventIds = Event::query()->pluck('id');

        if ($eventIds->isEmpty()) {
            $eventIds = Event::factory()->count(5)->create()->pluck('id');
        }

        Ticket::factory()
            ->count(15)
            ->make()
            ->each(function (Ticket $ticket) use ($eventIds): void {
                $ticket->event_id = $eventIds->random();
                $ticket->save();
            });
    }
}
