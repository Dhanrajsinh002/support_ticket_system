@extends('layouts.app')

@section('content')
<div class="row g-4">
    <div class="col-md-8">
        <!-- Ticket Header & Initial Description -->
        <div class="card shadow-sm mb-4">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <h5 class="mb-0">[{{ $ticket->number }}] {{ $ticket->subject }}</h5>
                <span class="badge bg-secondary">{{ $ticket->status->name }}</span>
            </div>
            <div class="card-body">
                <p style="white-space: pre-line;">{{ $ticket->description }}</p>

                @if($ticket->attachments->isNotEmpty())
                    <hr>
                    <small class="text-muted d-block mb-1">Attachments:</small>
                    @foreach($ticket->attachments as $attachment)
                        <a href="{{ route('attachments.download', $attachment) }}" class="btn btn-sm btn-outline-secondary me-1">
                            📎 {{ $attachment->original_name }}
                        </a>
                    @endforeach
                @endif
            </div>
        </div>

        <!-- Replies Thread -->
        <h5 class="mb-3">Conversation</h5>
        <div id="replies-container">
            @foreach($ticket->replies as $reply)
                @include('tickets.partials.reply-item', ['reply' => $reply])
            @endforeach
        </div>

        <!-- Async Fetch API Reply Form -->
        @can('reply', $ticket)
            <div class="card shadow-sm mt-4">
                <div class="card-header bg-white fw-bold">Post a Reply</div>
                <div class="card-body">
                    <div id="reply-errors" class="alert alert-danger d-none"></div>

                    <form id="reply-form" action="{{ route('tickets.reply', $ticket) }}" method="POST" enctype="multipart/form-data">
                        @csrf
                        <div class="mb-3">
                            <textarea name="body" id="reply-body" rows="4" class="form-control" placeholder="Write your message..." required></textarea>
                        </div>

                        <div class="mb-3">
                            <input type="file" name="attachments[]" id="reply-attachments" class="form-control" multiple accept=".pdf,.jpg,.jpeg,.png">
                        </div>

                        @can('addInternalNote', $ticket)
                            <div class="form-check mb-3">
                                <input class="form-check-input" type="checkbox" name="is_internal" value="1" id="is_internal">
                                <label class="form-check-label text-warning-emphasis fw-semibold" for="is_internal">
                                    Internal Note (Hidden from customer)
                                </label>
                            </div>
                        @endcan

                        <button type="submit" id="reply-submit-btn" class="btn btn-primary">Send Reply</button>
                    </form>
                </div>
            </div>
        @endcan
    </div>

    <!-- Sidebar: Controls & Activity Log -->
    <div class="col-md-4">
        <div class="card shadow-sm mb-4">
            <div class="card-header bg-white fw-bold">Ticket Details</div>
            <div class="card-body">
                <p class="mb-1"><strong>Customer:</strong> {{ $ticket->customer->name }}</p>
                <p class="mb-1"><strong>Category:</strong> {{ $ticket->category->name ?? '-' }}</p>
                <p class="mb-1"><strong>Priority:</strong> {{ $ticket->priority?->name ?? 'Normal' }}</p>
                <p class="mb-3"><strong>Assigned Agent:</strong> {{ $ticket->agent->name ?? 'Unassigned' }}</p>

                @can('assign', $ticket)
                    <form method="POST" action="{{ route('tickets.assign', $ticket) }}" class="mb-3">
                        @csrf
                        @method('PATCH')
                        <label class="form-label small fw-bold">Assign Agent</label>
                        <div class="input-group input-group-sm">
                            <select name="assigned_agent_id" class="form-select" required>
                                <option value="">Select Agent...</option>
                                @foreach($agents as $agent)
                                    <option value="{{ $agent->id }}" @selected($ticket->assigned_agent_id === $agent->id)>
                                        {{ $agent->name }}
                                    </option>
                                @endforeach
                            </select>
                            <button class="btn btn-outline-primary" type="submit">Assign</button>
                        </div>
                    </form>
                @endcan

                @can('changeStatus', $ticket)
                    <form method="POST" action="{{ route('tickets.status', $ticket) }}">
                        @csrf
                        @method('PATCH')
                        <label class="form-label small fw-bold">Change Status</label>
                        <div class="input-group input-group-sm">
                            <select name="status" class="form-select">
                                @foreach(\App\Enums\TicketStatus::cases() as $status)
                                    <option value="{{ $status->value }}" @selected($ticket->status === $status)>
                                        {{ $status->name }}
                                    </option>
                                @endforeach
                            </select>
                            <button class="btn btn-outline-dark" type="submit">Update</button>
                        </div>
                    </form>
                @endcan
            </div>
        </div>

        <div class="card shadow-sm">
            <div class="card-header bg-white fw-bold">Activity Log</div>
            <ul class="list-group list-group-flush small">
                @foreach($ticket->activities as $activity)
                    <li class="list-group-item">
                        <div>{{ $activity->description }}</div>
                        <small class="text-muted">by {{ $activity->user->name }} • {{ $activity->created_at->diffForHumans() }}</small>
                    </li>
                @endforeach
            </ul>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.getElementById('reply-form')?.addEventListener('submit', async function (e) {
    e.preventDefault();

    const form = e.target;
    const submitBtn = document.getElementById('reply-submit-btn');
    const errorBox = document.getElementById('reply-errors');
    const container = document.getElementById('replies-container');
    const formData = new FormData(form);

    submitBtn.disabled = true;
    errorBox.classList.add('d-none');
    errorBox.innerHTML = '';

    try {
        const response = await fetch(form.action, {
            method: 'POST',
            headers: {
                'Accept': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
            },
            body: formData
        });

        const data = await response.json();

        if (!response.ok) {
            const messages = data.errors
                ? Object.values(data.errors).flat().join('<br>')
                : (data.message || 'Failed to post reply.');
            errorBox.innerHTML = messages;
            errorBox.classList.remove('d-none');
            return;
        }

        container.insertAdjacentHTML('beforeend', data.html);
        form.reset();
    } catch (error) {
        errorBox.textContent = 'A network error occurred. Please try again.';
        errorBox.classList.remove('d-none');
    } finally {
        submitBtn.disabled = false;
    }
});
</script>
@endpush
