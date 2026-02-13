<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\EventStoreRequest;
use App\Http\Requests\EventUpdateRequest;
use App\Models\Event;
use App\Models\User;
use App\Traits\ApiResponse;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class EventController extends Controller
{
    use ApiResponse;

    public function index(Request $request)
    {
        $perPage = (int) $request->integer('per_page', 10);
        $page = (int) $request->integer('page', 1);
        $search = $request->string('search')->toString() ?: $request->string('q')->toString();
        $from = $request->string('from')->toString();
        $to = $request->string('to')->toString();
        $location = $request->string('location')->toString();

        $cacheable = $page === 1
            && $perPage === 10
            && $search === ''
            && $from === ''
            && $to === ''
            && $location === '';

        if ($cacheable) {
            $payload = Cache::remember('events:list:default', now()->addMinutes(2), function () use ($perPage) {
                $events = $this->buildQuery()->orderBy('date')->paginate($perPage);

                return $this->formatPagination($events);
            });

            return $this->successResponse($payload);
        }

        $events = $this->buildQuery($search, $from, $to, $location)
            ->orderBy('date')
            ->paginate($perPage);

        return $this->successResponse($this->formatPagination($events));
    }

    public function show(Event $event)
    {
        $event->load('tickets');

        return $this->successResponse([
            'event' => $event,
        ]);
    }

    public function store(EventStoreRequest $request)
    {
        $event = Event::create([
            'title' => $request->input('title'),
            'description' => $request->input('description'),
            'date' => $request->input('date'),
            'location' => $request->input('location'),
            'created_by' => $request->user()->id,
        ]);

        Cache::forget('events:list:default');

        return $this->successResponse([
            'event' => $event,
        ], 'Event created successfully.', 201);
    }

    public function update(EventUpdateRequest $request, Event $event)
    {
        if (! $this->canManage($request->user(), $event)) {
            return $this->errorResponse('Forbidden.', 403);
        }

        $event->update($request->validated());

        Cache::forget('events:list:default');

        return $this->successResponse([
            'event' => $event->refresh(),
        ], 'Event updated successfully.');
    }

    public function destroy(Request $request, Event $event)
    {
        if (! $this->canManage($request->user(), $event)) {
            return $this->errorResponse('Forbidden.', 403);
        }

        $event->delete();
        Cache::forget('events:list:default');

        return $this->successResponse(null, 'Event deleted successfully.');
    }

    private function buildQuery(
        string $search = '',
        string $from = '',
        string $to = '',
        string $location = ''
    ): Builder {
        $query = Event::query();

        if ($search !== '') {
            $query->searchByTitle($search);
        }

        if ($from !== '' || $to !== '') {
            $query->filterByDate($from ?: null, $to ?: null);
        }

        if ($location !== '') {
            $query->where('location', 'like', '%' . $location . '%');
        }

        return $query;
    }

    /**
     * @param  \Illuminate\Pagination\LengthAwarePaginator<\App\Models\Event>  $events
     * @return array<string, mixed>
     */
    private function formatPagination($events): array
    {
        return [
            'events' => $events->items(),
            'pagination' => [
                'current_page' => $events->currentPage(),
                'last_page' => $events->lastPage(),
                'per_page' => $events->perPage(),
                'total' => $events->total(),
            ],
        ];
    }

    private function canManage(User $user, Event $event): bool
    {
        if ($user->role === User::ROLE_ADMIN) {
            return true;
        }

        return $user->role === User::ROLE_ORGANIZER && $event->created_by === $user->id;
    }
}
