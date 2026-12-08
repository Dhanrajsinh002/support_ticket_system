<?php

namespace App\Http\Controllers;

use App\Models\Ticket;
use App\Models\TicketAttachment;
use App\Models\TicketReply;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AttachmentController extends Controller
{
    use AuthorizesRequests;

    public function download(TicketAttachment $attachment): StreamedResponse
    {
        $attachable = $attachment->attachable;

        // Resolve the parent Ticket from either Ticket or TicketReply
        $ticket = match (true) {
            $attachable instanceof Ticket      => $attachable,
            $attachable instanceof TicketReply => $attachable->ticket,
            default                            => abort(404),
        };

        // Block IDOR: verify user can view the parent ticket
        $this->authorize('view', $ticket);

        // Block customers from downloading attachments attached to internal notes
        if (
            $attachment->attachable_type === TicketReply::class &&
            $attachable->is_internal &&
            auth()->user()->isCustomer()
        ) {
            abort(403, 'You are not authorized to access internal note attachments.');
        }

        abort_unless(Storage::disk('local')->exists($attachment->file_path), 404);

        return Storage::disk('local')->download(
            $attachment->file_path,
            $attachment->original_name
        );
    }
}
