<?php

namespace App\Http\Controllers;

use App\Enums\TicketStatus;
use App\Enums\UserRole;
use App\Http\Requests\StoreReplyRequest;
use App\Http\Requests\StoreTicketRequest;
use App\Models\Category;
use App\Models\Ticket;
use App\Models\User;
use App\Services\TicketService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TicketController extends Controller
{
    use AuthorizesRequests;

    public function __construct(protected TicketService $ticketService)
    {
    }

    public function index(Request $request): View
    {
        $user = $request->user();

        $query = Ticket::with(['category', 'customer', 'agent'])
            ->filter($request->all())
            ->latest();

        if ($user->isCustomer()) {
            $query->where('customer_id', $user->id);
        } elseif ($user->isAgent()) {
            $query->where('assigned_agent_id', $user->id);
        }

        $tickets = $query->paginate(10)->withQueryString();
        $categories = Category::all();

        $stats = null;
        if ($user->isAdmin()) {
            $stats = [
                'total'       => Ticket::count(),
                'open'        => Ticket::where('status', TicketStatus::Open)->count(),
                'in_progress' => Ticket::where('status', TicketStatus::InProgress)->count(),
                'closed'      => Ticket::where('status', TicketStatus::Closed)->count(),
            ];
        }

        return view('tickets.index', compact('tickets', 'categories', 'stats'));
    }

    public function create(): View
    {
        $categories = Category::all();

        return view('tickets.create', compact('categories'));
    }

    public function store(StoreTicketRequest $request): RedirectResponse
    {
        $ticket = $this->ticketService->createTicket(
            $request->user(),
            $request->validated(),
            $request->file('attachments', [])
        );

        return redirect()
            ->route('tickets.show', $ticket)
            ->with('success', "Ticket {$ticket->number} created successfully.");
    }

    public function show(Request $request, Ticket $ticket): View
    {
        $this->authorize('view', $ticket);

        $ticket->load([
            'category',
            'customer',
            'agent',
            'attachments',
            'activities.user',
            'replies' => function ($query) use ($request) {
                if ($request->user()->isCustomer()) {
                    $query->where('is_internal', false);
                }
                $query->with(['user', 'attachments'])->oldest();
            },
        ]);

        $agents = $request->user()->isAdmin()
            ? User::where('role', UserRole::Agent)->get()
            : collect();

        return view('tickets.show', compact('ticket', 'agents'));
    }

    public function reply(StoreReplyRequest $request, Ticket $ticket): JsonResponse|RedirectResponse
    {
        if ($request->boolean('is_internal')) {
            $this->authorize('addInternalNote', $ticket);
        } else {
            $this->authorize('reply', $ticket);
        }

        $reply = $this->ticketService->addReply(
            $ticket,
            $request->user(),
            $request->validated(),
            $request->file('attachments', [])
        );

        $reply->load(['user', 'attachments']);

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Reply added successfully.',
                'html'    => view('tickets.partials.reply-item', compact('reply'))->render(),
            ]);
        }

        return back()->with('success', 'Reply added.');
    }

    public function assign(Request $request, Ticket $ticket): RedirectResponse
    {
        $this->authorize('assign', $ticket);

        $validated = $request->validate([
            'assigned_agent_id' => ['required', 'exists:users,id'],
        ]);

        $agent = User::findOrFail($validated['assigned_agent_id']);
        $this->ticketService->assignAgent($ticket, $agent, $request->user());

        return back()->with('success', "Assigned to {$agent->name}.");
    }

    public function changeStatus(Request $request, Ticket $ticket): RedirectResponse
    {
        $this->authorize('changeStatus', $ticket);

        $validated = $request->validate([
            'status' => ['required', Rule::enum(TicketStatus::class)],
        ]);

        $this->ticketService->changeStatus(
            $ticket,
            TicketStatus::from($validated['status']),
            $request->user()
        );

        return back()->with('success', 'Ticket status updated.');
    }
}
