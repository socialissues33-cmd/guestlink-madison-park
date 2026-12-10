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
        if ($user && $user->isRestaurantOnly()) {
            return redirect()->route('food.orders');
        }

        $isMaintOnly = $user && $user->isMaintenanceOnly();
        $isHousekeepingOnly = $user && $user->isHousekeepingOnly();
        $isCombinedFieldOnly = $user && !$isMaintOnly && !$isHousekeepingOnly && $user->isScopedNonFrontOffice();

        $filter = $request->query('filter', 'all');

        // Operations Dashboard: All Open / Active items (+ last 24h resolved) so sidebar badges & KPIs always match
        $since24h = now()->subHours(24);

        $maintScope = function ($q) use ($isMaintOnly, $isHousekeepingOnly, $isCombinedFieldOnly, $user) {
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
            } elseif ($isCombinedFieldOnly && $user) {
                $q->where(function ($sub) use ($user) {
                    $sub->where('type', 'maintenance')
                        ->orWhereIn('department', ['Maintenance', 'Engineering', 'Housekeeping'])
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
        } elseif ($isCombinedFieldOnly && $user) {
            $srWhere = "(type = 'maintenance' OR department IN ('Maintenance', 'Engineering', 'Housekeeping') OR assigned_to = ?)";
            $srBindings[] = $user->id;
        }
        $canSeeOrders = !$user || $user->hasAnyRole(['admin', 'owner', 'front_desk', 'restaurant']);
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
            'pending_orders'       => $canSeeOrders ? (int) ($kpiRow->pending_orders ?? 0) : 0,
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
        // (resolved filter uses updated_at >= 24h to match the Resolved Today KPI card cleanly)
        $query = ServiceRequest::with(['room', 'category', 'assignedTo', 'aiTriage'])
            ->where($filter === 'resolved' ? 'updated_at' : 'created_at', '>=', $since24h)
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
        $isRestaurantOnly = $user && $user->isRestaurantOnly();
        $isMaintOnly = $user && $user->isMaintenanceOnly();
        $isHousekeepingOnly = $user && $user->isHousekeepingOnly();
        $isCombinedFieldOnly = $user && !$isMaintOnly && !$isHousekeepingOnly && $user->isScopedNonFrontOffice();

        $canSeeRequests  = !$isRestaurantOnly;
        $canSeeOrders    = !$isMaintOnly && !$isHousekeepingOnly && !$isCombinedFieldOnly;
        $canSeeGuestChat = !$isRestaurantOnly && !$isMaintOnly && !$isHousekeepingOnly && !$isCombinedFieldOnly;

        $scopeRequestsForRole = function ($query) use ($isMaintOnly, $isHousekeepingOnly, $isCombinedFieldOnly, $user) {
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
            } elseif ($isCombinedFieldOnly && $user) {
                $query->where(function ($q) use ($user) {
                    $q->where('type', 'maintenance')
                      ->orWhereIn('department', ['Maintenance', 'Engineering', 'Housekeeping'])
                      ->orWhere('assigned_to', $user->id);
                });
            }
            return $query;
        };

        $lastRequestId = (int)$request->query('last_request_id', 0);
        $lastOrderId   = (int)$request->query('last_order_id', 0);
        $lastCheck     = $request->query('last_check');
        $isInitial     = $request->boolean('is_initial', false);

        $srSigWhere = '1=1';
        $srSigBindings = [];
        if ($canSeeRequests) {
            if ($isMaintOnly && $user) {
                $srSigWhere = "(type = 'maintenance' OR department IN ('Maintenance', 'Engineering') OR assigned_to = ?)";
                $srSigBindings = [$user->id, $user->id];
            } elseif ($isHousekeepingOnly && $user) {
                $srSigWhere = "(department = 'Housekeeping' OR assigned_to = ?)";
                $srSigBindings = [$user->id, $user->id];
            } elseif ($isCombinedFieldOnly && $user) {
                $srSigWhere = "(type = 'maintenance' OR department IN ('Maintenance', 'Engineering', 'Housekeeping') OR assigned_to = ?)";
                $srSigBindings = [$user->id, $user->id];
            }
        }

        // Single-query delta signature check (scoped strictly to viewer's role!)
        $sigRow = DB::selectOne("
            SELECT
                " . ($canSeeRequests ? "(SELECT COALESCE(MAX(id), 0) FROM service_requests WHERE {$srSigWhere})" : "0") . " AS latest_req_id,
                " . ($canSeeRequests ? "(SELECT COALESCE(MAX(updated_at), '') FROM service_requests WHERE {$srSigWhere})" : "''") . " AS latest_req_update,
                " . ($canSeeOrders ? "(SELECT COALESCE(MAX(id), 0) FROM food_orders)" : "0") . " AS latest_ord_id,
                " . ($canSeeOrders ? "(SELECT COALESCE(MAX(updated_at), '') FROM food_orders)" : "''") . " AS latest_ord_update,
                " . ($canSeeGuestChat ? "(SELECT COALESCE(MAX(id), 0) FROM ticket_messages)" : "0") . " AS latest_msg_id,
                " . ($canSeeGuestChat ? "(SELECT COUNT(*) FROM ticket_messages WHERE sender_type = 'guest' AND is_read = 0)" : "0") . " AS unread_msg_count
        ", $srSigBindings);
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
            $newRequests = $scopeRequestsForRole(
                ServiceRequest::with(['room', 'category', 'aiTriage', 'assignedTo'])
                    ->withCount(['messages', 'messages as unread_guest_messages_count' => fn($q) => $q->where('sender_type', 'guest')->where('is_read', false)])
                    ->where('id', '>', $lastRequestId)
            )
                ->latest()
                ->get()
                ->map(fn($req) => $this->formatPollRequest($req));
        }

        // 2. New Food Orders (Kitchen, Front Desk, Admin, Owner only)
        $newOrders = collect();
        if ($canSeeOrders && $lastOrderId > 0) {
            $newOrders = FoodOrder::with(['room', 'orderItems.foodItem'])
                ->where('id', '>', $lastOrderId)
                ->latest()
                ->get()
                ->map(fn($ord) => $this->formatPollOrder($ord));
        }

        // 3. Recently Updated Requests (5-min window catches backgrounded tabs; skipped for Kitchen)
        $sinceRecentUpdate = now()->subMinutes(5);
        $updatedRequests = collect();
        if ($canSeeRequests) {
            $updatedRequests = $scopeRequestsForRole(
                ServiceRequest::with(['room', 'category', 'aiTriage', 'assignedTo'])
                    ->withCount(['messages', 'messages as unread_guest_messages_count' => fn($q) => $q->where('sender_type', 'guest')->where('is_read', false)])
                    ->where('updated_at', '>=', $sinceRecentUpdate)
            )
                ->latest('updated_at')
                ->take(20)
                ->get()
                ->map(fn($req) => $this->formatPollRequest($req));
        }

        // 4. Recently Updated Food Orders (5-min window catches backgrounded tabs; skipped for Maint/HK)
        $updatedOrders = collect();
        if ($canSeeOrders) {
            $updatedOrders = FoodOrder::with(['room', 'orderItems.foodItem'])
                ->where('updated_at', '>=', $sinceRecentUpdate)
                ->latest('updated_at')
                ->take(15)
                ->get()
                ->map(fn($ord) => $this->formatPollOrder($ord));
        }

        // 5. Recent Guest Chat Messages (Front Desk / Admin / Owner only)
        $recentGuestMessages = collect();
        if ($canSeeGuestChat) {
            $recentGuestMessages = \App\Models\TicketMessage::with(['serviceRequest.room'])
                ->where('sender_type', 'guest')
                ->where('created_at', '>=', now()->subSeconds(60))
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

        // Current real-time system counts & active KPIs — ONE role-scoped aggregated query.
        $since = now()->subHours(24)->toDateTimeString();
        $todayStartStr = now()->startOfDay()->toDateTimeString();
        $weeklyStartStr = now()->subDays(6)->startOfDay()->toDateTimeString();
        $monthlyStartStr = now()->subDays(29)->startOfDay()->toDateTimeString();
        $srWhere = '1=1';
        $srBindings = [];
        if ($canSeeRequests) {
            $srBindings = array_merge($srBindings, [$since, $since, $since, $since, $since]);
            if ($isMaintOnly && $user) {
                $srWhere = "(type = 'maintenance' OR department IN ('Maintenance', 'Engineering') OR assigned_to = ?)";
                $srBindings[] = $user->id;
            } elseif ($isHousekeepingOnly && $user) {
                $srWhere = "(department = 'Housekeeping' OR assigned_to = ?)";
                $srBindings[] = $user->id;
            } elseif ($isCombinedFieldOnly && $user) {
                $srWhere = "(type = 'maintenance' OR department IN ('Maintenance', 'Engineering', 'Housekeeping') OR assigned_to = ?)";
                $srBindings[] = $user->id;
            }
        }
        if ($canSeeOrders) {
            $srBindings = array_merge($srBindings, [
                $since, $todayStartStr, $todayStartStr,
                $todayStartStr, $weeklyStartStr, $monthlyStartStr
            ]);
        }
        if ($canSeeGuestChat) {
            $srBindings[] = $since; // ai.ai_triaged_24h
        }

        $srSub = $canSeeRequests
            ? "(SELECT
                    COUNT(*) AS all_requests_count,
                    COALESCE(SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END), 0) AS pending_requests,
                    COALESCE(SUM(CASE WHEN priority = 'urgent' AND status NOT IN ('resolved','closed') THEN 1 ELSE 0 END), 0) AS urgent_requests,
                    COALESCE(SUM(CASE WHEN type = 'maintenance' AND status NOT IN ('resolved','closed') THEN 1 ELSE 0 END), 0) AS maint_active,
                    COALESCE(SUM(CASE WHEN created_at >= ? AND status = 'pending' THEN 1 ELSE 0 END), 0) AS pending_requests_24h,
                    COALESCE(SUM(CASE WHEN created_at >= ? AND status IN ('assigned','in_progress') THEN 1 ELSE 0 END), 0) AS in_progress_requests_24h,
                    COALESCE(SUM(CASE WHEN updated_at >= ? AND status = 'resolved' THEN 1 ELSE 0 END), 0) AS resolved_today_24h,
                    COALESCE(SUM(CASE WHEN created_at >= ? AND priority = 'urgent' AND status NOT IN ('resolved','closed') THEN 1 ELSE 0 END), 0) AS urgent_requests_24h,
                    COALESCE(SUM(CASE WHEN created_at >= ? THEN 1 ELSE 0 END), 0) AS total_requests_24h
                 FROM service_requests WHERE {$srWhere}) sr"
            : "(SELECT 0 AS all_requests_count, 0 AS pending_requests, 0 AS urgent_requests, 0 AS maint_active, 0 AS pending_requests_24h, 0 AS in_progress_requests_24h, 0 AS resolved_today_24h, 0 AS urgent_requests_24h, 0 AS total_requests_24h) sr";

        $foSub = $canSeeOrders
            ? "(SELECT
                    COALESCE(SUM(CASE WHEN status IN ('pending','confirmed','preparing') THEN 1 ELSE 0 END), 0) AS pending_orders,
                    COALESCE(SUM(CASE WHEN created_at >= ? AND status IN ('pending','confirmed','preparing') THEN 1 ELSE 0 END), 0) AS pending_orders_24h,
                    COALESCE(SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END), 0) AS kds_pending,
                    COALESCE(SUM(CASE WHEN status IN ('confirmed','preparing') THEN 1 ELSE 0 END), 0) AS kds_preparing,
                    COALESCE(SUM(CASE WHEN status = 'ready' THEN 1 ELSE 0 END), 0) AS kds_ready,
                    COALESCE(SUM(CASE WHEN status = 'delivered' AND updated_at >= ? THEN 1 ELSE 0 END), 0) AS kds_delivered_today,
                    COALESCE(SUM(CASE WHEN status = 'delivered' AND updated_at >= ? THEN total_amount ELSE 0 END), 0) AS kds_revenue_today,
                    COALESCE(SUM(CASE WHEN created_at >= ? OR status NOT IN ('delivered','cancelled') THEN 1 ELSE 0 END), 0) AS today_orders_count,
                    COALESCE(SUM(CASE WHEN created_at >= ? THEN 1 ELSE 0 END), 0) AS weekly_orders_count,
                    COALESCE(SUM(CASE WHEN created_at >= ? THEN 1 ELSE 0 END), 0) AS monthly_orders_count,
                    COUNT(*) AS all_orders_count
                 FROM food_orders) fo"
            : "(SELECT 0 AS pending_orders, 0 AS pending_orders_24h, 0 AS kds_pending, 0 AS kds_preparing, 0 AS kds_ready, 0 AS kds_delivered_today, 0 AS kds_revenue_today, 0 AS today_orders_count, 0 AS weekly_orders_count, 0 AS monthly_orders_count, 0 AS all_orders_count) fo";

        $aiSub = $canSeeGuestChat
            ? "(SELECT COALESCE(SUM(CASE WHEN created_at >= ? THEN 1 ELSE 0 END), 0) AS ai_triaged_24h FROM ai_triage_results) ai"
            : "(SELECT 0 AS ai_triaged_24h) ai";

        $row = DB::selectOne("
            SELECT
                sr.all_requests_count, sr.pending_requests, sr.urgent_requests, sr.maint_active,
                sr.pending_requests_24h, sr.in_progress_requests_24h, sr.resolved_today_24h,
                sr.urgent_requests_24h, sr.total_requests_24h,
                fo.pending_orders, fo.pending_orders_24h, fo.kds_pending, fo.kds_preparing, fo.kds_ready,
                fo.kds_delivered_today, fo.kds_revenue_today,
                fo.today_orders_count, fo.weekly_orders_count, fo.monthly_orders_count, fo.all_orders_count,
                ai.ai_triaged_24h
            FROM {$srSub}, {$foSub}, {$aiSub}
        ", $srBindings);

        $counts = [
            'all_requests_count'        => $canSeeRequests ? (int) $row->all_requests_count : 0,
            'pending_requests'          => $canSeeRequests ? (int) $row->pending_requests : 0,
            'urgent_requests'           => $canSeeRequests ? (int) $row->urgent_requests : 0,
            'pending_orders'            => $canSeeOrders ? (int) $row->pending_orders : 0,
            'pending_orders_24h'        => $canSeeOrders ? (int) $row->pending_orders_24h : 0,
            'maint_active'              => $canSeeRequests ? (int) $row->maint_active : 0,
            'unread_guest_messages'     => $canSeeGuestChat ? $unreadMsgCount : 0,
            'pending_requests_24h'      => $canSeeRequests ? (int) $row->pending_requests_24h : 0,
            'in_progress_requests_24h'  => $canSeeRequests ? (int) $row->in_progress_requests_24h : 0,
            'resolved_today_24h'        => $canSeeRequests ? (int) $row->resolved_today_24h : 0,
            'urgent_requests_24h'       => $canSeeRequests ? (int) $row->urgent_requests_24h : 0,
            'ai_triaged_24h'            => $canSeeGuestChat ? (int) $row->ai_triaged_24h : 0,
            'total_requests_24h'        => $canSeeRequests ? (int) $row->total_requests_24h : 0,
        ];

        $kitchenStats = $canSeeOrders ? [
            'pending_orders'   => (int) $row->kds_pending,
            'preparing_orders' => (int) $row->kds_preparing,
            'ready_orders'     => (int) $row->kds_ready,
            'delivered_today'  => (int) $row->kds_delivered_today,
            'revenue_today'    => number_format((float) ($row->kds_revenue_today ?? 0), 2),
            'today_count'      => (int) $row->today_orders_count,
            'weekly_count'     => (int) $row->weekly_orders_count,
            'monthly_count'    => (int) $row->monthly_orders_count,
            'all_orders_count' => (int) $row->all_orders_count,
        ] : null;

        // Recent alerts for initial topbar notification population (strictly role-scoped!)
        $initialAlerts = collect();
        if ($isInitial) {
            if ($isRestaurantOnly) {
                $initialAlerts = FoodOrder::with(['room', 'orderItems'])
                    ->where('created_at', '>=', now()->subHours(12))
                    ->latest()
                    ->take(8)
                    ->get()
                    ->map(fn($ord) => $this->formatInitialOrderAlert($ord));
            } else {
                $reqAlerts = $scopeRequestsForRole(
                    ServiceRequest::with(['room', 'aiTriage'])
                        ->where('created_at', '>=', now()->subHours(12))
                )
                    ->latest()
                    ->take(6)
                    ->get()
                    ->map(fn($req) => [
                        'id'             => 'req-' . $req->id,
                        'sort_ts'        => $req->created_at?->timestamp ?? 0,
                        'type'           => $req->type,
                        'title'          => "Room " . ($req->room?->room_number ?? '201') . " • " . ($req->type === 'maintenance' ? '🔧 Maintenance' : '🛎️ Service'),
                        'description'    => \Illuminate\Support\Str::limit($req->description, 65),
                        'priority'       => $req->priority,
                        'priority_badge' => $req->priority_badge ?? 'secondary',
                        'time'           => $req->created_at ? $req->created_at->diffForHumans(null, true) . ' ago' : 'Recently',
                        'url'            => route('requests.show', $req),
                        'unread'         => in_array($req->status, ['pending', 'assigned']),
                    ]);

                $ordAlerts = collect();
                if ($canSeeOrders) {
                    $ordAlerts = FoodOrder::with(['room', 'orderItems'])
                        ->where('created_at', '>=', now()->subHours(12))
                        ->latest()
                        ->take(4)
                        ->get()
                        ->map(fn($ord) => $this->formatInitialOrderAlert($ord));
                }

                $initialAlerts = $reqAlerts->concat($ordAlerts)
                    ->sortByDesc('sort_ts')
                    ->take(8)
                    ->values();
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
            'kitchen_stats'          => $kitchenStats,
        ]);
    }

    private function formatPollRequest(ServiceRequest $req): array
    {
        $priority = strtolower((string) ($req->priority ?? ($req->aiTriage?->suggested_priority ?? 'medium')));
        $assignedName = $req->assignedTo?->name;

        return [
            'id'                    => $req->id,
            'reference_number'      => $req->reference_number,
            'room_number'           => $req->room?->room_number ?? '201',
            'type'                  => $req->type,
            'is_event'              => method_exists($req, 'isEventInquiry') ? $req->isEventInquiry() : false,
            'type_label'            => $req->type === 'maintenance' ? '🔧 Maintenance' : '🛎️ Service',
            'guest_name'            => $req->guest_name ?? 'In-House Guest',
            'description'           => \Illuminate\Support\Str::limit($req->description, 75),
            'priority'              => $priority,
            'priority_label'        => ucfirst($priority),
            'priority_badge'        => $req->priority_badge ?? 'secondary',
            'status'                => $req->status,
            'status_label'          => $req->display_status,
            'status_badge'          => $req->status_badge ?? 'warning',
            'department'            => $req->department ?? ($req->aiTriage?->suggested_department ?? ($req->type === 'maintenance' ? 'Maintenance' : 'Front Desk')),
            'assigned_to'           => $req->assigned_to,
            'assigned_to_name'      => $assignedName,
            'has_photo'             => !empty($req->photo_path),
            'photo_path'            => $req->photo_path ? asset($req->photo_path) : null,
            'is_ai_triaged'         => !empty($req->aiTriage),
            'ai_status'             => $req->aiTriage?->status,
            'message_count'         => (int) ($req->messages_count ?? 0),
            'unread_guest_messages' => (int) ($req->unread_guest_messages_count ?? 0),
            'is_within_24h'         => $req->created_at ? $req->created_at->gte(now()->subHours(24)) : true,
            'created_at_human'      => $req->created_at ? $req->created_at->diffForHumans(null, true) . ' ago' : 'Just now',
            'updated_at_human'      => $req->updated_at ? $req->updated_at->diffForHumans(null, true) . ' ago' : 'Just now',
            'view_url'              => route('requests.show', $req),
        ];
    }

    private function formatPollOrder(FoodOrder $ord): array
    {
        $nextMap = [
            'pending'   => 'confirmed',
            'confirmed' => 'preparing',
            'preparing' => 'ready',
            'ready'     => 'delivered',
        ];
        $nextIcons = [
            'confirmed' => 'bi-check2',
            'preparing' => 'bi-fire',
            'ready'     => 'bi-bell',
            'delivered' => 'bi-check-all',
        ];
        $nextStatus = $nextMap[$ord->status] ?? null;

        $itemsParts = [];
        foreach ($ord->orderItems->take(2) as $it) {
            $itemsParts[] = $it->quantity . 'x ' . ($it->foodItem?->name ?? 'Dish');
        }
        $extraCount = max(0, $ord->orderItems->count() - 2);
        $itemsSummary = implode(', ', $itemsParts);
        if ($extraCount > 0) {
            $itemsSummary .= " +{$extraCount} more";
        }

        $isTerminal = in_array($ord->status, ['delivered', 'cancelled'], true);

        return [
            'id'                => $ord->id,
            'reference_number'  => $ord->reference_number,
            'room_number'       => $ord->room?->room_number ?? '201',
            'guest_name'        => $ord->guest_name ?? 'In-House Guest',
            'status'            => $ord->status,
            'status_label'      => ucfirst($ord->status),
            'status_badge'      => $ord->status_badge ?? 'primary',
            'next_status'       => $nextStatus,
            'next_label'        => $nextStatus ? ucfirst($nextStatus) : null,
            'next_icon'         => $nextStatus ? ($nextIcons[$nextStatus] ?? 'bi-arrow-right') : null,
            'status_action_url' => route('food.orders.status', $ord),
            'is_terminal'       => $isTerminal,
            'is_dine_in'        => method_exists($ord, 'isDineIn') ? $ord->isDineIn() : false,
            'is_pay_on_arrival' => method_exists($ord, 'isPayOnArrival') ? $ord->isPayOnArrival() : false,
            'scheduled_label'   => $ord->scheduled_label,
            'total_amount'      => number_format((float) $ord->total_amount, 2),
            'items_count'       => (int) $ord->orderItems->sum('quantity'),
            'items_summary'     => $itemsSummary ?: 'Chef Order',
            'notes'             => $ord->notes ? \Illuminate\Support\Str::limit($ord->notes, 60) : null,
            'created_at_human'  => $ord->created_at ? $ord->created_at->diffForHumans(null, true) . ' ago' : 'Just now',
            'elapsed_label'     => $isTerminal
                ? ($ord->created_at ? ($ord->created_at->isToday() ? $ord->created_at->format('g:i A') : $ord->created_at->format('M d, g:i A')) : 'Done')
                : ($ord->created_at ? $ord->created_at->diffForHumans(null, true) . ' ago' : 'Just now'),
            'view_url'          => route('food.orders.show', $ord),
        ];
    }

    private function formatInitialOrderAlert(FoodOrder $ord): array
    {
        $modeLabel = method_exists($ord, 'isDineIn') && $ord->isDineIn() ? 'Times Sq. Dine-In' : 'Room Delivery';
        return [
            'id'             => 'ord-' . $ord->id,
            'sort_ts'        => $ord->created_at?->timestamp ?? 0,
            'type'           => 'order',
            'title'          => "Room " . ($ord->room?->room_number ?? '201') . " • 🍽️ {$modeLabel}",
            'description'    => $ord->reference_number . ' · ' . $ord->orderItems->sum('quantity') . ' item(s) · ₱' . number_format((float) $ord->total_amount, 2),
            'priority'       => ucfirst($ord->status),
            'priority_badge' => $ord->status_badge ?? 'warning',
            'time'           => $ord->created_at ? $ord->created_at->diffForHumans(null, true) . ' ago' : 'Recently',
            'url'            => route('food.orders.show', $ord),
            'unread'         => in_array($ord->status, ['pending', 'confirmed', 'preparing']),
        ];
    }
}
