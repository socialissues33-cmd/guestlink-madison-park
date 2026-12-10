@extends('layouts.app')
@section('title', 'Order #' . $foodOrder->reference_number)
@section('page-title', 'Kitchen Order Ticket #' . $foodOrder->reference_number)

@section('content')
<div class="d-flex align-items-center justify-content-between mb-3 flex-wrap gap-2 no-print">
    <a href="{{ route('food.orders') }}" class="btn-ghost px-3 py-1 text-decoration-none d-inline-flex align-items-center gap-1" style="font-size:0.8rem;">
        <i class="bi bi-arrow-left"></i> Back to Orders
    </a>
    <div class="d-flex align-items-center gap-2 flex-wrap">
        <button type="button" onclick="window.print()" class="btn-ghost px-3 py-1 d-inline-flex align-items-center gap-1" style="font-size:0.8rem;">
            <i class="bi bi-printer"></i> Print Kitchen / Delivery Slip
        </button>
        <span id="detailOrderStatusBadge" data-order-status="{{ $foodOrder->status }}" class="badge bg-{{ $foodOrder->status_badge }} px-3 py-2" style="font-size:0.82rem;">
            {{ ucfirst($foodOrder->status) }}
        </span>
    </div>
</div>

{{-- Visual 5-Step Order Progress Stepper --}}
@php
    $isDineIn = $foodOrder->isDineIn();
    $isPayDirect = $foodOrder->isPayOnArrival();
    $steps = [
        'pending'   => ['label' => 'Order Placed', 'icon' => '1'],
        'confirmed' => ['label' => 'Confirmed',    'icon' => '2'],
        'preparing' => ['label' => 'Cooking',      'icon' => '3'],
        'ready'     => ['label' => 'Ready',        'icon' => '4'],
        'delivered' => ['label' => $isDineIn ? 'Served' : 'Delivered', 'icon' => '5'],
    ];
    $statusOrder = array_keys($steps);
    $currentIndex = array_search($foodOrder->status, $statusOrder);
    if ($currentIndex === false && $foodOrder->status === 'cancelled') {
        $currentIndex = -1;
    }
    $progressPercent = $currentIndex >= 0 ? ($currentIndex / (count($steps) - 1)) * 100 : 0;
@endphp

@if($foodOrder->status !== 'cancelled')
<div class="table-card p-4 mb-4 no-print">
    <div class="stepper-track">
        <div class="stepper-line"></div>
        <div class="stepper-progress" style="width: calc(80% * {{ $progressPercent / 100 }});"></div>
        @foreach($steps as $key => $s)
            @php
                $idx = array_search($key, $statusOrder);
                $isCompleted = $idx < $currentIndex;
                $isActive = $idx === $currentIndex;
            @endphp
            <div class="step-item {{ $isActive ? 'active' : ($isCompleted ? 'completed' : '') }}">
                <div class="step-circle">
                    @if($isCompleted)
                        <i class="bi bi-check"></i>
                    @else
                        {{ $s['icon'] }}
                    @endif
                </div>
                <div class="step-label">{{ $s['label'] }}</div>
            </div>
        @endforeach
    </div>
</div>
@else
<div class="alert alert-danger-custom mb-4 no-print">
    <i class="bi bi-x-circle me-2"></i> This order was cancelled.
</div>
@endif

