{{-- File: guestlink/resources/views/guest/landing.blade.php --}}
@extends('layouts.guest')
@section('title', 'Welcome')
@push('styles')
<link rel="preload" as="image" href="{{ asset('images/hotel/madison-entrance-night2-wide.jpg') }}">
@endpush

@section('content')
@php
    $hour = (int) now()->format('G');
    $greeting = $hour < 12 ? 'Good morning' : ($hour < 18 ? 'Good afternoon' : 'Good evening');

    // Only the 2 primary guest actions on Home (Ask Madi & Track live in the bottom nav bar)
    $primaryActions = [
        [
            'route' => 'guest.food',
            'icon'  => 'bi-cup-hot',
            'title' => 'In-Room Dining',
            'desc'  => 'Order meals & drinks from Times Square',
        ],
        [
            'route' => 'guest.service',
            'icon'  => 'bi-bell',
            'title' => 'Guest Services',
            'desc'  => 'Towels, housekeeping & room repairs',
        ],
    ];

    // Check if the guest has any active order or request to surface a single smart live-status banner
    $activeOrder = null;
    $activeReq   = null;
    $activeCount = 0;
    try {
        if ($room instanceof \App\Models\Room) {
            $stayStart = $room->checked_in_at;
            $activeOrder = \App\Models\FoodOrder::where('room_id', $room->id)
                ->when($stayStart, fn($q) => $q->where('created_at', '>=', $stayStart))
                ->whereNotIn('status', ['delivered', 'cancelled'])
                ->latest()
                ->first();
            $activeReq = \App\Models\ServiceRequest::where('room_id', $room->id)
                ->when($stayStart, fn($q) => $q->where('created_at', '>=', $stayStart))
                ->whereNotIn('status', ['resolved', 'closed'])
                ->latest()
                ->first();
            $activeCount =
                \App\Models\FoodOrder::where('room_id', $room->id)
                    ->when($stayStart, fn($q) => $q->where('created_at', '>=', $stayStart))
                    ->whereNotIn('status', ['delivered', 'cancelled'])
                    ->count()
                + \App\Models\ServiceRequest::where('room_id', $room->id)
                    ->when($stayStart, fn($q) => $q->where('created_at', '>=', $stayStart))
                    ->whereNotIn('status', ['resolved', 'closed'])
                    ->count();
        }
    } catch (\Throwable $e) {
        $activeOrder = null;
        $activeReq   = null;
    }

    $liveHighlight = null;
    if ($activeOrder && (!$activeReq || $activeOrder->created_at >= $activeReq->created_at)) {
        $liveHighlight = [
            'icon'   => 'bi-cup-hot',
            'title'  => $activeOrder->isDineIn() ? 'Times Square Pre-Order' : 'In-Room Dining Order',
            'status' => ucfirst($activeOrder->status),
            'url'    => route('guest.track', ['token' => $token, 'ref' => $activeOrder->reference_number]),
        ];
    } elseif ($activeReq) {
        $liveHighlight = [
            'icon'   => $activeReq->type === 'maintenance' ? 'bi-wrench-adjustable' : 'bi-bell',
            'title'  => $activeReq->type === 'maintenance' ? 'Room Repair Request' : 'Guest Service Request',
            'status' => str_replace('_', ' ', ucfirst($activeReq->status)),
            'url'    => route('guest.track', ['token' => $token, 'ref' => $activeReq->reference_number]),
        ];
    }
@endphp

