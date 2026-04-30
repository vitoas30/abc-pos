<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class TicketController extends Controller
{
    public function index()
    {
        $user = auth()->user();

        // My submitted tickets
        $myTickets = \App\Models\Ticket::where('user_id', $user->id)
            ->with(['project', 'assignee'])
            ->latest()
            ->paginate(10, ['*'], 'my_page');

        // Incoming requests assigned to me (as PM/Leader)
        $incomingRequests = \App\Models\Ticket::where('assigned_to', $user->id)
            ->with(['user', 'project'])
            ->latest()
            ->paginate(10, ['*'], 'in_page');

        return view('user.tickets.index', compact('myTickets', 'incomingRequests'));
    }

    public function create()
    {
        $projects = \App\Models\Project::all();
        // Potential assignees (PMs or Leaders)
        // For now, let's allow selecting any user or PM
        $pms = \App\Models\User::all();

        return view('user.tickets.create', compact('projects', 'pms'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'subject' => 'required|string|max:255',
            'description' => 'required|string',
            'priority' => 'required|in:low,medium,high',
            'category' => 'nullable|string',
            'project_id' => 'nullable|exists:projects,id',
            'assigned_to' => 'nullable|exists:users,id',
        ]);

        $type = 'task_request';
        $ticket_id = 'TKT-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(2)));

        $ticket = \App\Models\Ticket::create([
            'ticket_id' => $ticket_id,
            'type' => $type,
            'user_id' => auth()->id(),
            'project_id' => $request->project_id,
            'subject' => $request->subject,
            'description' => $request->description,
            'priority' => $request->priority,
            'category' => $request->category,
            'assigned_to' => $request->assigned_to,
            'status' => 'open',
        ]);

        // Notify Assignee
        if ($request->assigned_to) {
            $assignee = \App\Models\User::find($request->assigned_to);
            if ($assignee) {
                $assignee->notify(new \App\Notifications\SystemNotification(
                    "New Ticket Request",
                    "You have a new ticket request from " . auth()->user()->name . ": '{$request->subject}'",
                    'primary',
                    route('user.tickets.show', $ticket->id)
                ));
            }
        }

        return redirect()->route('user.tickets.index')->with('success', 'Permintaan berhasil dikirim!');
    }

    public function show($id)
    {
        $user = auth()->user();
        // User can see their own tickets OR tickets assigned to them
        $ticket = \App\Models\Ticket::where(function ($q) use ($user) {
            $q->where('user_id', $user->id)
                ->orWhere('assigned_to', $user->id);
        })->with(['user', 'assignee', 'project', 'responseTask'])->findOrFail($id);

        return view('user.tickets.show', compact('ticket'));
    }

    public function approveTask(Request $request, $id)
    {
        $ticket = \App\Models\Ticket::where('assigned_to', auth()->id())->findOrFail($id);

        if ($ticket->type != 'task_request' || $ticket->status != 'open') {
            return back()->with('error', 'Permintaan tidak valid atau sudah diproses.');
        }

        // Create the task
        $task = \App\Models\Task::create([
            'name' => $ticket->subject,
            'project_id' => $ticket->project_id,
            'description' => $ticket->description,
            'priority' => $ticket->priority,
            'status' => 'todo',
            'assigned_to' => $ticket->user_id, // Default assign back to requester? Or keep null.
            'created_by' => auth()->id(),
        ]);

        $ticket->update([
            'status' => 'resolved', // or 'closed'
            'response_task_id' => $task->id
        ]);

        // Notify Requester
        $ticket->user->notify(new \App\Notifications\SystemNotification(
            "Request Approved",
            "Your task request '{$ticket->subject}' has been approved and created as a task.",
            'success',
            route('user.tickets.show', $ticket->id)
        ));

        return redirect()->route('user.tickets.index')->with('success', 'Task berhasil dibuat dari permintaan!');
    }

    public function destroy($id)
    {
        $ticket = \App\Models\Ticket::where('user_id', auth()->id())
            ->where('status', 'open')
            ->findOrFail($id);

        $ticket->delete();

        return redirect()->route('user.tickets.index')->with('success', 'Tiket berhasil dihapus.');
    }
}
