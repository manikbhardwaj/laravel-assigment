<?php

namespace Database\Seeders;

use App\Models\Event;
use App\Models\User;
use Illuminate\Database\Seeder;

class EventSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $organizerIds = User::query()
            ->where('role', User::ROLE_ORGANIZER)
            ->pluck('id');

        if ($organizerIds->isEmpty()) {
            $organizerIds = User::factory()->organizer()->count(3)->create()->pluck('id');
        }

        Event::factory()
            ->count(5)
            ->make()
            ->each(function (Event $event) use ($organizerIds): void {
                $event->created_by = $organizerIds->random();
                $event->save();
            });
    }
}
