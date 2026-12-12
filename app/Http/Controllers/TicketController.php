<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\RemembersIndexUrl;
use App\Models\Ticket;
use App\Models\TicketAttachment;
use App\Models\Department;
use App\Models\User;
use App\Models\Position;
use App\Services\TicketImageService;
use App\Support\AccessRuleService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Auth;

class TicketController extends Controller
{
    use RemembersIndexUrl;

    private const ACCESS_MODULE = 'tickets';

    protected function accessRules(): AccessRuleService
    {
        return app(AccessRuleService::class);
    }

    /**
     * Get the department manager for a given department
     */
    protected function getDepartmentManager($departmentId)
    {
        $managerPosition = Position::where('department_id', $departmentId)
            ->where('is_manager', true)
            ->first();
        
        if (!$managerPosition) {
            return null;
        }
        
        return User::where('position_id', $managerPosition->id)
            ->where('status', 'active')
            ->first();
    }

    /**
     * Check if user is a manager of a department
     */
    protected function isDepartmentManager($userId, $departmentId = null)
    {
        $user = $userId instanceof User ? $userId : User::find($userId);
        if (!$user) {
            return false;
        }

        if ($departmentId !== null) {
            return $this->accessRules()->canAccessDepartment($user, self::ACCESS_MODULE, 'manage_department', (int) $departmentId);
        }

        return !empty($this->getManagedDepartmentIds($user));
    }

