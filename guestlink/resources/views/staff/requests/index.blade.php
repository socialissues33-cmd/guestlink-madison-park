@extends('layouts.app')
@section('title', 'Requests')
@section('page-title', 'Service & Maintenance Requests')

@push('styles')
<style>
    .clickable-request-row {
        cursor: pointer;
        transition: all 0.15s ease-in-out;
    }
    .clickable-request-row:hover {
        background: rgba(201, 168, 76, 0.09) !important;
    }
    .search-control-wrap {
        position: relative;
    }
    .search-control-wrap i {
        position: absolute;
        left: 12px;
        top: 50%;
        transform: translateY(-50%);
        color: #8899AA;
        pointer-events: none;
        font-size: 0.85rem;
    }
    .search-control-wrap input {
        padding-left: 34px !important;
        background: rgba(11, 20, 34, 0.75) !important;
        border: 1px solid rgba(201, 168, 76, 0.25) !important;
        color: #fff !important;
        border-radius: 10px;
        font-size: 0.82rem;
    }
    .search-control-wrap input:focus {
        border-color: var(--gold) !important;
        box-shadow: 0 0 10px rgba(201, 168, 76, 0.3) !important;
    }

    /* Pulsing Rose & Amber Indicators for Urgent & High Tickets */
    @keyframes pulseRoseGlow {
        0%, 100% { box-shadow: 0 0 0 0 rgba(244, 63, 94, 0.7); }
        50% { box-shadow: 0 0 0 7px rgba(244, 63, 94, 0); }
    }
    @keyframes pulseAmberGlow {
        0%, 100% { box-shadow: 0 0 0 0 rgba(245, 158, 11, 0.7); }
        50% { box-shadow: 0 0 0 7px rgba(245, 158, 11, 0); }
    }
    .pulse-dot-rose {
        animation: pulseRoseGlow 1.8s infinite;
    }
    .pulse-dot-amber {
        animation: pulseAmberGlow 1.8s infinite;
    }
    .priority-item-urgent {
        background: rgba(244, 63, 94, 0.06);
        border: 1px solid rgba(244, 63, 94, 0.35);
        border-radius: 12px;
        padding: 0.85rem 1rem;
        transition: all 0.2s cubic-bezier(0.16, 1, 0.3, 1);
        cursor: pointer;
    }
    .priority-item-urgent:hover {
        background: rgba(244, 63, 94, 0.12);
        border-color: #f43f5e;
        transform: translateX(4px);
        box-shadow: 0 8px 24px rgba(244, 63, 94, 0.15);
    }
    .priority-item-high {
        background: rgba(245, 158, 11, 0.05);
        border: 1px solid rgba(245, 158, 11, 0.35);
        border-radius: 12px;
        padding: 0.85rem 1rem;
        transition: all 0.2s cubic-bezier(0.16, 1, 0.3, 1);
        cursor: pointer;
    }
    .priority-item-high:hover {
        background: rgba(245, 158, 11, 0.12);
        border-color: #f59e0b;
        transform: translateX(4px);
        box-shadow: 0 8px 24px rgba(245, 158, 11, 0.15);
    }
</style>
@endpush

