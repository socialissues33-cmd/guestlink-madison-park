{{-- Shared guest bottom nav. Usage: @include('guest.partials.bottom-nav', ['active' => 'food']) --}}
@php
    $__active = $active ?? '';
    $__serviceOn = in_array($__active, ['service', 'maintenance'], true);

    $__activeTrackCount = 0;
    try {
        if (isset($room) && ($room instanceof \App\Models\Room)) {
            $stayStart = $room->checked_in_at;
            $__activeTrackCount =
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
        $__activeTrackCount = 0;
    }

    $__leftItems = [
        'home' => ['guest.landing', 'bi-house-door', 'bi-house-door-fill', 'Home'],
        'food' => ['guest.food',    'bi-cup-hot',    'bi-cup-hot-fill',    'Dining'],
    ];
@endphp
<nav class="fixed bottom-0 inset-x-0 z-40 max-w-md mx-auto px-2 pt-1.5 pb-[max(0.6rem,env(safe-area-inset-bottom))] overflow-visible" aria-label="Guest navigation">
    <div class="grid grid-cols-5 gap-1 items-end">
        {{-- Left 2 Tabs: Home & Dining --}}
        @foreach($__leftItems as $key => [$r, $ic, $icFill, $label])
            @php $on = $key === $__active; @endphp
            <a href="{{ route($r, $token) }}" @if($on) aria-current="page" @endif
               class="relative flex flex-col items-center justify-center min-h-[50px] rounded-xl transition-colors {{ $on ? 'text-[color:var(--mp-gold-bright)] bg-[rgba(201,162,74,0.08)]' : 'text-[#8C94A4] hover:text-[#F6F1E7]' }}">
                <i class="bi {{ $on ? $icFill : $ic }} text-[1.1rem] leading-none mb-1" aria-hidden="true"></i>
                <span class="text-[11px] tracking-[0.02em] leading-none {{ $on ? 'font-semibold' : 'font-medium' }}">{{ $label }}</span>
                @if($on)<span class="absolute top-0 left-1/2 -translate-x-1/2 w-6 h-[2px] rounded-full" style="background:var(--mp-gold)"></span>@endif
            </a>
        @endforeach

        {{-- Center Action Button: Ask Madi AI Concierge --}}
        <div class="flex flex-col items-center justify-end -mt-6">
            <button type="button" id="btnOpenAiConcierge"
                    onclick="if(typeof openAiConciergeDrawer === 'function') openAiConciergeDrawer();"
                    aria-label="Open Madi AI Concierge" title="Ask Madi AI Concierge"
                    class="group relative flex flex-col items-center justify-center cursor-pointer focus-visible:outline focus-visible:outline-2 focus-visible:outline-[color:var(--mp-gold-bright)] focus-visible:outline-offset-2 rounded-full">
                <span class="w-14 h-14 rounded-full flex items-center justify-center transition-[background-color,transform] duration-150 group-hover:bg-[#D6B25E] group-active:scale-95 ring-4 ring-[#080C14]"
                      style="background: #C9A24A; box-shadow: 0 6px 16px rgba(0,0,0,0.42), inset 0 1px 0 rgba(255,255,255,0.28);">
                    <i class="bi bi-stars text-[#141006] text-[1.35rem] leading-none" aria-hidden="true"></i>
                </span>
                <span class="text-[11px] font-semibold tracking-[0.02em] text-[color:var(--mp-gold-bright)] leading-none mt-1.5">
                    Ask Madi
                </span>
            </button>
        </div>

        {{-- Right Tab 1: Services (Services & Room Repairs) --}}
        <a href="{{ route('guest.service', $token) }}" @if($__serviceOn) aria-current="page" @endif
           class="relative flex flex-col items-center justify-center min-h-[50px] rounded-xl transition-colors {{ $__serviceOn ? 'text-[color:var(--mp-gold-bright)] bg-[rgba(201,162,74,0.08)]' : 'text-[#8C94A4] hover:text-[#F6F1E7]' }}">
            <i class="bi {{ $__serviceOn ? 'bi-bell-fill' : 'bi-bell' }} text-[1.1rem] leading-none mb-1" aria-hidden="true"></i>
            <span class="text-[11px] tracking-[0.02em] leading-none {{ $__serviceOn ? 'font-semibold' : 'font-medium' }}">Services</span>
            @if($__serviceOn)<span class="absolute top-0 left-1/2 -translate-x-1/2 w-6 h-[2px] rounded-full" style="background:var(--mp-gold)"></span>@endif
        </a>

        {{-- Right Tab 2: Track (Orders, Requests & Desk Chat) --}}
        @php $trackOn = $__active === 'track'; @endphp
        <a href="{{ route('guest.track', $token) }}" id="navBtnTrack" @if($trackOn) aria-current="page" @endif
           class="relative flex flex-col items-center justify-center min-h-[50px] rounded-xl transition-colors {{ $trackOn ? 'text-[color:var(--mp-gold-bright)] bg-[rgba(201,162,74,0.08)]' : 'text-[#8C94A4] hover:text-[#F6F1E7]' }}">
            <span class="relative inline-flex items-center justify-center mb-1">
                <i class="bi {{ $trackOn ? 'bi-clipboard2-check-fill' : 'bi-clipboard2-check' }} text-[1.1rem] leading-none" aria-hidden="true"></i>
                <span id="navTrackBadge"
                      class="absolute -top-0.5 -right-2.5 min-w-[16px] h-[16px] px-1 rounded-full bg-[#C9A24A] text-[#141006] text-[9.5px] font-bold leading-none inline-flex items-center justify-center mp-num {{ $__activeTrackCount > 0 ? '' : 'hidden' }}">
                    {{ $__activeTrackCount > 9 ? '9+' : $__activeTrackCount }}
                </span>
            </span>
            <span class="text-[11px] tracking-[0.02em] leading-none {{ $trackOn ? 'font-semibold' : 'font-medium' }}">Track</span>
            @if($trackOn)<span class="absolute top-0 left-1/2 -translate-x-1/2 w-6 h-[2px] rounded-full" style="background:var(--mp-gold)"></span>@endif
        </a>
    </div>
</nav>
