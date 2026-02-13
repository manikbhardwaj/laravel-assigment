<?php

namespace App\Http\Middleware;

use App\Models\Booking;
use App\Models\Ticket;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class PreventDoubleBooking
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $ticketParam = $request->route('ticket');
        $ticketId = $ticketParam instanceof Ticket ? $ticketParam->id : $ticketParam;

        if ($user && $ticketId) {
            $exists = Booking::query()
                ->where('user_id', $user->id)
                ->where('ticket_id', $ticketId)
                ->where('status', '!=', Booking::STATUS_CANCELLED)
                ->exists();

            if ($exists) {
                return response()->json([
                    'success' => false,
                    'message' => 'You already have a booking for this ticket.',
                ], 409);
            }
        }

        return $next($request);
    }
}
