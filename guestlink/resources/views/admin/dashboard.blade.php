@extends('layouts.app')
@section('title', 'Admin Overview')
@section('page-title', 'Administration Panel')

@push('styles')
<style>
    /* ── Admin Overview Executive Styling (Dark Default) ── */
    .adm-kpi-link {
        display: block;
        text-decoration: none;
        color: inherit;
        height: 100%;
    }
    .adm-kpi-link .stat-card {
        transition: transform 0.16s ease, border-color 0.16s ease, box-shadow 0.16s ease;
    }
    .adm-kpi-link:hover .stat-card {
        transform: translateY(-2px);
        border-color: rgba(201, 162, 74, 0.42);
        box-shadow: 0 10px 24px rgba(0, 0, 0, 0.28);
    }
    .adm-kpi-link.is-alert .stat-card {
        border-color: rgba(248, 113, 113, 0.45);
    }
    .adm-kpi-sub {
        font-size: 0.72rem;
        color: #8E9BAE;
        margin-top: 0.35rem;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.35rem;
    }
    .adm-kpi-sub .bi-arrow-up-right {
        opacity: 0.45;
        transition: opacity 0.16s ease, transform 0.16s ease;
    }
    .adm-kpi-link:hover .adm-kpi-sub .bi-arrow-up-right {
        opacity: 1;
        color: #E6CA7A;
        transform: translate(1px, -1px);
    }

    .adm-card-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.75rem;
        margin-bottom: 1rem;
        padding-bottom: 0.7rem;
        border-bottom: 1px solid var(--mp-hairline);
    }
    .adm-card-title {
        font-family: var(--mp-font-display);
        font-size: 1.05rem;
        font-weight: 600;
        color: var(--mp-ivory);
        margin: 0;
    }
    .adm-eyebrow {
        font-size: 0.68rem;
        color: #8A96A8;
        text-transform: uppercase;
        letter-spacing: 0.12em;
        font-weight: 600;
    }

    /* Compact Status Strip */
    .adm-status-strip {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 0.5rem 1rem;
        padding: 0.65rem 0.85rem;
        margin-bottom: 1rem;
        background: rgba(255, 255, 255, 0.025);
        border: 1px solid var(--mp-hairline);
        border-radius: 10px;
        font-size: 0.76rem;
        color: #98A0AE;
    }
    .adm-status-strip strong {
        color: #F3EFE6;
        font-weight: 600;
    }
    .adm-roles-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 0.55rem;
    }
    @media (max-width: 575.98px) {
        .adm-roles-grid { grid-template-columns: 1fr; }
    }
    .adm-notice-details summary {
        list-style: none;
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 0.6rem 0.85rem;
        background: rgba(255, 255, 255, 0.02);
        border: 1px solid var(--mp-hairline);
        border-radius: 10px;
        font-size: 0.8rem;
        font-weight: 600;
        color: #C8C2B5;
        transition: border-color 0.15s ease;
    }
    .adm-notice-details summary::-webkit-details-marker { display: none; }
    .adm-notice-details summary:hover { border-color: rgba(201, 162, 74, 0.4); }
    .adm-notice-details[open] summary {
        border-bottom-left-radius: 0;
        border-bottom-right-radius: 0;
        border-bottom-color: transparent;
    }
    .adm-notice-body {
        padding: 0.65rem 0.85rem 0.8rem;
        background: rgba(255, 255, 255, 0.015);
        border: 1px solid var(--mp-hairline);
        border-top: none;
        border-radius: 0 0 10px 10px;
    }
    html[data-theme="light"] .adm-status-strip,
    html[data-theme="light"] .adm-notice-details summary,
    html[data-theme="light"] .adm-notice-body {
        background: #F8FAFC;
        border-color: #E2E8F0;
        color: #475569;
    }
    html[data-theme="light"] .adm-status-strip strong,
    html[data-theme="light"] .adm-notice-details summary {
        color: #0F172A;
    }
    .adm-diag-tile {
        background: rgba(255, 255, 255, 0.025);
        border: 1px solid var(--mp-hairline);
        border-radius: 10px;
        padding: 0.75rem 0.85rem;
    }
    .adm-diag-label {
        font-size: 0.66rem;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.09em;
        color: #8A96A8;
        margin-bottom: 0.3rem;
        display: flex;
        align-items: center;
        gap: 0.35rem;
    }
    .adm-diag-val {
        font-size: 0.86rem;
        font-weight: 600;
        color: #F3EFE6;
        line-height: 1.25;
        word-break: break-word;
    }
    .adm-diag-meta {
        font-size: 0.71rem;
        color: #8E9BAE;
        margin-top: 0.25rem;
    }

    /* Hotel Control Rows */
    .adm-control-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 1rem;
        padding: 0.7rem 0.85rem;
        background: rgba(255, 255, 255, 0.022);
        border: 1px solid var(--mp-hairline);
        border-radius: 10px;
    }
    .adm-control-title {
        font-size: 0.84rem;
        font-weight: 600;
        color: #F3EFE6;
        margin: 0;
    }
    .adm-control-desc {
        font-size: 0.73rem;
        color: #8E9BAE;
        margin: 0.1rem 0 0;
    }
    .adm-switch {
        width: 2.55rem !important;
        height: 1.35rem !important;
        cursor: pointer;
        flex-shrink: 0;
        background-color: rgba(148, 163, 184, 0.28);
        border-color: rgba(148, 163, 184, 0.4);
    }
    .adm-switch:checked {
        background-color: #10B981 !important;
        border-color: #10B981 !important;
    }
    .adm-notice-input {
        background: rgba(11, 20, 34, 0.72) !important;
        border: 1px solid rgba(201, 162, 74, 0.24) !important;
        color: #F3EFE6 !important;
        border-radius: 10px !important;
        font-size: 0.82rem !important;
        padding: 0.55rem 0.85rem !important;
    }
    .adm-notice-input::placeholder {
        color: #7D899C !important;
    }

    /* Interactive Role Rows */
    .adm-role-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.5rem;
        min-width: 0;
        padding: 0.56rem 0.72rem;
        background: rgba(255, 255, 255, 0.022);
        border: 1px solid var(--mp-hairline);
        border-radius: 10px;
        text-decoration: none;
        transition: border-color 0.16s ease, background 0.16s ease, transform 0.14s ease;
    }
    .adm-role-row > div:first-child {
        min-width: 0;
        flex: 1 1 auto;
    }
    a.adm-role-row:hover {
        border-color: rgba(201, 162, 74, 0.42);
        background: rgba(201, 162, 74, 0.06);
        transform: translateX(2px);
    }
    .adm-role-name {
        font-size: 0.82rem;
        font-weight: 600;
        color: #F3EFE6;
        text-transform: capitalize;
        line-height: 1.25;
        overflow-wrap: anywhere;
    }
    .adm-role-scope {
        font-size: 0.7rem;
        color: #8A96A8;
        margin-top: 0.1rem;
        line-height: 1.3;
    }
    .adm-role-pill {
        background: rgba(201, 162, 74, 0.12);
        border: 1px solid rgba(201, 162, 74, 0.3);
        border-radius: 999px;
        padding: 0.16rem 0.58rem;
        font-size: 0.72rem;
        font-weight: 600;
        color: #E6CA7A;
        white-space: nowrap;
        flex-shrink: 0;
    }

    /* Audit Feed */
    .adm-status-chip {
        display: inline-flex;
        align-items: center;
        gap: 0.3rem;
        font-size: 0.7rem;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        padding: 0.18rem 0.55rem;
        border-radius: 6px;
        background: rgba(148, 163, 184, 0.14);
        color: #CBD5E1;
        border: 1px solid rgba(148, 163, 184, 0.22);
    }
    .adm-status-chip.is-done {
        background: rgba(16, 185, 129, 0.14);
        color: #6EE7B7;
        border-color: rgba(16, 185, 129, 0.3);
    }
    .adm-status-chip.is-warn {
        background: rgba(245, 158, 11, 0.14);
        color: #FCD34D;
        border-color: rgba(245, 158, 11, 0.3);
    }
    .adm-status-chip.is-info {
        background: rgba(56, 189, 248, 0.14);
        color: #7DD3FC;
        border-color: rgba(56, 189, 248, 0.3);
    }
    .adm-status-chip.is-danger {
        background: rgba(248, 113, 113, 0.14);
        color: #FCA5A5;
        border-color: rgba(248, 113, 113, 0.3);
    }

    .adm-health-pill {
        display: inline-flex;
        align-items: center;
        gap: 0.4rem;
        font-size: 0.72rem;
        font-weight: 600;
        padding: 0.24rem 0.65rem;
        border-radius: 999px;
        background: rgba(16, 185, 129, 0.14);
        color: #6EE7B7;
        border: 1px solid rgba(16, 185, 129, 0.32);
    }
    .adm-health-pill.is-warn {
        background: rgba(245, 158, 11, 0.14);
        color: #FCD34D;
        border-color: rgba(245, 158, 11, 0.32);
    }

    /* ── Crisp Light Mode Overrides ── */
    html[data-theme="light"] .adm-kpi-link:hover .stat-card {
        border-color: rgba(160, 116, 20, 0.45);
        box-shadow: 0 10px 24px rgba(15, 23, 42, 0.08);
    }
    html[data-theme="light"] .adm-kpi-sub,
    html[data-theme="light"] .adm-eyebrow,
    html[data-theme="light"] .adm-diag-label,
    html[data-theme="light"] .adm-diag-meta,
    html[data-theme="light"] .adm-control-desc,
    html[data-theme="light"] .adm-role-scope {
        color: #475569;
    }
    html[data-theme="light"] .adm-kpi-link:hover .adm-kpi-sub .bi-arrow-up-right {
        color: #7A5408;
    }
    html[data-theme="light"] .adm-card-title,
    html[data-theme="light"] .adm-diag-val,
    html[data-theme="light"] .adm-control-title,
    html[data-theme="light"] .adm-role-name {
        color: #0F172A;
    }
    html[data-theme="light"] .adm-diag-tile,
    html[data-theme="light"] .adm-control-row,
    html[data-theme="light"] .adm-role-row {
        background: #F8FAFC;
        border-color: #E2E8F0;
    }
    html[data-theme="light"] a.adm-role-row:hover {
        background: #FFFBEB;
        border-color: rgba(160, 116, 20, 0.45);
    }
    html[data-theme="light"] .adm-role-pill {
        background: #FEF3C7;
        border-color: rgba(160, 116, 20, 0.35);
        color: #7A5408;
    }
    html[data-theme="light"] .adm-notice-input {
        background: #FFFFFF !important;
        border-color: #CBD5E1 !important;
        color: #0F172A !important;
    }
    html[data-theme="light"] .adm-notice-input::placeholder {
        color: #64748B !important;
    }
    html[data-theme="light"] .adm-health-pill {
        background: #ECFDF5;
        color: #047857;
        border-color: #A7F3D0;
    }
    html[data-theme="light"] .adm-health-pill.is-warn {
        background: #FFFBEB;
        color: #B45309;
        border-color: #FDE68A;
    }
    html[data-theme="light"] .adm-status-chip {
        background: #F1F5F9;
        color: #334155;
        border-color: #CBD5E1;
    }
    html[data-theme="light"] .adm-status-chip.is-done {
        background: #ECFDF5;
        color: #047857;
        border-color: #A7F3D0;
    }
    html[data-theme="light"] .adm-status-chip.is-warn {
        background: #FFFBEB;
        color: #B45309;
        border-color: #FDE68A;
    }
    html[data-theme="light"] .adm-status-chip.is-info {
        background: #EFF6FF;
        color: #1D4ED8;
        border-color: #BFDBFE;
    }
    html[data-theme="light"] .adm-status-chip.is-danger {
        background: #FEF2F2;
        color: #B91C1C;
        border-color: #FECACA;
    }
