@extends('layouts.app')
@section('title', 'Kitchen Overview')
@section('page-title', 'Kitchen Overview')

@push('styles')
<style>
    .kds-kpi-card {
        display: block;
        text-decoration: none !important;
        height: 100%;
    }
    .kds-kpi-card .stat-card {
        transition: border-color 150ms cubic-bezier(0.22, 1, 0.36, 1), transform 140ms cubic-bezier(0.22, 1, 0.36, 1);
    }
    .kds-kpi-card:hover .stat-card {
        transform: translateY(-1px);
        border-color: rgba(201, 162, 74, 0.45);
    }
    .clickable-order-row {
        cursor: pointer;
        transition: background-color 0.15s ease-in-out;
    }
    .clickable-order-row:hover {
        background: rgba(201, 168, 76, 0.09) !important;
    }
</style>
@endpush

@section('content')
{{-- 4-Card Kitchen Operations KPI Row --}}
<div class="row g-3 mb-4">
    <div class="col-6 col-lg-3">
        <a href="{{ route('food.orders', ['status' => 'pending']) }}" class="kds-kpi-card">
            <div class="stat-card" @if($kitchenStats['pending_orders'] > 0) style="border-color: rgba(245, 158, 11, 0.42);" @endif>
                <div class="d-flex justify-content-between align-items-start">
                    <span class="stat-label">Pending Orders</span>
                    <i class="bi bi-hourglass-split stat-icon"></i>
                </div>
                <div class="stat-value" id="kdsPendingCount">{{ $kitchenStats['pending_orders'] }}</div>
                <div style="font-size:0.72rem; color:var(--muted);">Awaiting confirmation</div>
            </div>
        </a>
    </div>

    <div class="col-6 col-lg-3">
        <a href="{{ route('food.orders', ['status' => 'preparing']) }}" class="kds-kpi-card">
            <div class="stat-card">
                <div class="d-flex justify-content-between align-items-start">
                    <span class="stat-label">In Kitchen</span>
                    <i class="bi bi-fire stat-icon"></i>
                </div>
                <div class="stat-value" id="kdsPreparingCount">{{ $kitchenStats['preparing_orders'] }}</div>
                <div style="font-size:0.72rem; color:var(--muted);">Confirmed &amp; cooking</div>
            </div>
        </a>
    </div>

    <div class="col-6 col-lg-3">
        <a href="{{ route('food.orders', ['status' => 'ready']) }}" class="kds-kpi-card">
            <div class="stat-card">
                <div class="d-flex justify-content-between align-items-start">
                    <span class="stat-label">Ready to Serve</span>
                    <i class="bi bi-check2-circle stat-icon"></i>
                </div>
                <div class="stat-value" id="kdsReadyCount">{{ $kitchenStats['ready_orders'] }}</div>
                <div style="font-size:0.72rem; color:var(--muted);">For pickup or delivery</div>
            </div>
        </a>
    </div>

    <div class="col-6 col-lg-3">
        <a href="{{ route('food.orders', ['period' => 'today', 'status' => 'delivered']) }}" class="kds-kpi-card">
            <div class="stat-card">
                <div class="d-flex justify-content-between align-items-start">
                    <span class="stat-label">Delivered Today</span>
                    <i class="bi bi-cup-hot stat-icon"></i>
                </div>
                <div class="stat-value" id="kdsDeliveredTodayCount">{{ $kitchenStats['delivered_today'] }}</div>
                <div style="font-size:0.72rem; color:var(--gold);">
                    ₱<span id="kdsRevenueToday">{{ number_format($kitchenStats['revenue_today'], 2) }}</span> today &rarr;
                </div>
            </div>
        </a>
    </div>
</div>

