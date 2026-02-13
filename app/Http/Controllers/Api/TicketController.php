<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\TicketStoreRequest;
use App\Http\Requests\TicketUpdateRequest;
use App\Models\Event;
use App\Models\Ticket;
use App\Models\User;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class TicketController extends Controller
{
    use ApiResponse;

    public function store(TicketStoreRequest $request, Event $event)
    {
        if (! $this->canManage($request->user(), $event)) {
            return $this->errorResponse('Forbidden.', 403);
        }

        $ticket = $event->tickets()->create($request->validated());

        Cache::forget('events:list:default');

        return $this->successResponse([
            'ticket' => $ticket,
        ], 'Ticket created successfully.', 201);
    }

    public function update(TicketUpdateRequest $request, Ticket $ticket)
    {
        if (! $this->canManage($request->user(), $ticket->event)) {
            return $this->errorResponse('Forbidden.', 403);
        }

        $ticket->update($request->validated());
        Cache::forget('events:list:default');

        return $this->successResponse([
            'ticket' => $ticket->refresh(),
        ], 'Ticket updated successfully.');
    }

    public function destroy(Request $request, Ticket $ticket)
    {
        if (! $this->canManage($request->user(), $ticket->event)) {
            return $this->errorResponse('Forbidden.', 403);
        }

        $ticket->delete();
        Cache::forget('events:list:default');

        return $this->successResponse(null, 'Ticket deleted successfully.');
    }

    private function canManage(User $user, Event $event): bool
    {
        if ($user->role === User::ROLE_ADMIN) {
            return true;
        }

        return $user->role === User::ROLE_ORGANIZER && $event->created_by === $user->id;
    }
}