<div class="row g-3 no-print">
    {{-- Left Column: Kitchen Order Ticket --}}
    <div class="col-lg-8">
        {{-- KDS Receipt Ticket --}}
        <div class="table-card p-4 mb-3" style="border:1px solid rgba(201,168,76,0.35); position:relative;">
            <div class="d-flex justify-content-between align-items-start border-bottom pb-3 mb-3 flex-wrap gap-2" style="border-color:rgba(201,168,76,0.2) !important;">
                <div class="d-flex align-items-center gap-3">
                    <div style="width:52px; height:52px; border-radius:12px; background:rgba(201,168,76,0.15); border:1px solid rgba(201,168,76,0.3); display:flex; align-items:center; justify-content:center; font-size:1.6rem; color:#C9A84C;">
                        <i class="bi bi-cup-hot"></i>
                    </div>
                    <div>
                        <div style="font-family:'Playfair Display',serif; font-size:1.4rem; font-weight:700; color:#fff;">
                            Times Square Dining Ticket
                        </div>
                        <code style="color:#C9A84C; font-size:0.85rem; font-weight:700;">{{ $foodOrder->reference_number }}</code>
                    </div>
                </div>
                <div class="text-sm-end">
                    <div style="font-size:0.7rem; color:#8899AA; text-transform:uppercase; letter-spacing:1px;">
                        {{ $isDineIn ? 'Pre-Order · Dine-In' : 'Room Delivery' }}
                    </div>
                    <div style="font-size:1.35rem; font-weight:800; color:#E8D08D;">
                        {{ $isDineIn ? 'TIMES SQUARE' : 'ROOM ' . ($foodOrder->room?->room_number ?? '201') }}
                    </div>
                    <div style="font-size:0.72rem; color:#8899AA;">
                        @if($isDineIn)
                            Ground Floor Restaurant &bull; Guest from Room {{ $foodOrder->room?->room_number ?? '201' }}
                        @else
                            Floor {{ $foodOrder->room?->floor ?? 2 }} &bull; {{ $foodOrder->room?->room_type ?? 'Standard' }}
                        @endif
                    </div>
                </div>
            </div>

            {{-- Guest Info & Timestamp --}}
            <div class="row g-2 mb-3">
                <div class="col-sm-6">
                    <div style="font-size:0.72rem; color:#8899AA;">Guest Name:</div>
                    <div style="font-weight:700; font-size:0.95rem; color:#fff;">{{ $foodOrder->guest_name ?? 'In-House Guest' }}</div>
                </div>
                <div class="col-sm-6 text-sm-end">
                    <div style="font-size:0.72rem; color:#8899AA;">Order Received:</div>
                    <div style="font-weight:600; font-size:0.88rem; color:#E2E8F0;">
                        {{ $foodOrder->created_at->format('M d, Y \a\t g:i A') }} ({{ $foodOrder->created_at->diffForHumans() }})
                    </div>
                </div>
            </div>

            {{-- Fulfillment & Payment Instruction Strip --}}
            <div class="row g-2 mb-3">
                <div class="col-sm-6">
                    <div class="p-2.5 rounded-3 h-100" style="background:rgba(255,255,255,0.03); border:1px solid rgba(255,255,255,0.09);">
                        <div style="font-size:0.66rem; color:#8899AA; text-transform:uppercase; letter-spacing:0.8px;">Fulfillment Mode</div>
                        <div style="font-size:0.86rem; font-weight:700; color:#F6F1E7; margin-top:2px;">
                            <i class="bi {{ $isDineIn ? 'bi-shop' : 'bi-door-open' }} me-1" style="color:#E6CA7A;"></i>
                            {{ $foodOrder->dining_mode_label }}
                        </div>
                    </div>
                </div>
                <div class="col-sm-6">
                    <div class="p-2.5 rounded-3 h-100" style="background:{{ $isPayDirect ? 'rgba(16,185,129,0.1)' : 'rgba(201,168,76,0.09)' }}; border:1px solid {{ $isPayDirect ? 'rgba(16,185,129,0.35)' : 'rgba(201,168,76,0.3)' }};">
                        <div style="font-size:0.66rem; color:{{ $isPayDirect ? '#6ee7b7' : '#E6CA7A' }}; text-transform:uppercase; letter-spacing:0.8px;">Payment Instruction</div>
                        <div style="font-size:0.86rem; font-weight:700; color:#fff; margin-top:2px;">
                            <i class="bi {{ $isPayDirect ? 'bi-cash-coin' : 'bi-receipt-cutoff' }} me-1" style="color:{{ $isPayDirect ? '#6ee7b7' : '#E6CA7A' }};"></i>
                            {{ $foodOrder->payment_method_label }}
                        </div>
                    </div>
                </div>
            </div>

            {{-- Scheduled Meal Callout Banner (Prevents Early Cooking) --}}
            @if($foodOrder->scheduled_label)
            <div class="p-3 mb-3 rounded-3 d-flex align-items-center justify-content-between flex-wrap gap-2"
                 style="background:rgba(56,189,248,0.12); border:1px solid rgba(56,189,248,0.38); color:#bae6fd;">
                <div class="d-flex align-items-center gap-2">
                    <i class="bi bi-calendar2-check-fill" style="color:#38bdf8; font-size:1.1rem;"></i>
                    <div>
                        <div style="font-size:0.7rem; font-weight:700; text-transform:uppercase; letter-spacing:0.9px; color:#7dd3fc;">
                            Scheduled Advance Order — Hold Until Meal Time
                        </div>
                        <div style="font-size:0.92rem; font-weight:700; color:#fff;">
                            Requested for {{ $foodOrder->scheduled_label }} ({{ $foodOrder->scheduled_for->format('M d, Y \a\t g:i A') }})
                        </div>
                    </div>
                </div>
                <span class="badge" style="background:rgba(56,189,248,0.22); color:#e0f2fe; border:1px solid rgba(56,189,248,0.45); font-size:0.72rem;">
                    Advance Pre-Order
                </span>
            </div>
            @endif

            {{-- Special Instructions Callout --}}
            @if($foodOrder->notes)
            <div class="p-3 mb-3 rounded-3" style="background:rgba(245,158,11,0.12); border:1px solid rgba(245,158,11,0.35); color:#fde68a;">
                <div class="d-flex align-items-center gap-2 mb-1" style="font-size:0.75rem; font-weight:700; text-transform:uppercase; letter-spacing:1px; color:#fbbf24;">
                    <i class="bi bi-exclamation-circle-fill"></i> Kitchen Special Instructions
                </div>
                <div style="font-size:0.9rem; font-weight:500;">"{{ $foodOrder->notes }}"</div>
            </div>
            @endif

            {{-- Itemized Receipt Table --}}
            <div style="background:rgba(11,20,34,0.7); border:1px solid rgba(255,255,255,0.08); border-radius:12px; padding:1.25rem; margin-bottom:1.5rem;">
                <div style="font-size:0.72rem; color:#C9A84C; font-weight:700; text-transform:uppercase; letter-spacing:1px; margin-bottom:0.75rem;">
                    Prepared Menu Items
                </div>
                @foreach($foodOrder->orderItems as $item)
                <div class="d-flex justify-content-between align-items-center py-2 border-bottom" style="border-color:rgba(255,255,255,0.06) !important;">
                    <div class="d-flex align-items-center gap-3">
                        <span style="width:28px; height:28px; border-radius:50%; background:rgba(201,168,76,0.2); border:1px solid rgba(201,168,76,0.4); display:flex; align-items:center; justify-content:center; font-weight:700; font-size:0.85rem; color:#E8D08D;">
                            {{ $item->quantity }}×
                        </span>
                        <div>
                            <div style="font-size:0.92rem; font-weight:600; color:#fff;">{{ $item->foodItem?->name ?? 'Dish' }}</div>
                            <div style="font-size:0.75rem; color:#8899AA;">₱{{ number_format($item->unit_price, 2) }} each</div>
                        </div>
                    </div>
                    <div style="color:#E8D08D; font-weight:700; font-size:0.95rem;">
                        ₱{{ number_format($item->subtotal, 2) }}
                    </div>
                </div>
                @endforeach

                <div class="d-flex justify-content-between align-items-center pt-3 mt-1">
                    <span style="font-size:1.05rem; font-weight:700; color:#fff;">Total Amount</span>
                    <span style="color:#C9A84C; font-size:1.35rem; font-weight:800;">₱{{ number_format($foodOrder->total_amount, 2) }}</span>
                </div>
            </div>

            {{-- Guest Dining Rating & Feedback (if rated) --}}
            @if(!empty($foodOrder->guest_rating))
            <div class="p-3 mb-3 rounded-3" style="background:rgba(201,168,76,0.12); border:1px solid rgba(201,168,76,0.35);">
                <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
                    <span style="color:#E8D08D; font-size:0.75rem; font-weight:700; text-transform:uppercase; letter-spacing:1px;">
                        <i class="bi bi-star-fill text-warning me-1"></i>Guest Dining Rating
                    </span>
                    <span style="color:#FBBF24; font-size:0.9rem; font-weight:700;">
                        @for($i = 1; $i <= 5; $i++)
                            <i class="bi {{ $i <= $foodOrder->guest_rating ? 'bi-star-fill' : 'bi-star' }}"></i>
                        @endfor
                        <span class="ms-1 text-light" style="font-size:0.8rem;">({{ $foodOrder->guest_rating }} / 5)</span>
                    </span>
                </div>
                @if(!empty($foodOrder->guest_feedback))
                <div class="mt-1.5" style="font-size:0.86rem; color:#E2E8F0; font-style:italic;">
                    "{{ $foodOrder->guest_feedback }}"
                </div>
                @endif
            </div>
            @endif

            {{-- One-Click Next Step Action Button & Forward-Only Lock --}}
            @php
                $isTerminalOrder = in_array($foodOrder->status, ['delivered', 'cancelled'], true);
                $stageRanks = \App\Services\StatusProgressionService::FOOD_ORDER_RANKS;
                $currentRank = $stageRanks[$foodOrder->status] ?? 0;
                $nextMap = [
                    'pending'   => ['status' => 'confirmed', 'label' => 'Accept & Confirm Order',    'icon' => 'bi-check2-circle', 'btn' => 'btn-gold'],
                    'confirmed' => ['status' => 'preparing', 'label' => 'Start Preparing in Kitchen', 'icon' => 'bi-fire',          'btn' => 'btn-gold'],
                    'preparing' => ['status' => 'ready',     'label' => $isDineIn ? 'Mark Ready for Times Square Table' : 'Mark Ready for Room Delivery', 'icon' => 'bi-bell', 'btn' => 'btn-gold'],
                    'ready'     => ['status' => 'delivered', 'label' => $isDineIn ? 'Confirm Served at Times Square (Complete)' : 'Confirm Room Delivery (Complete)', 'icon' => 'bi-box2-heart', 'btn' => 'btn-gold'],
                ];
                $nextAction = $nextMap[$foodOrder->status] ?? null;
                $minsInStage = $foodOrder->updated_at ? (int) $foodOrder->updated_at->diffInMinutes(now()) : 0;
                $minsUntilAuto = max(0, \App\Services\StatusProgressionService::STANDARD_STAGE_MINUTES - $minsInStage);
            @endphp

            @if($isTerminalOrder)
            <div class="p-3.5 rounded-3 mb-2" style="background:{{ $foodOrder->status === 'delivered' ? 'rgba(34,197,94,0.12)' : 'rgba(239,68,68,0.12)' }}; border:1px solid {{ $foodOrder->status === 'delivered' ? 'rgba(34,197,94,0.4)' : 'rgba(239,68,68,0.4)' }};">
                <div class="d-flex align-items-center gap-2 mb-1" style="font-weight:700; color:{{ $foodOrder->status === 'delivered' ? '#86efac' : '#fca5a5' }}; font-size:0.9rem;">
                    <i class="bi {{ $foodOrder->status === 'delivered' ? 'bi-patch-check-fill' : 'bi-lock-fill' }}"></i>
                    {{ $foodOrder->status === 'delivered' ? 'Order Completed & Permanently Locked' : 'Order Cancelled & Locked' }}
                </div>
                <div style="font-size:0.78rem; color:#cbd5e1;">
                    {{ $foodOrder->status === 'delivered'
                        ? 'Guest has received this order. Completed orders are permanently locked and cannot be reopened or moved backwards.'
                        : 'This order was cancelled and is permanently locked.' }}
                </div>
            </div>
            @else
                {{-- 30-Minute Standard Auto-Progression Notice --}}
                <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 px-3 py-2 mb-3 rounded-3 no-print" style="background:rgba(201,168,76,0.08); border:1px solid rgba(201,168,76,0.25); font-size:0.74rem; color:#E8D08D;">
                    <span>
                        <i class="bi bi-stopwatch me-1"></i>
                        @if($foodOrder->status === 'ready')
                            <strong>Final Stage:</strong> Ready for Room Delivery &mdash; <strong>manual touch required</strong> by Staff or Guest to Complete.
                        @else
                            <strong>Standard 30-Min Auto-Stage:</strong> Auto-advances to next stage in ~{{ $minsUntilAuto }} min (stops at Ready; manual touch required to Complete).
                        @endif
                    </span>
                </div>

                @if($nextAction)
                <form method="POST" action="{{ route('food.orders.status', $foodOrder) }}" class="mb-3 no-print">
                    @csrf
                    <input type="hidden" name="status" value="{{ $nextAction['status'] }}">
                    <div class="mb-2">
                        <input type="text" name="notes" class="form-control form-control-sm"
                               placeholder="Optional kitchen / delivery note for guest tracker..."
                               style="background:rgba(11,20,34,0.85); border:1px solid rgba(201,168,76,0.3); color:#fff; border-radius:8px; font-size:0.8rem;">
                    </div>
                    <button type="submit" class="{{ $nextAction['btn'] }} w-100 py-3 d-flex align-items-center justify-content-center gap-2" style="font-size:1rem; font-weight:700;">
                        <i class="bi {{ $nextAction['icon'] }} fs-5"></i>
                        <span>Next Stage: {{ $nextAction['label'] }}</span>
                    </button>
                </form>
                @endif

                {{-- Forward-Only Manual Status Progression Bar (Backward moves disabled) --}}
                <div class="pt-2 border-top no-print" style="border-color:rgba(255,255,255,0.08) !important;">
                    <div style="font-size:0.72rem; color:#8899AA; margin-bottom:0.5rem;">
                        Forward-Only Stage Controls <span style="opacity:0.7;">(cannot revert past completed stages)</span>:
                    </div>
                    <div class="d-flex gap-2 flex-wrap">
                        @foreach(['pending','confirmed','preparing','ready','delivered','cancelled'] as $s)
                        @php
                            $sRank = $stageRanks[$s] ?? 0;
                            $isCurrent = $foodOrder->status === $s;
                            $isBackward = $s !== 'cancelled' && $sRank < $currentRank;
                        @endphp
                        <form method="POST" action="{{ route('food.orders.status', $foodOrder) }}">
                            @csrf
                            <input type="hidden" name="status" value="{{ $s }}">
                            <button type="submit"
                                    class="{{ $isCurrent ? 'btn-gold' : 'btn-ghost' }} px-3 py-1"
                                    style="font-size:0.75rem; border-radius:20px; {{ $isBackward ? 'opacity:0.35; cursor:not-allowed;' : '' }}"
                                    {{ ($isCurrent || $isBackward) ? 'disabled' : '' }}
                                    title="{{ $isBackward ? 'Cannot move backwards past completed stage' : ucfirst($s) }}">
                                @if($isBackward)<i class="bi bi-lock-fill me-1" style="font-size:0.65rem;"></i>@endif
                                {{ ucfirst($s) }}
                            </button>
                        </form>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
    </div>

    {{-- Right Column: Status Timeline --}}
    <div class="col-lg-4 no-print">
        <div class="table-card p-4">
            <h2 style="font-family:'Playfair Display',serif; font-size:1.1rem; color:#fff; margin-bottom:1.25rem;">
                <i class="bi bi-clock-history me-2" style="color:var(--gold);"></i>Order Timeline
            </h2>
            @forelse($foodOrder->statusLogs->sortByDesc('created_at') as $log)
            <div style="border-left:2px solid rgba(201,168,76,0.4); padding-left:1.25rem; margin-bottom:1.25rem; position:relative;">
                <div style="position:absolute; left:-6px; top:2px; width:10px; height:10px; border-radius:50%; background:var(--gold); box-shadow:0 0 8px rgba(201,168,76,0.6);"></div>
                <div style="font-size:0.85rem; font-weight:700; color:#fff;">
                    {{ $log->from_status ? ucfirst($log->from_status) . ' → ' : '' }}
                    <span style="color:#E8D08D;">{{ ucfirst($log->to_status) }}</span>
                </div>
                @if(!empty($log->notes))
                <div style="font-size:0.78rem; color:#CBD5E1; font-style:italic; margin-top:0.2rem;">
                    "{{ $log->notes }}"
                </div>
                @endif
                <div style="font-size:0.72rem; color:#8899AA; margin-top:0.25rem;">
                    <i class="bi bi-person me-1"></i>{{ $log->changedBy?->name ?? 'System' }} &bull; {{ $log->created_at->format('M d, g:i A') }}
                </div>
            </div>
            @empty
            <div style="color:#8899AA; font-size:0.85rem; text-align:center; padding:2rem 1rem;">
                No status changes recorded yet.
            </div>
            @endforelse
        </div>
    </div>
