<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class EventTest extends TestCase
{
    use RefreshDatabase;

    public function test_organizer_can_create_event(): void
    {
        $organizer = User::factory()->organizer()->create();
        Sanctum::actingAs($organizer);

        $response = $this->postJson('/api/events', [
            'title' => 'Tech Summit',
            'description' => 'Annual gathering',
            'date' => now()->addWeek()->toDateTimeString(),
            'location' => 'New York',
        ]);

        $response->assertStatus(201)->assertJson([
            'success' => true,
        ]);

        $this->assertDatabaseHas('events', [
            'title' => 'Tech Summit',
            'created_by' => $organizer->id,
        ]);
    }

    public function test_event_list_is_public(): void
    {
        Event::factory()->count(2)->create();

        $response = $this->getJson('/api/events');

        $response->assertOk()->assertJson([
            'success' => true,
        ]);
    }
}
