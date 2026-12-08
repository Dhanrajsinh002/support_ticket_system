<?php

namespace App\Notifications;

use App\Models\TicketReply;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class NewTicketReplyNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public TicketReply $reply)
    {
    }

    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $ticket = $this->reply->ticket;

        return (new MailMessage)
            ->subject("New Reply on [{$ticket->number}] {$ticket->subject}")
            ->line("{$this->reply->user->name} replied to ticket #{$ticket->number}:")
            ->line($this->reply->body)
            ->action('View Ticket', url("/tickets/{$ticket->id}"));
    }

    public function toArray(object $notifiable): array
    {
        return [
            'ticket_id' => $this->reply->ticket_id,
            'reply_id' => $this->reply->id,
            'message' => "New reply on ticket {$this->reply->ticket->number}.",
        ];
    }
}