</div>

{{-- Dedicated Compact 1-Sheet Kitchen / Delivery Slip (Visible ONLY when printing) --}}
<div id="kdsPrintSlip" class="kds-print-slip">
    <div class="kds-slip-header">
        <div class="kds-slip-brand">MADISON PARK HOTEL</div>
        <div class="kds-slip-sub">TIMES SQUARE DINING &bull; KITCHEN / DELIVERY SLIP</div>
    </div>

    <div class="kds-slip-target">
        <div class="kds-slip-room">
            {{ $isDineIn ? 'TIMES SQUARE DINE-IN' : 'ROOM ' . ($foodOrder->room?->room_number ?? '201') }}
        </div>
        <div class="kds-slip-meta">
            {{ $isDineIn ? 'Table Service · Guest from Room ' . ($foodOrder->room?->room_number ?? '201') : 'Floor ' . ($foodOrder->room?->floor ?? 2) . ' · ' . ($foodOrder->room?->room_type ?? 'Standard') }}
        </div>
    </div>

    <div class="kds-slip-info">
        <div><span>Ticket Ref:</span> <strong>{{ $foodOrder->reference_number }}</strong></div>
        <div><span>Status:</span> <strong>{{ ucfirst($foodOrder->status) }}</strong></div>
        <div><span>Guest:</span> <strong>{{ $foodOrder->guest_name ?? 'In-House Guest' }}</strong></div>
        <div><span>Received:</span> <strong>{{ $foodOrder->created_at->format('M d, Y g:i A') }}</strong></div>
        <div><span>Service:</span> <strong>{{ $foodOrder->dining_mode_label }}</strong></div>
        <div><span>Payment:</span> <strong>{{ $foodOrder->payment_method_label }}</strong></div>
    </div>

    @if($foodOrder->scheduled_label)
    <div class="kds-slip-callout">
        <strong>HOLD / SCHEDULED ORDER:</strong><br>
        {{ $foodOrder->scheduled_label }} ({{ $foodOrder->scheduled_for->format('M d, g:i A') }})
    </div>
    @endif

    @if($foodOrder->notes)
    <div class="kds-slip-callout">
        <strong>KITCHEN NOTES:</strong><br>
        "{{ $foodOrder->notes }}"
    </div>
    @endif

    <div class="kds-slip-items-title">ORDER ITEMS</div>
    <table class="kds-slip-table">
        <tbody>
            @foreach($foodOrder->orderItems as $item)
            <tr>
                <td class="kds-slip-qty">{{ $item->quantity }}x</td>
                <td class="kds-slip-dish">
                    {{ $item->foodItem?->name ?? 'Dish' }}
                    @if($item->quantity > 1)
                        <div class="kds-slip-each">@ ₱{{ number_format($item->unit_price, 2) }}</div>
                    @endif
                </td>
                <td class="kds-slip-amt">₱{{ number_format($item->subtotal, 2) }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>

    <div class="kds-slip-total-row">
        <span>TOTAL AMOUNT</span>
        <span>₱{{ number_format($foodOrder->total_amount, 2) }}</span>
    </div>

    <div class="kds-slip-footer">
        <div>Prepared by: _____________________</div>
        <div>Delivered by: ____________________</div>
        <div class="kds-slip-printed">Printed {{ now()->format('M d, Y g:i A') }} &bull; GuestLink KDS</div>
    </div>
</div>

<style>
    .kds-print-slip {
        display: none;
    }
    @media print {
        @page {
            size: auto;
            margin: 8mm;
        }
        html,
        html body {
            display: block !important;
            background: #FFFFFF !important;
            color: #000000 !important;
            margin: 0 !important;
            padding: 0 !important;
            min-height: 0 !important;
            height: auto !important;
            width: 100% !important;
        }
        html body > *:not(.main-content),
        html body .main-content > *:not(.page-content),
        html body .page-content > *:not(#kdsPrintSlip),
        html body .sidebar,
        html body .sidebar-backdrop,
        html body .topbar,
        html body .mobile-bottom-nav,
        html body .staff-flash-container,
        html body #staffToastContainer,
        html body #staffNotificationToastContainer,
        html body .no-print {
            display: none !important;
        }
        html body .main-content,
        html body .page-content {
            display: block !important;
            margin: 0 !important;
            padding: 0 !important;
            width: 100% !important;
            max-width: 100% !important;
            min-height: 0 !important;
            height: auto !important;
            background: #FFFFFF !important;
            box-shadow: none !important;
            overflow: visible !important;
        }
        html body #kdsPrintSlip {
            display: block !important;
            width: 82mm;
            max-width: 100%;
            margin: 0 auto;
            padding: 12px 14px;
            background: #FFFFFF !important;
            color: #000000 !important;
            border: 1.5px solid #111827;
            border-radius: 6px;
            font-family: 'Inter', Arial, sans-serif;
            font-size: 11px;
            line-height: 1.38;
            page-break-inside: avoid;
            break-inside: avoid;
        }
        #kdsPrintSlip * {
            color: #000000 !important;
        }
        .kds-slip-header {
            text-align: center;
            padding-bottom: 8px;
            border-bottom: 1.5px dashed #374151;
        }
        .kds-slip-brand {
            font-family: 'Playfair Display', Georgia, serif;
            font-size: 14px;
            font-weight: 700;
            letter-spacing: 1px;
        }
        .kds-slip-sub {
            font-size: 9px;
            letter-spacing: 0.8px;
            margin-top: 2px;
        }
        .kds-slip-target {
            text-align: center;
            padding: 8px 0;
            border-bottom: 1.5px dashed #374151;
        }
        .kds-slip-room {
            font-size: 16px;
            font-weight: 800;
            letter-spacing: 0.5px;
        }
        .kds-slip-meta {
            font-size: 10px;
            margin-top: 2px;
        }
        .kds-slip-info {
            padding: 8px 0;
            border-bottom: 1px dashed #6B7280;
            font-size: 10.5px;
        }
        .kds-slip-info > div {
            display: flex;
            justify-content: space-between;
            gap: 8px;
            margin-bottom: 2px;
        }
        .kds-slip-callout {
            margin-top: 7px;
            padding: 6px 8px;
            border: 1px solid #111827;
            border-radius: 4px;
            font-size: 10.5px;
        }
        .kds-slip-items-title {
            margin-top: 8px;
            font-size: 9.5px;
            font-weight: 700;
            letter-spacing: 0.8px;
            border-bottom: 1px solid #111827;
            padding-bottom: 3px;
        }
        .kds-slip-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 4px;
        }
        .kds-slip-table td {
            padding: 4px 0;
            vertical-align: top;
            border-bottom: 1px dotted #9CA3AF;
            font-size: 11px;
        }
        .kds-slip-qty {
            width: 28px;
            font-weight: 700;
        }
        .kds-slip-dish {
            font-weight: 600;
            padding-right: 6px !important;
        }
        .kds-slip-each {
            font-size: 9.5px;
            font-weight: 400;
        }
        .kds-slip-amt {
            text-align: right;
            font-weight: 700;
            white-space: nowrap;
        }
        .kds-slip-total-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 8px;
            padding-top: 6px;
            border-top: 1.5px solid #111827;
            font-size: 13px;
            font-weight: 800;
        }
        .kds-slip-footer {
            margin-top: 10px;
            padding-top: 8px;
            border-top: 1.5px dashed #374151;
            font-size: 10px;
            display: flex;
            flex-direction: column;
            gap: 5px;
        }
        .kds-slip-printed {
            text-align: center;
            font-size: 9px;
            margin-top: 4px;
        }
    }
