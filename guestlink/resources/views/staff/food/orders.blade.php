@extends('layouts.app')
@section('title', 'Food Orders')
@section('page-title', 'Food Orders Queue')

@push('styles')
<style>
    .clickable-order-row {
        cursor: pointer;
        transition: background-color 0.15s ease-in-out;
    }
    .clickable-order-row:hover {
        background: rgba(201, 168, 76, 0.08) !important;
    }
    #foodOrdersTable th,
    #foodOrdersTable td {
        padding: 0.78rem 0.9rem !important;
        vertical-align: middle !important;
    }
    #foodOrdersTable th:first-child,
    #foodOrdersTable td:first-child {
        padding-left: 1.1rem !important;
    }
    #foodOrdersTable th:last-child,
    #foodOrdersTable td:last-child {
        padding-right: 1.1rem !important;
    }
    .ord-sched-chip {
        display: inline-flex;
        align-items: center;
        gap: 0.28rem;
        font-size: 0.69rem;
        font-weight: 600;
        color: #7DD3FC;
        margin-top: 2px;
    }
    .ord-sched-chip.is-done {
        color: #8899AA;
        font-weight: 500;
    }
    html[data-theme="light"] .ord-sched-chip {
        color: #0369A1 !important;
    }
    html[data-theme="light"] .ord-sched-chip.is-done {
        color: #475569 !important;
    }
    .search-control-wrap {
        position: relative;
        min-width: min(195px, 100%);
        width: 210px;
    }
    .search-control-wrap i {
        position: absolute;
        left: 12px;
        top: 50%;
        transform: translateY(-50%);
        color: #8899AA;
        pointer-events: none;
        font-size: 0.82rem;
    }
    .search-control-wrap input {
        padding-left: 34px !important;
        padding-right: 14px !important;
        height: 36px;
        background: rgba(11, 20, 34, 0.75) !important;
        border: 1px solid rgba(201, 168, 76, 0.22) !important;
        color: #fff !important;
        border-radius: 10px;
        font-size: 0.82rem;
    }
    .search-control-wrap input:focus {
        border-color: var(--gold) !important;
        box-shadow: 0 0 0 3px rgba(201, 168, 76, 0.14) !important;
    }
</style>
@endpush

@section('content')
@php
    $currPeriod = $period ?? request('period', 'today');
    $currStatus = request('status', '');
    $periodTabs = [
        'today'   => ['label' => 'Today',   'count' => $periodCounts['today'] ?? 0],
        'weekly'  => ['label' => '7 Days',  'count' => $periodCounts['weekly'] ?? 0],
        'monthly' => ['label' => '30 Days', 'count' => $periodCounts['monthly'] ?? 0],
        'all'     => ['label' => 'All',     'count' => $periodCounts['all'] ?? 0],
    ];
    $statusOptions = [
        ''          => 'All Statuses',
        'pending'   => 'Pending',
        'confirmed' => 'Confirmed',
        'preparing' => 'In Kitchen',
        'ready'     => 'Ready',
        'delivered' => 'Delivered',
        'cancelled' => 'Cancelled',
    ];
@endphp