<div class="row g-3">
    {{-- Live Kitchen Queue --}}
    <div class="col-xl-8 col-12">
        <div class="table-card h-100">
            <div class="d-flex align-items-center justify-content-between p-3 border-bottom flex-wrap gap-2" style="border-color:rgba(201,168,76,0.18) !important;">
                <div class="d-flex align-items-center gap-2">
                    <i class="bi bi-fire text-gold" style="font-size:1.05rem;"></i>
                    <span style="font-weight:700; font-size:0.95rem; color:#fff;">
                        {{ $showingHistoricalFallback ? 'Recent Kitchen Orders' : 'Active Kitchen Queue' }}
                    </span>
                    <span class="badge" style="background:rgba(201,168,76,0.12); color:#E6CA7A; border:1px solid rgba(201,168,76,0.28); font-size:0.68rem; font-weight:600;">
                        {{ $showingHistoricalFallback ? 'Latest History' : 'Live KDS' }}
                    </span>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <a href="{{ route('food.orders', ['period' => 'all']) }}" class="btn-ghost px-2.5 py-1 text-decoration-none" style="font-size:0.75rem;">
                        All Orders (<span id="kdsAllOrdersCount">{{ $kitchenStats['all_orders_count'] }}</span>) &rarr;
                    </a>
                    <a href="{{ route('food.orders') }}" class="btn-ghost px-2.5 py-1 text-decoration-none" style="font-size:0.75rem;">
                        Open Queue &rarr;
                    </a>
                </div>
            </div>

            <div class="table-responsive">
                <style>
                    #kdsOverviewTable th,
                    #kdsOverviewTable td {
                        padding: 0.62rem 0.52rem !important;
                        font-size: 0.78rem !important;
                    }
                    #kdsOverviewTable th:first-child,
                    #kdsOverviewTable td:first-child { padding-left: 0.85rem !important; }
                    #kdsOverviewTable th:last-child,
                    #kdsOverviewTable td:last-child { padding-right: 0.85rem !important; }
                </style>
                <table class="data-table align-middle" id="kdsOverviewTable">
                    <thead>
                        <tr>
                            <th style="font-size:0.74rem; text-transform:uppercase; letter-spacing:1px;">Ticket Ref</th>
                            <th style="font-size:0.74rem; text-transform:uppercase; letter-spacing:1px;">Room</th>
                            <th style="font-size:0.74rem; text-transform:uppercase; letter-spacing:1px;">Order Summary</th>
                            <th style="font-size:0.74rem; text-transform:uppercase; letter-spacing:1px;">Total</th>
                            <th style="font-size:0.74rem; text-transform:uppercase; letter-spacing:1px;">Status</th>
                            <th style="text-align:right; font-size:0.74rem; text-transform:uppercase; letter-spacing:1px;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($recentOrders as $order)
                        <tr class="clickable-order-row" data-ref="{{ $order->reference_number }}" onclick="window.location='{{ route('food.orders.show', $order) }}'">
                            <td style="white-space:nowrap;">
                                <a href="{{ route('food.orders.show', $order) }}" style="text-decoration:none;" onclick="event.stopPropagation();">
                                    <code style="color:var(--gold); font-size:0.76rem; font-weight:700;">{{ $order->reference_number }}</code>
                                </a>
                                <div style="font-size:0.68rem; color:var(--muted); margin-top:2px;">
                                    {{ $order->created_at->diffForHumans() }}
                                </div>
                            </td>
                            <td style="white-space:nowrap;">
                                <span class="room-badge-formal">
                                    Room {{ $order->room?->room_number ?? '201' }}
                                </span>
                                <div style="font-size:0.68rem; margin-top:3px;">
                                    @if($order->isDineIn())
                                        <span style="color:#E6CA7A; font-weight:600;"><i class="bi bi-shop me-1"></i>Times Sq. Dine-In</span>
                                    @else
                                        <span style="color:var(--muted);"><i class="bi bi-door-open me-1"></i>Room Delivery</span>
                                    @endif
                                </div>
                            </td>
                            <td style="max-width:155px;">
                                <div style="font-size:0.8rem; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">
                                    @foreach($order->orderItems->take(2) as $it)
                                        {{ $it->quantity }}x {{ $it->foodItem?->name ?? 'Dish' }}{{ !$loop->last ? ',' : '' }}
                                    @endforeach
                                    @if($order->orderItems->count() > 2)
                                        <span style="color:var(--muted); font-size:0.72rem;">+{{ $order->orderItems->count() - 2 }} more</span>
                                    @endif
                                </div>
                                @if($order->notes)
                                <div style="font-size:0.72rem; color:var(--gold-light); white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">
                                    <i class="bi bi-chat-quote me-1"></i>"{{ $order->notes }}"
                                </div>
                                @endif
                            </td>
                            <td style="white-space:nowrap; font-weight:700;">
                                ₱{{ number_format($order->total_amount, 2) }}
                            </td>
                            <td style="white-space:nowrap;">
                                <span class="badge bg-{{ $order->status_badge }} order-status-badge">{{ ucfirst($order->status) }}</span>
                            </td>
                            <td style="text-align:right; white-space:nowrap;">
                                <a href="{{ route('food.orders.show', $order) }}" class="action-link-formal" onclick="event.stopPropagation();">
                                    Ticket &rarr;
                                </a>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="6" style="text-align:center; color:var(--muted); padding:2.75rem 1.5rem;">
                                <i class="bi bi-cup-hot" style="font-size:1.6rem; display:block; margin-bottom:0.45rem; opacity:0.55;"></i>
                                <div style="font-size:0.86rem;">No kitchen orders recorded yet.</div>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- Times Square Stock & Quick Shortcuts --}}
    <div class="col-xl-4 col-12">
        <div class="table-card h-100">
            <div class="d-flex align-items-center justify-content-between p-3 border-bottom" style="border-color:rgba(201,168,76,0.18) !important;">
                <div class="d-flex align-items-center gap-2">
                    <i class="bi bi-egg-fried text-gold" style="font-size:1.05rem;"></i>
                    <span style="font-weight:700; font-size:0.95rem; color:#fff;">Menu &amp; Stock Monitor</span>
                </div>
                <a href="{{ route('food.menu') }}" class="btn-ghost px-2.5 py-1 text-decoration-none" style="font-size:0.75rem;">
                    Manage &rarr;
                </a>
            </div>

            <div class="p-3">
                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <div class="p-2.5 rounded-3 border" style="background:rgba(16,185,129,0.06); border-color:rgba(16,185,129,0.28) !important;">
                            <div style="font-size:0.7rem; color:var(--muted); text-transform:uppercase; letter-spacing:0.6px;">In Stock</div>
                            <div style="font-size:1.35rem; font-weight:700; color:#34d399;">{{ $kitchenStats['in_stock'] }}</div>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="p-2.5 rounded-3 border" style="background:rgba(244,63,94,0.06); border-color:rgba(244,63,94,0.28) !important;">
                            <div style="font-size:0.7rem; color:var(--muted); text-transform:uppercase; letter-spacing:0.6px;">Sold Out</div>
                            <div style="font-size:1.35rem; font-weight:700; color:#fda4af;">{{ $kitchenStats['sold_out'] }}</div>
                        </div>
                    </div>
                </div>

                @if($soldOutItems->isNotEmpty())
                <div style="font-size:0.74rem; text-transform:uppercase; letter-spacing:0.8px; color:var(--muted); margin-bottom:0.5rem;">
                    Currently Unavailable Dishes
                </div>
                <div class="d-flex flex-column gap-2 mb-3">
                    @foreach($soldOutItems->take(5) as $dish)
                    <div class="d-flex align-items-center justify-content-between px-2.5 py-2 rounded-3 border" style="background:rgba(255,255,255,0.02); border-color:rgba(244,63,94,0.22) !important;">
                        <div class="min-w-0">
                            <div class="text-truncate" style="font-size:0.82rem; font-weight:600;">{{ $dish->name }}</div>
                            <div style="font-size:0.7rem; color:var(--muted);">{{ $dish->category?->name ?? 'Menu' }}</div>
                        </div>
                        <span class="badge bg-danger ms-2">Out</span>
                    </div>
                    @endforeach
                </div>
                @else
                <div class="p-3 rounded-3 border text-center mb-3" style="background:rgba(16,185,129,0.05); border-color:rgba(16,185,129,0.2) !important;">
                    <i class="bi bi-check-circle text-success d-block mb-1" style="font-size:1.25rem;"></i>
                    <div style="font-size:0.82rem;">All {{ $kitchenStats['total_dishes'] }} menu items are currently available.</div>
                </div>
                @endif

                <div class="d-grid gap-2">
                    <a href="{{ route('food.orders') }}" class="btn btn-gold py-2 text-decoration-none d-flex align-items-center justify-content-center gap-2">
                        <i class="bi bi-fire"></i>
                        <span>Open Active Orders Queue</span>
                    </a>
                    <a href="{{ route('food.menu') }}" class="btn-ghost py-2 text-decoration-none d-flex align-items-center justify-content-center gap-2">
                        <i class="bi bi-egg-fried"></i>
                        <span>Toggle Stock &amp; Edit Menu</span>
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
window.addEventListener('staffPollUpdated', (ev) => {
    const data = ev.detail;
    if (!data) return;

    if (data.kitchen_stats) {
        const ks = data.kitchen_stats;
        const p = document.getElementById('kdsPendingCount');
        const c = document.getElementById('kdsPreparingCount');
        const r = document.getElementById('kdsReadyCount');
        const d = document.getElementById('kdsDeliveredTodayCount');
        const rv = document.getElementById('kdsRevenueToday');
        const a = document.getElementById('kdsAllOrdersCount');
        if (p) p.textContent = ks.pending_orders;
        if (c) c.textContent = ks.preparing_orders;
        if (r) r.textContent = ks.ready_orders;
        if (d) d.textContent = ks.delivered_today;
        if (rv) rv.textContent = ks.revenue_today;
        if (a) a.textContent = ks.all_orders_count;
    }

    const tbody = document.querySelector('#kdsOverviewTable tbody');
    if (!tbody) return;

    (data.updated_orders || []).forEach(ord => {
        const safeRef = (window.CSS && typeof CSS.escape === 'function') ? CSS.escape(String(ord.reference_number || '')) : String(ord.reference_number || '');
        const row = tbody.querySelector(`tr[data-ref="${safeRef}"]`);
        if (row) {
            const badge = row.querySelector('.order-status-badge');
            const label = ord.status_label || (ord.status ? ord.status.charAt(0).toUpperCase() + ord.status.slice(1) : 'Pending');
            if (badge && badge.textContent.trim().toLowerCase() !== label.toLowerCase()) {
                badge.textContent = label;
                badge.className = `badge bg-${ord.status_badge || 'warning'} order-status-badge highlight-new-row`;
            }
        }
    });

    (data.new_orders || []).forEach(ord => {
        const safeRef = (window.CSS && typeof CSS.escape === 'function') ? CSS.escape(String(ord.reference_number || '')) : String(ord.reference_number || '');
        if (tbody.querySelector(`tr[data-ref="${safeRef}"]`)) return;
        const emptyCell = tbody.querySelector('td[colspan="6"]');
        if (emptyCell) emptyCell.closest('tr')?.remove();

        const tr = document.createElement('tr');
        tr.className = 'clickable-order-row highlight-new-row';
        tr.setAttribute('data-ref', ord.reference_number);
        tr.addEventListener('click', () => { window.location = ord.view_url; });
        const modeHtml = ord.is_dine_in
            ? '<span style="color:#E6CA7A; font-weight:600;"><i class="bi bi-shop me-1"></i>Times Sq. Dine-In</span>'
            : '<span style="color:var(--muted);"><i class="bi bi-door-open me-1"></i>Room Delivery</span>';
        const statusLabel = ord.status_label || (ord.status ? ord.status.charAt(0).toUpperCase() + ord.status.slice(1) : 'Pending');
        tr.innerHTML = `
            <td style="white-space:nowrap;">
                <a href="${escapeHtml(ord.view_url)}" style="text-decoration:none;" onclick="event.stopPropagation();">
                    <code style="color:var(--gold); font-size:0.76rem; font-weight:700;">${escapeHtml(ord.reference_number)}</code>
                </a>
                <div style="font-size:0.68rem; color:var(--muted); margin-top:2px;">${escapeHtml(ord.created_at_human || 'Just now')}</div>
            </td>
            <td style="white-space:nowrap;">
                <span class="room-badge-formal">Room ${escapeHtml(ord.room_number)}</span>
                <div style="font-size:0.68rem; margin-top:3px;">${modeHtml}</div>
            </td>
            <td style="max-width:200px;"><div style="font-size:0.8rem; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">${escapeHtml(ord.items_summary || (ord.items_count + ' item(s)'))}</div></td>
            <td style="white-space:nowrap; font-weight:700;">₱${escapeHtml(ord.total_amount)}</td>
            <td style="white-space:nowrap;"><span class="badge bg-${escapeHtml(ord.status_badge || 'warning')} order-status-badge">${escapeHtml(statusLabel)}</span></td>
            <td style="text-align:right; white-space:nowrap;"><a href="${escapeHtml(ord.view_url)}" class="action-link-formal" onclick="event.stopPropagation();">Ticket &rarr;</a></td>
        `;
        tbody.insertBefore(tr, tbody.firstChild);
    });
});
</script>
@endpush
