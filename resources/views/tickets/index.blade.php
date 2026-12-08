@extends('layouts.app')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h3 class="mb-0">Tickets</h3>
    @if(auth()->user()->isCustomer())
        <a href="{{ route('tickets.create') }}" class="btn btn-primary">+ New Ticket</a>
    @endif
</div>

@if($stats)
    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <div class="card text-bg-secondary"><div class="card-body"><h6>Total</h6><h3>{{ $stats['total'] }}</h3></div></div>
        </div>
        <div class="col-md-3">
            <div class="card text-bg-primary"><div class="card-body"><h6>Open</h6><h3>{{ $stats['open'] }}</h3></div></div>
        </div>
        <div class="col-md-3">
            <div class="card text-bg-warning"><div class="card-body"><h6>In Progress</h6><h3>{{ $stats['in_progress'] }}</h3></div></div>
        </div>
        <div class="col-md-3">
            <div class="card text-bg-success"><div class="card-body"><h6>Closed</h6><h3>{{ $stats['closed'] }}</h3></div></div>
        </div>
    </div>
@endif

<form method="GET" action="{{ route('tickets.index') }}" class="card card-body mb-4">
    <div class="row g-2">
        <div class="col-md-4">
            <input type="text" name="search" value="{{ request('search') }}" class="form-control" placeholder="Search ticket # or subject...">
        </div>
        <div class="col-md-2">
            <select name="status" class="form-select">
                <option value="">All Statuses</option>
                @foreach(\App\Enums\TicketStatus::cases() as $status)
                    <option value="{{ $status->value }}" @selected(request('status') === $status->value)>{{ $status->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2">
            <select name="priority" class="form-select">
                <option value="">All Priorities</option>
                @foreach(\App\Enums\TicketPriority::cases() as $priority)
                    <option value="{{ $priority->value }}" @selected(request('priority') === $priority->value)>{{ $priority->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2">
            <select name="category_id" class="form-select">
                <option value="">All Categories</option>
                @foreach($categories as $category)
                    <option value="{{ $category->id }}" @selected(request('category_id') == $category->id)>{{ $category->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2 d-flex gap-1">
            <button type="submit" class="btn btn-dark w-100">Filter</button>
            <a href="{{ route('tickets.index') }}" class="btn btn-outline-secondary">Reset</a>
        </div>
    </div>
</form>

<div class="card shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover mb-0 align-middle">
            <thead class="table-light">
                <tr>
                    <th>Ticket #</th>
                    <th>Subject</th>
                    <th>Category</th>
                    <th>Customer</th>
                    <th>Agent</th>
                    <th>Priority</th>
                    <th>Status</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse($tickets as $ticket)
                    <tr>
                        <td class="fw-bold">{{ $ticket->number }}</td>
                        <td>{{ $ticket->subject }}</td>
                        <td>{{ $ticket->category->name ?? '-' }}</td>
                        <td>{{ $ticket->customer->name }}</td>
                        <td>{{ $ticket->agent->name ?? 'Unassigned' }}</td>
                        <td><span class="badge bg-info text-dark">{{ $ticket->priority?->name ?? 'Normal' }}</span></td>
                        <td><span class="badge bg-secondary">{{ $ticket->status->name }}</span></td>
                        <td><a href="{{ route('tickets.show', $ticket) }}" class="btn btn-sm btn-outline-primary">View</a></td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="text-center py-4 text-muted">No tickets found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="mt-3">
    {{ $tickets->links() }}
</div>
@endsection