{{-- Clean Single-Row Toolbar: Period Tabs + Status Select + Search + Total --}}
<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
    <div class="filter-segmented d-inline-flex p-1 flex-wrap" role="tablist" aria-label="Order period">
        @foreach($periodTabs as $pVal => $pTab)
        <a href="{{ route('food.orders', array_merge(request()->except(['period', 'page']), ['period' => $pVal])) }}"
           class="filter-segment-btn {{ $currPeriod === $pVal ? 'active' : '' }}">
            <span>{{ $pTab['label'] }}</span>
            <span id="foodPeriodCount-{{ $pVal }}" class="ms-1 opacity-75" style="font-size:0.72rem;">({{ $pTab['count'] }})</span>
        </a>
        @endforeach
    </div>

    <div class="d-flex flex-wrap align-items-center gap-2 flex-grow-1 flex-xl-grow-0 justify-content-end">
        <form method="GET" action="{{ route('food.orders') }}" id="foodOrdersFilterForm" class="m-0 d-flex flex-wrap flex-sm-nowrap align-items-center gap-2">
            <input type="hidden" name="period" value="{{ $currPeriod }}">

            <select name="status" aria-label="Filter by status" class="form-select"
                    onchange="document.getElementById('foodOrdersFilterForm').submit()"
                    style="width:auto; min-width:140px; height:36px; font-size:0.82rem; border-radius:10px;">
                @foreach($statusOptions as $val => $label)
                <option value="{{ $val }}" {{ $currStatus === $val ? 'selected' : '' }}>{{ $label }}</option>
                @endforeach
            </select>

            <div class="search-control-wrap">
                <i class="bi bi-search"></i>
                <input type="text"
                       id="foodOrderSearchInput"
                       name="search"
                       class="form-control"
                       placeholder="Search ref, room, dish..."
                       aria-label="Search food orders"
                       value="{{ request('search') }}"
                       onkeyup="liveFilterOrders(this.value)"
                       autocomplete="off">
            </div>

            @if($currStatus || request('search'))
            <a href="{{ route('food.orders', ['period' => $currPeriod]) }}" class="btn-ghost px-2.5 py-1 text-decoration-none d-inline-flex align-items-center" style="height:36px; font-size:0.78rem; border-radius:10px;" title="Clear filters">
                Reset
            </a>
            @endif
        </form>

        <span class="px-3 py-1 rounded-pill text-nowrap" style="background:rgba(201,168,76,0.12); border:1px solid rgba(201,168,76,0.28); color:#E8D08D; font-size:0.78rem;">
            Total: <strong>₱{{ number_format($periodTotalRevenue ?? 0, 2) }}</strong>
        </span>
    </div>
</div>

