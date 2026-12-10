{{-- File: guestlink/resources/views/guest/track.blade.php --}}
@extends('layouts.guest')
@section('title', 'Track & Chat')

@push('styles')
<style>
    .step-node.completed {
        background: #1B1912;
        border-color: var(--mp-gold);
        color: var(--mp-gold-bright);
    }
    .step-node.current {
        background: var(--mp-metal);
        border-color: var(--mp-gold-bright);
        color: #140F04;
        box-shadow: 0 0 0 4px rgba(201, 162, 74, 0.16);
    }
    .step-node.upcoming {
        background: #0B101C;
        border-color: rgba(246, 241, 231, 0.16);
        color: #647082;
    }
    .track-tab-bar {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 0.25rem;
        padding: 0.25rem;
        border-radius: 14px;
        background: #0C1220;
        border: 1px solid var(--mp-hairline-md);
        overflow: hidden;
    }
    .track-tab-btn {
        width: 100%;
        min-width: 0;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 0.35rem;
        padding: 0.56rem 0.5rem;
        border-radius: 10px;
        font-size: 12px;
        font-weight: 600;
        color: #8C94A4;
        background: transparent;
        border: 1px solid transparent;
        white-space: nowrap;
        overflow: hidden;
        cursor: pointer;
        transition: all 0.18s ease;
    }
    .track-tab-btn:hover {
        color: #F6F1E7;
    }
    .track-tab-btn.is-active {
        background: rgba(201, 162, 74, 0.16);
        border-color: rgba(201, 162, 74, 0.45);
        color: var(--mp-gold-bright);
    }
    .track-tab-count {
        flex-shrink: 0;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 18px;
        height: 18px;
        padding: 0 5px;
        border-radius: 999px;
        background: rgba(255, 255, 255, 0.09);
        font-size: 10px;
        line-height: 1;
    }
    .track-mini-bar {
        height: 3px;
        border-radius: 999px;
        background: rgba(255, 255, 255, 0.08);
        overflow: hidden;
    }
    .track-mini-bar > span {
        display: block;
        height: 100%;
        border-radius: 999px;
        background: var(--mp-gold);
    }
</style>
@endpush

@section('content')
@php
    $isDetailView = request()->filled('ref');
    $chatTarget = $activeChatRequest ?? $request_ ?? null;
    $chatRef = $chatTarget?->reference_number ?? ($refNumber ?: 'NEW');
    $chatMessages = (!empty($chatTarget) && !empty($chatTarget->messages)) ? $chatTarget->messages : collect([]);

    // Build unified clean list of all stay items (Orders + Service/Repair Requests)
    $allStayItems = collect();
    foreach (($recentOrders ?? collect()) as $ord) {
        $ordDineIn    = method_exists($ord, 'isDineIn') && $ord->isDineIn();
        $ordPayDirect = method_exists($ord, 'isPayOnArrival') && $ord->isPayOnArrival();
        $hFirstDish   = $ord->orderItems?->first()?->foodItem?->name;
        $hQtySum      = $ord->orderItems?->sum('quantity') ?? 0;
        $hDishSummary = $hFirstDish
            ? $hFirstDish . ($hQtySum > 1 ? ' +' . ($hQtySum - 1) . ' more' : '')
            : ($ordDineIn ? 'Times Square Dine-In' : 'In-Room Dining');
        $isDone = in_array($ord->status, ['delivered', 'cancelled'], true);
        $ordPctMap = ['pending' => 20, 'confirmed' => 40, 'preparing' => 65, 'ready' => 88, 'delivered' => 100, 'cancelled' => 100];
        $allStayItems->push([
            'kind'       => 'order',
            'ref'        => $ord->reference_number,
            'icon'       => $ordDineIn ? 'bi-shop' : 'bi-cup-hot',
            'title'      => $hDishSummary,
            'meta'       => '₱' . number_format($ord->total_amount, 2) . ' · ' . ($ordDineIn ? 'Dine-In' : 'Room Delivery'),
            'time'       => $ord->created_at ? $ord->created_at->diffForHumans(null, true) : '',
            'status'     => ucfirst($ord->status),
            'is_done'    => $isDone,
            'pct'        => $ordPctMap[$ord->status] ?? 25,
            'scheduled'  => $ord->scheduled_label ?? null,
            'created_at' => $ord->created_at?->timestamp ?? 0,
        ]);
    }
    foreach (($recentRequests ?? collect()) as $req) {
        $isRecentEvent = method_exists($req, 'isEventInquiry') && $req->isEventInquiry();
        $reqHeading = $isRecentEvent ? 'Event Inquiry' : ($req->category?->name ?? ucfirst($req->type) . ' Request');
        $isDone = in_array($req->status, ['resolved', 'closed'], true);
        $reqPctMap = ['pending' => 25, 'assigned' => 50, 'in_progress' => 75, 'resolved' => 100, 'closed' => 100];
        $allStayItems->push([
            'kind'       => 'request',
            'ref'        => $req->reference_number,
            'icon'       => $isRecentEvent ? 'bi-calendar-event' : ($req->type === 'maintenance' ? 'bi-wrench-adjustable' : 'bi-bell'),
            'title'      => $reqHeading,
            'meta'       => ($req->department ?? 'Front Desk') . ' · #' . $req->reference_number,
            'time'       => $req->created_at ? $req->created_at->diffForHumans(null, true) : '',
            'status'     => method_exists($req, 'getDisplayStatusAttribute') ? $req->display_status : str_replace('_', ' ', ucfirst($req->status)),
            'is_done'    => $isDone,
            'pct'        => $reqPctMap[$req->status] ?? 25,
            'scheduled'  => null,
            'created_at' => $req->created_at?->timestamp ?? 0,
        ]);
    }
    $allStayItems = $allStayItems->sortByDesc('created_at')->values();
    $activeStayItems = $allStayItems->where('is_done', false)->values();
    $completedStayItems = $allStayItems->where('is_done', true)->values();
    $totalHistoryCount = $allStayItems->count();
    $defaultListTab = ($activeStayItems->count() === 0 && $completedStayItems->count() > 0) ? 'completed' : 'active';
    $defaultDetailTab = 'status';
