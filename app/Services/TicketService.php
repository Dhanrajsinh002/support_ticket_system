<?php

namespace App\Services;

use App\Enums\TicketStatus;
use App\Events\ReplyAdded;
use App\Events\TicketAssigned;
use App\Events\TicketCreated;
use App\Models\Ticket;
use App\Models\TicketReply;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

class TicketService
{
    public function createTicket(User $customer, array $data, array $files = []): Ticket
    {
        return DB::transaction(function () use ($customer, $data, $files) {
            $ticket = Ticket::create([
                'customer_id' => $customer->id,
                'category_id' => $data['category_id'],
                'subject'     => $data['subject'],
                'description' => $data['description'],
                'priority'    => $data['priority'] ?? null,
                'status'      => TicketStatus::Open,
            ]);

            $this->storeAttachments($ticket, $files);

            $ticket->activities()->create([
                'user_id'     => $customer->id,
                'action'      => 'created',
                'description' => 'Ticket created',
            ]);

            TicketCreated::dispatch($ticket);

            return $ticket;
        });
    }

    public function assignAgent(Ticket $ticket, User $agent, User $admin): Ticket
    {
        return DB::transaction(function () use ($ticket, $agent, $admin) {
            $updates = ['assigned_agent_id' => $agent->id];

            if ($ticket->status === TicketStatus::Open) {
                $updates['status'] = TicketStatus::InProgress;
            }

            $ticket->update($updates);

            $ticket->activities()->create([
                'user_id' => $admin->id,
                'description' => "Assigned to {$agent->name}",
            ]);

            TicketAssigned::dispatch($ticket, $agent);

            return $ticket;
        });
    }

    public function addReply(Ticket $ticket, User $author, array $data, array $files = []): TicketReply
    {
        return DB::transaction(function () use ($ticket, $author, $data, $files) {
            $isInternal = $author->isCustomer() ? false : (bool) ($data['is_internal'] ?? false);

            $reply = $ticket->replies()->create([
                'user_id' => $author->id,
                'body' => $data['body'],
                'is_internal' => $isInternal,
            ]);

            $this->storeAttachments($reply, $files);

            $ticket->activities()->create([
                'user_id' => $author->id,
                'description' => $isInternal ? 'Added an internal note' : 'Added a reply',
            ]);

            ReplyAdded::dispatch($reply);

            return $reply;
        });
    }

    public function changeStatus(Ticket $ticket, TicketStatus $newStatus, User $actor): Ticket
    {
        return DB::transaction(function () use ($ticket, $newStatus, $actor) {
            $oldStatus = $ticket->status;

            $ticket->update([
                'status' => $newStatus,
            ]);

            $ticket->activities()->create([
                'user_id' => $actor->id,
                'description' => "Status changed from {$oldStatus->value} to {$newStatus->value}",
            ]);

            return $ticket;
        });
    }

    /**
     * Store up to 2 attachments on the local private disk for a Ticket or TicketReply.
     */
    protected function storeAttachments(Ticket|TicketReply $attachable, array $files): void
    {
        $files = array_slice($files, 0, 2);

        foreach ($files as $file) {
            if ($file instanceof UploadedFile) {
                $path = $file->store('attachments', 'local');

                $attachable->attachments()->create([
                    'original_name' => $file->getClientOriginalName(),
                    'file_path' => $path,
                    'mime_type' => $file->getClientMimeType(),
                    'file_size' => $file->getSize(),
                ]);
            }
        }
    }
}