<div class="table-card">
    <div class="table-responsive">
        <table class="data-table align-middle" id="foodOrdersTable">
            <thead>
                <tr>
                    <th style="font-size:0.75rem; text-transform:uppercase; letter-spacing:1px;">Ticket Ref</th>
                    <th style="font-size:0.75rem; text-transform:uppercase; letter-spacing:1px;">Room</th>
                    <th class="d-none d-xxl-table-cell" style="font-size:0.75rem; text-transform:uppercase; letter-spacing:1px;">Guest</th>
                    <th style="font-size:0.75rem; text-transform:uppercase; letter-spacing:1px;">Order Summary</th>
                    <th style="font-size:0.75rem; text-transform:uppercase; letter-spacing:1px;">Total</th>
                    <th style="font-size:0.75rem; text-transform:uppercase; letter-spacing:1px;">Status</th>
                    <th style="font-size:0.75rem; text-transform:uppercase; letter-spacing:1px;">Elapsed</th>
                    <th style="text-align:right; font-size:0.75rem; text-transform:uppercase; letter-spacing:1px;">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($orders as $order)
                <tr class="clickable-order-row"
                    data-ref="{{ $order->reference_number }}"
                    onclick="window.location='{{ route('food.orders.show', $order) }}'"
                    title="Click row to view Order #{{ $order->reference_number }}">
                    <td style="white-space:nowrap;">
                        <a href="{{ route('food.orders.show', $order) }}" style="text-decoration:none;" onclick="event.stopPropagation();">
                            <code style="color:var(--gold); font-size:0.76rem; font-weight:700;">{{ $order->reference_number }}</code>
                        </a>
                        <div class="d-xxl-none" style="font-size:0.68rem; color:#8899AA; max-width:118px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; margin-top:2px;">
                            {{ $order->guest_name ?? 'In-House Guest' }}
                        </div>
                    </td>
                    <td style="white-space:nowrap;">
                        <span class="room-badge-formal">
                            Room {{ $order->room?->room_number ?? '201' }}
                        </span>
                        <div style="font-size:0.69rem; margin-top:4px; line-height:1.2;">
                            @if($order->isDineIn())
                                <span style="color:#E6CA7A; font-weight:600;"><i class="bi bi-shop me-1"></i>Times Sq. Dine-In</span>
                            @else
                                <span style="color:var(--muted);"><i class="bi bi-door-open me-1"></i>Room Delivery</span>
                            @endif
                        </div>
                    </td>
                    <td class="d-none d-xxl-table-cell" style="font-size:0.8rem; color:#E2E8F0; max-width:120px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">
                        {{ $order->guest_name ?? 'In-House Guest' }}
                    </td>
                    <td style="max-width:clamp(185px, 24vw, 310px);">
                        <div style="font-size:0.81rem; font-weight:500; color:#F1F5F9; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">
                            @foreach($order->orderItems->take(2) as $it)
                                {{ $it->quantity }}x {{ $it->foodItem?->name ?? 'Dish' }}{{ !$loop->last ? ', ' : '' }}
                            @endforeach
                            @if($order->orderItems->count() > 2)
                                <span style="color:var(--muted); font-size:0.72rem;">+{{ $order->orderItems->count() - 2 }} more</span>
                            @endif
                        </div>
                        @if($order->scheduled_label || $order->notes)
                        <div class="d-flex align-items-center gap-2 flex-wrap" style="margin-top:2px;">
                            @if($order->scheduled_label)
                            <span class="ord-sched-chip {{ in_array($order->status, ['delivered', 'cancelled'], true) ? 'is-done' : '' }}">
                                <i class="bi bi-calendar2-check"></i>{{ $order->scheduled_label }}
                            </span>
                            @endif
                            @if($order->notes)
                            <span style="font-size:0.71rem; color:var(--gold-light); white-space:nowrap; overflow:hidden; text-overflow:ellipsis; max-width:220px;">
                                <i class="bi bi-chat-quote me-1"></i>"{{ $order->notes }}"
                            </span>
                            @endif
                        </div>
                        @endif
                    </td>
                    <td style="white-space:nowrap;">
                        <span style="color:#F7F2E7; font-weight:700; font-size:0.88rem;">
                            ₱{{ number_format($order->total_amount, 2) }}
                        </span>
                        <div style="font-size:0.66rem; margin-top:2px;">
                            @if($order->isPayOnArrival())
                                <span style="color:#6ee7b7; font-weight:600;">
                                    <i class="bi bi-cash-coin me-1"></i>{{ $order->isDineIn() ? 'Pay Cash at Cashier' : 'Collect Cash' }}
                                </span>
                            @else
                                <span style="color:#98A0AE;">
                                    <i class="bi bi-receipt-cutoff me-1"></i>Room Folio (FO)
                                </span>
                            @endif
                        </div>
                    </td>
                    <td>
                        <span class="badge bg-{{ $order->status_badge }} order-status-badge">
                            {{ ucfirst($order->status) }}
                        </span>
                    </td>
                    <td>
                        @php
                            $isTerminalOrder = in_array($order->status, ['delivered', 'cancelled'], true);
                            $diffMins = (int) round($order->created_at->diffInMinutes());
                            if ($isTerminalOrder) {
                                $timeStr = $order->created_at->isToday()
                                    ? $order->created_at->format('g:i A')
                                    : $order->created_at->format('M d, g:i A');
                                $color = 'var(--muted)';
                            } else {
                                if ($diffMins < 60) {
                                    $timeStr = "{$diffMins}m ago";
                                } elseif ($diffMins < 1440) {
                                    $hours = floor($diffMins / 60);
                                    $rem = $diffMins % 60;
                                    $timeStr = $rem > 0 ? "{$hours}h {$rem}m ago" : "{$hours}h ago";
                                } else {
                                    $days = floor($diffMins / 1440);
                                    $timeStr = "{$days}d ago";
                                }
                                $color = $diffMins > 25 ? '#fda4af' : ($diffMins > 12 ? '#fde68a' : 'var(--muted)');
                            }
                        @endphp
                        <span style="color:{{ $color }}; font-size:0.75rem; font-weight:500;" title="{{ $order->created_at->format('M d, Y h:i A') }}">
                            <i class="bi {{ $isTerminalOrder ? 'bi-calendar2-check' : 'bi-clock' }} me-1"></i>{{ $timeStr }}
                        </span>
                    </td>
                    <td style="text-align:right; white-space:nowrap;" onclick="event.stopPropagation();">
                        <div class="d-inline-flex gap-2 align-items-center">
                            <a href="{{ route('food.orders.show', $order) }}" class="action-link-formal">
                                Ticket &rarr;
                            </a>
                            @if(!in_array($order->status, ['delivered','cancelled']))
                            <form method="POST" action="{{ route('food.orders.status', $order) }}" class="m-0">
                                @csrf
                                @php
                                    $next = ['pending'=>'confirmed','confirmed'=>'preparing','preparing'=>'ready','ready'=>'delivered'];
                                    $nextIcons = [
                                        'confirmed' => 'bi-check2',
                                        'preparing' => 'bi-fire',
                                        'ready'     => 'bi-bell',
                                        'delivered' => 'bi-check-all'
                                    ];
                                    $nextStatus = $next[$order->status] ?? null;
                                @endphp
                                @if($nextStatus)
                                <input type="hidden" name="status" value="{{ $nextStatus }}">
                                <button type="submit" class="btn-gold px-2 py-1 d-inline-flex align-items-center gap-1" style="font-size:0.72rem; white-space:nowrap;">
                                    <i class="bi {{ $nextIcons[$nextStatus] ?? 'bi-arrow-right' }}"></i>
                                    <span>{{ ucfirst($nextStatus) }}</span>
                                </button>
                                @endif
                            </form>
                            @endif
                        </div>
                    </td>
                </tr>
                @empty
                <tr id="emptyRow">
                    <td colspan="8" style="text-align:center; color:#8899AA; padding:3rem 1rem;">
                        <div class="table-empty-sticky">
                            <div style="font-size:1.6rem; margin-bottom:0.45rem; opacity:0.55;"><i class="bi bi-cup-hot"></i></div>
                            @if($currStatus || request('search'))
                                <div style="font-size:0.86rem;">No food orders match this filter.</div>
                                <a href="{{ route('food.orders', ['period' => $currPeriod]) }}" class="btn-ghost px-3 py-1 mt-2 d-inline-block text-decoration-none" style="font-size:0.75rem;">
                                    Clear Filters
                                </a>
                            @elseif($currPeriod !== 'all' && ($periodCounts['all'] ?? 0) > 0)
                                <div style="font-size:0.86rem;">No food orders for {{ $periodTabs[$currPeriod]['label'] ?? 'this period' }} yet.</div>
                                <a href="{{ route('food.orders', ['period' => ($periodCounts['monthly'] ?? 0) > 0 && $currPeriod !== 'monthly' ? 'monthly' : 'all']) }}"
                                   class="d-inline-block mt-1.5 text-decoration-none" style="font-size:0.78rem; color:var(--gold); font-weight:600;">
                                    View {{ ($periodCounts['monthly'] ?? 0) > 0 && $currPeriod !== 'monthly' ? 'Last 30 Days (' . $periodCounts['monthly'] . ')' : 'All Orders (' . $periodCounts['all'] . ')' }} &rarr;
                                </a>
                            @else
                                <div style="font-size:0.86rem;">No food orders yet.</div>
                            @endif
                        </div>
                    </td>
                </tr>
                @endforelse
                <tr id="orderNoMatchRow" style="display:none;">
                    <td colspan="8" style="text-align:center; color:#8899AA; padding:2.5rem;">No matching food orders found.</td>
                </tr>
            </tbody>
        </table>
    </div>
    @if($orders->hasPages())
    <div class="p-3 border-top" style="border-color:rgba(255,255,255,0.08) !important;">
        {{ $orders->links() }}
    </div>
    @endif
</div>
@endsection

@push('scripts')
<script>
    function liveFilterOrders(keyword) {
        const term = (keyword || '').toLowerCase().trim();
        const table = document.getElementById('foodOrdersTable');
        if (!table) return;
        const rows = table.querySelectorAll('tbody tr.clickable-order-row');
        let visibleCount = 0;

        rows.forEach(row => {
            const text = row.innerText.toLowerCase();
            if (!term || text.includes(term)) {
                row.style.display = '';
                visibleCount++;
            } else {
                row.style.display = 'none';
            }
        });

        const emptyRow = document.getElementById('orderNoMatchRow') || document.getElementById('emptyRow');
        if (emptyRow) {
            emptyRow.style.display = (visibleCount === 0 && rows.length > 0) ? '' : 'none';
        }
    }
</script>
@endpush
