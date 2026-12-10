<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\RequestCategory;
use App\Models\RequestStatusLog;
use App\Models\ServiceRequest;
use App\Models\TicketMessage;
use App\Models\User;
use App\Services\GeminiService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class RequestController extends Controller
{
    private function isRestaurantOnly(): bool
    {
        $user = auth()->user();
        return $user
            && $user->roles()->exists()
            && $user->hasRole('restaurant')
            && !$user->hasAnyRole(['admin', 'owner', 'front_desk', 'maintenance', 'maintenance_supervisor', 'housekeeping']);
    }

    public function index(Request $request)
    {
        if ($this->isRestaurantOnly()) {
            return redirect()->route('food.orders')
                ->with('error', 'Kitchen accounts only have access to Food Orders & Times Square Menu.');
        }

        \App\Services\StatusProgressionService::runAutoProgression();

        // Service & Maintenance Requests: All Open / Active (+ recent 24h) by default so sidebar pending badges always match
        $period = $request->query('period', 'active');

        $query = ServiceRequest::with(['room', 'category', 'assignedTo', 'aiTriage'])
            ->withCount([
                'messages',
                'messages as unread_guest_messages_count' => fn($q) => $q->where('sender_type', 'guest')->where('is_read', false),
            ]);

        // Date / queue cycle scoping
        if ($period === 'active') {
            $query->where(function ($q) {
                $q->whereNotIn('status', ['resolved', 'closed'])
                  ->orWhere('created_at', '>=', now()->subHours(24));
            });
        } elseif ($period === 'current_month') {
            $query->where('created_at', '>=', now()->startOfMonth());
        } elseif ($period === 'last_month') {
            $query->whereBetween('created_at', [
                now()->subMonth()->startOfMonth(),
                now()->subMonth()->endOfMonth(),
            ]);
        } elseif ($period === '24h') {
            $query->where('created_at', '>=', now()->subHours(24));
        }
        // If $period === 'all', show all-time history

        // Auto-scope Maintenance and Housekeeping personnel unconditionally to their department/assigned tickets
        $authUser = auth()->user();
        $isMaintOnly = $authUser && $authUser->isMaintenanceOnly();
        $isHousekeepingOnly = $authUser && $authUser->isHousekeepingOnly();
        $isCombinedFieldOnly = $authUser && !$isMaintOnly && !$isHousekeepingOnly && $authUser->isScopedNonFrontOffice();

        if ($isMaintOnly && !$request->filled('room')) {
            $query->where(function ($q) use ($authUser) {
                $q->where('type', 'maintenance')
                  ->orWhereIn('department', ['Maintenance', 'Engineering'])
                  ->orWhere('assigned_to', $authUser->id);
            });
        } elseif ($isHousekeepingOnly && !$request->filled('room')) {
            $query->where(function ($q) use ($authUser) {
                $q->where('department', 'Housekeeping')
                  ->orWhere('assigned_to', $authUser->id);
            });
        } elseif ($isCombinedFieldOnly && !$request->filled('room')) {
            $query->where(function ($q) use ($authUser) {
                $q->where('type', 'maintenance')
                  ->orWhereIn('department', ['Maintenance', 'Engineering', 'Housekeeping'])
                  ->orWhere('assigned_to', $authUser->id);
            });
        }

        if ($request->filled('type')) {
            if ($request->type === 'event') {
                $query->where(function ($q) {
                    $q->whereHas('category', fn($c) => $c->whereRaw("(LOWER(name) LIKE '%event%' OR LOWER(name) LIKE '%function hall%')"))
                      ->orWhere('description', 'like', '%FUNCTION HALL%');
                });
            } else {
                $query->where('type', $request->type);
            }
        }
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('priority')) {
            $query->where('priority', strtolower(trim((string) $request->priority)));
        }
        if ($request->filled('department')) {
            $deptFilter = strtolower(trim((string) $request->department));
            if ($deptFilter === 'maintenance' || $deptFilter === 'engineering') {
                $query->whereIn('department', ['Maintenance', 'Engineering']);
            } elseif ($deptFilter === 'housekeeping') {
                $query->where('department', 'Housekeeping');
            } elseif ($deptFilter === 'front desk') {
                $query->where('department', 'Front Desk');
            } else {
                $query->whereRaw("LOWER(COALESCE(department, '')) = ?", [$deptFilter]);
            }
        }
        if ($request->filled('room')) {
            $roomNum = trim((string) $request->room);
            $query->whereHas('room', fn($r) => $r->where('room_number', $roomNum));
        }
        if ($request->filled('assigned')) {
            $assignedParam = trim((string) $request->assigned);
            if ($assignedParam === 'me') {
                $query->where('assigned_to', auth()->id());
            } elseif ($assignedParam === 'unassigned') {
                $query->whereNull('assigned_to');
            } elseif (is_numeric($assignedParam)) {
                $query->where('assigned_to', (int) $assignedParam);
            }
        }
        if ($request->filled('search')) {
            $searchTerm = trim($request->search);
            $query->where(function ($q) use ($searchTerm) {
                $q->where('description', 'like', "%{$searchTerm}%")
                  ->orWhere('reference_number', 'like', "%{$searchTerm}%")
                  ->orWhereHas('room', fn($r) => $r->where('room_number', 'like', "%{$searchTerm}%"));
            });
        }

        $requests = $query->orderByRaw("
            CASE LOWER(COALESCE(priority, 'low')) 
                WHEN 'urgent' THEN 1 
                WHEN 'high' THEN 2 
                WHEN 'medium' THEN 3 
                WHEN 'low' THEN 4 
                ELSE 5 
            END ASC
        ")->latest()->paginate(15)->withQueryString();
        $assignableStaff = User::with('roles')
            ->where('is_active', true)
            ->whereDoesntHave('roles', fn($r) => $r->where('name', 'restaurant'))
            ->orderBy('department')
            ->orderBy('name')
            ->get();
        $maintenanceStaff = $assignableStaff
            ->filter(fn($u) => $u->hasAnyRole(['maintenance', 'maintenance_supervisor']))
            ->values();

        $currentMonthLabel = now()->format('F Y');
        $monthCounts = DB::selectOne(
            "SELECT COUNT(*) AS all_time, COALESCE(SUM(CASE WHEN created_at >= ? THEN 1 ELSE 0 END), 0) AS current_month FROM service_requests",
            [now()->startOfMonth()->toDateTimeString()]
        );
        $currentMonthCount = (int) ($monthCounts->current_month ?? 0);
        $allTimeCount      = (int) ($monthCounts->all_time ?? 0);

        return view('staff.requests.index', compact(
            'requests',
            'maintenanceStaff',
            'assignableStaff',
            'period',
            'currentMonthLabel',
            'currentMonthCount',
            'allTimeCount'
        ));
    }

    public function show(ServiceRequest $serviceRequest)
    {
        if ($this->isRestaurantOnly()) {
            return redirect()->route('food.orders')
                ->with('error', 'Kitchen accounts only have access to Food Orders & Times Square Menu.');
        }

        $viewer = auth()->user();
        if ($viewer && !$viewer->canAccessServiceRequest($serviceRequest)) {
            abort(403, 'Role Access Restricted: This request belongs to another department.');
        }

        \App\Services\StatusProgressionService::runAutoProgression();
        $serviceRequest->refresh();
        $serviceRequest->load(['room', 'category', 'assignedTo', 'aiTriage.reviewedBy', 'statusLogs.changedBy', 'messages.user']);
        
        // Mark guest messages as read ONLY for Front Office / Admin / Owner (so Maintenance/Housekeeping never clear FO unread alerts)
        $viewer = auth()->user();
        $canManageGuestChat = !$viewer || !$viewer->roles()->exists() || $viewer->hasAnyRole(['admin', 'owner', 'front_desk']);
        if ($canManageGuestChat) {
            $serviceRequest->messages()->where('sender_type', 'guest')->where('is_read', false)->update(['is_read' => true]);
        }

        $assignableStaff = User::with('roles')
            ->where('is_active', true)
            ->whereDoesntHave('roles', fn($r) => $r->where('name', 'restaurant'))
            ->orderBy('department')
            ->orderBy('name')
            ->get();
        $maintenanceStaff = $assignableStaff
            ->filter(fn($u) => $u->hasAnyRole(['maintenance', 'maintenance_supervisor']))
            ->values();
        $requestCategories = RequestCategory::where('is_active', true)->orderBy('type')->orderBy('name')->get();
        return view('staff.requests.show', compact('serviceRequest', 'maintenanceStaff', 'assignableStaff', 'requestCategories'));
    }

    public function updateStatus(Request $request, ServiceRequest $serviceRequest)
    {
        $user = auth()->user();
        if ($user && $user->roles()->exists() && $user->hasRole('restaurant') && !$user->hasAnyRole(['admin', 'owner', 'front_desk', 'maintenance', 'maintenance_supervisor', 'housekeeping'])) {
            abort(403, 'Role Access Restricted: Restaurant personnel are only authorized for Kitchen & Dining modules.');
        }
        if ($user && !$user->canAccessServiceRequest($serviceRequest)) {
            abort(403, 'Role Access Restricted: You are not authorized to update another department\'s ticket.');
        }

        $validated = $request->validate([
            'status'      => 'required|in:pending,assigned,in_progress,resolved,closed',
            'priority'    => 'nullable|in:Low,Medium,High,Urgent,low,medium,high,urgent',
            'department'  => 'nullable|string|max:60',
            'assigned_to' => ['nullable', Rule::exists('users', 'id')->where('is_active', true)],
            'notes'       => 'nullable|string|max:500',
        ]);

        $txError = DB::transaction(function () use ($request, $serviceRequest, $validated) {
            $serviceRequest->refresh();
            $oldStatus   = $serviceRequest->status;
            $oldAssigned = $serviceRequest->assigned_to;

            // Forward-Only & Terminal-Lock Policy (verified atomically inside write transaction)
            $transitionCheck = \App\Services\StatusProgressionService::canTransitionRequest(
                $oldStatus,
                $validated['status'],
                (bool) (auth()->user()?->hasRole('admin'))
            );
            if (!$transitionCheck['allowed']) {
                return $transitionCheck['error'];
            }

            $cleanPriority = !empty($validated['priority'])
                ? strtolower(trim($validated['priority']))
                : strtolower((string) ($serviceRequest->priority ?? 'medium'));

            $cleanDepartment = $serviceRequest->department ?? 'Front Desk';
            if (!empty($validated['department'])) {
                $rawDept = strtolower(trim($validated['department']));
                $cleanDepartment = str_contains($rawDept, 'housekeep')
                    ? 'Housekeeping'
                    : (preg_match('/maint|engineer|facilit|technic/', $rawDept) ? 'Maintenance' : 'Front Desk');
            }

            $newAssignedTo = $request->has('assigned_to') ? ($validated['assigned_to'] ?: null) : $serviceRequest->assigned_to;
            $newStatus     = $validated['status'];

            // Auto-advance from pending to assigned if a staff/technician is newly assigned
            if ($oldStatus === 'pending' && $newStatus === 'pending' && !empty($newAssignedTo) && $newAssignedTo != $oldAssigned) {
                $newStatus = 'assigned';
            }

            $logNotes = $validated['notes'] ?? null;
            if ($oldStatus === 'closed' && $newStatus !== 'closed') {
                $logNotes = "Ticket re-opened by Administrator " . auth()->user()->name . ($logNotes ? ": {$logNotes}" : ".");
            } elseif ($newAssignedTo != $oldAssigned && !empty($newAssignedTo)) {
                $assignedUser = User::find($newAssignedTo);
                $assignedLabel = $assignedUser ? "Assigned to {$assignedUser->name} (" . ($assignedUser->department ?? 'Staff') . ")" : "Assigned to staff";
                $logNotes = $logNotes ? "{$assignedLabel} — {$logNotes}" : "{$assignedLabel}.";
            }

            $serviceRequest->update([
                'status'      => $newStatus,
                'priority'    => $cleanPriority,
                'department'  => $cleanDepartment,
                'assigned_to' => $newAssignedTo,
            ]);

            // Prevent duplicate logs like Pending -> Pending unless there is a meaningful note or assignment change
            if ($oldStatus !== $newStatus || !empty($logNotes)) {
                RequestStatusLog::create([
                    'service_request_id' => $serviceRequest->id,
                    'from_status'        => $oldStatus,
                    'to_status'          => $newStatus,
                    'notes'              => $logNotes,
                    'changed_by'         => auth()->id(),
                ]);
            }

            return null;
        });

        if ($txError !== null) {
            return back()->with('error', $txError);
        }

        return back()->with('success', 'Request updated successfully.');
    }

    /**
     * Dedicated Technician / Maintenance Feedback & Status Report endpoint.
     * Logs technician field notes directly to Front Office timeline & Guest Live Tracker.
     */
    public function submitTechnicianFeedback(Request $request, ServiceRequest $serviceRequest)
    {
        $user = auth()->user();
        if ($user && $user->roles()->exists() && $user->hasRole('restaurant') && !$user->hasAnyRole(['admin', 'owner', 'front_desk', 'maintenance', 'maintenance_supervisor', 'housekeeping'])) {
            abort(403, 'Role Access Restricted.');
        }
        if ($user && !$user->canAccessServiceRequest($serviceRequest)) {
            abort(403, 'Role Access Restricted: You cannot submit feedback on another department\'s ticket.');
        }

        if ($serviceRequest->status === 'closed' && (!$user || !$user->hasRole('admin'))) {
            return back()->with('error', 'Ticket is closed. Only an Administrator can update a closed ticket.');
        }

        $validated = $request->validate([
            'status'       => 'required|in:assigned,in_progress,resolved',
            'feedback'     => 'required|string|min:3|max:600',
            'notify_guest' => 'nullable|boolean',
        ]);

        $techName  = $user?->name ?? 'Maintenance Technician';
        $techDept  = $user?->department ?? 'Maintenance';
        $notifyGuest = $request->boolean('notify_guest');
        $newStatus = $validated['status'];

        $txError = DB::transaction(function () use ($serviceRequest, $user, $newStatus, $validated, $techName, $techDept, $notifyGuest) {
            $serviceRequest->refresh();
            if ($serviceRequest->status === 'closed' && (!$user || !$user->hasRole('admin'))) {
                return 'Ticket is closed. Only an Administrator can update a closed ticket.';
            }

            $oldStatus = $serviceRequest->status;
            $check = \App\Services\StatusProgressionService::canTransitionRequest($oldStatus, $newStatus, (bool) ($user?->hasRole('admin')));
            if (!$check['allowed']) {
                return $check['error'];
            }

            $updateData = ['status' => $newStatus];
            if (empty($serviceRequest->assigned_to) && $user) {
                $updateData['assigned_to'] = $user->id;
            }
            $serviceRequest->update($updateData);

            $formattedNote = "[Technician Feedback — {$techName} ({$techDept})]: " . trim($validated['feedback']);

            RequestStatusLog::create([
                'service_request_id' => $serviceRequest->id,
                'from_status'        => $oldStatus,
                'to_status'          => $newStatus,
                'notes'              => $formattedNote,
                'changed_by'         => $user?->id,
            ]);

            if ($notifyGuest) {
                TicketMessage::create([
                    'service_request_id' => $serviceRequest->id,
                    'user_id'            => $user?->id,
                    'sender_type'        => 'staff',
                    'sender_name'        => "{$techName} ({$techDept})",
                    'message'            => trim($validated['feedback']),
                    'is_read'            => true,
                ]);
            }

            return null;
        });

        if ($txError !== null) {
            return back()->with('error', $txError);
        }

        return back()->with('success', 'Technician feedback logged to Front Office timeline and synced with Guest Tracker.');
    }

    private function canManageFrontOfficeChatAndAi(): bool
    {
        $user = auth()->user();
        return !$user || !$user->roles()->exists() || $user->hasAnyRole(['admin', 'owner', 'front_desk']);
    }

    public function reviewAi(Request $request, ServiceRequest $serviceRequest)
    {
        if (!$this->canManageFrontOfficeChatAndAi()) {
            abort(403, 'Role Access Restricted: Only Front Desk, Owner, and Admin personnel are authorized to review AI Triage.');
        }

        if ($serviceRequest->status === 'closed') {
            return back()->with('error', 'Cannot apply AI review to a closed ticket. Please have an Administrator re-open it first.');
        }
        $validated = $request->validate([
            'action'               => 'required|in:accept,modify',
            'suggested_category'   => 'nullable|string',
            'suggested_priority'   => 'nullable|in:Low,Medium,High,Urgent,low,medium,high,urgent',
            'suggested_department' => 'nullable|string',
        ]);

        if (!$serviceRequest->aiTriage) {
            return back()->with('error', 'No AI triage record found for this ticket.');
        }

        $targetPriority   = strtolower($serviceRequest->priority ?? 'medium');
        $targetDepartment = $serviceRequest->department ?? 'Front Desk';

        if ($serviceRequest->aiTriage) {
            $normalizedPriority = !empty($validated['suggested_priority'])
                ? strtolower(trim($validated['suggested_priority']))
                : strtolower($serviceRequest->aiTriage->suggested_priority ?? 'medium');

            $rawDept = strtolower(trim((string) ($validated['suggested_department'] ?? $serviceRequest->aiTriage->suggested_department ?? 'Front Desk')));
            $normalizedDepartment = str_contains($rawDept, 'housekeep')
                ? 'Housekeeping'
                : (preg_match('/maint|engineer|facilit|technic/', $rawDept) ? 'Maintenance' : 'Front Desk');

            $targetCategory = trim((string) ($validated['suggested_category'] ?? $serviceRequest->aiTriage->suggested_category ?? 'General Inquiry'));

            $targetPriority   = $normalizedPriority;
            $targetDepartment = $normalizedDepartment;

            $txError = DB::transaction(function () use ($serviceRequest, $validated, $targetCategory, $normalizedPriority, $normalizedDepartment, $targetDepartment, $targetPriority) {
                $serviceRequest->refresh();
                if ($serviceRequest->status === 'closed') {
                    return 'Cannot apply AI review to a closed ticket. Please have an Administrator re-open it first.';
                }

                $serviceRequest->aiTriage->update([
                    'status'               => $validated['action'] === 'accept' ? 'accepted' : 'modified',
                    'suggested_category'   => $targetCategory,
                    'suggested_priority'   => $normalizedPriority,
                    'suggested_department' => $normalizedDepartment,
                    'reviewed_by'          => auth()->id(),
                    'reviewed_at'          => now(),
                ]);

                $updateData = [
                    'priority'   => $targetPriority,
                    'department' => $targetDepartment,
                ];

                // Dynamically arrange and assign Category
                if (!empty($targetCategory)) {
                    $categoryModel = RequestCategory::arrangeCategory($targetCategory, $serviceRequest->type ?? 'maintenance');
                    if ($categoryModel) {
                        $updateData['category_id'] = $categoryModel->id;
                    }
                }

                // When AI recommendation is accepted/reviewed, auto-advance from pending to assigned!
                $oldStatus = $serviceRequest->status;
                if ($oldStatus === 'pending') {
                    $updateData['status'] = 'assigned';
                }

                $serviceRequest->update($updateData);
                $serviceRequest->touch();

                $prioLabel = ucfirst($targetPriority);
                $actionText = $validated['action'] === 'accept' ? 'accepted' : 'overridden by ' . auth()->user()->name;
                if ($oldStatus === 'pending') {
                    RequestStatusLog::create([
                        'service_request_id' => $serviceRequest->id,
                        'from_status'        => 'pending',
                        'to_status'          => 'assigned',
                        'notes'              => "Madi AI triage {$actionText}. Auto-assigned and dispatched to {$targetDepartment} ({$prioLabel} · {$targetCategory}).",
                        'changed_by'         => auth()->id(),
                    ]);
                } else {
                    RequestStatusLog::create([
                        'service_request_id' => $serviceRequest->id,
                        'from_status'        => $oldStatus,
                        'to_status'          => $serviceRequest->status,
                        'notes'              => "Madi AI triage {$actionText}: {$targetCategory} · {$prioLabel} · {$targetDepartment}.",
                        'changed_by'         => auth()->id(),
                    ]);
                }

                return null;
            });

            if (!empty($txError)) {
                return back()->with('error', $txError);
            }
        }

        $prioDisplay = ucfirst($targetPriority);
        $flashMessage = ($validated['action'] ?? 'accept') === 'modify'
            ? "Madi AI triage overridden & ticket updated ({$targetDepartment} · {$prioDisplay})."
            : "Madi AI recommendation accepted & dispatched to {$targetDepartment}.";

        return back()->with('success', $flashMessage);
    }

    /**
     * Fetch messages for this ticket (Staff view). Supports optional since_id for delta polling.
     */
    public function getMessages(Request $request, ServiceRequest $serviceRequest)
    {
        if (!$this->canManageFrontOfficeChatAndAi()) {
            abort(403, 'Role Access Restricted: Live Guest Chat is restricted to Front Office personnel.');
        }

        // Mark unread guest messages as read only when staff chat dock is open
        if ($request->boolean('mark_read', true)) {
            $serviceRequest->messages()->where('sender_type', 'guest')->where('is_read', false)->update(['is_read' => true]);
        }

        $query = $serviceRequest->messages()->with('user');

        if ($request->has('since_id') && is_numeric($request->since_id)) {
            $query->where('id', '>', (int)$request->since_id);
            $rawMessages = $query->reorder('id', 'asc')->get();
        } else {
            // Safety limit to the latest 100 messages chronologically (reorder clears relationship ORDER BY)
            $rawMessages = $query->reorder('id', 'desc')->take(100)->get()->reverse()->values();
        }

        $messages = $rawMessages->map(fn($m) => [
            'id'             => $m->id,
            'sender_type'    => $m->sender_type,
            'sender_name'    => $m->sender_name ?? ($m->sender_type === 'staff' ? 'Front Office' : 'Guest'),
            'message'        => $m->message,
            'time_ago'       => $m->time_ago,
            'formatted_time' => $m->formatted_time,
            'created_at'     => $m->created_at ? $m->created_at->toIso8601String() : null,
            'is_read'        => $m->is_read,
        ]);

        $totalCount = $serviceRequest->messages()->count();
        $serviceRequest->load('aiTriage');
        $aiContext = $serviceRequest->aiTriage?->reason;

        return response()->json([
            'success'          => true,
            'messages'         => $messages,
            'total_count'      => $totalCount,
            'ai_context'       => $aiContext,
            'auto_reply_bot'   => (bool) $serviceRequest->auto_reply_bot,
            'cancel_requested' => $serviceRequest->status !== 'closed' && str_starts_with((string) $aiContext, '[Cancellation Requested]'),
        ]);
    }

    /**
     * Send a staff response message to the guest.
     */
    public function sendMessage(Request $request, ServiceRequest $serviceRequest)
    {
        if (!$this->canManageFrontOfficeChatAndAi()) {
            abort(403, 'Role Access Restricted: Live Guest Chat is restricted to Front Office personnel.');
        }

        if ($serviceRequest->status === 'closed') {
            return response()->json([
                'success' => false,
                'error'   => 'This request has been closed. Re-open the ticket to send messages.'
            ], 422);
        }

        $validated = $request->validate([
            'message' => 'required|string|min:1|max:1000',
        ]);

        $user = auth()->user();
        $roleName = $user->getRoleNames()->first() ?? 'Front Desk';
        $roleLabel = ucwords(str_replace('_', ' ', $roleName));
        $senderName = "{$user->name} ({$roleLabel})";

        $msg = TicketMessage::create([
            'service_request_id' => $serviceRequest->id,
            'sender_type'        => 'staff',
            'sender_name'        => $senderName,
            'user_id'            => $user->id,
            'message'            => trim($validated['message']),
            'is_read'            => true,
        ]);

        // Human Takeover Auto-Pause: when human staff replies manually, pause Live Bot so AI never talks over or contradicts staff
        $botPausedByHuman = false;
        if ($serviceRequest->auto_reply_bot) {
            $serviceRequest->update(['auto_reply_bot' => false]);
            $botPausedByHuman = true;
        } else {
            $serviceRequest->touch();
        }

        return response()->json([
            'success'             => true,
            'auto_reply_bot'      => (bool) $serviceRequest->auto_reply_bot,
            'bot_paused_by_human' => $botPausedByHuman,
            'message'             => [
                'id'             => $msg->id,
                'sender_type'    => $msg->sender_type,
                'sender_name'    => $msg->sender_name,
                'message'        => $msg->message,
                'time_ago'       => $msg->time_ago,
                'formatted_time' => $msg->formatted_time,
                'created_at'     => $msg->created_at->toIso8601String(),
            ],
        ]);
    }

    /**
     * AI-assisted draft reply generation using Gemini.
     */
    public function draftAiReply(Request $request, ServiceRequest $serviceRequest, GeminiService $gemini)
    {
        if (!$this->canManageFrontOfficeChatAndAi()) {
            abort(403, 'Role Access Restricted: Live Guest Chat AI is restricted to Front Office personnel.');
        }

        if ($serviceRequest->status === 'closed') {
            return response()->json([
                'success' => false,
                'error'   => 'This request has been closed.'
            ], 422);
        }

        $latestGuestMsg = $serviceRequest->messages()
            ->where('sender_type', 'guest')
            ->latest()
            ->value('message');

        $draft = $gemini->draftStaffReply($serviceRequest, $latestGuestMsg);

        return response()->json([
            'success' => true,
            'draft'   => $draft,
        ]);
    }

    /**
     * 1-Click Instant AI Auto-Respond & Send directly to Guest.
     */
    public function autoReplyAi(Request $request, ServiceRequest $serviceRequest, GeminiService $gemini)
    {
        if (!$this->canManageFrontOfficeChatAndAi()) {
            abort(403, 'Role Access Restricted: Live Guest Chat AI is restricted to Front Office personnel.');
        }

        if ($serviceRequest->status === 'closed') {
            return response()->json([
                'success' => false,
                'error'   => 'This request has been closed. Re-open ticket to reply.'
            ], 422);
        }

        $latestGuestMsg = $serviceRequest->messages()
            ->where('sender_type', 'guest')
            ->latest()
            ->value('message');

        $replyText = $gemini->draftStaffReply($serviceRequest, $latestGuestMsg);

        if (empty($replyText)) {
            return response()->json([
                'success' => false,
                'error'   => 'Unable to generate AI reply. Please try again.'
            ], 500);
        }

        $user = auth()->user();
        $senderName = $user ? "{$user->name} (via Madi AI Concierge)" : "Madi AI (Auto-Reply)";

        $msg = TicketMessage::create([
            'service_request_id' => $serviceRequest->id,
            'sender_type'        => 'staff',
            'sender_name'        => $senderName,
            'user_id'            => $user?->id,
            'message'            => $replyText,
            'is_read'            => true,
        ]);

        $serviceRequest->touch();

        return response()->json([
            'success' => true,
            'message' => [
                'id'             => $msg->id,
                'sender_type'    => $msg->sender_type,
                'sender_name'    => $msg->sender_name,
                'message'        => $msg->message,
                'time_ago'       => $msg->time_ago,
                'formatted_time' => $msg->formatted_time,
                'created_at'     => $msg->created_at->toIso8601String(),
            ],
        ]);
    }

    /**
     * Toggle Live Bot Auto-Responder for this service request.
     */
    public function toggleAutoReplyBot(Request $request, ServiceRequest $serviceRequest)
    {
        if (!$this->canManageFrontOfficeChatAndAi()) {
            abort(403, 'Role Access Restricted.');
        }

        $serviceRequest->auto_reply_bot = !$serviceRequest->auto_reply_bot;
        $serviceRequest->save();

        return response()->json([
            'success'        => true,
            'auto_reply_bot' => (bool) $serviceRequest->auto_reply_bot,
            'message'        => $serviceRequest->auto_reply_bot
                ? 'Madi AI Auto-Responder turned ON for this conversation.'
                : 'Madi AI Auto-Responder turned OFF for this conversation.',
        ]);
    }

    /**
     * Delete entire conversation history for this service request.
     */
    public function deleteConversation(Request $request, ServiceRequest $serviceRequest)
    {
        if (!$this->canManageFrontOfficeChatAndAi()) {
            abort(403, 'Role Access Restricted.');
        }

        $count = $serviceRequest->messages()->count();
        $serviceRequest->messages()->delete();
        $serviceRequest->touch();

        return response()->json([
            'success'       => true,
            'deleted_count' => $count,
            'message'       => "Conversation history cleared ({$count} messages removed).",
        ]);
    }
}
