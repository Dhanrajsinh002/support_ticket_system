<?php

namespace App\Listeners;

use App\Events\ReplyAdded;
use App\Notifications\NewTicketReplyNotification;
use Illuminate\Contracts\Queue\ShouldQueue;

class SendReplyAddedNotification implements ShouldQueue
{
    public function handle(ReplyAdded $event): void
    {
        $reply = $event->reply;
        $ticket = $reply->ticket;

        // Crucial check: Never notify the customer for internal notes
        if ($reply->is_internal) {
            return;
        }

        // If an agent/admin replied, notify the customer
        if (! $reply->user->isCustomer()) {
            $ticket->customer->notify(new NewTicketReplyNotification($reply));
            return;
        }

        // If the customer replied and an agent is assigned, notify the agent
        if ($ticket->agent) {
            $ticket->agent->notify(new NewTicketReplyNotification($reply));
        }
    }
}