    /**
     * Get user's managed department IDs
     */
    protected function getManagedDepartmentIds($userId)
    {
        $user = $userId instanceof User ? $userId : User::find($userId);
        if (!$user) {
            return [];
        }

        return $this->accessRules()->visibleDepartmentIds($user, self::ACCESS_MODULE, 'manage_department');
    }

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request, TicketImageService $imageService)
    {
        $this->rememberIndexUrl($request, 'tickets');

        $query = Ticket::query()->with(['creator', 'assignee', 'department', 'attachments']);

        // Filters
        $deadline = request('deadline');

        if ($deadline) {
            $query->where('deadline', $deadline);
        }

        if ($assignedTo = request('assigned_to')) {
            $query->where('assigned_to', $assignedTo);
        }

        $currentUserId = Auth::id();
        $currentUser = Auth::user();
        $canViewAllManagedDepartments = $this->accessRules()->canViewAllDepartments($currentUser, self::ACCESS_MODULE, 'manage_department');
        $viewOnlyDeptIds = $currentUser ? $this->getViewOnlyDepartmentIds($currentUser) : [];

        // Restrict visibility: creator OR assignee OR department manager (except for admins)
        if ($currentUserId && !$canViewAllManagedDepartments) {
            $managedDeptIds = $this->getManagedDepartmentIds($currentUserId);
            $visibleDepartmentIds = array_values(array_unique(array_merge($managedDeptIds, $viewOnlyDeptIds)));

            $query->where(function ($q) use ($currentUserId, $visibleDepartmentIds) {
                $q->where('assigned_to', $currentUserId)
                  ->orWhere('created_by', $currentUserId);
                
                if (!empty($visibleDepartmentIds)) {
                    $q->orWhereIn('department_id', $visibleDepartmentIds);
                }
            });
        } elseif (!$currentUserId) {
            // no authenticated user -> return none
            $query->whereRaw('0 = 1');
        }

        $tickets = $query
            ->orderByRaw('CASE WHEN deadline_request IS NOT NULL AND deadline_approved IS NULL THEN 0 ELSE 1 END')
            ->orderBy('created_at', 'desc')
            ->get();

        foreach ($tickets as $ticket) {
            foreach ($ticket->attachments as $attachment) {
                $imageService->ensureDisplayVariants($attachment->path);
            }
        }

        // include departments for filter
        $departments = Department::active()->select('id', 'name', 'code')->get();
        
        // include users for assignee filter (only users in departments user can manage)
        $users = User::select('id', 'name', 'email', 'department_id')->get();

        return Inertia::render('GMISL/Utility/Tickets/Index', [
            'tickets' => $tickets,
            'filters' => request()->only(['search', 'status', 'deadline', 'assigned_to', 'department_id', 'page']),
            'departments' => $departments,
            'createDepartments' => Department::active()
                ->when($viewOnlyDeptIds !== [], fn ($query) => $query->whereNotIn('id', $viewOnlyDeptIds))
                ->select('id', 'name', 'code')
                ->get(),
            'users' => $users,
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $viewOnlyDepartmentIds = $this->getViewOnlyDepartmentIds(Auth::user());

        return Inertia::render('GMISL/Utility/Tickets/Create', [
            'departments' => Department::active()
                ->when($viewOnlyDepartmentIds !== [], fn ($query) => $query->whereNotIn('id', $viewOnlyDepartmentIds))
                ->select('id', 'name', 'code')
                ->get(),
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request, TicketImageService $imageService)
    {
        $data = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'deadline' => 'required|date',
            'department_id' => 'required|exists:departments,id',
            'assigned_to' => 'nullable|exists:users,id',
            'attachments' => 'nullable|array',
            'attachments.*' => 'file|image|mimes:jpg,jpeg,png,bmp,gif,webp,avif|max:5120',
        ]);

        abort_if(in_array((int) $data['department_id'], $this->getViewOnlyDepartmentIds(Auth::user()), true), 403);

        $data['ticket_number'] = 'TKT-' . Str::upper(Str::random(8));
        $data['created_by'] = Auth::id();
        $data['deadline_approved'] = true; // Initial deadline is approved
        
        $ticket = Ticket::create($data);

        // Handle attachments
        if ($request->hasFile('attachments')) {
            foreach ($request->file('attachments') as $file) {
                $image = $imageService->store($file, (int) $ticket->id);
                $ticket->attachments()->create(array_merge([
                    'filename' => $file->getClientOriginalName(),
                ], $image));
            }
        }

        return $this->redirectToRememberedIndex($request, 'tickets', 'tickets.index')
            ->with('success', 'Ticket created successfully');
    }

    /**
     * Display the specified resource.
     */
    public function show(Ticket $ticket, TicketImageService $imageService)
    {
        $this->authorizeTicketReadVisibility($ticket);
        $ticket->load(['creator', 'assignee']);

        // Get users in the ticket's department for distribution
        $departmentUsers = [];
        if ($ticket->department_id) {
            $departmentUsers = User::where('department_id', $ticket->department_id)
                ->select('id', 'name', 'email')
                ->get();
        }

        // Check if current user is a manager of this ticket's department
        $isManager = $this->canManageTicketDepartment(Auth::user(), $ticket);
        
        // Check if current user is the assignee
        $isAssignee = $ticket->isAssignee(Auth::id());
        
        // Check if current user is the creator
        $isCreator = $ticket->isCreator(Auth::id());
        $hasRegularVisibility = $this->canViewTicket($ticket, Auth::user());
        $ticket->load([
            'creator',
            'assignee',
            'department',
            'resolvedBy',
            'closedBy',
            'attachments',
            'comments.user',
        ]);

        foreach ($ticket->attachments as $attachment) {
            $imageService->ensureDisplayVariants($attachment->path);
        }

        return Inertia::render('GMISL/Utility/Tickets/Show', [
            'ticket' => $ticket,
            'authUser' => [
                'id' => Auth::id(),
                'name' => Auth::user()->name,
                'email' => Auth::user()->email,
                'department_id' => Auth::user()->department_id,
                'position_id' => Auth::user()->position_id,
            ],
            'departmentEmployees' => $departmentUsers,
            'isManager' => $isManager,
            'isAssignee' => $isAssignee,
            'isCreator' => $isCreator,
            'canReopen' => $isCreator && $ticket->status === 'Closed',
            'canComment' => $hasRegularVisibility && $this->canCommentOnTicket($ticket, Auth::user()),
            'isAdmin' => (bool) Auth::user()?->is_admin,
        ]);
    }

    /**
     * Store a comment for the specified ticket.
     */
    public function storeComment(Request $request, Ticket $ticket)
    {
        $this->authorizeTicketVisibility($ticket);
        $ticket->loadMissing(['creator', 'assignee']);

        if ($ticket->status === 'Closed') {
            return redirect()->back()->withErrors(['comment' => 'Cannot add comments to a closed ticket.']);
        }

        if (!$this->canCommentOnTicket($ticket, Auth::user())) {
            return redirect()->back()->withErrors(['comment' => 'Only the requester department and assigned department can add comments.']);
        }

        $data = $request->validate([
            'comment' => 'required|string|max:2000',
        ]);

        $ticket->comments()->create([
            'user_id' => Auth::id(),
            'comment' => $data['comment'],
        ]);

        return redirect()->back()->with('success', 'Comment added successfully.');
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Ticket $ticket)
    {
        $this->authorizeTicketVisibility($ticket);

        return Inertia::render('GMISL/Utility/Tickets/Edit', [
            'ticket' => $ticket,
            'departments' => Department::active()->select('id', 'name', 'code')->get(),
            'users' => User::select('id', 'name', 'email', 'department_id')->get(),
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Ticket $ticket, TicketImageService $imageService)
    {
        $this->authorizeTicketVisibility($ticket);

        // Prevent editing closed tickets
        if ($ticket->status === 'Closed') {
            return redirect()->back()->withErrors(['error' => 'Cannot edit a closed ticket.']);
        }

        $data = $request->validate([
            'title' => 'nullable|string|max:255',
            'description' => 'nullable|string',
            'deadline' => 'nullable|date',
            'resolve_deadline' => 'nullable|date',
            'status' => 'nullable|in:Open,In Progress,On Hold,Resolved,Closed',
            'department_id' => 'nullable|exists:departments,id',
            'assigned_to' => 'nullable|exists:users,id',
            'attachments' => 'nullable|array',
            'attachments.*' => 'file|image|mimes:jpg,jpeg,png,bmp,gif,webp,avif|max:5120',
        ]);

        // If changing status from Resolved to In Progress (rejecting resolution), clear resolution notes
        if ($ticket->status === 'Resolved' && $data['status'] === 'In Progress') {
            $data['resolution_notes'] = null;
            $data['resolved_at'] = null;
            $data['resolved_by'] = null;
        }

        $ticket->update($data);

        // Handle additional attachments uploaded during edit
        if ($request->hasFile('attachments')) {
            foreach ($request->file('attachments') as $file) {
                $image = $imageService->store($file, (int) $ticket->id);
                $ticket->attachments()->create(array_merge([
                    'filename' => $file->getClientOriginalName(),
                ], $image));
            }
        }

        return $this->redirectToRememberedIndex($request, 'tickets', 'tickets.index')
            ->with('success', 'Ticket updated successfully');
    }

    /**
     * Distribute ticket to a specific user (manager only)
     */
    public function distribute(Request $request, Ticket $ticket)
    {
        $this->authorizeTicketVisibility($ticket);

        // Only department manager can distribute
        if (!$ticket->canDistribute(Auth::id())) {
            return redirect()->back()->withErrors(['error' => 'Only the department manager can distribute tickets.']);
        }

        $data = $request->validate([
            'assigned_to' => 'required|exists:users,id',
        ]);

        // Verify the assigned user is in the same department
        $assignedUser = User::find($data['assigned_to']);
        if ($assignedUser->department_id != $ticket->department_id) {
            return redirect()->back()->withErrors(['error' => 'You can only assign tickets to users in your department.']);
        }

        // Set status to In Progress when distributed
        $ticket->update([
            'assigned_to' => $data['assigned_to'],
            'status' => $ticket->status === 'Open' ? 'In Progress' : $ticket->status,
        ]);

        return redirect()->back()->with('success', 'Ticket distributed successfully.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request, Ticket $ticket, TicketImageService $imageService)
    {
        $this->authorizeTicketVisibility($ticket);

        if (!Auth::user()?->is_admin) {
            return redirect()->back()->withErrors(['error' => 'Only admin can delete tickets.']);
        }

        foreach ($ticket->attachments as $attachment) {
            $imageService->deleteStoredFiles($attachment->path);
        }

        $ticket->delete();
        return $this->redirectToRememberedIndex($request, 'tickets', 'tickets.index')
            ->with('success', 'Ticket deleted');
    }

    /**
     * Delete an attachment from a ticket.
     */
    public function destroyAttachment(Ticket $ticket, TicketAttachment $attachment, TicketImageService $imageService)
    {
        $this->authorizeTicketVisibility($ticket);

        // Prevent deleting attachments from closed or resolved tickets
        if ($ticket->status === 'Closed' || $ticket->status === 'Resolved') {
            return redirect()->back()->withErrors(['error' => 'Cannot delete attachments from closed or resolved tickets.']);
        }

        if ($attachment->ticket_id != $ticket->id) {
            abort(404);
        }

        $imageService->deleteStoredFiles($attachment->path);
        $attachment->delete();

        return redirect()->back()->with('success', 'Attachment deleted');
    }

    /**
     * Replace an existing attachment with a new uploaded file.
     */
    public function replaceAttachment(Request $request, Ticket $ticket, TicketAttachment $attachment, TicketImageService $imageService)
    {
        $this->authorizeTicketVisibility($ticket);

        if ($attachment->ticket_id != $ticket->id) {
            abort(404);
        }

        $data = $request->validate([
            'file' => 'required|image|mimes:jpg,jpeg,png,bmp,gif,webp,avif|max:5120',
        ]);

        $file = $request->file('file');
        $image = $imageService->store($file, (int) $ticket->id, 'file');
        $oldPath = $attachment->path;

        $attachment->update(array_merge([
            'filename' => $file->getClientOriginalName(),
        ], $image));
        $imageService->deleteStoredFiles($oldPath);

        return redirect()->back()->with('success', 'Attachment replaced');
    }

    /**
     * Update ticket status.
     * - Assignee can change status from Open, In Progress, On Hold
     * - When status is Resolved, only creator can change to Closed
     */
    public function updateStatus(Request $request, Ticket $ticket)
    {
        $this->authorizeTicketVisibility($ticket);

        $data = $request->validate([
            'status' => 'required|in:Open,In Progress,On Hold,Resolved,Closed',
        ]);

        $newStatus = $data['status'];
        $currentStatus = $ticket->status;
        $userId = Auth::id();

        // Validate transitions
        $validTransitions = [
            'Open' => ['In Progress', 'On Hold'],
            'In Progress' => ['On Hold', 'Open', 'Resolved'],
            'On Hold' => ['In Progress', 'Open'],
            'Resolved' => ['Closed', 'In Progress'],
            'Closed' => [],
        ];

        if (!isset($validTransitions[$currentStatus]) || !in_array($newStatus, $validTransitions[$currentStatus])) {
            return redirect()->back()->withErrors(['status' => "Cannot transition from {$currentStatus} to {$newStatus}."]);
        }

        // Closed tickets cannot be modified
        if ($currentStatus === 'Closed') {
            return redirect()->back()->withErrors(['status' => 'Closed tickets cannot be modified.']);
        }

        // When status is Resolved:
        // - Only creator can change to Closed
        // - Assignee can change to In Progress (reopen)
        if ($currentStatus === 'Resolved') {
            if ($newStatus === 'Closed') {
                // Only creator can close
                if (!$ticket->isCreator($userId)) {
                    return redirect()->back()->withErrors(['status' => 'Only the ticket creator can close the ticket.']);
                }
            } elseif ($newStatus === 'In Progress') {
                // Only assignee can reopen
                if (!$ticket->isAssignee($userId)) {
                    return redirect()->back()->withErrors(['status' => 'Only the assignee can reopen the ticket.']);
                }
            }
        } else {
            // For other statuses, only assignee can change
            if (!$ticket->isAssignee($userId)) {
                return redirect()->back()->withErrors(['status' => 'Only the assignee can change the status.']);
            }

            // Cannot change status if there's pending deadline request
            if ($ticket->hasPendingDeadlineRequest()) {
                return redirect()->back()->withErrors(['status' => 'Cannot change status while there is a pending deadline change request.']);
            }
        }

        $ticket->update(['status' => $newStatus]);

        return redirect()->back()->with('success', 'Status updated to ' . $newStatus);
    }

    /**
     * Resolve a ticket (set status to Resolved, add resolution notes, set resolved_at timestamp).
     * Auto-set resolve_deadline to today when resolved.
     * Optional attachment can be uploaded as proof of completion.
     */
    public function resolve(Request $request, Ticket $ticket, TicketImageService $imageService)
    {
        $this->authorizeTicketVisibility($ticket);

        // Only assignee can resolve
        if (!$ticket->isAssignee(Auth::id())) {
            return redirect()->back()->withErrors(['status' => 'Only the assignee can resolve the ticket.']);
        }

        // Only allow resolve if status is In Progress
        if ($ticket->status !== 'In Progress') {
            return redirect()->back()->withErrors(['status' => 'Ticket must be In Progress to resolve.']);
        }

        // Cannot resolve if there's pending deadline request
        if ($ticket->hasPendingDeadlineRequest()) {
            return redirect()->back()->withErrors(['status' => 'Cannot resolve while there is a pending deadline change request.']);
        }

        $data = $request->validate([
            'resolution_notes' => 'required|string|min:10',
            'attachment' => 'nullable|file|image|mimes:jpg,jpeg,png,bmp,gif,webp,avif|max:5120',
        ]);

        $ticket->update([
            'status' => 'Resolved',
            'resolution_notes' => $data['resolution_notes'],
            'resolved_at' => now(),
            'resolved_by' => Auth::id(),
            'resolve_deadline' => now()->toDateString(), // Auto-set to today when resolved
        ]);

        // Handle optional attachment upload
        if ($request->hasFile('attachment')) {
            $file = $request->file('attachment');
            $image = $imageService->store($file, (int) $ticket->id, 'attachment');
            $ticket->attachments()->create(array_merge([
                'filename' => $file->getClientOriginalName(),
            ], $image));
        }

        return redirect()->back()->with('success', 'Ticket resolved successfully.');
    }

    /**
     * Close a ticket (set status to Closed and set closed_at timestamp).
     */
    public function close(Ticket $ticket)
    {
        $this->authorizeTicketVisibility($ticket);

        // Only creator can close the ticket
        if (!$ticket->isCreator(Auth::id())) {
            return redirect()->back()->withErrors(['status' => 'Only the ticket creator can close the ticket.']);
        }

        // Only allow close if status is Resolved
        if ($ticket->status !== 'Resolved') {
            return redirect()->back()->withErrors(['status' => 'Ticket must be Resolved before closing.']);
        }

        $ticket->update([
            'status' => 'Closed',
            'closed_at' => now(),
            'closed_by' => Auth::id(),
        ]);

        return redirect()->back()->with('success', 'Ticket closed successfully.');
    }

    /**
     * Reopen a ticket (change from Resolved back to In Progress for re-work).
     * Only creator can reopen.
     */
    public function reopen(Ticket $ticket)
    {
        $this->authorizeTicketVisibility($ticket);

        // Only creator can reopen (not assignee)
        if (!$ticket->isCreator(Auth::id())) {
            return redirect()->back()->withErrors(['status' => 'Only the ticket creator can reopen the ticket.']);
        }

        // Only allow reopen if status is Resolved or Closed
        if ($ticket->status !== 'Resolved' && $ticket->status !== 'Closed') {
            return redirect()->back()->withErrors(['status' => 'Only Resolved or Closed tickets can be reopened.']);
        }

        $ticket->update([
            'status' => 'In Progress',
            'resolution_notes' => null,
            'resolved_at' => null,
            'resolved_by' => null,
            'resolve_deadline' => null, // Clear resolve_deadline when reopening
            'closed_at' => null,
            'closed_by' => null,
        ]);

        return redirect()->back()->with('success', 'Ticket reopened for further work.');
    }

    /**
     * Request deadline change (assignee only).
     */
    public function requestDeadlineChange(Request $request, Ticket $ticket)
    {
        $this->authorizeTicketVisibility($ticket);

        // Only assignee can request deadline change
        if (!$ticket->isAssignee(Auth::id())) {
            return redirect()->back()->withErrors(['error' => 'Only the assignee can request deadline changes.']);
        }

        $data = $request->validate([
            'deadline_request' => 'required|date|after:today',
        ]);

        $ticket->update([
            'deadline_request' => $data['deadline_request'],
            'deadline_approved' => null, // Reset approval status
        ]);

        return redirect()->back()->with('success', 'Deadline change requested. Waiting for approval from ticket creator.');
    }

    /**
     * Approve deadline change (creator only).
     */
    public function approveDeadlineChange(Request $request, Ticket $ticket)
    {
        $this->authorizeTicketVisibility($ticket);

        // Only creator can approve deadline change
        if (!$ticket->isCreator(Auth::id())) {
            return redirect()->back()->withErrors(['error' => 'Only the ticket creator can approve deadline changes.']);
        }

        // Check if there's a pending request
        if (!$ticket->hasPendingDeadlineRequest()) {
            return redirect()->back()->withErrors(['error' => 'No pending deadline change request.']);
        }

        $data = $request->validate([
            'approve' => 'required|boolean',
        ]);

        if ($data['approve']) {
            // Approve: apply the new deadline
            $ticket->update([
                'deadline' => $ticket->deadline_request,
                'deadline_request' => null,
                'deadline_approved' => true,
            ]);
            return redirect()->back()->with('success', 'Deadline change approved.');
        } else {
            // Reject: clear the request
            $ticket->update([
                'deadline_request' => null,
                'deadline_approved' => false,
            ]);
            return redirect()->back()->with('success', 'Deadline change rejected.');
        }
    }

    /**
     * Ensure current user can view/modify the ticket (creator, assignee, or department manager).
     */
    protected function authorizeTicketVisibility(Ticket $ticket)
    {
        $user = Auth::user();
        if (!$user) {
            abort(403);
        }

        if (!$this->canViewTicket($ticket, $user)) {
            abort(403);
        }
    }

    protected function authorizeTicketReadVisibility(Ticket $ticket): void
    {
        $user = Auth::user();
        if (!$user || (!$this->canViewTicket($ticket, $user) && !$this->canViewTicketDepartmentReadOnly($user, $ticket))) {
            abort(403);
        }
    }

    /**
     * @return array<int, int>
     */
    protected function getViewOnlyDepartmentIds(?User $user): array
    {
        if (!$user) {
            return [];
        }

        $departmentCodesByEmail = config('access_rules.modules.tickets.view_only_department_codes_by_email', []);
        $departmentCodes = $departmentCodesByEmail[strtolower(trim($user->email))] ?? [];

        if ($departmentCodes === []) {
            return [];
        }
        
        return Department::query()
            ->whereIn('code', $departmentCodes)
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    protected function canViewTicketDepartmentReadOnly(?User $user, Ticket $ticket): bool
    {
        return $user !== null
            && $ticket->department_id !== null
            && in_array((int) $ticket->department_id, $this->getViewOnlyDepartmentIds($user), true);
    }

    protected function canManageTicketDepartment(?User $user, Ticket $ticket): bool
    {
        if (!$user || !$ticket->department_id) {
            return false;
        }

        return $this->accessRules()->canAccessDepartment($user, self::ACCESS_MODULE, 'manage_department', (int) $ticket->department_id);
    }

    protected function canViewTicket(Ticket $ticket, ?User $user): bool
    {
        if (!$user) {
            return false;
        }

        if ((int) $ticket->created_by === (int) $user->id || (int) $ticket->assigned_to === (int) $user->id) {
            return true;
        }

        return $this->canManageTicketDepartment($user, $ticket);
    }

    protected function canCommentOnTicket(Ticket $ticket, ?User $user): bool
    {
        if (!$user || !$user->department_id) {
            return false;
        }

        $allowedDepartmentIds = array_filter([
            $ticket->creator?->department_id,
            $ticket->assignee?->department_id,
        ]);

        return in_array((int) $user->department_id, array_map('intval', $allowedDepartmentIds), true);
    }
}