@section('content')
{{-- Quick Filter Navigation & Monthly Reset Cycle Header --}}
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <div class="filter-segmented d-inline-flex p-1 flex-wrap">
        @php
            $currStatus = request('status', '');
            $currPriority = request('priority', '');
            $currAssigned = request('assigned', '');
            $currType = request('type', '');
        @endphp
        <a href="{{ route('requests.index', array_merge(request()->except(['status', 'priority', 'assigned', 'type', 'page']), [])) }}"
           class="filter-segment-btn {{ $currStatus === '' && !$currPriority && !$currAssigned && $currType === '' ? 'active' : '' }}">
            <i class="bi bi-inbox me-1"></i> All Requests (<span id="reqAllRequestsCount" data-sync-all="{{ $period === 'all' && !$currStatus && !$currPriority && !$currAssigned && $currType === '' && !request('search') ? '1' : '0' }}">{{ $requests->total() }}</span>)
        </a>
        <a href="{{ route('requests.index', array_merge(request()->except(['status', 'priority', 'assigned', 'type', 'page']), ['assigned' => 'me'])) }}"
           class="filter-segment-btn {{ $currAssigned === 'me' ? 'active' : '' }}">
            <i class="bi bi-person-check me-1"></i> My Assigned
        </a>
        <a href="{{ route('requests.index', array_merge(request()->except(['status', 'priority', 'assigned', 'type', 'page']), ['status' => 'pending'])) }}"
           class="filter-segment-btn {{ $currStatus === 'pending' ? 'active' : '' }}">
            <i class="bi bi-clock me-1"></i> Pending
        </a>
        <a href="{{ route('requests.index', array_merge(request()->except(['status', 'priority', 'assigned', 'type', 'page']), ['priority' => 'Urgent'])) }}"
           class="filter-segment-btn {{ $currPriority === 'Urgent' ? 'active' : '' }}">
            <i class="bi bi-exclamation-circle me-1"></i> Urgent
        </a>
        <a href="{{ route('requests.index', array_merge(request()->except(['status', 'priority', 'assigned', 'type', 'page']), ['status' => 'in_progress'])) }}"
           class="filter-segment-btn {{ $currStatus === 'in_progress' ? 'active' : '' }}">
            <i class="bi bi-arrow-repeat me-1"></i> In Progress
        </a>
        <a href="{{ route('requests.index', array_merge(request()->except(['status', 'priority', 'assigned', 'type', 'page']), ['status' => 'resolved'])) }}"
           class="filter-segment-btn {{ $currStatus === 'resolved' ? 'active' : '' }}">
            <i class="bi bi-check2-circle me-1"></i> Resolved
        </a>
    </div>

    {{-- Unified Active Queue / Period Cycle Selector --}}
    @php
        $periodLabel = match ($period) {
            'active'        => 'All Open / Active',
            '24h'           => 'Last 24h',
            'current_month' => now()->format('M Y'),
            'last_month'    => now()->subMonth()->format('M Y') . ' (Prev)',
            default         => 'All Records',
        };
    @endphp
    <div class="dropdown">
        <button class="d-inline-flex align-items-center gap-2 dropdown-toggle"
                type="button"
                data-bs-toggle="dropdown"
                aria-expanded="false"
                title="Active queue & period filter — click to switch"
                style="height:38px; padding:0 0.85rem; border-radius:10px; background:#0C1322; border:1px solid rgba(201,162,74,0.28); color:#F6F1E7; font-size:0.78rem; font-weight:600; transition:border-color 0.18s ease, background 0.18s ease;">
            <i class="bi bi-clock-history" style="color:var(--mp-gold); font-size:0.82rem;"></i>
            <span style="color:#8C94A4; font-weight:500;">View</span>
            <span style="color:#E6CA7A;">{{ $periodLabel }}</span>
            @if($period === 'active')
            <span class="d-none d-sm-inline-block" style="width:6px; height:6px; border-radius:50%; background:#34d399;" title="Includes all open requests plus last 24h activity"></span>
            @endif
        </button>
        <ul class="dropdown-menu dropdown-menu-dark dropdown-menu-end shadow-lg"
            style="background:#0B111E; border:1px solid rgba(201,162,74,0.32); border-radius:12px; padding:0.4rem; min-width:245px; margin-top:8px; font-size:0.78rem; box-shadow:0 18px 44px rgba(0,0,0,0.78);">
            <li class="px-2.5 py-1.5 mb-1" style="font-size:0.66rem; letter-spacing:0.1em; text-transform:uppercase; color:#7E8899; font-weight:700;">
                Queue Window
            </li>
            <li>
                <a class="dropdown-item rounded-2 py-1.5 px-2.5 d-flex align-items-center justify-content-between {{ $period === 'active' ? 'active' : '' }}"
                   href="{{ route('requests.index', array_merge(request()->except(['period', 'page']), ['period' => 'active'])) }}">
                    <span><i class="bi bi-inbox me-2 text-gold"></i>All Open / Active (Default)</span>
                    @if($period === 'active')<i class="bi bi-check2 text-gold"></i>@endif
                </a>
            </li>
            <li>
                <a class="dropdown-item rounded-2 py-1.5 px-2.5 d-flex align-items-center justify-content-between {{ $period === '24h' ? 'active' : '' }}"
                   href="{{ route('requests.index', array_merge(request()->except(['period', 'page']), ['period' => '24h'])) }}">
                    <span><i class="bi bi-clock-history me-2 text-gold"></i>Last 24 Hours</span>
                    @if($period === '24h')<i class="bi bi-check2 text-gold"></i>@endif
                </a>
            </li>
            <li>
                <a class="dropdown-item rounded-2 py-1.5 px-2.5 d-flex align-items-center justify-content-between {{ $period === 'current_month' ? 'active' : '' }}"
                   href="{{ route('requests.index', array_merge(request()->except(['period', 'page']), ['period' => 'current_month'])) }}">
                    <span><i class="bi bi-calendar-check me-2 text-info"></i>{{ now()->format('F Y') }} (Month)</span>
                    @if($period === 'current_month')<i class="bi bi-check2 text-gold"></i>@endif
                </a>
            </li>
            <li>
                <a class="dropdown-item rounded-2 py-1.5 px-2.5 d-flex align-items-center justify-content-between {{ $period === 'last_month' ? 'active' : '' }}"
                   href="{{ route('requests.index', array_merge(request()->except(['period', 'page']), ['period' => 'last_month'])) }}">
                    <span><i class="bi bi-calendar-minus me-2 text-secondary"></i>{{ now()->subMonth()->format('F Y') }} (Prev)</span>
                    @if($period === 'last_month')<i class="bi bi-check2 text-gold"></i>@endif
                </a>
            </li>
            <li><hr class="dropdown-divider my-1.5" style="border-color:rgba(246,241,231,0.08);"></li>
            <li>
                <a class="dropdown-item rounded-2 py-1.5 px-2.5 d-flex align-items-center justify-content-between {{ $period === 'all' ? 'active' : '' }}"
                   href="{{ route('requests.index', array_merge(request()->except(['period', 'page']), ['period' => 'all'])) }}">
                    <span><i class="bi bi-archive me-2 text-secondary"></i>All Records ({{ $allTimeCount }})</span>
                    @if($period === 'all')<i class="bi bi-check2 text-gold"></i>@endif
                </a>
            </li>
        </ul>
    </div>