<div class="mp-shell pb-32 antialiased">

    {{-- Shared Sticky Frosted Header --}}
    @include('guest.partials.header', ['subtitle' => 'Hotel & Residences'])

    <div class="px-4 pt-4 space-y-5">

        {{-- Clean Welcome Hero --}}
        <section class="mp-page-hero mp-landing-hero min-h-[210px] flex flex-col justify-between p-5"
                 style="background-image: linear-gradient(180deg, rgba(8,12,20,.28) 0%, rgba(8,12,20,.74) 58%, #080C14 100%), url('{{ asset('images/hotel/madison-entrance-night2-wide.jpg') }}?v=2'); background-position: center 22%; background-size: cover;">
            <div class="flex items-center justify-between gap-2">
                <span class="mp-photo-badge inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-[#080C14]/75 backdrop-blur-md border border-[color:var(--mp-line)] text-[11px] font-medium tracking-wider uppercase text-[#F4DC8B]">
                    {{ $room->room_type ?? 'Executive Suite' }} &middot; Floor {{ $room->floor ?? 1 }}
                </span>
                <span class="inline-flex items-center gap-1.5 text-[11px] text-emerald-300 bg-[#080C14]/70 backdrop-blur-md px-2.5 py-1 rounded-full border border-emerald-500/25">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
                    Desk Open
                </span>
            </div>

            <div class="pt-8">
                <p class="mp-eyebrow mb-1">{{ $greeting }}</p>
                <h1 class="font-serif text-[1.6rem] font-semibold text-[#F6F1E7] leading-[1.15]">
                    Welcome to Room {{ $room->room_number }}
                </h1>
                <p class="text-[12.5px] text-[#C8C2B5] leading-relaxed mt-1.5 max-w-[34ch]">
                    Order dining or request room services anytime.
                </p>
            </div>
        </section>

        {{-- Optional Hotel Announcement Banner (controlled from Admin Overview) --}}
        @php $hotelNotice = trim((string) \Illuminate\Support\Facades\Cache::get('guestlink_guest_notice', '')); @endphp
        @if($hotelNotice !== '')
        <section class="mp-surface px-4 py-3 flex items-start gap-3 border-[color:var(--mp-line-strong)]" role="status" aria-label="Hotel Announcement">
            <i class="bi bi-megaphone text-[color:var(--mp-gold-bright)] text-base shrink-0 mt-0.5" aria-hidden="true"></i>
            <div class="min-w-0">
                <p class="text-[10px] font-bold uppercase tracking-[0.14em] text-[color:var(--mp-gold-bright)] mb-0.5">Hotel Notice</p>
                <p class="text-[12.5px] leading-snug text-[#F6F1E7]">{{ $hotelNotice }}</p>
            </div>
        </section>
        @endif

        {{-- Smart Live Activity Shortcut (Auto-synced via guestStatusUpdated) --}}
        <a id="landingActiveBanner"
           href="{{ $liveHighlight['url'] ?? route('guest.track', $token) }}"
           class="mp-surface px-4 py-3 flex items-center justify-between gap-3 border-[color:var(--mp-line-strong)] hover:border-[color:var(--mp-gold)] transition-colors {{ $liveHighlight ? '' : 'hidden' }}">
            <div class="flex items-center gap-3 min-w-0">
                <span class="mp-icon !w-9 !h-9 shrink-0">
                    <i id="landingActiveIcon" class="bi {{ $liveHighlight['icon'] ?? 'bi-clock-history' }}" aria-hidden="true"></i>
                </span>
                <div class="min-w-0">
                    <div id="landingActiveHeader" class="text-[11px] font-semibold uppercase tracking-wider text-[color:var(--mp-gold-bright)]">
                        Active Now @if($activeCount > 1) &middot; {{ $activeCount }} items @endif
                    </div>
                    <div class="text-[13px] font-semibold text-[#F6F1E7] truncate">
                        <span id="landingActiveTitle">{{ $liveHighlight['title'] ?? '' }}</span> &middot;
                        <span id="landingActiveStatus" class="text-emerald-300">{{ $liveHighlight['status'] ?? '' }}</span>
                    </div>
                </div>
            </div>
            <span class="text-xs font-semibold text-[color:var(--mp-gold-bright)] shrink-0 inline-flex items-center gap-1">
                Track <i class="bi bi-arrow-right"></i>
            </span>
        </a>

        {{-- Clean 2-Card Primary Actions (Only In-Room Dining & Guest Services) --}}
        <section aria-labelledby="svc-h">
            <div class="mp-section-head">
                <h2 id="svc-h">How Can We Help?</h2>
            </div>
            <div class="grid grid-cols-2 gap-3">
                @foreach($primaryActions as $s)
                <a href="{{ route($s['route'], $token) }}" id="svc-{{ $s['route'] }}"
                   class="mp-card group p-4 flex flex-col justify-between min-h-[138px]">
                    <div class="flex items-start justify-between">
                        <span class="mp-icon !w-10 !h-10"><i class="bi {{ $s['icon'] }}" aria-hidden="true"></i></span>
                        <i class="bi bi-arrow-up-right text-xs text-[#6E7788] group-hover:text-[color:var(--mp-gold-bright)] transition-colors" aria-hidden="true"></i>
                    </div>
                    <div class="mt-4">
                        <span class="block font-serif font-semibold text-[1rem] text-[#F6F1E7] leading-snug">{{ $s['title'] }}</span>
                        <span class="block text-[11.5px] text-[#98A0AE] mt-1 leading-snug">{{ $s['desc'] }}</span>
                    </div>
                </a>
                @endforeach
            </div>

            {{-- Clean Compact Room Repairs Shortcut --}}
            <a href="{{ route('guest.maintenance', $token) }}" id="svc-guest.maintenance"
               class="mp-card mt-2.5 px-3.5 py-3 flex items-center justify-between gap-3 group">
                <div class="flex items-center gap-3 min-w-0">
                    <span class="mp-icon !w-9 !h-9 !text-sm shrink-0">
                        <i class="bi bi-wrench-adjustable" aria-hidden="true"></i>
                    </span>
                    <div class="min-w-0">
                        <span class="block text-[13px] font-semibold text-[#F6F1E7] leading-snug">Room Repairs</span>
                        <span class="block text-[11px] text-[#98A0AE] truncate">Report AC, plumbing, or light issues with a photo</span>
                    </div>
                </div>
                <i class="bi bi-chevron-right text-xs text-[#6E7788] group-hover:text-[color:var(--mp-gold-bright)] shrink-0 transition-colors" aria-hidden="true"></i>
            </a>
        </section>

        {{-- Room Amenities: Compact Free Wi-Fi & Event Halls --}}
        @php
            $wifiCfg = \App\Services\QrUrlService::getWifiConfig();
            $wifiSsid = $wifiCfg['wifiSsid'];
            $wifiPayload = $wifiCfg['wifiPayload'];
            $wifiSvg = \SimpleSoftwareIO\QrCode\Facades\QrCode::format('svg')->size(190)->margin(2)->errorCorrection('M')->generate($wifiPayload);
        @endphp
        <section class="space-y-2.5" aria-label="Hotel amenities">
            <div class="mp-section-head">
                <h2>Room Essentials</h2>
            </div>

            {{-- Compact Free Hotel Wi-Fi Row --}}
            <div class="mp-surface p-3.5 flex items-center justify-between gap-3">
                <div class="flex items-center gap-3 min-w-0">
                    <span class="mp-icon !w-9 !h-9 shrink-0"><i class="bi bi-wifi" aria-hidden="true"></i></span>
                    <div class="min-w-0">
                        <div class="flex items-center gap-1.5">
                            <p class="font-serif text-[0.92rem] font-semibold text-[#F6F1E7] leading-tight">Free Hotel Wi-Fi</p>
                            <span class="text-[10px] px-1.5 py-0.5 rounded-full bg-emerald-500/15 text-emerald-300 border border-emerald-500/30 font-medium whitespace-nowrap">No Voucher</span>
                        </div>
                        <p class="text-[11px] text-[#98A0AE] truncate mt-0.5">
                            <strong class="text-[#E7E2D7]">{{ $wifiSsid }}</strong> &middot; All floors
                        </p>
                    </div>
                </div>
                <button type="button"
                        onclick="document.getElementById('wifiQrModal').classList.remove('hidden')"
                        class="mp-btn-ghost !min-h-[34px] !px-3 !py-1 !text-xs whitespace-nowrap shrink-0 cursor-pointer"
                        title="Scan Wi-Fi QR to Connect">
                    <i class="bi bi-qr-code-scan" aria-hidden="true"></i>
                    <span>Wi-Fi QR</span>
                </button>
            </div>

            {{-- Compact Function Halls & Events Row --}}
            <a href="{{ route('guest.events', $token) }}" id="events-banner"
               class="mp-surface p-3.5 flex items-center justify-between gap-3 hover:border-[color:var(--mp-line-strong)] transition-colors">
                <div class="flex items-center gap-3 min-w-0">
                    <span class="mp-icon !w-9 !h-9 shrink-0"><i class="bi bi-calendar-event" aria-hidden="true"></i></span>
                    <div class="min-w-0">
                        <p class="font-serif text-[0.92rem] font-semibold text-[#F6F1E7] leading-tight">Event Plaza &amp; Function Halls</p>
                        <p class="text-[11px] text-[#98A0AE] truncate mt-0.5">Book venues &amp; banquets &middot; from ₱350/pax</p>
                    </div>
                </div>
                <i class="bi bi-chevron-right text-xs text-[#8C94A4] shrink-0" aria-hidden="true"></i>
            </a>

            {{-- Direct Front Desk Call Link --}}
            <a href="tel:0" id="call-front-desk"
               class="mp-surface p-3.5 flex items-center justify-between gap-3 hover:border-[color:var(--mp-line-strong)] transition-colors">
                <div class="flex items-center gap-3 min-w-0">
                    <span class="mp-icon !w-9 !h-9 shrink-0"><i class="bi bi-telephone" aria-hidden="true"></i></span>
                    <div class="min-w-0">
                        <p class="font-serif text-[0.92rem] font-semibold text-[#F6F1E7] leading-tight">Call Front Desk</p>
                        <p class="text-[11px] text-[#98A0AE] truncate mt-0.5">24/7 direct line &middot; Dial Ext. 0</p>
                    </div>
                </div>
                <i class="bi bi-chevron-right text-xs text-[#8C94A4] shrink-0" aria-hidden="true"></i>
            </a>
        </section>

        {{-- Wi-Fi Auto-Connect / Reconnect QR Modal --}}
        <div id="wifiQrModal" class="hidden fixed inset-0 z-50 bg-black/80 backdrop-blur-sm flex items-center justify-center p-4" onclick="if(event.target===this)this.classList.add('hidden')">
            <div class="mp-card max-w-xs w-full p-5 text-center space-y-3">
                <div class="flex items-center justify-between">
                    <span class="mp-eyebrow">All Floors &middot; No Voucher</span>
                    <button type="button" onclick="document.getElementById('wifiQrModal').classList.add('hidden')" aria-label="Close" class="text-[#98A0AE] hover:text-white text-sm cursor-pointer"><i class="bi bi-x-lg"></i></button>
                </div>
                <h3 class="font-serif text-lg font-semibold text-[#F6F1E7]">Scan to Connect Wi-Fi</h3>
                <div class="bg-white p-3 rounded-xl inline-block mx-auto shadow-lg">
                    {!! $wifiSvg !!}
                </div>
                <div class="text-xs text-[#C8C2B5] space-y-1">
                    <div>Network: <strong class="text-[#F6F1E7]">{{ $wifiSsid }}</strong></div>
                    <p class="text-[11px] text-[#8C94A4] pt-1">No voucher needed. Simply scan this QR to connect automatically.</p>
                </div>
            </div>
        </div>

    </div>

    {{-- Fixed 5-Tab Bottom Navigation --}}
    @include('guest.partials.bottom-nav', ['active' => 'home'])

</div>
@endsection

@push('scripts')
<script>
window.addEventListener('guestStatusUpdated', (ev) => {
    const data = ev.detail;
    if (!data) return;
    const banner = document.getElementById('landingActiveBanner');
    if (!banner) return;

    const hl = data.live_highlight;
    const cnt = Number(data.active_count || 0);
    if (!hl || cnt <= 0) {
        banner.classList.add('hidden');
        return;
    }

    banner.href = hl.url || '#';
    banner.classList.remove('hidden');

    const icon = document.getElementById('landingActiveIcon');
    if (icon) {
        icon.className = 'bi ' + (hl.type === 'order' ? 'bi-cup-hot' : (hl.type === 'maintenance' ? 'bi-wrench-adjustable' : 'bi-bell'));
    }

    const header = document.getElementById('landingActiveHeader');
    if (header) {
        header.textContent = cnt > 1 ? `Active Now · ${cnt} items` : 'Active Now';
    }

    const title = document.getElementById('landingActiveTitle');
    if (title) title.textContent = hl.title || 'Live Activity';

    const status = document.getElementById('landingActiveStatus');
    if (status) status.textContent = hl.status_label || hl.status || '';
});
</script>
@endpush
