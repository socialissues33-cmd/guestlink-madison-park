{{-- Shared guest header. Usage: @include('guest.partials.header', ['subtitle' => 'In-Room Dining']) --}}
@php
    $isGuestHome = request()->routeIs('guest.landing');
    $homeUrl = route('guest.landing', $token);
@endphp
<header class="mp-header !px-3 sm:!px-4">
    <div class="flex items-center justify-between w-full gap-2">
        <div class="flex items-center gap-2 min-w-0 flex-1">
            @if(!$isGuestHome)
            <a href="{{ $homeUrl }}" id="btnHeaderBack"
               onclick="if (window.history.length > 1 && document.referrer && document.referrer.indexOf(window.location.origin) === 0 && document.referrer !== window.location.href) { event.preventDefault(); window.history.back(); }"
               aria-label="Go back" title="Back"
               class="w-8 h-8 sm:w-[34px] sm:h-[34px] rounded-full inline-flex items-center justify-center shrink-0 border border-[color:var(--mp-hairline-md)] bg-white/[0.04] text-[#E7E2D7] hover:border-[color:var(--mp-line-strong)] hover:text-[color:var(--mp-gold-bright)] transition-colors">
                <i class="bi bi-arrow-left text-sm" aria-hidden="true"></i>
            </a>
            @endif
            <a href="{{ $homeUrl }}" class="mp-brand min-w-0 !gap-2" aria-label="Madison Park Hotel – back to home">
                <img src="{{ asset('images/hotel/madison-logo.png') }}?v={{ @filemtime(public_path('images/hotel/madison-logo.png')) }}" alt="" class="!w-8 !h-8 shrink-0">
                <span class="min-w-0 overflow-hidden">
                    <span class="mp-brand-name block truncate !text-[11.5px] !tracking-[0.08em]">Madison Park</span>
                    <span class="mp-brand-sub block truncate !text-[9px] !tracking-[0.11em]">{{ $subtitle ?? 'Hotel & Residences' }}</span>
                </span>
            </a>
        </div>
        <div class="flex items-center gap-1.5 shrink-0">
            <span class="mp-room-chip !h-[34px] !px-2.5 !py-0 !text-[11.5px] whitespace-nowrap">
                <i class="bi bi-door-closed text-xs" aria-hidden="true"></i>
                <span>Room {{ $room->room_number ?? '' }}</span>
            </span>
            <button type="button" id="btnGuestThemeToggle" onclick="toggleGuestLinkTheme()"
                    aria-label="Switch Light or Dark Mode" title="Switch Light / Dark Mode"
                    class="mp-theme-toggle !h-[34px] !w-[34px] !p-0 shrink-0">
                <span class="icon-sun text-[13px]"><i class="bi bi-sun-fill"></i></span>
                <span class="icon-moon text-[13px]"><i class="bi bi-moon-stars-fill"></i></span>
            </button>
        </div>
    </div>
</header>