@endphp
<div class="mp-shell pb-28 antialiased">

    {{-- 1. Shared Sticky Frosted Header --}}
    @include('guest.partials.header', ['subtitle' => $isDetailView ? 'Order & Request Details' : 'My Orders & Requests'])

    <div class="px-4 pt-3.5 space-y-3.5">

        @if(!$isDetailView)
        {{-- ================================================================= --}}
        {{-- MODE 1: CLEAN MASTER LIST VIEW (Default when tapping Track)       --}}
        {{-- ================================================================= --}}

        {{-- Compact Madison Park Editorial Hero Banner (matches Services & Repairs) --}}
        <section class="mp-page-hero p-4 min-h-[104px] flex flex-col justify-between"
                 style="background-image: linear-gradient(135deg, rgba(8,12,20,.92) 0%, rgba(8,12,20,.72) 100%), url('{{ asset('images/hotel/madison-hotel-panoramic.jpg') }}'); background-position: center; background-size: cover;">
            <div class="flex items-center justify-between gap-2">
                <p class="mp-eyebrow !mb-0">Room {{ $room->room_number }} &middot; Real-Time Updates</p>
                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[10.5px] bg-[#080C14]/70 backdrop-blur-md border border-emerald-500/30 text-emerald-300 shrink-0">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
                    Live
                </span>
            </div>
            <div class="pt-3">
                <h1 class="font-serif text-[1.25rem] font-semibold text-[#F6F1E7] leading-tight">
                    My Orders &amp; Requests
                </h1>
                <p class="text-[11.5px] text-[#C8C2B5] mt-0.5">
                    Tap any item below to view live progress or chat with Front Desk.
                </p>
            </div>
        </section>

        <div class="flex items-center gap-2">
            <div class="track-tab-bar flex-1" role="tablist" aria-label="Order lists">
                <button type="button" id="listTabBtn-active" role="tab" onclick="switchListTab('active')"
                        class="track-tab-btn {{ $defaultListTab === 'active' ? 'is-active' : '' }}">
                    <span>Active</span>
                    <span id="listCount-active" class="track-tab-count mp-num {{ $activeStayItems->count() > 0 ? '' : 'hidden' }}">{{ $activeStayItems->count() }}</span>
                </button>
                <button type="button" id="listTabBtn-completed" role="tab" onclick="switchListTab('completed')"
                        class="track-tab-btn {{ $defaultListTab === 'completed' ? 'is-active' : '' }}">
                    <span>History</span>
                    <span id="listCount-completed" class="track-tab-count mp-num {{ $completedStayItems->count() > 0 ? '' : 'hidden' }}">{{ $completedStayItems->count() }}</span>
                </button>
            </div>
            <button type="button" id="btnToggleRefLookup"
                    onclick="const f=document.getElementById('refLookupForm'); f.classList.toggle('hidden'); if(!f.classList.contains('hidden')) document.getElementById('refSearchInput').focus();"
                    title="Find by reference code" aria-label="Find by reference code"
                    class="w-10 h-10 rounded-2xl bg-[#0C1220] border border-[color:var(--mp-hairline-md)] text-[#A8A397] hover:text-[color:var(--mp-gold-bright)] hover:border-[color:var(--mp-line-strong)] inline-flex items-center justify-center shrink-0 cursor-pointer transition-colors">
                <i class="bi bi-search text-xs"></i>
            </button>
        </div>

        {{-- Compact Collapsible Reference Search --}}
        <form id="refLookupForm" method="GET" action="{{ route('guest.track', $token) }}" class="hidden flex gap-2">
            <input type="text" id="refSearchInput" name="ref" value=""
                   placeholder="Enter code (e.g. ORD-... or REQ-...)"
                   aria-label="Reference Number"
                   class="mp-input flex-1 !py-2 !px-3 !text-xs font-mono uppercase">
            <button type="submit" class="mp-btn !min-h-[38px] !px-3.5 !py-1.5 !text-xs shrink-0">
                <span>Find</span>
            </button>
        </form>

        {{-- LIST PANEL A: ACTIVE ORDERS & REQUESTS --}}
        <div id="listPanel-active" class="space-y-2.5 {{ $defaultListTab === 'active' ? '' : 'hidden' }}">
            @forelse($activeStayItems as $item)
            <a href="{{ route('guest.track', ['token' => $token, 'ref' => $item['ref']]) }}"
               class="mp-card block p-3.5 space-y-2.5"
               @if($item['kind'] === 'order') data-recent-ord="{{ $item['ref'] }}" @else data-recent-req="{{ $item['ref'] }}" @endif>
                <div class="flex items-center justify-between gap-2.5">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <span class="mp-icon !w-9 !h-9 !text-sm shrink-0"><i class="bi {{ $item['icon'] }}"></i></span>
                        <div class="min-w-0">
                            <div class="text-[13.5px] font-semibold text-[#F6F1E7] truncate leading-snug">{{ $item['title'] }}</div>
                            <div class="text-[11px] text-[#8C94A4] truncate mp-num mt-0.5">{{ $item['meta'] }}</div>
                        </div>
                    </div>
                    <div class="flex items-center gap-1.5 shrink-0">
                        <span class="recent-status-badge mp-status-pill !py-0.5 !px-2 !text-[10px]">{{ $item['status'] }}</span>
                        <i class="bi bi-chevron-right text-xs text-[#6E7788]"></i>
                    </div>
                </div>
                <div class="flex items-center gap-2.5">
                    <div class="track-mini-bar flex-1">
                        <span style="width: {{ $item['pct'] }}%;"></span>
                    </div>
                    <span class="text-[10.5px] text-[#7D8696] shrink-0">
                        @if(!empty($item['scheduled']))
                            {{ $item['scheduled'] }}
                        @else
                            Tap to track
                        @endif
                    </span>
                </div>
            </a>
            @empty
            <div id="listEmpty-active" class="mp-surface p-6 text-center space-y-3">
                <div class="mx-auto w-11 h-11 rounded-2xl bg-[rgba(201,162,74,0.1)] border border-[rgba(201,162,74,0.25)] flex items-center justify-center text-[color:var(--mp-gold-bright)] text-base">
                    <i class="bi bi-check2-circle"></i>
                </div>
                <div class="space-y-1">
                    <div class="font-serif font-semibold text-base text-[#F6F1E7]">All Caught Up</div>
                    <p class="text-xs text-[#8C94A4] max-w-[240px] mx-auto leading-relaxed">
                        You have no active orders or requests right now for Room {{ $room->room_number }}.
                    </p>
                </div>
                <div class="pt-1 grid grid-cols-2 gap-2">
                    <a href="{{ route('guest.food', $token) }}" class="mp-btn !min-h-[40px] !px-3 !py-2 !text-xs no-underline">
                        <i class="bi bi-cup-hot"></i>
                        <span>Order Dining</span>
                    </a>
                    <a href="{{ route('guest.service', $token) }}" class="mp-btn-ghost !min-h-[40px] !px-3 !py-2 !text-xs no-underline">
                        <i class="bi bi-bell"></i>
                        <span>New Request</span>
                    </a>
                </div>
            </div>
            @endforelse
        </div>

        {{-- LIST PANEL B: COMPLETED HISTORY & SUITE BILL --}}
        <div id="listPanel-completed" class="space-y-3 {{ $defaultListTab === 'completed' ? '' : 'hidden' }}">
            @forelse($completedStayItems as $item)
            <a href="{{ route('guest.track', ['token' => $token, 'ref' => $item['ref']]) }}"
               class="mp-card p-3.5 flex items-center justify-between gap-2.5"
               @if($item['kind'] === 'order') data-recent-ord="{{ $item['ref'] }}" @else data-recent-req="{{ $item['ref'] }}" @endif>
                <div class="flex items-center gap-2.5 min-w-0">
                    <span class="mp-icon !w-9 !h-9 !text-sm shrink-0"><i class="bi {{ $item['icon'] }}"></i></span>
                    <div class="min-w-0">
                        <div class="text-[13px] font-semibold text-[#F6F1E7] truncate">{{ $item['title'] }}</div>
                        <div class="text-[11px] text-[#8C94A4] truncate mp-num mt-0.5">{{ $item['meta'] }}</div>
                    </div>
                </div>
                <div class="flex items-center gap-1.5 shrink-0">
                    <span class="recent-status-badge mp-status-pill is-done !py-0.5 !px-2 !text-[10px]">{{ $item['status'] }}</span>
                    <i class="bi bi-chevron-right text-xs text-[#6E7788]"></i>
                </div>
            </a>
            @empty
            <div id="listEmpty-completed" class="mp-surface p-6 text-center space-y-2">
                <i class="bi bi-clock-history text-xl text-[#6E7788]"></i>
                <div class="font-serif font-semibold text-sm text-[#F6F1E7]">No Past Orders Yet</div>
                <p class="text-xs text-[#8C94A4]">Completed orders and resolved requests will appear here.</p>
            </div>
            @endforelse

            {{-- Suite Dining Bill Summary (Current Stay) --}}
            @if(!empty($stayFolio) && ($stayFolio['delivered_count'] > 0 || $stayFolio['active_count'] > 0))
            <section id="guestStayFolioCard" class="mp-surface p-4 space-y-2.5">
                <div class="flex items-center justify-between gap-2 pb-2 border-b border-[color:var(--mp-hairline)]">
                    <div class="flex items-center gap-2">
                        <span class="mp-icon !w-8 !h-8 !text-xs"><i class="bi bi-receipt-cutoff"></i></span>
                        <div>
                            <h3 class="font-serif font-semibold text-sm text-[#F6F1E7] leading-tight">Suite Dining Bill (Current Stay)</h3>
                            <p class="text-[11px] text-[#8C94A4]">
                                {{ $stayFolio['delivered_count'] }} delivered {{ $stayFolio['delivered_count'] === 1 ? 'order' : 'orders' }}
                                @if($stayFolio['active_count'] > 0)
                                    &middot; {{ $stayFolio['active_count'] }} in kitchen
                                @endif
                            </p>
                        </div>
                    </div>
                    <span id="guestStayFolioTotal" class="font-serif font-semibold text-sm text-[color:var(--mp-gold-bright)] mp-num">
                        ₱{{ number_format($stayFolio['grand_total'], 2) }}
                    </span>
                </div>
                <div class="space-y-1 text-xs">
                    <div class="flex items-center justify-between text-[#98A0AE]">
                        <span>Charged to Room Subtotal</span>
                        <span class="mp-num text-[#E7E2D7]">₱{{ number_format($stayFolio['subtotal'], 2) }}</span>
                    </div>
                    <div class="flex items-center justify-between text-[#98A0AE]">
                        <span>Service Charge (10%)</span>
                        <span class="mp-num text-[#E7E2D7]">₱{{ number_format($stayFolio['service_charge'], 2) }}</span>
                    </div>
                    <div class="flex items-center justify-between pt-1.5 border-t border-[color:var(--mp-hairline)] font-semibold text-[#F6F1E7]">
                        <span>Balance Due at FO Check-Out</span>
                        <span class="mp-num text-[color:var(--mp-gold-bright)]">₱{{ number_format($stayFolio['grand_total'], 2) }}</span>
                    </div>
                    @if(($stayFolio['paid_direct_count'] ?? 0) > 0)
                    <div class="flex items-center justify-between pt-1 text-[11px] text-emerald-300/90">
                        <span>Paid on Delivery / Cashier ({{ $stayFolio['paid_direct_count'] }})</span>
                        <span class="mp-num">₱{{ number_format($stayFolio['paid_direct_total'] ?? 0, 2) }}</span>
                    </div>
                    @endif
                </div>
            </section>
            @endif
        </div>

        {{-- Compact Expandable Direct Front Desk Chat Bar on List View --}}
        <details id="listDeskChatToggle" class="mp-cart-details rounded-2xl border border-[color:var(--mp-hairline-md)] bg-white/[0.02]">
            <summary class="mp-cart-details-summary flex items-center justify-between gap-2 px-3.5 py-3 cursor-pointer select-none list-none"
                     onclick="setTimeout(() => { const t=document.getElementById('guestChatThread'); if(t) t.scrollTop=t.scrollHeight; pollGuestTicketMessages(); }, 80);">
                <span class="flex items-center gap-2.5 text-xs font-semibold text-[#F6F1E7]">
                    <span class="mp-icon !w-7 !h-7 !text-xs"><i class="bi bi-chat-dots"></i></span>
                    <span>Message Front Desk</span>
                    @if(count($chatMessages) > 0)
                    <span class="track-tab-count mp-num">{{ count($chatMessages) }}</span>
                    @endif
                </span>
                <i class="bi bi-chevron-down mp-details-chevron text-xs text-[#8C94A4] transition-transform"></i>
            </summary>
            <div class="p-3 pt-0">
                <div id="guestChatCard" class="space-y-3 pt-2.5 border-t border-[color:var(--mp-hairline)]">
                    <div id="guestChatThread" class="p-3 rounded-xl bg-[#080C14]/90 border border-[color:var(--mp-hairline)] max-h-56 min-h-[120px] overflow-y-auto space-y-2.5 no-scrollbar">
                        @if(count($chatMessages) > 0)
                            @foreach($chatMessages as $msg)
                            @php
                                $isGuestMsg = $msg->sender_type === 'guest';
                                $isAiBotMsg = !$isGuestMsg && (str_contains($msg->sender_name ?? '', 'AI') || str_contains($msg->sender_name ?? '', 'Auto-Reply'));
                                $senderLabel = $isGuestMsg ? 'You' : ($isAiBotMsg ? 'Front Desk (Auto-Reply)' : ($msg->sender_name ?? 'Front Desk'));
                            @endphp
                            <div class="chat-msg-row flex flex-col {{ $isGuestMsg ? 'items-end' : 'items-start' }}" data-msg-id="{{ $msg->id }}">
                                <span class="text-[10.5px] {{ $isAiBotMsg ? 'text-[color:var(--mp-gold-bright)] font-medium' : 'text-[#7D8696]' }} mb-1 px-0.5">
                                    {{ $senderLabel }} &middot; {{ $msg->formatted_time ?? ($msg->created_at ? $msg->created_at->diffForHumans(null, true) : 'Now') }}
                                </span>
                                <div class="px-3.5 py-2.5 rounded-2xl max-w-[85%] text-xs leading-relaxed {{ $isGuestMsg ? 'bg-[rgba(201,162,74,0.16)] border border-[color:var(--mp-line-strong)] text-[#F6F1E7] rounded-br-sm' : ($isAiBotMsg ? 'bg-[#11192A] border border-[color:var(--mp-line)] text-[#E7E2D7] rounded-bl-sm' : 'bg-[#141D2E] border border-[color:var(--mp-hairline-md)] text-[#E7E2D7] rounded-bl-sm') }}">
                                    {{ $msg->message }}
                                </div>
                            </div>
                            @endforeach
                        @else
                            <div id="emptyChatPlaceholder" class="text-center py-5 space-y-1">
                                <div class="text-xs font-medium text-[#C8C2B5]">Room {{ $room->room_number ?? '201' }} Front Desk</div>
                                <div class="text-[11px] text-[#7D8696]">Send a message below anytime.</div>
                            </div>
                        @endif
                    </div>
                    <form id="guestChatForm" onsubmit="handleSendGuestMessage(event)" class="flex gap-2">
                        <input type="text" id="guestMessageInput" placeholder="Write a message to Front Desk..."
                               class="mp-input flex-1 !py-2 !text-xs">
                        <button type="submit" id="guestSendBtn" aria-label="Send message"
                                class="mp-btn !min-h-[38px] !px-3.5 !py-1.5 !text-xs shrink-0">
                            <i class="bi bi-send"></i>
                        </button>
                    </form>
                </div>
            </div>
        </details>

        @else
        {{-- ================================================================= --}}
        {{-- MODE 2: FOCUSED SINGLE ITEM DETAIL VIEW (?ref=REQ-... / ORD-...)  --}}
        {{-- ================================================================= --}}
        <div class="flex items-center justify-between gap-2">
            <a href="{{ route('guest.track', $token) }}"
               class="inline-flex items-center gap-1.5 text-xs font-semibold text-[color:var(--mp-gold-bright)] hover:underline">
                <i class="bi bi-arrow-left"></i>
                <span>All Orders &amp; Requests</span>
            </a>
            <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] bg-emerald-500/10 border border-emerald-500/25 text-emerald-300">
                <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
                Live
            </span>
        </div>

        {{-- Focused 2-Tab Bar strictly for THIS Order / Request --}}
        <div class="track-tab-bar" role="tablist" aria-label="Item sections">
            <button type="button" id="tabBtn-status" role="tab" onclick="switchTrackTab('status')"
                    class="track-tab-btn {{ $defaultDetailTab === 'status' ? 'is-active' : '' }}">
                <i class="bi bi-broadcast shrink-0"></i>
                <span>Live Status</span>
            </button>
            <button type="button" id="tabBtn-chat" role="tab" onclick="switchTrackTab('chat')"
                    class="track-tab-btn {{ $defaultDetailTab === 'chat' ? 'is-active' : '' }}">
                <i class="bi bi-chat-dots shrink-0"></i>
                <span>Desk Chat</span>
                <span id="detailDeskChatCount" class="track-tab-count mp-num {{ count($chatMessages) > 0 ? '' : 'hidden' }}">{{ count($chatMessages) }}</span>
            </button>
        </div>

        {{-- DETAIL TAB 1: LIVE STATUS --}}
        <div id="trackPanel-status" class="space-y-3.5 {{ $defaultDetailTab === 'status' ? '' : 'hidden' }}">

        {{-- Active Ticket Tracked Display --}}
        @if($refNumber)

            {{-- 1. SERVICE OR MAINTENANCE REQUEST --}}
            @if($request_)
            <div id="trackedRequestCard" class="mp-surface p-5 space-y-5">

                @php
                    $isEventReq = method_exists($request_, 'isEventInquiry') && $request_->isEventInquiry();
                    $isCancelledReq = method_exists($request_, 'isGuestCancelled') && $request_->isGuestCancelled();
                @endphp
                {{-- Ticket Top Bar --}}
                <div class="flex items-start justify-between gap-3 pb-3.5 border-b border-[color:var(--mp-hairline)]">
                    <div class="flex items-center gap-3 min-w-0">
                        <span class="mp-icon !w-10 !h-10">
                            <i class="bi {{ $isEventReq ? 'bi-calendar-event' : ($request_->type === 'maintenance' ? 'bi-wrench-adjustable' : 'bi-bell') }}"></i>
                        </span>
                        <div class="min-w-0">
                            <div class="font-serif font-semibold text-base text-[#F6F1E7] leading-tight truncate">
                                {{ $isEventReq ? 'Event Inquiry & Hold' : ($request_->category?->name ?? ucfirst($request_->type) . ' Request') }}
                            </div>
                            <div class="text-[11px] font-mono text-[color:var(--mp-gold)] tracking-wider mt-0.5 truncate">
                                {{ $request_->reference_number }}
                            </div>
                        </div>
                    </div>
                    <span id="liveRequestBadge" data-status="{{ $request_->status }}"
                          class="mp-status-pill shrink-0 {{ !$isCancelledReq && in_array($request_->status, ['resolved', 'closed']) ? 'is-done' : '' }}">
                        {{ $isCancelledReq ? 'Cancelled' : ($isEventReq ? $request_->display_status : str_replace('_', ' ', $request_->status)) }}
                    </span>
                </div>

                {{-- Visual Progress Stepper (Context-Aware for Event Inquiries vs Standard Requests) --}}
                @php
                    $reqSteps = $isEventReq
                        ? [
                            'pending'     => ['label' => 'Inquiry',        'icon' => 'bi-inbox'],
                            'assigned'    => ['label' => 'Tentative Hold', 'icon' => 'bi-pin-angle'],
                            'in_progress' => ['label' => 'FO Appt',        'icon' => 'bi-calendar2-check'],
                            'resolved'    => ['label' => 'Confirmed',      'icon' => 'bi-check-lg'],
                        ]
                        : [
                            'pending'     => ['label' => 'Received',    'icon' => 'bi-inbox'],
                            'assigned'    => ['label' => 'Assigned',    'icon' => 'bi-person-check'],
                            'in_progress' => ['label' => 'In Progress', 'icon' => 'bi-lightning-charge'],
                            'resolved'    => ['label' => 'Resolved',    'icon' => 'bi-check-lg'],
                        ];
                    $statusOrder = ['pending', 'assigned', 'in_progress', 'resolved'];
                    $reqKey = in_array($request_->status, ['resolved', 'closed']) ? 'resolved' : $request_->status;
                    $currentIdx = $isCancelledReq ? -1 : array_search($reqKey, $statusOrder);
                    if ($currentIdx === false && !$isCancelledReq) $currentIdx = 0;
                    $progressPct = ($currentIdx >= 0) ? ($currentIdx / (count($statusOrder) - 1)) * 100 : 0;
                @endphp

                <div class="py-1 px-0.5">
                    <div class="relative grid grid-cols-4 items-start">
                        <div class="absolute left-[12.5%] right-[12.5%] top-4 h-[2px] bg-white/10"></div>
                        <div id="liveRequestProgressBar"
                             class="absolute left-[12.5%] top-4 h-[2px] transition-all duration-500"
                             style="width: calc(75% * {{ $progressPct / 100 }}); background: var(--mp-gold);"></div>

                        @foreach($reqSteps as $key => $step)
                        @php
                            $stepIdx = array_search($key, $statusOrder);
                            $nodeClass = ($currentIdx >= 0 && $stepIdx < $currentIdx) ? 'completed' : ($stepIdx === $currentIdx ? 'current' : 'upcoming');
                        @endphp
                        <div class="tracker-step relative z-10 flex flex-col items-center text-center px-0.5" data-step="{{ $key }}">
                            <div class="step-node {{ $nodeClass }} w-8 h-8 rounded-full border flex items-center justify-center text-xs transition-all duration-300">
                                <i class="bi {{ ($currentIdx >= 0 && $stepIdx < $currentIdx) ? 'bi-check-lg' : $step['icon'] }}"></i>
                            </div>
                            <span class="text-[10.5px] leading-tight mt-1.5 {{ ($currentIdx >= 0 && $stepIdx <= $currentIdx) ? 'text-[#F6F1E7] font-medium' : 'text-[#6E7788]' }}">
                                {{ $step['label'] }}
                            </span>
                        </div>
                        @endforeach
                    </div>
                </div>

                @php
                    $reqNextStepHint = $isCancelledReq
                        ? 'This request was cancelled. You can submit a new request anytime from Home or Services.'
                        : match($request_->status) {
                            'pending'     => 'Request received — Front Desk is reviewing and dispatching the right team.',
                            'assigned'    => 'A team member has been assigned and will head to Room ' . $room->room_number . ' shortly.',
                            'in_progress' => 'Our team is actively working on your request right now.',
                            'resolved', 'closed' => 'Completed! Please rate our service below or message Front Desk if you need anything else.',
                            default       => 'Live updates will appear here automatically.',
                        };
                @endphp
                @if(!$isEventReq)
                <div id="liveReqHintBox" class="px-3.5 py-2.5 rounded-xl bg-white/[0.03] border border-[color:var(--mp-hairline)] text-xs text-[#C8C2B5] flex items-start gap-2 leading-relaxed">
                    <i class="bi bi-info-circle text-[color:var(--mp-gold)] mt-0.5 shrink-0"></i>
                    <span id="liveReqHintText">{{ $reqNextStepHint }}</span>
                </div>
                @endif

                @if($isEventReq)
                <div id="liveEventHoldNotice" class="mp-note {{ in_array($request_->status, ['resolved', 'closed'], true) ? 'hidden' : '' }}">
                    <i class="bi bi-building-check text-[color:var(--mp-gold)] text-sm mt-0.5 shrink-0"></i>
                    <p class="text-[11.5px] text-[#C8C2B5] leading-relaxed">
                        <strong class="text-[color:var(--mp-gold-bright)]">Visit Front Office (Ground Floor Lobby):</strong>
                        Your event date is logged as a tentative hold only. Kindly proceed to the Front Desk or reply in chat below to arrange your in-person appointment &amp; hall viewing.
                    </p>
                </div>
                @endif

                {{-- Clean Request Details & Assigned Team (No internal staff jargon) --}}
                <div class="pt-3 border-t border-[color:var(--mp-hairline)] space-y-2.5">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-[11px] font-semibold uppercase tracking-wider text-[#8C94A4]">Request Details</span>
                        <span id="liveRequestDept" class="text-[11px] text-[#98A0AE] inline-flex items-center gap-1 {{ !empty($request_->department) ? '' : 'hidden' }}">
                            <i class="bi bi-people text-[color:var(--mp-gold)]"></i>
                            <span id="liveRequestDeptText">{{ $request_->department ?? '' }}</span>
                        </span>
                    </div>
                    <p class="text-[13px] text-[#E7E2D7] leading-relaxed m-0">{{ $request_->description }}</p>

                    @if(!empty($request_->photo_path))
                    <div class="pt-2">
                        <a href="{{ asset($request_->photo_path) }}" target="_blank" class="block rounded-xl overflow-hidden border border-[color:var(--mp-hairline-md)] max-h-48 group relative">
                            <img src="{{ asset($request_->photo_path) }}" alt="Attached photo" class="w-full max-h-48 object-cover group-hover:scale-[1.02] transition-transform duration-300">
                            <span class="mp-photo-badge absolute bottom-2 right-2 bg-[#080C14]/80 backdrop-blur-sm text-[11px] text-[#F6F1E7] px-2.5 py-1 rounded-lg border border-white/15">
                                <i class="bi bi-zoom-in mr-1"></i>View Photo
                            </span>
                        </a>
                    </div>
                    @endif
                </div>

                {{-- Quick Action Row: Message Front Desk + Optional Cancel --}}
                <div class="flex items-center gap-2 pt-1">
                    <button type="button" onclick="switchTrackTab('chat')"
                            class="mp-btn-ghost flex-1 !min-h-[40px] !py-2 !px-3 !text-xs">
                        <i class="bi bi-chat-dots"></i>
                        <span>Message Front Desk</span>
                    </button>
                    @if(in_array($request_->status, ['pending', 'assigned'], true))
                    <form id="cancelRequestForm" method="POST" action="{{ route('guest.requests.cancel', ['token' => $token, 'ref' => $request_->reference_number]) }}" class="shrink-0">
                        @csrf
                        <button type="button"
                                onclick="openGuestCancelModal('cancelRequestForm', 'Cancel This Request?', '{{ $request_->reference_number }}', 'This will close your request and stop staff dispatch. You can submit a new one anytime.', 'Cancel Request', 'Keep My Request')"
                                class="h-[40px] px-3.5 rounded-xl border border-red-400/30 bg-red-500/10 text-red-300 text-xs font-semibold hover:bg-red-500/20 transition cursor-pointer inline-flex items-center gap-1">
                            <i class="bi bi-x-circle"></i>
                            <span>Cancel</span>
                        </button>
                    </form>
                    @endif
                </div>

                {{-- Guest Satisfaction Rating (when resolved/non-cancelled closed; auto-revealed live) --}}
                <div id="liveReqRatingSection" class="p-3.5 rounded-xl bg-[#080C14]/85 border border-[color:var(--mp-line)] space-y-2.5 {{ (!$isCancelledReq && in_array($request_->status, ['resolved', 'closed'], true)) ? '' : 'hidden' }}">
                    @if(!empty($request_->guest_rating))
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-medium text-[#F6F1E7]">Your Rating</span>
                            <span class="text-[color:var(--mp-gold-bright)] text-xs tracking-wider">
                                @for($i = 1; $i <= 5; $i++)
                                    <i class="bi {{ $i <= $request_->guest_rating ? 'bi-star-fill' : 'bi-star' }}"></i>
                                @endfor
                                <span class="ml-1 text-[#C8C2B5]">({{ $request_->guest_rating }}/5)</span>
                            </span>
                        </div>
                        @if(!empty($request_->guest_feedback))
                            <p class="text-xs text-[#98A0AE] italic m-0">"{{ $request_->guest_feedback }}"</p>
                        @endif
                    @else
                        <div class="mp-label !mb-1">Rate Our Service</div>
                        <form method="POST" action="{{ route('guest.rate', $token) }}" class="space-y-2.5">
                            @csrf
                            <input type="hidden" name="type" value="request">
                            <input type="hidden" name="ref" value="{{ $request_->reference_number }}">
                            <div class="flex items-center gap-1.5">
                                @for($i = 1; $i <= 5; $i++)
                                <label class="cursor-pointer">
                                    <input type="radio" name="rating" value="{{ $i }}" class="sr-only peer" {{ $i === 5 ? 'checked' : '' }} required>
                                    <span class="inline-flex items-center justify-center w-8 h-8 rounded-lg border border-[color:var(--mp-hairline-md)] bg-white/[0.03] text-xs text-[#C8C2B5] peer-checked:bg-[rgba(201,162,74,0.2)] peer-checked:border-[color:var(--mp-gold)] peer-checked:text-[color:var(--mp-gold-bright)] transition">
                                        {{ $i }}★
                                    </span>
                                </label>
                                @endfor
                            </div>
                            <input type="text" name="feedback" maxlength="500" placeholder="Optional comment about our service..."
                                   class="w-full px-3 py-2 rounded-lg bg-[#0E1523] border border-[color:var(--mp-hairline-md)] text-xs text-[#F6F1E7] placeholder-[#6E7788] focus:outline-none focus:border-[color:var(--mp-gold)]">
                            <button type="submit" class="w-full py-2 rounded-lg text-xs font-semibold bg-[color:var(--mp-gold)] text-[#070B12] hover:opacity-95 transition">
                                Submit Rating
                            </button>
                        </form>
                    @endif
                </div>

            </div>

            {{-- 2. FOOD ORDER TRACKED DISPLAY --}}
            @elseif($order)
            <div id="trackedOrderCard" class="mp-surface p-5 space-y-5">

                <div class="flex items-start justify-between gap-3 pb-3.5 border-b border-[color:var(--mp-hairline)]">
                    <div class="flex items-center gap-3 min-w-0">
                        <span class="mp-icon !w-10 !h-10"><i class="bi {{ method_exists($order, 'isDineIn') && $order->isDineIn() ? 'bi-shop' : 'bi-cup-hot' }}"></i></span>
                        <div class="min-w-0">
                            <div class="font-serif font-semibold text-base text-[#F6F1E7] leading-tight">
                                {{ method_exists($order, 'isDineIn') && $order->isDineIn() ? 'Times Square Dine-In Pre-Order' : 'In-Room Dining Order' }}
                            </div>
                            <div class="text-[11px] font-mono text-[color:var(--mp-gold)] tracking-wider mt-0.5 truncate">
                                {{ $order->reference_number }}
                            </div>
                        </div>
                    </div>
                    <span id="liveOrderBadge" data-status="{{ $order->status }}"
                          class="mp-status-pill shrink-0 {{ $order->status === 'delivered' ? 'is-done' : '' }}">
                        {{ ucfirst($order->status) }}
                    </span>
                </div>

                {{-- Dining Mode & Payment Method Pills --}}
                @php
                    $isDineInOrder = method_exists($order, 'isDineIn') && $order->isDineIn();
                    $isPayDirectOrder = method_exists($order, 'isPayOnArrival') && $order->isPayOnArrival();
                @endphp
                <div class="flex flex-wrap items-center gap-2 text-[11px]">
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-white/[0.04] border border-[color:var(--mp-hairline-md)] text-[#E7E2D7]">
                        <i class="bi {{ $isDineInOrder ? 'bi-cup-hot' : 'bi-door-open' }} text-[color:var(--mp-gold-bright)]"></i>
                        {{ method_exists($order, 'getDiningModeLabelAttribute') ? $order->dining_mode_label : 'Room Delivery' }}
                    </span>
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg {{ $isPayDirectOrder ? 'bg-emerald-500/10 border border-emerald-500/30 text-emerald-300' : 'bg-[rgba(201,162,74,0.12)] border border-[color:var(--mp-line)] text-[color:var(--mp-gold-bright)]' }}">
                        <i class="bi {{ $isPayDirectOrder ? 'bi-cash-coin' : 'bi-receipt-cutoff' }}"></i>
                        {{ method_exists($order, 'getPaymentMethodLabelAttribute') ? $order->payment_method_label : 'Charge to Room (FO Check-Out)' }}
                    </span>
                    @if(!empty($order->scheduled_label))
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-sky-500/10 border border-sky-400/30 text-sky-300 font-medium">
                        <i class="bi bi-calendar2-check"></i>
                        Scheduled: {{ $order->scheduled_label }}
                    </span>
                    @endif
                </div>

                <div id="liveDineInReadyBanner" class="px-3.5 py-2.5 rounded-xl bg-[rgba(201,162,74,0.12)] border border-[color:var(--mp-line)] text-xs text-[#F6F1E7] flex items-start gap-2 {{ ($isDineInOrder && $order->status === 'ready') ? '' : 'hidden' }}">
                    <i class="bi bi-bell-fill text-[color:var(--mp-gold-bright)] mt-0.5 shrink-0"></i>
                    <span>Your meal is ready at <strong>Times Square Restaurant (Ground Floor)</strong>. Please head down anytime to be seated!</span>
                </div>

                @php
                    $orderSteps = [
                        'pending'   => ['label' => 'Sent',      'icon' => 'bi-receipt'],
                        'confirmed' => ['label' => 'Confirmed', 'icon' => 'bi-patch-check'],
                        'preparing' => ['label' => 'Cooking',   'icon' => 'bi-fire'],
                        'ready'     => ['label' => 'Ready',     'icon' => 'bi-bell'],
                        'delivered' => ['label' => $isDineInOrder ? 'Served' : 'Delivered', 'icon' => 'bi-check2-all'],
                    ];
                    $ordStatusOrder = ['pending', 'confirmed', 'preparing', 'ready', 'delivered'];
                    $ordIdx = array_search($order->status, $ordStatusOrder);
                    if ($ordIdx === false) $ordIdx = ($order->status === 'cancelled') ? -1 : 0;
                    $ordPct = ($ordIdx >= 0) ? ($ordIdx / (count($ordStatusOrder) - 1)) * 100 : 0;
                @endphp

                <div class="py-1 px-0.5">
                    <div class="relative grid grid-cols-5 items-start">
                        <div class="absolute left-[10%] right-[10%] top-3.5 h-[2px] bg-white/10"></div>
                        <div id="liveOrderProgressBar"
                             class="absolute left-[10%] top-3.5 h-[2px] transition-all duration-500"
                             style="width: calc(80% * {{ $ordPct / 100 }}); background: var(--mp-gold);"></div>

                        @foreach($orderSteps as $key => $step)
                        @php
                            $stepIdx = array_search($key, $ordStatusOrder);
                            $nodeClass = $stepIdx < $ordIdx ? 'completed' : ($stepIdx === $ordIdx ? 'current' : 'upcoming');
                        @endphp
                        <div class="tracker-step relative z-10 flex flex-col items-center text-center px-0.5" data-order-step="{{ $key }}">
                            <div class="step-node {{ $nodeClass }} w-7 h-7 rounded-full border flex items-center justify-center text-[11px] transition-all duration-300">
                                <i class="bi {{ $stepIdx < $ordIdx ? 'bi-check-lg' : $step['icon'] }}"></i>
                            </div>
                            <span class="text-[10.5px] leading-tight mt-1.5 {{ $stepIdx <= $ordIdx ? 'text-[#F6F1E7] font-medium' : 'text-[#6E7788]' }}">
                                {{ $step['label'] }}
                            </span>
                        </div>
                        @endforeach
                    </div>
                </div>

                @php
                    $orderNextStepHint = match($order->status) {
                        'pending'   => 'Order received — waiting for Times Square Kitchen to confirm (usually 2–3 mins).',
                        'confirmed' => 'Kitchen confirmed your order and queued it for our chefs.',
                        'preparing' => 'Our chefs are freshly cooking your dishes now (~15–20 mins).',
                        'ready'     => $isDineInOrder
                            ? 'Ready! Please head down to Times Square Restaurant (Ground Floor).'
                            : 'Ready and on the way to Room ' . $room->room_number . '!',
                        'delivered' => 'Delivered! We hope you enjoyed your meal from Times Square Restaurant.',
                        'cancelled' => 'This order was cancelled.',
                        default     => 'Live updates from Times Square Kitchen appear automatically.',
                    };
                @endphp
                <div id="liveOrderHintBox" class="px-3.5 py-2.5 rounded-xl bg-white/[0.03] border border-[color:var(--mp-hairline)] text-xs text-[#C8C2B5] flex items-start gap-2 leading-relaxed">
                    <i class="bi bi-clock-history text-[color:var(--mp-gold)] mt-0.5 shrink-0"></i>
                    <span id="liveOrderHintText">{{ $orderNextStepHint }}</span>
                </div>

                {{-- Order Items Breakdown --}}
                <div class="p-3.5 rounded-xl bg-[#080C14]/85 border border-[color:var(--mp-hairline)] space-y-2.5">
                    <div class="mp-label !mb-0">Order Summary</div>
                    @if(!empty($order->orderItems))
                    <div class="space-y-2 text-xs">
                        @foreach($order->orderItems as $item)
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-[#E7E2D7] min-w-0 truncate">
                                <strong class="text-[color:var(--mp-gold-bright)] mp-num mr-1">{{ $item->quantity }}&times;</strong>
                                {{ $item->foodItem->name ?? 'Dish' }}
                            </span>
                            <span class="text-[color:var(--mp-gold-bright)] font-medium mp-num shrink-0">₱{{ number_format($item->subtotal, 2) }}</span>
                        </div>
                        @endforeach
                    </div>
                    @endif
                    <div class="pt-2.5 border-t border-[color:var(--mp-hairline)] flex items-center justify-between text-xs">
                        <span class="font-semibold text-[#F6F1E7]">{{ $isPayDirectOrder ? 'Total to Pay' : 'Total Charged to Room' }}</span>
                        <span class="font-serif font-semibold text-[color:var(--mp-gold-bright)] text-base mp-num">₱{{ number_format($order->total_amount, 2) }}</span>
                    </div>
                </div>

                {{-- Quick Action Row: Help/Chat + Cancel (only while pending) --}}
                <div class="flex items-center gap-2 pt-0.5">
                    <button type="button" onclick="switchTrackTab('chat')"
                            class="mp-btn-ghost flex-1 !min-h-[40px] !py-2 !px-3 !text-xs">
                        <i class="bi bi-chat-dots"></i>
                        <span>Ask About Order</span>
                    </button>
                    @if($order->status === 'pending')
                    <form id="cancelOrderForm" method="POST" action="{{ route('guest.food.cancel', ['token' => $token, 'ref' => $order->reference_number]) }}" class="shrink-0">
                        @csrf
                        <button type="button"
                                onclick="openGuestCancelModal('cancelOrderForm', 'Cancel Pending Order?', '{{ $order->reference_number }}', 'This will remove your order from Times Square Kitchen. This action cannot be undone.', 'Cancel Order', 'Keep My Order')"
                                class="h-[40px] px-3.5 rounded-xl border border-red-400/30 bg-red-500/10 text-red-300 text-xs font-semibold hover:bg-red-500/20 transition cursor-pointer inline-flex items-center gap-1">
                            <i class="bi bi-x-circle"></i>
                            <span>Cancel</span>
                        </button>
                    </form>
                    @endif
                </div>

                {{-- Guest Manual Touch to Confirm Order Received (when Ready for Delivery / Dine-In) --}}
                <form id="confirmOrderReceivedCard" method="POST" action="{{ route('guest.food.received', ['token' => $token, 'ref' => $order->reference_number]) }}" class="{{ $order->status === 'ready' ? '' : 'hidden' }}">
                    @csrf
                    <button type="submit" class="w-full py-2.5 rounded-xl bg-[color:var(--mp-gold)] text-[#070B12] text-xs font-bold hover:opacity-95 transition">
                        <i class="bi bi-check2-circle mr-1"></i> {{ $isDineInOrder ? 'Confirm Seated & Served (Complete)' : 'Confirm Order Received (Complete)' }}
                    </button>
                </form>

                {{-- Guest Dining Rating (when delivered / completed; auto-revealed live) --}}
                <div id="liveOrdCompletedNotice" class="px-3 py-2 rounded-xl bg-emerald-500/10 border border-emerald-500/30 flex items-center justify-between text-xs text-emerald-300 {{ $order->status === 'delivered' ? '' : 'hidden' }}">
                    <span class="font-semibold"><i class="bi bi-patch-check-fill mr-1"></i> Order Completed &amp; Received</span>
                    <span class="text-[10px] uppercase tracking-wider opacity-80">Locked</span>
                </div>
                <div id="liveOrdRatingSection" class="p-3.5 rounded-xl bg-[#080C14]/85 border border-[color:var(--mp-line)] space-y-2.5 {{ $order->status === 'delivered' ? '' : 'hidden' }}">
                    @if(!empty($order->guest_rating))
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-medium text-[#F6F1E7]">Your Dining Rating</span>
                            <span class="text-[color:var(--mp-gold-bright)] text-xs tracking-wider">
                                @for($i = 1; $i <= 5; $i++)
                                    <i class="bi {{ $i <= $order->guest_rating ? 'bi-star-fill' : 'bi-star' }}"></i>
                                @endfor
                                <span class="ml-1 text-[#C8C2B5]">({{ $order->guest_rating }}/5)</span>
                            </span>
                        </div>
                        @if(!empty($order->guest_feedback))
                            <p class="text-xs text-[#98A0AE] italic m-0">"{{ $order->guest_feedback }}"</p>
                        @endif
                    @else
                        <div class="mp-label !mb-1">Rate Your Meal</div>
                        <form method="POST" action="{{ route('guest.rate', $token) }}" class="space-y-2.5">
                            @csrf
                            <input type="hidden" name="type" value="order">
                            <input type="hidden" name="ref" value="{{ $order->reference_number }}">
                            <div class="flex items-center gap-1.5">
                                @for($i = 1; $i <= 5; $i++)
                                <label class="cursor-pointer">
                                    <input type="radio" name="rating" value="{{ $i }}" class="sr-only peer" {{ $i === 5 ? 'checked' : '' }} required>
                                    <span class="inline-flex items-center justify-center w-8 h-8 rounded-lg border border-[color:var(--mp-hairline-md)] bg-white/[0.03] text-xs text-[#C8C2B5] peer-checked:bg-[rgba(201,162,74,0.2)] peer-checked:border-[color:var(--mp-gold)] peer-checked:text-[color:var(--mp-gold-bright)] transition">
                                        {{ $i }}★
                                    </span>
                                </label>
                                @endfor
                            </div>
                            <input type="text" name="feedback" maxlength="500" placeholder="Optional feedback for our kitchen..."
                                   class="w-full px-3 py-2 rounded-lg bg-[#0E1523] border border-[color:var(--mp-hairline-md)] text-xs text-[#F6F1E7] placeholder-[#6E7788] focus:outline-none focus:border-[color:var(--mp-gold)]">
                            <button type="submit" class="w-full py-2 rounded-lg text-xs font-semibold bg-[color:var(--mp-gold)] text-[#070B12] hover:opacity-95 transition">
                                Submit Rating
                            </button>
                        </form>
                    @endif
                </div>

            </div>
            @else
            <div class="mp-surface p-6 text-center space-y-3.5">
                <div class="mx-auto w-12 h-12 rounded-2xl bg-[rgba(201,162,74,0.1)] border border-[rgba(201,162,74,0.28)] flex items-center justify-center text-[color:var(--mp-gold-bright)] text-lg">
                    <i class="bi bi-search"></i>
                </div>
                <div class="space-y-1.5">
                    <div class="font-serif font-semibold text-base text-[#F6F1E7]">Reference Not Found</div>
                    <div>
                        <span class="mp-confirm-ref inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-mono font-medium tracking-wider bg-[rgba(201,162,74,0.12)] border border-[rgba(201,162,74,0.28)] text-[color:var(--mp-gold-bright)]">
                            #{{ $refNumber }}
                        </span>
                    </div>
                    <p class="text-xs text-[#8C94A4] max-w-[260px] mx-auto leading-relaxed">
                        We couldn't find an active order or request with that reference for Room {{ $room->room_number }}. It may have been cleared or belongs to another room.
                    </p>
                </div>
                <div class="pt-1 flex flex-col gap-2">
                    @if($totalHistoryCount > 0)
                    <a href="{{ route('guest.track', $token) }}" class="mp-btn w-full !min-h-[42px] !py-2 !text-xs no-underline">
                        <i class="bi bi-arrow-counterclockwise"></i>
                        <span>View Latest Room Activity</span>
                    </a>
                    @else
                    <a href="{{ route('guest.food', $token) }}" class="mp-btn w-full !min-h-[42px] !py-2 !text-xs no-underline">
                        <i class="bi bi-cup-hot"></i>
                        <span>Order In-Room Dining</span>
                    </a>
                    @endif
                    <div class="grid grid-cols-2 gap-2">
                        <a href="{{ route('guest.service', $token) }}" class="mp-btn-ghost !min-h-[38px] !px-3 !py-1.5 !text-xs no-underline">
                            <i class="bi bi-bell"></i>
                            <span>New Request</span>
                        </a>
                        <button type="button"
                                onclick="const f=document.getElementById('notFoundRefForm'); const inp=document.getElementById('notFoundRefInput'); if(f){f.classList.remove('hidden');} if(inp){inp.focus(); inp.select();}"
                                class="mp-btn-ghost !min-h-[38px] !px-3 !py-1.5 !text-xs cursor-pointer">
                            <i class="bi bi-search"></i>
                            <span>Try Another Ref</span>
                        </button>
                    </div>
                    <form id="notFoundRefForm" action="{{ route('guest.track', $token) }}" method="GET" class="hidden pt-2 flex gap-2">
                        <input type="text" id="notFoundRefInput" name="ref" placeholder="e.g. REQ-XXXXXX or ORD-XXXXXX"
                               class="mp-input flex-1 !py-2 !px-3 !text-xs uppercase font-mono" required>
                        <button type="submit" class="mp-btn !min-h-[36px] !px-3.5 !py-1.5 !text-xs">Find</button>
                    </form>
                </div>
            </div>
            @endif

        @else
            <div class="mp-surface p-6 text-center space-y-3.5">
                <div class="mx-auto w-12 h-12 rounded-2xl bg-[rgba(201,162,74,0.1)] border border-[rgba(201,162,74,0.28)] flex items-center justify-center text-[color:var(--mp-gold-bright)] text-lg">
                    <i class="bi bi-clock-history"></i>
                </div>
                <div class="space-y-1">
                    <div class="font-serif font-semibold text-base text-[#F6F1E7]">No Active Orders or Requests</div>
                    <p class="text-xs text-[#8C94A4] max-w-[250px] mx-auto leading-relaxed">
                        You don't have any active dining orders or service requests for Room {{ $room->room_number }} yet.
                    </p>
                </div>
                <div class="pt-1 grid grid-cols-2 gap-2">
                    <a href="{{ route('guest.food', $token) }}" class="mp-btn !min-h-[40px] !px-3 !py-2 !text-xs no-underline">
                        <i class="bi bi-cup-hot"></i>
                        <span>Order Dining</span>
                    </a>
                    <a href="{{ route('guest.service', $token) }}" class="mp-btn-ghost !min-h-[40px] !px-3 !py-2 !text-xs no-underline">
                        <i class="bi bi-bell"></i>
                        <span>New Request</span>
                    </a>
                </div>
            </div>
        @endif

        {{-- Optional Compact Suite Dining Bill on Dining Order Detail --}}
        @if(!empty($order) && !empty($stayFolio) && ($stayFolio['delivered_count'] > 0 || $stayFolio['active_count'] > 0))
        <details id="guestStayFolioCard" class="mp-cart-details rounded-2xl border border-[color:var(--mp-hairline-md)] bg-white/[0.02]">
            <summary class="mp-cart-details-summary flex items-center justify-between gap-2 px-4 py-3 cursor-pointer select-none list-none">
                <span class="flex items-center gap-2 text-xs font-semibold text-[#F6F1E7]">
                    <i class="bi bi-receipt-cutoff text-[color:var(--mp-gold)]"></i>
                    <span>Suite Dining Bill (Current Stay)</span>
                </span>
                <span class="flex items-center gap-1.5 text-xs font-serif font-semibold text-[color:var(--mp-gold-bright)] mp-num">
                    ₱{{ number_format($stayFolio['grand_total'], 2) }}
                    <i class="bi bi-chevron-down mp-details-chevron text-[10px] text-[#8C94A4] transition-transform"></i>
                </span>
            </summary>
            <div class="px-4 pb-3.5 pt-2 border-t border-[color:var(--mp-hairline)] space-y-1 text-xs">
                <div class="flex items-center justify-between text-[#98A0AE]">
                    <span>Charged to Room Subtotal</span>
                    <span class="mp-num text-[#E7E2D7]">₱{{ number_format($stayFolio['subtotal'], 2) }}</span>
                </div>
                <div class="flex items-center justify-between text-[#98A0AE]">
                    <span>Service Charge (10%)</span>
                    <span class="mp-num text-[#E7E2D7]">₱{{ number_format($stayFolio['service_charge'], 2) }}</span>
                </div>
                <div class="flex items-center justify-between pt-1.5 border-t border-[color:var(--mp-hairline)] font-semibold text-[#F6F1E7]">
                    <span>Balance Due at FO Check-Out</span>
                    <span class="mp-num text-[color:var(--mp-gold-bright)]">₱{{ number_format($stayFolio['grand_total'], 2) }}</span>
                </div>
                @if(($stayFolio['paid_direct_count'] ?? 0) > 0)
                <div class="flex items-center justify-between pt-1 text-[11px] text-emerald-300/90">
                    <span>Paid on Delivery / Cashier ({{ $stayFolio['paid_direct_count'] }})</span>
                    <span class="mp-num">₱{{ number_format($stayFolio['paid_direct_total'] ?? 0, 2) }}</span>
                </div>
                @endif
            </div>
        </details>
        @endif

        </div>{{-- /trackPanel-status --}}

        {{-- DETAIL TAB 2: FRONT DESK CHAT (Strictly for THIS Order / Request) --}}
        <div id="trackPanel-chat" class="space-y-4 {{ $defaultDetailTab === 'chat' ? '' : 'hidden' }}">
        <div id="guestChatCard" class="mp-surface p-4 space-y-3">
            <div class="flex items-center justify-between gap-2 pb-2.5 border-b border-[color:var(--mp-hairline)]">
                <div class="flex items-center gap-2.5 min-w-0">
                    <span class="mp-icon !w-9 !h-9 !text-sm shrink-0"><i class="bi bi-chat-dots"></i></span>
                    <div class="min-w-0">
                        <h3 class="font-serif font-semibold text-sm text-[#F6F1E7] leading-tight">Front Desk Chat</h3>
                        <p class="text-[11px] text-[#8C94A4] mt-0.5 truncate">
                            Direct message with staff
                            @if(!empty($chatTarget?->reference_number))
                                &middot; <span id="chatTicketRefBadge" class="font-mono text-[color:var(--mp-gold-bright)]">#{{ $chatTarget->reference_number }}</span>
                            @else
                                &middot; <span id="chatTicketRefBadge" class="text-[color:var(--mp-gold-bright)]">Room {{ $room->room_number ?? '201' }}</span>
                            @endif
                        </p>
                    </div>
                </div>
            </div>

            {{-- Chat Messages Thread --}}
            <div id="guestChatThread" class="p-3 rounded-xl bg-[#080C14]/90 border border-[color:var(--mp-hairline)] max-h-64 min-h-[150px] overflow-y-auto space-y-2.5 no-scrollbar">
                @if(count($chatMessages) > 0)
                    @foreach($chatMessages as $msg)
                    @php
                        $isGuestMsg = $msg->sender_type === 'guest';
                        $isAiBotMsg = !$isGuestMsg && (str_contains($msg->sender_name ?? '', 'AI') || str_contains($msg->sender_name ?? '', 'Auto-Reply'));
                        $senderLabel = $isGuestMsg ? 'You' : ($isAiBotMsg ? 'Front Desk (Auto-Reply)' : ($msg->sender_name ?? 'Front Desk'));
                    @endphp
                    <div class="chat-msg-row flex flex-col {{ $isGuestMsg ? 'items-end' : 'items-start' }}" data-msg-id="{{ $msg->id }}">
                        <span class="text-[10.5px] {{ $isAiBotMsg ? 'text-[color:var(--mp-gold-bright)] font-medium' : 'text-[#7D8696]' }} mb-1 px-0.5">
                            {{ $senderLabel }} &middot; {{ $msg->formatted_time ?? ($msg->created_at ? $msg->created_at->diffForHumans(null, true) : 'Now') }}
                        </span>
                        <div class="px-3.5 py-2.5 rounded-2xl max-w-[85%] text-xs leading-relaxed {{ $isGuestMsg ? 'bg-[rgba(201,162,74,0.16)] border border-[color:var(--mp-line-strong)] text-[#F6F1E7] rounded-br-sm' : ($isAiBotMsg ? 'bg-[#11192A] border border-[color:var(--mp-line)] text-[#E7E2D7] rounded-bl-sm' : 'bg-[#141D2E] border border-[color:var(--mp-hairline-md)] text-[#E7E2D7] rounded-bl-sm') }}">
                            {{ $msg->message }}
                        </div>
                    </div>
                    @endforeach
                @else
                    <div id="emptyChatPlaceholder" class="text-center py-6 space-y-1">
                        <div class="text-xs font-medium text-[#C8C2B5]">Room {{ $room->room_number ?? '201' }} Direct Line</div>
                        <div class="text-[11.5px] text-[#7D8696]">Send a message below to reach our Front Desk team anytime.</div>
                    </div>
                @endif
            </div>

            {{-- Clean Quick Reply Chips --}}
            <div id="guestQuickChips" class="flex flex-wrap gap-1.5">
                <button type="button" onclick="insertGuestPrompt('Any update on this please?')" class="mp-chip !text-[11px] !py-1 !px-2.5">
                    <i class="bi bi-clock"></i> Any update?
                </button>
                <button type="button" onclick="insertGuestPrompt('I am currently inside the room.')" class="mp-chip !text-[11px] !py-1 !px-2.5">
                    <i class="bi bi-door-open"></i> I'm in the room
                </button>
                <button type="button" onclick="insertGuestPrompt('Thank you so much!')" class="mp-chip !text-[11px] !py-1 !px-2.5">
                    <i class="bi bi-check2"></i> Thank you
                </button>
            </div>

            {{-- Chat Message Input Form --}}
            <form id="guestChatForm" onsubmit="handleSendGuestMessage(event)" class="flex gap-2">
                <input type="text" id="guestMessageInput" placeholder="Write a message to Front Desk..."
                       class="mp-input flex-1 !py-2.5 !text-xs">
                <button type="submit" id="guestSendBtn" aria-label="Send message"
                        class="mp-btn !min-h-[40px] !px-4 !py-2 !text-xs shrink-0">
                    <i class="bi bi-send"></i>
                </button>
            </form>
        </div>
        </div>{{-- /trackPanel-chat --}}

        @endif{{-- /$isDetailView --}}

    </div>

    {{-- 2. Fixed Bottom Navigation Bar --}}
    @include('guest.partials.bottom-nav', ['active' => 'track'])

    {{-- Refined Madison Park Confirmation Modal --}}
    <div id="guestCancelModal" role="dialog" aria-modal="true" aria-labelledby="guestCancelTitle"
         class="hidden fixed inset-0 z-[9998] flex items-center justify-center p-5 bg-black/75 backdrop-blur-md transition-opacity duration-200"
         onclick="if(event.target === this) closeGuestCancelModal()">
        <div id="guestCancelDialog"
             class="mp-confirm-dialog relative w-full max-w-[336px] rounded-[24px] bg-[#0B111D] border border-[color:var(--mp-line-strong)] shadow-[0_28px_70px_rgba(0,0,0,0.88)] p-6 text-center transition-transform duration-200 scale-95">
            <button type="button" onclick="closeGuestCancelModal()" aria-label="Close"
                    class="mp-confirm-close absolute top-3.5 right-3.5 w-8 h-8 rounded-full bg-white/[0.04] border border-[color:var(--mp-hairline-md)] text-[#8C94A4] hover:text-white flex items-center justify-center text-xs cursor-pointer transition-colors">
                <i class="bi bi-x-lg"></i>
            </button>

            <div class="w-12 h-12 mx-auto rounded-2xl bg-[rgba(220,38,38,0.1)] border border-[rgba(248,113,113,0.28)] text-red-400 flex items-center justify-center text-xl mb-3.5">
                <i class="bi bi-exclamation-triangle"></i>
            </div>

            <h3 id="guestCancelTitle" class="font-serif text-[1.15rem] font-semibold text-[#F6F1E7] leading-snug">
                Cancel Pending Order?
            </h3>

            <div class="mt-2 mb-2.5 flex justify-center">
                <span id="guestCancelRef" class="mp-confirm-ref inline-flex items-center px-2.5 py-0.5 rounded-full font-mono text-[11px] tracking-wider bg-[rgba(201,162,74,0.1)] border border-[color:var(--mp-line)] text-[color:var(--mp-gold-bright)]"></span>
            </div>

            <p id="guestCancelBody" class="text-[12.5px] text-[#98A0AE] leading-relaxed max-w-[270px] mx-auto"></p>

            <div class="mt-5 space-y-2">
                <button type="button" id="guestCancelConfirmBtn" onclick="confirmGuestCancelAction()"
                        class="w-full min-h-[44px] py-2.5 px-4 rounded-xl text-[13px] font-semibold text-white transition-all cursor-pointer inline-flex items-center justify-center gap-2 active:scale-[0.985]"
                        style="background:#B91C1C; border:1px solid rgba(248,113,113,0.35); box-shadow:inset 0 1px 0 rgba(255,255,255,0.14);">
                    <i class="bi bi-x-circle text-sm"></i>
                    <span id="guestCancelConfirmLabel">Cancel Order</span>
                </button>
                <button type="button" onclick="closeGuestCancelModal()"
                        class="mp-btn-ghost w-full !min-h-[42px] !py-2 !px-4 !text-[13px]">
                    <span id="guestCancelKeepLabel">Keep My Order</span>
                </button>
            </div>
        </div>
    </div>

</div>

<script>
let __pendingGuestCancelFormId = null;
function openGuestCancelModal(formId, title, refCode, body, confirmLabel, keepLabel) {
    __pendingGuestCancelFormId = formId;
    const modal = document.getElementById('guestCancelModal');
    const dialog = document.getElementById('guestCancelDialog');
    document.getElementById('guestCancelTitle').textContent = title;
    const refEl = document.getElementById('guestCancelRef');
    if (refEl) {
        refEl.textContent = refCode || '';
        refEl.parentElement.style.display = refCode ? 'flex' : 'none';
    }
    document.getElementById('guestCancelBody').textContent = body;
    document.getElementById('guestCancelConfirmLabel').textContent = confirmLabel || 'Cancel';
    const keepEl = document.getElementById('guestCancelKeepLabel');
    if (keepEl) keepEl.textContent = keepLabel || 'Keep It';
    const btn = document.getElementById('guestCancelConfirmBtn');
    if (btn) btn.disabled = false;
    modal.classList.remove('hidden');
    requestAnimationFrame(() => {
        if (dialog) dialog.classList.remove('scale-95');
    });
}
function closeGuestCancelModal() {
    __pendingGuestCancelFormId = null;
    const modal = document.getElementById('guestCancelModal');
    const dialog = document.getElementById('guestCancelDialog');
    if (dialog) dialog.classList.add('scale-95');
    if (modal) modal.classList.add('hidden');
}
function confirmGuestCancelAction() {
    if (!__pendingGuestCancelFormId) return;
    const form = document.getElementById(__pendingGuestCancelFormId);
    const btn = document.getElementById('guestCancelConfirmBtn');
    if (btn) {
        btn.disabled = true;
        document.getElementById('guestCancelConfirmLabel').textContent = 'Cancelling...';
    }
    if (form) form.submit();
}
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') closeGuestCancelModal();
});
</script>

@push('scripts')
<script>
window.disableLayoutPolling = true;

function switchListTab(tabName) {
    ['active', 'completed'].forEach(t => {
        const panel = document.getElementById('listPanel-' + t);
        const btn = document.getElementById('listTabBtn-' + t);
        if (panel) panel.classList.toggle('hidden', t !== tabName);
        if (btn) btn.classList.toggle('is-active', t === tabName);
    });
}

function switchTrackTab(tabName) {
    ['status', 'chat'].forEach(t => {
        const panel = document.getElementById('trackPanel-' + t);
        const btn = document.getElementById('tabBtn-' + t);
        if (panel) panel.classList.toggle('hidden', t !== tabName);
        if (btn) btn.classList.toggle('is-active', t === tabName);
    });
    if (tabName === 'chat') {
        pollGuestTicketMessages();
        const thread = document.getElementById('guestChatThread');
        if (thread) requestAnimationFrame(() => { thread.scrollTop = thread.scrollHeight; });
    }
}

let lastUpdatedHash = null;
let isTrackPollInFlight = false;
let isSendingGuestMsg = false;
let activeTrackRef = "{{ $refNumber }}";
let activeChatRef = "{{ $chatRef }}";
const guestPollEndpoint = "{{ route('guest.poll', $token) }}";

const knownMessageIds = new Set([
    @if(count($chatMessages) > 0)
        @foreach($chatMessages as $m)
            "{{ $m->id }}",
        @endforeach
    @endif
]);

function hasKnownMsgId(id) {
    if (id === undefined || id === null) return false;
    return knownMessageIds.has(String(id)) || knownMessageIds.has(Number(id));
}

function addKnownMsgId(id) {
    if (id === undefined || id === null) return;
    knownMessageIds.add(String(id));
}

function syncIncomingChatMessages(messages) {
    if (!Array.isArray(messages)) return;
    const thread = document.getElementById('guestChatThread');
    if (thread && messages.length === 0 && knownMessageIds.size > 0 && !isSendingGuestMsg) {
        thread.innerHTML = `
            <div id="emptyChatPlaceholder" class="text-center py-6 text-xs text-[#7D8696]">
                Send a message to coordinate directly with hotel staff.
            </div>
        `;
        knownMessageIds.clear();
        return;
    }

    const orderedMessages = [...messages].sort((a, b) => Number(a.id || 0) - Number(b.id || 0));
    orderedMessages.forEach(msg => {
        if (!hasKnownMsgId(msg.id)) {
            addKnownMsgId(msg.id);
            appendMessageToGuestThread(msg);
            if (msg.sender_type === 'staff') {
                playChatChime();
            }
        }
    });
}

function pollGuestStatus() {
    if (document.hidden) return;
    if (isTrackPollInFlight || isSendingGuestMsg) return;

    isTrackPollInFlight = true;

    const pollRef = activeTrackRef || (activeChatRef !== 'NEW' ? activeChatRef : '');
    let url = `${guestPollEndpoint}?ref=${encodeURIComponent(pollRef)}`;
    if (lastUpdatedHash) {
        url += `&last_updated=${encodeURIComponent(lastUpdatedHash)}`;
    }

    fetch(url, {
        headers: {
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
        }
    })
    .then(res => {
        if (!res.ok) throw new Error('HTTP ' + res.status);
        return res.json();
    })
    .then(data => {
        isTrackPollInFlight = false;
        if (!data || !data.success) return;
        if (data.changed === false) return;

        if (data.last_updated) {
            lastUpdatedHash = data.last_updated;
        }

        window.dispatchEvent(new CustomEvent('guestStatusUpdated', { detail: data }));

        if (data.tracked_item) {
            const item = data.tracked_item;

            if (item.type === 'request') {
                const badge = document.getElementById('liveRequestBadge');
                if (badge) {
                    badge.textContent = item.status_label;
                    badge.setAttribute('data-status', item.status);
                    badge.classList.toggle('is-done', !!item.is_resolved);
                }

                const bar = document.getElementById('liveRequestProgressBar');
                if (bar) {
                    bar.style.width = `calc(75% * ${(item.progress_pct || 0) / 100})`;
                }

                const statusSteps = ['pending', 'assigned', 'in_progress', 'resolved'];
                const reqIconMap = item.is_event
                    ? { pending: 'bi-inbox', assigned: 'bi-pin-angle', in_progress: 'bi-calendar2-check', resolved: 'bi-check-lg' }
                    : { pending: 'bi-inbox', assigned: 'bi-person-check', in_progress: 'bi-lightning-charge', resolved: 'bi-check-lg' };
                statusSteps.forEach((stepKey, idx) => {
                    const node = document.querySelector(`.tracker-step[data-step="${stepKey}"]`);
                    if (!node) return;
                    const iconEl = node.querySelector('.step-node');
                    iconEl.classList.remove('completed', 'current', 'upcoming');

                    if (item.step_index < 0) {
                        iconEl.classList.add('upcoming');
                        iconEl.innerHTML = `<i class="bi ${reqIconMap[stepKey]}"></i>`;
                    } else if (idx < item.step_index) {
                        iconEl.classList.add('completed');
                        iconEl.innerHTML = '<i class="bi bi-check-lg"></i>';
                    } else if (idx === item.step_index) {
                        iconEl.classList.add('current');
                        iconEl.innerHTML = `<i class="bi ${reqIconMap[stepKey]}"></i>`;
                    } else {
                        iconEl.classList.add('upcoming');
                        iconEl.innerHTML = `<i class="bi ${reqIconMap[stepKey]}"></i>`;
                    }
                    const labelSpan = node.querySelector('span');
                    if (labelSpan) {
                        const lit = item.step_index >= 0 && idx <= item.step_index;
                        labelSpan.classList.toggle('text-[#F6F1E7]', lit);
                        labelSpan.classList.toggle('font-medium', lit);
                        labelSpan.classList.toggle('text-[#6E7788]', !lit);
                    }
                });

                const deptEl = document.getElementById('liveRequestDept');
                const deptTxt = document.getElementById('liveRequestDeptText');
                if (deptEl && deptTxt && item.department) {
                    deptTxt.textContent = item.department;
                    deptEl.classList.remove('hidden');
                }
                const hintEl = document.getElementById('liveReqHintText');
                if (hintEl && item.next_step_hint) hintEl.textContent = item.next_step_hint;
                const holdEl = document.getElementById('liveEventHoldNotice');
                if (holdEl) holdEl.classList.toggle('hidden', !!item.is_terminal);
                const cancelReqForm = document.getElementById('cancelRequestForm');
                if (cancelReqForm) cancelReqForm.classList.toggle('hidden', !item.can_cancel);
                const reqRateSec = document.getElementById('liveReqRatingSection');
                if (reqRateSec) reqRateSec.classList.toggle('hidden', !item.is_resolved);
                const chatCntBadge = document.getElementById('detailDeskChatCount');
                if (chatCntBadge && typeof item.guest_chat_count === 'number') {
                    chatCntBadge.textContent = String(item.guest_chat_count);
                    chatCntBadge.classList.toggle('hidden', item.guest_chat_count <= 0);
                }

                if (Array.isArray(item.messages) && !isSendingGuestMsg) {
                    syncIncomingChatMessages(item.messages);
                }
            } else if (item.type === 'order') {
                const badge = document.getElementById('liveOrderBadge');
                if (badge) {
                    badge.textContent = item.status_label;
                    badge.setAttribute('data-status', item.status);
                    badge.classList.toggle('is-done', item.status === 'delivered' || item.status === 'cancelled');
                }

                const bar = document.getElementById('liveOrderProgressBar');
                if (bar) {
                    bar.style.width = `calc(80% * ${(item.progress_pct || 0) / 100})`;
                }

                const orderSteps = ['pending', 'confirmed', 'preparing', 'ready', 'delivered'];
                const ordIconMap = { pending: 'bi-receipt', confirmed: 'bi-patch-check', preparing: 'bi-fire', ready: 'bi-bell', delivered: 'bi-check2-all' };
                orderSteps.forEach((stepKey, idx) => {
                    const node = document.querySelector(`.tracker-step[data-order-step="${stepKey}"]`);
                    if (!node) return;
                    const iconEl = node.querySelector('.step-node');
                    iconEl.classList.remove('completed', 'current', 'upcoming');

                    if (item.step_index < 0) {
                        iconEl.classList.add('upcoming');
                        iconEl.innerHTML = `<i class="bi ${ordIconMap[stepKey]}"></i>`;
                    } else if (idx < item.step_index) {
                        iconEl.classList.add('completed');
                        iconEl.innerHTML = '<i class="bi bi-check-lg"></i>';
                    } else if (idx === item.step_index) {
                        iconEl.classList.add('current');
                        iconEl.innerHTML = `<i class="bi ${ordIconMap[stepKey]}"></i>`;
                    } else {
                        iconEl.classList.add('upcoming');
                        iconEl.innerHTML = `<i class="bi ${ordIconMap[stepKey]}"></i>`;
                    }

                    const labelSpan = node.querySelector('span');
                    if (labelSpan) {
                        const lit = item.step_index >= 0 && idx <= item.step_index;
                        labelSpan.classList.toggle('text-[#F6F1E7]', lit);
                        labelSpan.classList.toggle('font-medium', lit);
                        labelSpan.classList.toggle('text-[#6E7788]', !lit);
                    }
                });

                const dineBanner = document.getElementById('liveDineInReadyBanner');
                if (dineBanner) dineBanner.classList.toggle('hidden', !item.is_dine_in_ready);
                const ordHint = document.getElementById('liveOrderHintText');
                if (ordHint && item.next_step_hint) ordHint.textContent = item.next_step_hint;
                const cancelOrdForm = document.getElementById('cancelOrderForm');
                if (cancelOrdForm) cancelOrdForm.classList.toggle('hidden', !item.can_cancel);
                const confirmBtnForm = document.getElementById('confirmOrderReceivedCard');
                if (confirmBtnForm) confirmBtnForm.classList.toggle('hidden', !item.can_confirm_received);
                const doneNotice = document.getElementById('liveOrdCompletedNotice');
                if (doneNotice) doneNotice.classList.toggle('hidden', item.status !== 'delivered');
                const ordRateSec = document.getElementById('liveOrdRatingSection');
                if (ordRateSec) ordRateSec.classList.toggle('hidden', item.status !== 'delivered');
            }
        }

        if (data.live_notification && typeof showGuestToast === 'function') {
            showGuestToast(data.live_notification);
        }

        const activePanel = document.getElementById('listPanel-active');
        const completedPanel = document.getElementById('listPanel-completed');
        let movedAnyCard = false;

        function syncMasterCard(card, status, statusLabel, pct, isTerminal) {
            if (!card) return;
            const el = card.querySelector('.recent-status-badge');
            if (el) {
                el.textContent = statusLabel;
                el.classList.toggle('is-done', !!isTerminal);
            }
            const bar = card.querySelector('.track-mini-bar > span');
            if (bar && pct !== undefined) {
                bar.style.width = pct + '%';
            }
            if (isTerminal && activePanel && completedPanel && activePanel.contains(card)) {
                const miniBarRow = card.querySelector('.track-mini-bar')?.parentElement;
                if (miniBarRow) miniBarRow.classList.add('hidden');
                completedPanel.prepend(card);
                movedAnyCard = true;
            }
        }

        if (data.recent_requests) {
            const reqPctMap = { pending: 25, assigned: 50, in_progress: 75, resolved: 100, closed: 100 };
            data.recent_requests.forEach(r => {
                const safeRef = (window.CSS && typeof CSS.escape === 'function') ? CSS.escape(String(r.reference_number || '')) : String(r.reference_number || '').replace(/"/g, '\\"');
                const card = document.querySelector(`[data-recent-req="${safeRef}"]`);
                syncMasterCard(card, r.status, r.status_label, r.progress_pct ?? reqPctMap[r.status], r.is_terminal ?? ['resolved', 'closed'].includes(r.status));
            });
        }
        if (data.recent_orders) {
            const ordPctMap = { pending: 20, confirmed: 40, preparing: 65, ready: 85, delivered: 100, cancelled: 0 };
            data.recent_orders.forEach(o => {
                const safeRef = (window.CSS && typeof CSS.escape === 'function') ? CSS.escape(String(o.reference_number || '')) : String(o.reference_number || '').replace(/"/g, '\\"');
                const card = document.querySelector(`[data-recent-ord="${safeRef}"]`);
                syncMasterCard(card, o.status, o.status_label, o.progress_pct ?? ordPctMap[o.status], o.is_terminal ?? ['delivered', 'cancelled'].includes(o.status));
            });
        }

        if (activePanel && completedPanel) {
            const activeCards = activePanel.querySelectorAll('[data-recent-req], [data-recent-ord]').length;
            const completedCards = completedPanel.querySelectorAll('[data-recent-req], [data-recent-ord]').length;
            // If a brand-new ticket was submitted from another panel (e.g. Madi AI drawer) while viewing master list, reload to display it cleanly
            const hasNewUnrenderedActive = (data.recent_requests || []).some(r => !['resolved', 'closed'].includes(r.status) && !document.querySelector(`[data-recent-req="${(window.CSS && CSS.escape) ? CSS.escape(String(r.reference_number)) : r.reference_number}"]`))
                || (data.recent_orders || []).some(o => !['delivered', 'cancelled'].includes(o.status) && !document.querySelector(`[data-recent-ord="${(window.CSS && CSS.escape) ? CSS.escape(String(o.reference_number)) : o.reference_number}"]`));
            if (hasNewUnrenderedActive && !document.querySelector('.is-open, [role="dialog"]:not(.hidden)')) {
                window.location.reload();
                return;
            }
            const actCntEl = document.getElementById('listCount-active');
            const cmpCntEl = document.getElementById('listCount-completed');
            if (actCntEl) {
                actCntEl.textContent = String(data.active_count ?? activeCards);
                actCntEl.classList.toggle('hidden', (data.active_count ?? activeCards) <= 0);
            }
            if (cmpCntEl && movedAnyCard) {
                cmpCntEl.textContent = String(completedCards);
                cmpCntEl.classList.toggle('hidden', completedCards <= 0);
            }
            const emptyAct = document.getElementById('listEmpty-active');
            if (emptyAct) emptyAct.classList.toggle('hidden', activeCards > 0);
            const emptyCmp = document.getElementById('listEmpty-completed');
            if (emptyCmp) emptyCmp.classList.toggle('hidden', completedCards > 0);
        }

        const folioTotalEl = document.getElementById('guestStayFolioTotal');
        if (folioTotalEl && data.folio_total_formatted) {
            folioTotalEl.textContent = '₱' + data.folio_total_formatted;
        }
    })
    .catch(() => {
        isTrackPollInFlight = false;
    });
}

function getHighestKnownGuestMsgId() {
    let maxId = 0;
    if (typeof knownMessageIds !== 'undefined') {
        knownMessageIds.forEach(id => {
            const n = Number(id);
            if (Number.isFinite(n) && n > maxId) maxId = n;
        });
    }
    return maxId;
}

let isGuestMsgPollInFlight = false;
function pollGuestTicketMessages() {
    if (document.hidden || isSendingGuestMsg || isGuestMsgPollInFlight) return;
    // Only poll dedicated chat endpoint while Desk Chat tab or collapsible Master-List chat is open
    const chatPanel = document.getElementById('trackPanel-chat');
    const listDetails = document.getElementById('listDeskChatToggle');
    if (chatPanel) {
        if (chatPanel.classList.contains('hidden')) return;
    } else if (listDetails) {
        if (!listDetails.open) return;
    } else {
        return;
    }

    const baseUrl = getGuestMessageStoreUrl();
    if (!baseUrl) return;
    const maxId = getHighestKnownGuestMsgId();
    const url = maxId > 0 ? `${baseUrl}?since_id=${maxId}` : baseUrl;

    isGuestMsgPollInFlight = true;
    fetch(url, {
        headers: {
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
        }
    })
    .then(r => r.json())
    .then(data => {
        isGuestMsgPollInFlight = false;
        if (!data || !data.success || isSendingGuestMsg) return;
        if (data.reference_number && data.reference_number.startsWith('REQ-')) {
            activeChatRef = data.reference_number;
            const refBadge = document.getElementById('chatTicketRefBadge');
            if (refBadge) refBadge.textContent = data.reference_number;
        }
        if (Array.isArray(data.messages)) {
            syncIncomingChatMessages(data.messages);
        }
    })
    .catch(() => {
        isGuestMsgPollInFlight = false;
    });
}

setInterval(pollGuestStatus, 6500);
setInterval(pollGuestTicketMessages, 4000);
document.addEventListener('visibilitychange', () => {
    if (!document.hidden) {
        pollGuestStatus();
        pollGuestTicketMessages();
    }
});
document.addEventListener('DOMContentLoaded', scrollChatToBottom);

function getGuestMessageStoreUrl() {
    const ref = activeChatRef || activeTrackRef || 'NEW';
    return `{{ url('/guest/' . $token . '/requests') }}/${encodeURIComponent(ref)}/messages`;
}

function playChatChime() {
    try {
        const ctx = window.__getGuestLinkAudioCtx ? window.__getGuestLinkAudioCtx() : null;
        if (!ctx) return;
        const osc = ctx.createOscillator();
        const gain = ctx.createGain();
        osc.type = 'sine';
        osc.frequency.setValueAtTime(587.33, ctx.currentTime);
        osc.frequency.exponentialRampToValueAtTime(880, ctx.currentTime + 0.12);
        gain.gain.setValueAtTime(0.15, ctx.currentTime);
        gain.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + 0.3);
        osc.connect(gain);
        gain.connect(ctx.destination);
        osc.start();
        osc.stop(ctx.currentTime + 0.3);
    } catch(e) {}
}

function insertGuestPrompt(txt) {
    const input = document.getElementById('guestMessageInput');
    if (input) {
        input.value = txt;
        input.focus();
    }
}

function scrollChatToBottom() {
    const thread = document.getElementById('guestChatThread');
    if (thread) thread.scrollTop = thread.scrollHeight;
}

function appendMessageToGuestThread(msg, isSelf = false) {
    const thread = document.getElementById('guestChatThread');
    if (!thread) return;

    if (msg.id && thread.querySelector(`[data-msg-id="${msg.id}"]`)) return;

    const placeholder = document.getElementById('emptyChatPlaceholder');
    if (placeholder) placeholder.remove();

    const row = document.createElement('div');
    const isAi = (msg.sender_name && (msg.sender_name.includes('AI') || msg.sender_name.includes('Auto-Reply')));

    if (msg.sender_type === 'guest' || isSelf) {
        row.className = 'chat-msg-row flex flex-col items-end';
        row.setAttribute('data-msg-id', msg.id || ('tmp_' + Date.now()));
        row.innerHTML = `
            <span class="text-[11px] text-[#7D8696] mb-1 px-0.5">You &middot; ${escapeHtml(msg.formatted_time || msg.time_ago || 'Now')}</span>
            <div class="px-3.5 py-2.5 rounded-2xl rounded-br-sm max-w-[85%] text-xs leading-relaxed bg-[rgba(201,162,74,0.16)] border border-[color:var(--mp-line-strong)] text-[#F6F1E7] break-words">
                ${escapeHtml(msg.message)}
            </div>
        `;
    } else {
        row.className = 'chat-msg-row flex flex-col items-start';
        row.setAttribute('data-msg-id', msg.id);
        row.innerHTML = `
            <span class="text-[11px] ${isAi ? 'text-[color:var(--mp-gold-bright)] font-medium' : 'text-[#7D8696]'} mb-1 px-0.5">${escapeHtml(msg.sender_name || 'Front Desk')} &middot; ${escapeHtml(msg.formatted_time || msg.time_ago || 'Now')}</span>
            <div class="px-3.5 py-2.5 rounded-2xl rounded-bl-sm max-w-[85%] text-xs leading-relaxed ${isAi ? 'bg-[#11192A] border border-[color:var(--mp-line)]' : 'bg-[#141D2E] border border-[color:var(--mp-hairline-md)]'} text-[#E7E2D7] break-words">
                ${escapeHtml(msg.message)}
            </div>
        `;
    }
    thread.appendChild(row);
    scrollChatToBottom();
}

function handleSendGuestMessage(e) {
    if (e) e.preventDefault();
    const input = document.getElementById('guestMessageInput');
    const btn = document.getElementById('guestSendBtn');
    if (!input || !input.value.trim()) return;

    const targetUrl = getGuestMessageStoreUrl();
    if (!targetUrl) return;

    const text = input.value.trim();
    input.value = '';
    btn.disabled = true;
    isSendingGuestMsg = true;

    const tempId = 'temp_' + Date.now();
    appendMessageToGuestThread({
        id: tempId,
        sender_type: 'guest',
        message: text,
        time_ago: 'Just now'
    }, true);

    fetch(targetUrl, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': '{{ csrf_token() }}',
            'X-Requested-With': 'XMLHttpRequest'
        },
        body: JSON.stringify({ message: text })
    })
    .then(async res => {
        btn.disabled = false;
        isSendingGuestMsg = false;
        const data = await res.json().catch(() => null);
        if (res.ok && data && data.success && data.message) {
            if (data.reference_number && data.reference_number.startsWith('REQ-')) {
                activeChatRef = data.reference_number;
                if (!activeTrackRef) activeTrackRef = data.reference_number;
                const refBadge = document.getElementById('chatTicketRefBadge');
                if (refBadge) refBadge.textContent = data.reference_number;
            }
            addKnownMsgId(data.message.id);
            const tempEl = document.querySelector(`[data-msg-id="${tempId}"]`);
            if (tempEl) tempEl.setAttribute('data-msg-id', data.message.id);
            if (data.bot_reply) {
                addKnownMsgId(data.bot_reply.id);
                appendMessageToGuestThread(data.bot_reply);
                playChatChime();
            }
        } else {
            const tempEl = document.querySelector(`[data-msg-id="${tempId}"]`);
            if (tempEl) {
                const bubble = tempEl.querySelector('div');
                if (bubble) {
                    bubble.classList.add('border-rose-500', 'bg-rose-500/20');
                    bubble.innerHTML += `<div class="text-[11px] text-rose-400 font-medium mt-1">Not delivered (${escapeHtml(data?.error || data?.message || 'Error')})</div>`;
                }
            }
        }
    })
    .catch(() => {
        btn.disabled = false;
        isSendingGuestMsg = false;
        const tempEl = document.querySelector(`[data-msg-id="${tempId}"]`);
        if (tempEl) {
            const bubble = tempEl.querySelector('div');
            if (bubble) {
                bubble.classList.add('border-rose-500', 'bg-rose-500/20');
                bubble.innerHTML += `<div class="text-[11px] text-rose-300 font-medium mt-1">Network error</div>`;
            }
        }
    });
}
</script>
@endpush
@endsection
