<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\FoodOrder;
use App\Models\ServiceRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        \App\Services\StatusProgressionService::runAutoProgression();

        $user = auth()->user();

        // Restaurant-only personnel go straight to Kitchen Orders Queue so they aren't distracted by Maintenance/FO tickets
        if ($user && $user->hasRole('restaurant') && !$user->hasAnyRole(['admin', 'owner', 'front_desk', 'maintenance', 'maintenance_supervisor', 'housekeeping'])) {
            return redirect()->route('food.orders');
        }

        $isMaintOnly = $user && $user->hasAnyRole(['maintenance', 'maintenance_supervisor'])
            && !$user->hasAnyRole(['admin', 'owner', 'front_desk', 'housekeeping']);
        $isHousekeepingOnly = $user && $user->hasRole('housekeeping')
            && !$user->hasAnyRole(['admin', 'owner', 'front_desk', 'maintenance', 'maintenance_supervisor', 'restaurant']);

        $filter = $request->query('filter', 'all');

        // Operations Dashboard: All Open / Active items (+ last 24h resolved) so sidebar badges & KPIs always match
        $since24h = now()->subHours(24);

        $maintScope = function ($q) use ($isMaintOnly, $isHousekeepingOnly, $user) {
            if ($isMaintOnly && $user) {
                $q->where(function ($sub) use ($user) {
                    $sub->where('type', 'maintenance')
                        ->orWhereIn('department', ['Maintenance', 'Engineering'])
                        ->orWhere('assigned_to', $user->id);
                });
            } elseif ($isHousekeepingOnly && $user) {
                $q->where(function ($sub) use ($user) {
                    $sub->where('department', 'Housekeeping')
                        ->orWhere('assigned_to', $user->id);
                });
            }
        };

        // Combined single-pass 24h KPI aggregation (strictly last 24h for Operations Dashboard + total archive count)
        $since24hStr = $since24h->toDateTimeString();
        $srWhere = '1=1';
        $srBindings = [$since24hStr, $since24hStr, $since24hStr, $since24hStr, $since24hStr];
        if ($isMaintOnly && $user) {
            $srWhere = "(type = 'maintenance' OR department IN ('Maintenance', 'Engineering') OR assigned_to = ?)";
            $srBindings[] = $user->id;
        } elseif ($isHousekeepingOnly && $user) {
            $srWhere = "(department = 'Housekeeping' OR assigned_to = ?)";
            $srBindings[] = $user->id;
        }
        $srBindings[] = $since24hStr; // fo.pending_orders (24h)
        $srBindings[] = $since24hStr; // ai.ai_triaged (24h)

        $kpiRow = DB::selectOne("
            SELECT
                sr.pending_requests, sr.in_progress_requests, sr.resolved_today,
                sr.urgent_requests, sr.total_requests_24h, sr.all_records_count,
                fo.pending_orders, ai.ai_triaged
            FROM
                (SELECT
                    COALESCE(SUM(CASE WHEN created_at >= ? AND status = 'pending' THEN 1 ELSE 0 END), 0) AS pending_requests,
                    COALESCE(SUM(CASE WHEN created_at >= ? AND status IN ('assigned', 'in_progress') THEN 1 ELSE 0 END), 0) AS in_progress_requests,
                    COALESCE(SUM(CASE WHEN updated_at >= ? AND status = 'resolved' THEN 1 ELSE 0 END), 0) AS resolved_today,
                    COALESCE(SUM(CASE WHEN created_at >= ? AND priority = 'urgent' AND status NOT IN ('resolved', 'closed') THEN 1 ELSE 0 END), 0) AS urgent_requests,
                    COALESCE(SUM(CASE WHEN created_at >= ? THEN 1 ELSE 0 END), 0) AS total_requests_24h,
                    COUNT(*) AS all_records_count
                 FROM service_requests WHERE {$srWhere}) sr,
                (SELECT COALESCE(SUM(CASE WHEN created_at >= ? AND status IN ('pending', 'confirmed', 'preparing') THEN 1 ELSE 0 END), 0) AS pending_orders
                 FROM food_orders) fo,
                (SELECT COALESCE(SUM(CASE WHEN created_at >= ? THEN 1 ELSE 0 END), 0) AS ai_triaged
                 FROM ai_triage_results) ai
        ", $srBindings);

        $allRecordsCount = (int) ($kpiRow->all_records_count ?? 0);

        $stats = [
            'pending_requests'     => (int) ($kpiRow->pending_requests ?? 0),
            'in_progress_requests' => (int) ($kpiRow->in_progress_requests ?? 0),
            'resolved_today'       => (int) ($kpiRow->resolved_today ?? 0),
            'pending_orders'       => (int) ($kpiRow->pending_orders ?? 0),
            'urgent_requests'      => (int) ($kpiRow->urgent_requests ?? 0),
            'ai_triaged'           => (int) ($kpiRow->ai_triaged ?? 0),
            'total_requests_24h'   => (int) ($kpiRow->total_requests_24h ?? 0),
        ];

        // Active urgent requests banner (strictly last 24h; older backlog remains in All Requests / All Records)
        $urgentRequests = ServiceRequest::with(['room', 'category', 'assignedTo', 'aiTriage'])
            ->tap($maintScope)
            ->where('created_at', '>=', $since24h)
            ->where('priority', 'urgent')
            ->whereNotIn('status', ['resolved', 'closed'])
            ->latest()
            ->get();

        // Live Service & Maintenance Stream: Strictly last 24 hours on Operations Dashboard
        $query = ServiceRequest::with(['room', 'category', 'assignedTo', 'aiTriage'])
            ->where('created_at', '>=', $since24h)
            ->tap($maintScope);

        // 1. KPI Filter tab
        switch ($filter) {
            case 'urgent':
                $query->where('priority', 'urgent')->whereNotIn('status', ['resolved', 'closed']);
                break;
            case 'pending':
                $query->where('status', 'pending');
                break;
            case 'in_progress':
                $query->whereIn('status', ['assigned', 'in_progress']);
                break;
            case 'resolved':
                $query->where('status', 'resolved');
                break;
            case 'ai':
                $query->has('aiTriage');
                break;
            default:
                break;
        }

        // 2. Toolbar filters (from Live Stream Search & Filters bar)
        if ($request->filled('type')) {
            $query->where('type', $request->type);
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
                $query->whereRaw('LOWER(department) = ?', [$deptFilter]);
            }
        }
        if ($request->filled('assigned')) {
            $assignedParam = trim((string) $request->assigned);
            if ($assignedParam === 'me') {
                $query->where('assigned_to', auth()->id());
            } elseif ($assignedParam === 'unassigned') {
                $query->whereNull('assigned_to');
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

        $recentRequests = $query->latest()->take(30)->get();

        // Active kitchen orders (last 24 hours)
        $recentOrders = FoodOrder::with(['room', 'orderItems'])
            ->where('created_at', '>=', $since24h)
            ->latest()
            ->take(10)
            ->get();

        return view('staff.dashboard', compact(
            'stats',
            'recentRequests',
            'recentOrders',
            'urgentRequests',
            'filter',
            'allRecordsCount'
        ));
    }

    /**
     * Real-time polling endpoint for staff dashboard & notification alerts (strictly role-scoped).
     */
    public function pollNotifications(Request $request)
    {
        \App\Services\StatusProgressionService::runAutoProgression();

        $user = auth()->user();
        $hasRoles = $user && $user->roles()->exists();
        $isRestaurantOnly = $hasRoles
            && $user->hasRole('restaurant')
            && !$user->hasAnyRole(['admin', 'owner', 'front_desk', 'maintenance', 'maintenance_supervisor', 'housekeeping']);
        $isMaintOnly = $hasRoles
            && $user->hasAnyRole(['maintenance', 'maintenance_supervisor'])
            && !$user->hasAnyRole(['admin', 'owner', 'front_desk', 'housekeeping', 'restaurant']);
        $isHousekeepingOnly = $hasRoles
            && $user->hasRole('housekeeping')
            && !$user->hasAnyRole(['admin', 'owner', 'front_desk', 'maintenance', 'maintenance_supervisor', 'restaurant']);

        $canSeeRequests  = !$isRestaurantOnly;
        $canSeeOrders    = !$isMaintOnly && !$isHousekeepingOnly;
        $canSeeGuestChat = !$isRestaurantOnly && !$isMaintOnly && !$isHousekeepingOnly;

        $scopeRequestsForRole = function ($query) use ($isMaintOnly, $isHousekeepingOnly, $user) {
            if ($isMaintOnly && $user) {
                $query->where(function ($q) use ($user) {
                    $q->where('type', 'maintenance')
                      ->orWhereIn('department', ['Maintenance', 'Engineering'])
                      ->orWhere('assigned_to', $user->id);
                });
            } elseif ($isHousekeepingOnly && $user) {
                $query->where(function ($q) use ($user) {
                    $q->where('department', 'Housekeeping')
                      ->orWhere('assigned_to', $user->id);
                });
            }
            return $query;
        };

        $lastRequestId = (int)$request->query('last_request_id', 0);
        $lastOrderId   = (int)$request->query('last_order_id', 0);
        $lastCheck     = $request->query('last_check');
        $isInitial     = $request->boolean('is_initial', false);

        // Single-query delta signature check (replaces 6 separate queries on every poll)
        $sigRow = DB::selectOne("
            SELECT
                " . ($canSeeRequests ? "(SELECT COALESCE(MAX(id), 0) FROM service_requests)" : "0") . " AS latest_req_id,
                " . ($canSeeRequests ? "(SELECT COALESCE(MAX(updated_at), '') FROM service_requests)" : "''") . " AS latest_req_update,
                " . ($canSeeOrders ? "(SELECT COALESCE(MAX(id), 0) FROM food_orders)" : "0") . " AS latest_ord_id,
                " . ($canSeeOrders ? "(SELECT COALESCE(MAX(updated_at), '') FROM food_orders)" : "''") . " AS latest_ord_update,
                " . ($canSeeGuestChat ? "(SELECT COALESCE(MAX(id), 0) FROM ticket_messages)" : "0") . " AS latest_msg_id,
                " . ($canSeeGuestChat ? "(SELECT COUNT(*) FROM ticket_messages WHERE sender_type = 'guest' AND is_read = 0)" : "0") . " AS unread_msg_count
        ");
        $latestReqId     = (int) ($sigRow->latest_req_id ?? 0);
        $latestOrdId     = (int) ($sigRow->latest_ord_id ?? 0);
        $latestMsgId     = (int) ($sigRow->latest_msg_id ?? 0);
        $unreadMsgCount  = (int) ($sigRow->unread_msg_count ?? 0);
        $latestReqUpdate = (string) ($sigRow->latest_req_update ?? '');
        $latestOrdUpdate = (string) ($sigRow->latest_ord_update ?? '');

        $roleScopeKey = $isRestaurantOnly ? 'kds' : ($isMaintOnly ? 'maint' : ($isHousekeepingOnly ? 'hk' : 'fo'));
        $currentSignature = "{$roleScopeKey}_{$latestReqId}_{$latestOrdId}_{$latestMsgId}_{$unreadMsgCount}_{$latestReqUpdate}_{$latestOrdUpdate}";

        // Fast delta check: if nothing changed in database, return 200 with changed=false in ~1ms
        if (!$isInitial && $lastCheck && $lastCheck === $currentSignature && $lastRequestId >= $latestReqId && $lastOrderId >= $latestOrdId) {
            return response()->json([
                'success'   => true,
                'changed'   => false,
                'signature' => $currentSignature,
            ]);
        }

        // 1. New Service / Maintenance Requests (skipped completely for Kitchen/Restaurant)
        $newRequests = collect();
        if ($canSeeRequests && $lastRequestId > 0) {
            $newRequestsQuery = $scopeRequestsForRole(
                ServiceRequest::with(['room', 'category', 'aiTriage'])->where('id', '>', $lastRequestId)
            );

            $newRequests = $newRequestsQuery
                ->latest()
                ->get()
                ->map(function ($req) {
                    return [
                        'id'               => $req->id,
                        'reference_number' => $req->reference_number,
                        'room_number'      => $req->room?->room_number ?? '201',
                        'type'             => $req->type,
                        'type_label'       => $req->type === 'maintenance' ? '🔧 Maintenance' : '🛎️ Service',
                        'guest_name'       => $req->guest_name ?? 'In-House Guest',
                        'description'      => \Illuminate\Support\Str::limit($req->description, 75),
                        'priority'         => $req->priority ?? ($req->aiTriage?->suggested_priority ?? 'Medium'),
                        'priority_badge'   => $req->priority_badge ?? 'secondary',
                        'status'           => $req->status,
                        'status_label'     => $req->display_status,
                        'status_badge'     => $req->status_badge ?? 'warning',
                        'department'       => $req->department ?? ($req->aiTriage?->suggested_department ?? 'Front Desk'),
                        'has_photo'        => !empty($req->photo_path),
                        'photo_path'       => $req->photo_path ? asset($req->photo_path) : null,
                        'is_ai_triaged'    => !empty($req->aiTriage),
                        'created_at_human' => $req->created_at ? $req->created_at->diffForHumans(null, true) . ' ago' : 'Just now',
                        'updated_at_human' => $req->updated_at ? $req->updated_at->diffForHumans(null, true) . ' ago' : 'Just now',
                        'view_url'         => route('requests.show', $req),
                    ];
                });
        }

        // 2. New Food Orders (Kitchen, Front Desk, Admin, Owner only)
        $newOrders = collect();
        if ($canSeeOrders && $lastOrderId > 0) {
            $newOrders = FoodOrder::with(['room', 'orderItems.foodItem'])
                ->where('id', '>', $lastOrderId)
                ->latest()
                ->get()
                ->map(function ($ord) {
                    return [
                        'id'               => $ord->id,
                        'reference_number' => $ord->reference_number,
                        'room_number'      => $ord->room?->room_number ?? '201',
                        'guest_name'       => $ord->guest_name ?? 'Guest',
                        'status'           => $ord->status,
                        'status_badge'     => $ord->status_badge ?? 'warning',
                        'total_amount'     => number_format($ord->total_amount, 2),
                        'items_count'      => $ord->orderItems->sum('quantity'),
                        'created_at_human' => $ord->created_at ? $ord->created_at->diffForHumans(null, true) . ' ago' : 'Just now',
                        'view_url'         => route('food.orders.show', $ord),
                    ];
                });
        }

        // 3. Recently Updated Requests (skipped for Kitchen)
        $updatedRequests = collect();
        if ($canSeeRequests) {
            $updatedRequests = $scopeRequestsForRole(
                ServiceRequest::with(['room', 'category', 'aiTriage'])
                    ->where('updated_at', '>=', now()->subSeconds(45))
            )
                ->latest('updated_at')
                ->take(15)
                ->get()
                ->map(function ($req) {
                    return [
                        'id'               => $req->id,
                        'reference_number' => $req->reference_number,
                        'room_number'      => $req->room?->room_number ?? '201',
                        'type'             => $req->type,
                        'type_label'       => $req->type === 'maintenance' ? '🔧 Maintenance' : '🛎️ Service',
                        'guest_name'       => $req->guest_name ?? 'In-House Guest',
                        'description'      => \Illuminate\Support\Str::limit($req->description, 75),
                        'status'           => $req->status,
                        'status_label'     => $req->display_status,
                        'status_badge'     => $req->status_badge ?? 'warning',
                        'priority'         => $req->priority ?? ($req->aiTriage?->suggested_priority ?? 'Medium'),
                        'priority_badge'   => $req->priority_badge ?? 'secondary',
                        'department'       => $req->department ?? ($req->aiTriage?->suggested_department ?? 'Front Desk'),
                        'has_photo'        => !empty($req->photo_path),
                        'photo_path'       => $req->photo_path ? asset($req->photo_path) : null,
                        'is_ai_triaged'    => !empty($req->aiTriage),
                        'created_at_human' => $req->created_at ? $req->created_at->diffForHumans(null, true) . ' ago' : 'Just now',
                        'updated_at_human' => $req->updated_at ? $req->updated_at->diffForHumans(null, true) . ' ago' : 'Just now',
                        'view_url'         => route('requests.show', $req),
                    ];
                });
        }

        // 4. Recently Updated Food Orders (skipped for Maintenance/Housekeeping)
        $updatedOrders = collect();
        if ($canSeeOrders) {
            $updatedOrders = FoodOrder::with(['room'])
                ->where('updated_at', '>=', now()->subSeconds(45))
                ->latest('updated_at')
                ->take(10)
                ->get()
                ->map(function ($ord) {
                    return [
                        'id'               => $ord->id,
                        'reference_number' => $ord->reference_number,
                        'room_number'      => $ord->room?->room_number ?? '201',
                        'guest_name'       => $ord->guest_name ?? 'Guest',
                        'status'           => $ord->status,
                        'status_label'     => ucfirst($ord->status),
                        'status_badge'     => $ord->status_badge ?? 'primary',
                        'view_url'         => route('food.orders.show', $ord),
                    ];
                });
        }

        // 5. Recent Guest Chat Messages (Front Desk / Admin / Owner only)
        $recentGuestMessages = collect();
        if ($canSeeGuestChat) {
            $recentGuestMessages = \App\Models\TicketMessage::with(['serviceRequest.room'])
                ->where('sender_type', 'guest')
                ->where('created_at', '>=', now()->subSeconds(45))
                ->latest()
                ->take(5)
                ->get()
                ->map(function ($msg) {
                    return [
                        'id'               => $msg->id,
                        'request_id'       => $msg->service_request_id,
                        'reference_number' => $msg->serviceRequest?->reference_number,
                        'room_number'      => $msg->serviceRequest?->room?->room_number ?? '201',
                        'sender_name'      => $msg->sender_name,
                        'message'          => \Illuminate\Support\Str::limit($msg->message, 80),
                        'view_url'         => $msg->serviceRequest ? route('requests.show', $msg->serviceRequest) : '#',
                    ];
                });
        }

        // Current real-time system counts & active KPIs — ONE role-scoped aggregated query (skips hidden subqueries per role).
        $since = now()->subHours(24)->toDateTimeString();
        $srWhere = '1=1';
        $srBindings = [];
        if ($canSeeRequests) {
            $srBindings[] = $since; // pending_requests_24h
            $srBindings[] = $since; // in_progress_requests_24h
            $srBindings[] = $since; // resolved_today_24h
            $srBindings[] = $since; // urgent_requests_24h
            $srBindings[] = $since; // total_requests_24h
            if ($isMaintOnly && $user) {
                $srWhere = "(type = 'maintenance' OR department IN ('Maintenance', 'Engineering') OR assigned_to = ?)";
                $srBindings[] = $user->id;
            } elseif ($isHousekeepingOnly && $user) {
                $srWhere = "(department = 'Housekeeping' OR assigned_to = ?)";
                $srBindings[] = $user->id;
            }
        }
        if ($canSeeOrders) {
            $srBindings[] = $since; // fo.pending_orders (24h)
        }
        if ($canSeeGuestChat) {
            $srBindings[] = $since; // ai.ai_triaged_24h
        }

        $srSub = $canSeeRequests
            ? "(SELECT
                    COALESCE(SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END), 0) AS pending_requests,
                    COALESCE(SUM(CASE WHEN priority = 'urgent' AND status NOT IN ('resolved','closed') THEN 1 ELSE 0 END), 0) AS urgent_requests,
                    COALESCE(SUM(CASE WHEN type = 'maintenance' AND status NOT IN ('resolved','closed') THEN 1 ELSE 0 END), 0) AS maint_active,
                    COALESCE(SUM(CASE WHEN created_at >= ? AND status = 'pending' THEN 1 ELSE 0 END), 0) AS pending_requests_24h,
                    COALESCE(SUM(CASE WHEN created_at >= ? AND status IN ('assigned','in_progress') THEN 1 ELSE 0 END), 0) AS in_progress_requests_24h,
                    COALESCE(SUM(CASE WHEN updated_at >= ? AND status = 'resolved' THEN 1 ELSE 0 END), 0) AS resolved_today_24h,
                    COALESCE(SUM(CASE WHEN created_at >= ? AND priority = 'urgent' AND status NOT IN ('resolved','closed') THEN 1 ELSE 0 END), 0) AS urgent_requests_24h,
                    COALESCE(SUM(CASE WHEN created_at >= ? THEN 1 ELSE 0 END), 0) AS total_requests_24h
                 FROM service_requests WHERE {$srWhere}) sr"
            : "(SELECT 0 AS pending_requests, 0 AS urgent_requests, 0 AS maint_active, 0 AS pending_requests_24h, 0 AS in_progress_requests_24h, 0 AS resolved_today_24h, 0 AS urgent_requests_24h, 0 AS total_requests_24h) sr";

        $foSub = $canSeeOrders
            ? "(SELECT COALESCE(SUM(CASE WHEN created_at >= ? AND status IN ('pending','confirmed','preparing') THEN 1 ELSE 0 END), 0) AS pending_orders FROM food_orders) fo"
            : "(SELECT 0 AS pending_orders) fo";

        $aiSub = $canSeeGuestChat
            ? "(SELECT COALESCE(SUM(CASE WHEN created_at >= ? THEN 1 ELSE 0 END), 0) AS ai_triaged_24h FROM ai_triage_results) ai"
            : "(SELECT 0 AS ai_triaged_24h) ai";

        $row = DB::selectOne("
            SELECT
                sr.pending_requests, sr.urgent_requests, sr.maint_active,
                sr.pending_requests_24h, sr.in_progress_requests_24h, sr.resolved_today_24h,
                sr.urgent_requests_24h, sr.total_requests_24h,
                fo.pending_orders, ai.ai_triaged_24h
            FROM {$srSub}, {$foSub}, {$aiSub}
        ", $srBindings);

        $counts = [
            'pending_requests'          => $canSeeRequests ? (int) $row->pending_requests : 0,
            'urgent_requests'           => $canSeeRequests ? (int) $row->urgent_requests : 0,
            'pending_orders'            => $canSeeOrders ? (int) $row->pending_orders : 0,
            'maint_active'              => $canSeeRequests ? (int) $row->maint_active : 0,
            'unread_guest_messages'     => $canSeeGuestChat ? $unreadMsgCount : 0,
            // 24-hour dashboard live stats
            'pending_requests_24h'      => $canSeeRequests ? (int) $row->pending_requests_24h : 0,
            'in_progress_requests_24h'  => $canSeeRequests ? (int) $row->in_progress_requests_24h : 0,
            'resolved_today_24h'        => $canSeeRequests ? (int) $row->resolved_today_24h : 0,
            'urgent_requests_24h'       => $canSeeRequests ? (int) $row->urgent_requests_24h : 0,
            'ai_triaged_24h'            => $canSeeGuestChat ? (int) $row->ai_triaged_24h : 0,
            'total_requests_24h'        => $canSeeRequests ? (int) $row->total_requests_24h : 0,
        ];

        // Recent alerts for initial topbar notification population (strictly role-scoped!)
        $initialAlerts = collect();
        if ($isInitial) {
            if ($isRestaurantOnly) {
                $initialAlerts = FoodOrder::with(['room', 'orderItems'])
                    ->where('created_at', '>=', now()->subHours(12))
                    ->latest()
                    ->take(8)
                    ->get()
                    ->map(function ($ord) {
                        $modeLabel = method_exists($ord, 'isDineIn') && $ord->isDineIn() ? 'Times Sq. Dine-In' : 'Room Delivery';
                        return [
                            'id'             => 'ord-' . $ord->id,
                            'type'           => 'order',
                            'title'          => "Room " . ($ord->room?->room_number ?? '201') . " • 🍽️ {$modeLabel}",
                            'description'    => $ord->reference_number . ' · ' . $ord->orderItems->sum('quantity') . ' item(s) · ₱' . number_format((float) $ord->total_amount, 2),
                            'priority'       => ucfirst($ord->status),
                            'priority_badge' => $ord->status_badge ?? 'warning',
                            'time'           => $ord->created_at ? $ord->created_at->diffForHumans(null, true) . ' ago' : 'Recently',
                            'url'            => route('food.orders.show', $ord),
                            'unread'         => in_array($ord->status, ['pending', 'confirmed', 'preparing']),
                        ];
                    });
            } else {
                $initialAlerts = $scopeRequestsForRole(
                    ServiceRequest::with(['room', 'aiTriage'])
                        ->where('created_at', '>=', now()->subHours(12))
                )
                    ->latest()
                    ->take(8)
                    ->get()
                    ->map(function ($req) {
                        return [
                            'id'             => 'req-' . $req->id,
                            'type'           => $req->type,
                            'title'          => "Room " . ($req->room?->room_number ?? '201') . " • " . ($req->type === 'maintenance' ? '🔧 Maintenance' : '🛎️ Service'),
                            'description'    => \Illuminate\Support\Str::limit($req->description, 65),
                            'priority'       => $req->priority,
                            'priority_badge' => $req->priority_badge ?? 'secondary',
                            'time'           => $req->created_at ? $req->created_at->diffForHumans(null, true) . ' ago' : 'Recently',
                            'url'            => route('requests.show', $req),
                            'unread'         => in_array($req->status, ['pending', 'assigned']),
                        ];
                    });
            }
        }

        return response()->json([
            'success'                => true,
            'changed'                => true,
            'signature'              => $currentSignature,
            'has_new'                => $newRequests->isNotEmpty() || $newOrders->isNotEmpty() || $recentGuestMessages->isNotEmpty(),
            'latest_request_id'      => $latestReqId,
            'latest_order_id'        => $latestOrdId,
            'new_requests'           => $newRequests,
            'new_orders'             => $newOrders,
            'updated_requests'       => $updatedRequests,
            'updated_orders'         => $updatedOrders,
            'recent_guest_messages'  => $recentGuestMessages,
            'initial_alerts'         => $initialAlerts,
            'counts'                 => $counts,
        ]);
    }
}