</style>
@endpush

@section('content')
@php
    $isAdmin = auth()->user()?->hasRole('admin');
    $kpiCards = [
        [
            'icon'  => 'bi-door-closed',
            'label' => 'Rooms & QR',
            'val'   => $stats['total_rooms'],
            'sub'   => $stats['active_rooms'] . ' active' . ($stats['inactive_rooms'] > 0 ? ' · ' . $stats['inactive_rooms'] . ' inactive' : ''),
            'href'  => route('admin.rooms'),
            'alert' => false,
        ],
        [
            'icon'  => 'bi-people',
            'label' => 'Staff Accounts',
            'val'   => $stats['total_staff'],
            'sub'   => $stats['active_staff'] . ' active staff',
            'href'  => $isAdmin ? route('admin.users') : '#systemRolesCard',
            'alert' => false,
        ],
        [
            'icon'  => 'bi-ticket-perforated',
            'label' => 'Pending Requests',
            'val'   => $stats['pending_requests'],
            'sub'   => $stats['urgent_open'] > 0 ? $stats['urgent_open'] . ' urgent · ' . $stats['total_requests'] . ' total' : $stats['total_requests'] . ' total · ' . $stats['resolved_today'] . ' resolved today',
            'href'  => route('requests.index'),
            'alert' => $stats['urgent_open'] > 0,
        ],
        [
            'icon'  => 'bi-cup-hot',
            'label' => 'Food Orders',
            'val'   => $stats['total_food_orders'],
            'sub'   => '₱' . number_format($stats['delivered_revenue'], 0) . ' delivered · ' . $stats['available_food_items'] . ' menu items',
            'href'  => route('food.orders'),
            'alert' => false,
        ],
    ];
    $hasGuestNotice = trim((string) old('guest_notice', $systemHealth['guest_notice'] ?? '')) !== '';