</div>

{{-- Streamlined Single-Row Search & Filters Bar --}}
@php
    $hasReqFilters = request('search') || request('department') || request('type') || request('status') || request('priority');
@endphp
<div class="table-card mb-3 p-3">
    <form method="GET" action="{{ route('requests.index') }}" id="requestsFilterForm">
        @if(request('period'))
        <input type="hidden" name="period" value="{{ request('period') }}">
        @endif
        <div class="d-flex flex-wrap align-items-center gap-2">
            <div style="flex: 1 1 200px; min-width: 180px;">
                <div class="search-control-wrap">
                    <i class="bi bi-search"></i>
                    <input type="text"
                           id="requestsSearchInput"
                           name="search"
                           class="form-control"
                           placeholder="Search ref #, room, or issue..."
                           aria-label="Search requests"
                           value="{{ request('search') }}"
                           onkeyup="liveFilterRequests(this.value)"
                           autocomplete="off"
                           style="height:38px;">
                </div>
            </div>
            <div style="flex: 1 1 135px; min-width: 125px;">
                <select id="requestsDeptSelect" name="department" aria-label="Filter by department" class="form-select" onchange="liveFilterRequests()" style="height:38px; font-size:0.82rem;">
                    <option value="">All Departments</option>
                    @foreach(['Front Desk', 'Maintenance', 'Housekeeping'] as $deptOpt)
                    <option value="{{ $deptOpt }}" {{ strcasecmp((string) request('department'), $deptOpt) === 0 ? 'selected' : '' }}>{{ $deptOpt }}</option>
                    @endforeach
                </select>
            </div>
            <div style="flex: 1 1 120px; min-width: 110px;">
                <select id="requestsTypeSelect" name="type" aria-label="Filter by type" class="form-select" onchange="liveFilterRequests()" style="height:38px; font-size:0.82rem;">
                    <option value="">All Types</option>
                    <option value="service" {{ request('type') === 'service' ? 'selected' : '' }}>Service</option>
                    <option value="maintenance" {{ request('type') === 'maintenance' ? 'selected' : '' }}>Maintenance</option>
                </select>
            </div>
            <div style="flex: 1 1 125px; min-width: 115px;">
                <select id="requestsStatusSelect" name="status" aria-label="Filter by status" class="form-select" onchange="liveFilterRequests()" style="height:38px; font-size:0.82rem;">
                    <option value="">All Statuses</option>
                    @foreach(['pending','assigned','in_progress','resolved','closed'] as $s)
                    <option value="{{ $s }}" {{ request('status') === $s ? 'selected' : '' }}>{{ ucwords(str_replace('_',' ',$s)) }}</option>
                    @endforeach
                </select>
            </div>
            <div style="flex: 1 1 125px; min-width: 115px;">
                <select id="requestsPrioritySelect" name="priority" aria-label="Filter by priority" class="form-select" onchange="liveFilterRequests()" style="height:38px; font-size:0.82rem;">
                    <option value="">All Priorities</option>
                    @foreach(['Low','Medium','High','Urgent'] as $p)
                    <option value="{{ $p }}" {{ strcasecmp((string) request('priority'), $p) === 0 ? 'selected' : '' }}>{{ $p }}</option>
                    @endforeach
                </select>
            </div>
            <div class="d-flex gap-1.5" style="flex: 0 0 auto;">
                <button type="submit" class="btn-gold px-3 d-inline-flex align-items-center justify-content-center gap-1 text-nowrap" style="height:38px; font-size:0.82rem;">
                    <i class="bi bi-funnel"></i><span>Apply</span>
                </button>
                @if($hasReqFilters)
                <a href="{{ route('requests.index', ['period' => $period]) }}" class="btn-ghost px-2.5 d-inline-flex align-items-center justify-content-center text-decoration-none text-nowrap" style="height:38px; font-size:0.8rem;" title="Reset filters">
                    <i class="bi bi-x-lg"></i>
                </a>
                @endif
            </div>
        </div>
    </form>
