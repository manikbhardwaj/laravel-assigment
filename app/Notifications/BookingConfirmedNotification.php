<?php

namespace App\Notifications;

use App\Models\Booking;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class BookingConfirmedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(private readonly Booking $booking)
    {
    }

    /**
     * @param  mixed  $notifiable
     * @return array<int, string>
     */
    public function via($notifiable): array
    {
        return ['mail'];
    }

    /**
     * @param  mixed  $notifiable
     */
    public function toMail($notifiable): MailMessage
    {
        $eventTitle = $this->booking->ticket->event->title ?? 'your event';

        return (new MailMessage())
            ->subject('Booking Confirmed')
            ->greeting('Hello ' . $notifiable->name . ',')
            ->line('Your booking has been confirmed.')
            ->line('Event: ' . $eventTitle)
            ->line('Quantity: ' . $this->booking->quantity);
    }
}