</style>
@endsection

@push('scripts')
<script>
(() => {
    const trackedOrdRef = @json($foodOrder->reference_number);
    let currentOrdStatus = @json($foodOrder->status);
    let reloadScheduled = false;

    window.addEventListener('staffPollUpdated', (ev) => {
        const data = ev.detail;
        if (!data) return;
        const allOrd = [...(data.updated_orders || []), ...(data.new_orders || [])];
        const match = allOrd.find(o => o && o.reference_number === trackedOrdRef);
        if (!match) return;

        if (match.status && match.status !== currentOrdStatus && !reloadScheduled) {
            currentOrdStatus = match.status;
            const badge = document.getElementById('detailOrderStatusBadge');
            if (badge) {
                badge.textContent = match.status_label || (match.status.charAt(0).toUpperCase() + match.status.slice(1));
                badge.className = `badge bg-${match.status_badge || 'warning'} px-3 py-2 highlight-new-row`;
                badge.setAttribute('data-order-status', match.status);
            }
            // Refresh ticket cleanly to sync stepper, terminal lock notice, Next Stage button & timeline unless user is typing notes or modal is open
            const activeEl = document.activeElement;
            const isTyping = activeEl && (activeEl.tagName === 'INPUT' || activeEl.tagName === 'TEXTAREA');
            const hasOpenModal = !!document.querySelector('.modal.show');
            if (!isTyping && !hasOpenModal) {
                reloadScheduled = true;
                setTimeout(() => window.location.reload(), 450);
            }
        }
    });
})();
</script>
@endpush

