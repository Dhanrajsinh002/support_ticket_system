<div class="card mb-3 {{ $reply->is_internal ? 'border-warning bg-warning-subtle' : '' }}">
    <div class="card-header d-flex justify-content-between align-items-center bg-transparent">
        <div>
            <strong>{{ $reply->user->name }}</strong>
            @if($reply->is_internal)
                <span class="badge bg-warning text-dark ms-2">Internal Note</span>
            @endif
        </div>
        <small class="text-muted">{{ $reply->created_at->diffForHumans() }}</small>
    </div>
    <div class="card-body">
        <p class="mb-2" style="white-space: pre-line;">{{ $reply->body }}</p>
        @if($reply->attachments->isNotEmpty())
            <div class="mt-2 pt-2 border-top">
                <small class="text-muted d-block mb-1">Attachments:</small>
                @foreach($reply->attachments as $attachment)
                    <a href="{{ route('attachments.download', $attachment) }}" class="badge bg-light text-dark border text-decoration-none me-1">
                        📎 {{ $attachment->original_name }}
                    </a>
                @endforeach
            </div>
        @endif
    </div>
</div>