@endphp

{{-- 1. Clean 4-Card Executive Overview --}}
<div class="row g-3 mb-4">
    @foreach($kpiCards as $card)
    <div class="col-6 col-xl-3">
        <a href="{{ $card['href'] }}" class="adm-kpi-link {{ $card['alert'] ? 'is-alert' : '' }}">
            <div class="stat-card h-100 d-flex flex-column justify-content-between">
                <div>
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="stat-label">{{ $card['label'] }}</span>
                        <i class="bi {{ $card['icon'] }} stat-icon"></i>
                    </div>
                    <div class="stat-value mp-num">{{ $card['val'] }}</div>
                </div>
                <div class="adm-kpi-sub">
                    <span class="text-truncate">{{ $card['sub'] }}</span>
                    <i class="bi bi-arrow-up-right flex-shrink-0"></i>
                </div>
            </div>
        </a>
    </div>
    @endforeach
</div>

{{-- 2. Hotel Controls (Left) + Team Roles (Right) --}}
<div class="row g-3 mb-4">
    <div class="col-lg-7">
        <div class="table-card p-4 h-100 d-flex flex-column justify-content-between">
            <div>
                <div class="adm-card-head">
                    <div>
                        <h2 class="adm-card-title">System Health &amp; Hotel Controls</h2>
                    </div>
                    <span class="adm-health-pill {{ $systemHealth['gemini_configured'] ? '' : 'is-warn' }}">
                        <i class="bi {{ $systemHealth['gemini_configured'] ? 'bi-check-circle-fill' : 'bi-exclamation-triangle-fill' }}"></i>
                        {{ $systemHealth['gemini_configured'] ? 'All Systems Online' : 'AI Key Missing' }}
                    </span>
                </div>

                {{-- Clean Plain-English Status Summary --}}
                <div class="adm-status-strip">
                    <span>
                        <i class="bi bi-stars text-gold me-1"></i>AI Triage:
                        <strong class="mp-num">
                            @if($systemHealth['ai_acceptance_rate'] !== null)
                                {{ $systemHealth['ai_acceptance_rate'] }}% accepted
                            @else
                                {{ $systemHealth['gemini_configured'] ? 'Active' : 'Offline' }}
                            @endif
                        </strong>
                    </span>
                    <span><i class="bi bi-database-check text-gold me-1"></i>Database: <strong>Healthy</strong></span>
                    <span><i class="bi bi-qr-code text-gold me-1"></i>Rooms Live: <strong class="mp-num">{{ $stats['active_rooms'] }}/{{ $stats['total_rooms'] }}</strong></span>
                    <span><i class="bi bi-journal-bookmark text-gold me-1"></i>Menu: <strong class="mp-num">{{ $stats['available_food_items'] }} dishes</strong></span>
                </div>

                {{-- Live Hotel-Wide Controls --}}
                <form method="POST" action="{{ route('admin.settings.update') }}" class="d-flex flex-column gap-2.5">
                    @csrf
                    <div class="adm-control-row">
                        <div>
                            <p class="adm-control-title">Madi AI Auto-Reply Bot</p>
                            <p class="adm-control-desc">Automatically greet guests and assist on incoming service chats.</p>
                        </div>
                        <div class="form-check form-switch m-0">
                            <input type="hidden" name="bot_auto_reply_enabled" value="0">
                            <input class="form-check-input adm-switch" type="checkbox" role="switch"
                                   id="admBotToggle" name="bot_auto_reply_enabled" value="1"
                                   {{ $systemHealth['bot_auto_reply'] ? 'checked' : '' }}>
                        </div>
                    </div>

                    <div class="adm-control-row">
                        <div>
                            <p class="adm-control-title">Times Square In-Room Dining</p>
                            <p class="adm-control-desc">Turn off after kitchen hours to pause new QR food orders.</p>
                        </div>
                        <div class="form-check form-switch m-0">
                            <input type="hidden" name="kitchen_ordering_open" value="0">
                            <input class="form-check-input adm-switch" type="checkbox" role="switch"
                                   id="admKitchenToggle" name="kitchen_ordering_open" value="1"
                                   {{ $systemHealth['kitchen_ordering_open'] ? 'checked' : '' }}>
                        </div>
                    </div>

                    {{-- Optional Collapsible Guest Notice (Clean by Default, Auto-Open When Active) --}}
                    <details class="adm-notice-details" {{ $hasGuestNotice ? 'open' : '' }}>
                        <summary>
                            <span><i class="bi bi-megaphone text-gold me-2"></i>Guest Portal Notice {{ $hasGuestNotice ? '(Active)' : '(Optional)' }}</span>
                            <i class="bi bi-chevron-down opacity-50" style="font-size:0.75rem;"></i>
                        </summary>
                        <div class="adm-notice-body">
                            <input type="text"
                                   id="admGuestNotice"
                                   name="guest_notice"
                                   maxlength="180"
                                   value="{{ old('guest_notice', $systemHealth['guest_notice']) }}"
                                   class="form-control adm-notice-input"
                                   placeholder="e.g. Times Square Restaurant dinner service starts at 6:00 PM (leave blank to hide)">
                        </div>
                    </details>

                    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 pt-2 mt-1" style="border-top:1px solid var(--mp-hairline);">
                        <button type="submit" class="btn-gold px-4 py-2" style="border-radius:10px; font-size:0.82rem;">
                            <i class="bi bi-check2-circle me-1"></i> Save Changes
                        </button>

                        <div class="d-flex align-items-center gap-2 flex-wrap">
                            @if($isAdmin)
                            <a href="{{ route('admin.backup.download') }}" class="btn-ghost px-3 py-2 text-decoration-none" style="font-size:0.78rem; border-radius:10px;" title="Download a point-in-time database backup">
                                <i class="bi bi-download me-1"></i> Backup
                            </a>
                            @endif
                            <a href="{{ route('admin.reports.export') }}" class="btn-ghost px-3 py-2 text-decoration-none" style="font-size:0.78rem; border-radius:10px;">
                                <i class="bi bi-filetype-csv me-1"></i> Export CSV
                            </a>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- Compact 2-Column System Roles & Access --}}
    <div class="col-lg-5" id="systemRolesCard">
        <div class="table-card p-4 h-100">
            <div class="adm-card-head">
                <div>
                    <h2 class="adm-card-title">System Roles &amp; Access</h2>
                </div>
                @if($isAdmin)
                <a href="{{ route('admin.users') }}" class="btn-ghost px-2.5 py-1 text-decoration-none" style="font-size:0.74rem; border-radius:8px;">
                    <i class="bi bi-person-plus me-1"></i> Manage Staff
                </a>
                @else
                <span class="adm-eyebrow">Team</span>
                @endif
            </div>

            <div class="adm-roles-grid">
                @foreach($roles as $role)
                @php
                    $scopeLabel = $roleScopes[$role->name] ?? 'Operational Staff';
                    $roleUrl = $isAdmin ? route('admin.users', ['search' => $role->name]) : null;
                @endphp
                @if($roleUrl)
                <a href="{{ $roleUrl }}" class="adm-role-row">
                    <div class="min-w-0">
                        <div class="adm-role-name text-truncate">{{ str_replace('_', ' ', $role->name) }}</div>
                        <div class="adm-role-scope text-truncate">{{ $scopeLabel }}</div>
                    </div>
                    <span class="adm-role-pill mp-num">{{ $role->users_count }}</span>
                </a>
                @else
                <div class="adm-role-row">
                    <div class="min-w-0">
                        <div class="adm-role-name text-truncate">{{ str_replace('_', ' ', $role->name) }}</div>
                        <div class="adm-role-scope text-truncate">{{ $scopeLabel }}</div>
                    </div>
                    <span class="adm-role-pill mp-num">{{ $role->users_count }}</span>
                </div>
                @endif
                @endforeach
            </div>
        </div>
    </div>