</div>

{{-- Clean 7-Column Scannable Requests Table (1 Status Pill per Row — Zero Badge Soup) --}}
<div class="table-card">
    <div class="table-responsive">
        <table class="data-table align-middle" id="requestsTable">
            <thead>
                <tr>
                    <th>Ticket</th>
                    <th>Request</th>
                    <th>Department</th>
                    <th>Priority</th>
                    <th>Status</th>
                    <th class="d-none d-xl-table-cell">Time</th>
                    <th style="text-align:right;">Action</th>
                </tr>
            </thead>
            <tbody>
                @php
                    $sortedPageRequests = $requests->getCollection()->sortBy(function($r) {
                        $p = strtolower($r->priority ?? '');
                        $st = strtolower($r->status ?? '');
                        $isDone = in_array($st, ['resolved', 'closed']) ? 20 : 0;
                        if ($p === 'urgent') return 1 + $isDone;
                        if ($p === 'high') return 2 + $isDone;
                        if ($p === 'medium') return 3 + $isDone;
                        if ($p === 'low') return 4 + $isDone;
                        return 5 + $isDone;
                    });
                @endphp
                @forelse($sortedPageRequests as $req)
                @php
                    $prioLower = strtolower($req->priority ?? '');
                    $isUrgentRow = $prioLower === 'urgent';
                    $isHighRow = $prioLower === 'high';
                    $isEventRow = $req->isEventInquiry();
                    $eventRowSummary = null;
                    if ($isEventRow) {
                        $venueMatch = preg_match('/Venue:\s*([^\n•]+)/i', $req->description, $vm) ? trim($vm[1]) : null;
                        $evtMatch = preg_match('/Event Type:\s*([^\n•]+)/i', $req->description, $em) ? trim($em[1]) : null;
                        if ($venueMatch || $evtMatch) {
                            $eventRowSummary = trim(($venueMatch ?: 'Event Inquiry') . ($evtMatch ? ' · ' . $evtMatch : ''));
                        }
                    }
                    $rowHighlightStyle = $isUrgentRow
                        ? 'background:rgba(244,63,94,0.035);'
                        : '';
                    $prioDotColor = match ($prioLower) {
                        'urgent' => '#ef4444',
                        'high'   => '#d97706',
                        'medium' => '#3b82f6',
                        default  => '#94a3b8',
                    };
                    $typeLabel = $isEventRow ? 'Event' : ucfirst($req->type);
                    $typeIcon  = $isEventRow ? 'bi-calendar2-event' : ($req->type === 'maintenance' ? 'bi-tools' : 'bi-bell');
                @endphp
                <tr class="clickable-request-row"
                    data-ref="{{ $req->reference_number }}"
                    data-department="{{ strtolower($req->department ?? 'engineering') }}"
                    data-type="{{ strtolower($req->type ?? '') }}"
                    data-is-event="{{ $isEventRow ? '1' : '0' }}"
                    data-status="{{ strtolower($req->status ?? '') }}"
                    data-priority="{{ strtolower($req->priority ?? '') }}"
                    onclick="window.location='{{ route('requests.show', $req) }}'"
                    title="Inspect Request #{{ $req->reference_number }}"
                    style="{{ $rowHighlightStyle }}">
                    <td style="white-space:nowrap;">
                        <div class="req-room-title">Room {{ $req->room?->room_number ?? '201' }}</div>
                        <a href="{{ route('requests.show', $req) }}" class="text-decoration-none" onclick="event.stopPropagation();">
                            <code style="color:var(--mp-gold); font-size:0.72rem; font-weight:600;">{{ $req->reference_number }}</code>
                        </a>
                    </td>
                    <td style="max-width:300px;">
                        <div class="req-desc-title text-truncate">
                            @if(!empty($req->photo_path))
                            <i class="bi bi-camera me-1" style="color:var(--mp-gold);" title="Photo attached"></i>
                            @endif
                            {{ $eventRowSummary ?: $req->description }}
                        </div>
                        <div class="req-sub-meta text-truncate">
                            <i class="bi {{ $typeIcon }} me-1"></i>{{ $typeLabel }}
                            @if($req->guest_name)
                                &middot; {{ $req->guest_name }}
                            @endif
                        </div>
                    </td>
                    <td style="white-space:nowrap;">
                        <div class="req-dept-text">{{ $req->department ?? 'Front Desk' }}</div>
                        @if($req->assignedTo)
                        <div class="req-sub-meta">{{ $req->assignedTo->name }}</div>
                        @endif
                    </td>
                    <td style="white-space:nowrap;">
                        @if($req->priority)
                        <span class="req-prio-indicator {{ $isUrgentRow ? 'is-urgent' : ($isHighRow ? 'is-high' : '') }}">
                            <span class="req-prio-dot" style="background:{{ $prioDotColor }};"></span>
                            <span>{{ ucfirst($prioLower) }}</span>
                        </span>
                        @else
                        <span class="req-sub-meta">—</span>
                        @endif
                    </td>
                    <td style="white-space:nowrap;">
                        <span class="badge bg-{{ $req->status_badge }}">
                            {{ $req->display_status }}
                        </span>
                    </td>
                    <td class="req-sub-meta d-none d-xl-table-cell" style="white-space:nowrap;">
                        {{ $req->created_at->diffForHumans() }}
                    </td>
                    <td style="text-align:right; white-space:nowrap;" onclick="event.stopPropagation();">
                        <div class="d-inline-flex align-items-center gap-2">
                            <a href="{{ route('requests.show', $req) }}#staffChatCard"
                               class="req-chat-link {{ ($req->unread_guest_messages_count ?? 0) > 0 ? 'has-unread' : '' }}"
                               title="Open Guest Chat ({{ $req->messages_count ?? 0 }} messages)">
                                <i class="bi bi-chat-dots"></i>
                                <span>{{ $req->messages_count ?? 0 }}</span>
                            </a>
                            <a href="{{ route('requests.show', $req) }}" class="action-link-formal">
                                Inspect &rarr;
                            </a>
                        </div>
                    </td>
                </tr>
                @empty
                <tr id="reqEmptyRow">
                    <td colspan="7" style="text-align:center; color:#8899AA; padding:3rem 1rem;">
                        <div class="table-empty-sticky">
                            <div style="font-size:1.75rem; margin-bottom:0.5rem; opacity:0.55;"><i class="bi bi-inbox"></i></div>
                            No requests found matching criteria.
                        </div>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($requests->hasPages())
    <div class="p-3 border-top" style="border-color:rgba(255,255,255,0.08) !important;">
        {{ $requests->links() }}
    </div>
    @endif
