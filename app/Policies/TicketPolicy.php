<?php

namespace App\Policies;

use App\Enums\TicketStatus;
use App\Models\Ticket;
use App\Models\User;

class TicketPolicy
{
    /**
     * Determine whether the user can view the ticket.
     */
    public function view(User $user, Ticket $ticket): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        if ($user->isAgent()) {
            return $ticket->assigned_agent_id === $user->id;
        }

        if ($user->isCustomer()) {
            return $ticket->customer_id === $user->id;
        }

        return false;
    }

    /**
     * Determine whether the user can reply to the ticket.
     */
    public function reply(User $user, Ticket $ticket): bool
    {
        if ($ticket->status === TicketStatus::Closed) {
            return false;
        }

        return $this->view($user, $ticket);
    }

    /**
     * Determine whether the user can add an internal note.
     */
    public function addInternalNote(User $user, Ticket $ticket): bool
    {
        return $user->isAdmin() || ($user->isAgent() && $ticket->assigned_agent_id === $user->id);
    }

    /**
     * Determine whether the user can assign an agent to the ticket.
     */
    public function assign(User $user): bool
    {
        return $user->isAdmin();
    }

    /**
     * Determine whether the user can change the ticket status.
     */
    public function changeStatus(User $user, Ticket $ticket): bool
    {
        return $user->isAdmin() || ($user->isAgent() && $ticket->assigned_agent_id === $user->id);
    }
}