</div>

{{-- 3. Live Staff & Operations Audit Feed --}}
<div class="table-card">
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 px-4 py-3" style="border-bottom:1px solid var(--mp-hairline);">
        <div class="d-flex align-items-center gap-2">
            <i class="bi bi-activity text-gold"></i>
            <h2 class="adm-card-title">Recent Staff &amp; System Activity</h2>
        </div>
        <a href="{{ route('admin.reports') }}" class="btn-ghost px-3 py-1.5 text-decoration-none" style="font-size:0.76rem; border-radius:8px;">
            Full Audit Log <i class="bi bi-arrow-right ms-1"></i>
        </a>
    </div>

    <div class="table-responsive">
        <table class="data-table mb-0">
            <thead>
                <tr>
                    <th>Reference</th>
                    <th>Room</th>
                    <th>Status Change</th>
                    <th>Actor</th>
                    <th>Time</th>
                    <th class="text-end">Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse($recentActivity as $act)
                @php
                    $to = strtolower((string) $act['to']);
                    $chipClass = match(true) {
                        in_array($to, ['resolved', 'closed', 'delivered', 'ready']) => 'is-done',
                        in_array($to, ['pending', 'preparing', 'assigned']) => 'is-warn',
                        in_array($to, ['cancelled']) => 'is-danger',
                        default => 'is-info',
                    };
                @endphp
                <tr>
                    <td>
                        <div class="d-flex align-items-center gap-2">
                            <i class="bi {{ $act['icon'] }} text-gold"></i>
                            <span class="mp-num fw-semibold" style="font-size:0.8rem;">{{ $act['ref'] }}</span>
                        </div>
                    </td>
                    <td>
                        @if($act['room'])
                            <span class="room-badge-formal">Room {{ $act['room'] }}</span>
                        @else
                            <span style="opacity:0.55;">—</span>
                        @endif
                    </td>
                    <td>
                        <div class="d-flex align-items-center gap-1.5 flex-wrap">
                            @if($act['from'])
                                <span class="adm-status-chip">{{ str_replace('_', ' ', $act['from']) }}</span>
                                <i class="bi bi-arrow-right opacity-50" style="font-size:0.7rem;"></i>
                            @endif
                            <span class="adm-status-chip {{ $chipClass }}">{{ str_replace('_', ' ', $act['to']) }}</span>
                        </div>
                    </td>
                    <td style="font-size:0.8rem; font-weight:500;">{{ $act['actor'] }}</td>
                    <td class="mp-num" style="font-size:0.76rem; opacity:0.78;" title="{{ $act['created_at']?->format('M d, Y h:i A') }}">
                        {{ $act['created_at']?->diffForHumans() }}
                    </td>
                    <td class="text-end">
                        @if($act['url'])
                        <a href="{{ $act['url'] }}" class="btn-ghost px-2.5 py-1 text-decoration-none" style="font-size:0.74rem; border-radius:8px;">
                            Inspect &rarr;
                        </a>
                        @endif
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="6" class="text-center py-4" style="opacity:0.7;">
                        No operational activity recorded yet. Status updates from requests and kitchen orders will appear here live.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