</div>
@endsection

@push('scripts')
<script>
    function liveFilterRequests(keyword) {
        const searchEl = document.getElementById('requestsSearchInput');
        const deptEl = document.getElementById('requestsDeptSelect');
        const typeEl = document.getElementById('requestsTypeSelect');
        const statusEl = document.getElementById('requestsStatusSelect');
        const prioEl = document.getElementById('requestsPrioritySelect');

        const term = (typeof keyword === 'string' ? keyword : (searchEl ? searchEl.value : '')).toLowerCase().trim();
        const dept = (deptEl ? deptEl.value : '').toLowerCase().trim();
        const type = (typeEl ? typeEl.value : '').toLowerCase().trim();
        const status = (statusEl ? statusEl.value : '').toLowerCase().trim();
        const prio = (prioEl ? prioEl.value : '').toLowerCase().trim();

        const table = document.getElementById('requestsTable');
        if (!table) return;
        const tbody = table.querySelector('tbody');
        const rows = table.querySelectorAll('tbody tr.clickable-request-row');
        let visibleCount = 0;

        rows.forEach(row => {
            const text = row.innerText.toLowerCase();
            const rDept = (row.getAttribute('data-department') || '').toLowerCase();
            const rType = (row.getAttribute('data-type') || '').toLowerCase();
            const rIsEvent = row.getAttribute('data-is-event') === '1';
            const rStatus = (row.getAttribute('data-status') || '').toLowerCase();
            const rPrio = (row.getAttribute('data-priority') || '').toLowerCase();

            const matchTerm = !term || text.includes(term);
            const matchDept = !dept || rDept === dept || (dept === 'maintenance' && rDept === 'engineering');
            const matchType = !type || (type === 'event' ? rIsEvent : rType === type);
            const matchStatus = !status || rStatus === status;
            const matchPrio = !prio || rPrio === prio;

            if (matchTerm && matchDept && matchType && matchStatus && matchPrio) {
                row.style.display = '';
                visibleCount++;
            } else {
                row.style.display = 'none';
            }
        });

        let dynamicEmpty = document.getElementById('reqLiveNoMatchRow');
        if (visibleCount === 0 && rows.length > 0) {
            if (!dynamicEmpty && tbody) {
                dynamicEmpty = document.createElement('tr');
                dynamicEmpty.id = 'reqLiveNoMatchRow';
                dynamicEmpty.innerHTML = `
                    <td colspan="7" style="text-align:center; color:#8899AA; padding:2.75rem 1rem;">
                        <i class="bi bi-funnel d-block mb-2" style="font-size:1.6rem; opacity:0.55; color:#C9A24A;"></i>
                        <div style="font-size:0.88rem; color:#F6F1E7; font-weight:600;">No requests match your selected filters.</div>
                        <div style="font-size:0.75rem; color:#8899AA; margin-top:0.25rem;">Try choosing a different department, status, or priority, or click Apply to query all pages.</div>
                        <button type="button" onclick="resetLiveRequestFilters()" class="btn-ghost px-3 py-1 mt-3" style="font-size:0.75rem;">
                            Clear Filters
                        </button>
                    </td>
                `;
                tbody.appendChild(dynamicEmpty);
            } else if (dynamicEmpty) {
                dynamicEmpty.style.display = '';
            }
        } else if (dynamicEmpty) {
            dynamicEmpty.style.display = 'none';
        }
    }

    function resetLiveRequestFilters() {
        ['requestsSearchInput', 'requestsDeptSelect', 'requestsTypeSelect', 'requestsStatusSelect', 'requestsPrioritySelect'].forEach(id => {
            const el = document.getElementById(id);
            if (el) el.value = '';
        });
        liveFilterRequests();
    }
</script>
@endpush
