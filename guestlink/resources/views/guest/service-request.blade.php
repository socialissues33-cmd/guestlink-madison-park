{{-- File: guestlink/resources/views/guest/service-request.blade.php --}}
@extends('layouts.guest')
@section('title', 'Guest Service Request')

@section('content')
<div class="mp-shell pb-28 antialiased">

    {{-- 1. Shared Sticky Frosted Header --}}
    @include('guest.partials.header', ['subtitle' => 'Guest Services'])

    <div class="px-4 pt-4 space-y-4">

        {{-- Prominent 2-Option Mode Switcher: Guest Services vs Room Repairs --}}
        <div class="grid grid-cols-2 gap-2.5" role="tablist" aria-label="Request type">
            <a href="{{ route('guest.service', $token) }}" aria-current="page"
               class="mp-svc-mode-card is-active">
                <span class="mp-svc-mode-ico"><i class="bi bi-bell-fill"></i></span>
                <div class="min-w-0">
                    <span class="mp-svc-mode-title">Guest Services</span>
                    <span class="mp-svc-mode-sub">Towels &amp; housekeeping</span>
                </div>
            </a>
            <a href="{{ route('guest.maintenance', $token) }}"
               class="mp-svc-mode-card">
                <span class="mp-svc-mode-ico"><i class="bi bi-wrench-adjustable"></i></span>
                <div class="min-w-0">
                    <span class="mp-svc-mode-title">Room Repairs</span>
                    <span class="mp-svc-mode-sub">AC, leaks &amp; photo fix</span>
                </div>
            </a>
        </div>

        {{-- Compact Editorial Page Hero --}}
        <section class="mp-page-hero p-4 min-h-[104px] flex flex-col justify-end"
                 style="background-image: linear-gradient(135deg, rgba(8,12,20,.92) 0%, rgba(8,12,20,.72) 100%), url('{{ asset('images/hotel/madison-facade-porte-cochere.jpg') }}'); background-position: center; background-size: cover;">
            <p class="mp-eyebrow">Room {{ $room->room_number }} &middot; Housekeeping &amp; Concierge</p>
            <h1 class="font-serif text-[1.25rem] font-semibold text-[#F6F1E7] leading-tight mt-0.5">
                Guest Service Request
            </h1>
            <p class="text-[11.5px] text-[#C8C2B5] mt-0.5">
                Tap a common request below or write what you need.
            </p>
        </section>

        {{-- Error Notification Banner --}}
        @if(session('error') || $errors->any())
        <div class="mp-note is-danger text-xs text-rose-200">
            <i class="bi bi-exclamation-circle text-rose-400 text-base shrink-0 mt-0.5"></i>
            <div>
                <div class="font-semibold mb-1">{{ session('error') ?? 'Please check the following:' }}</div>
                @if($errors->any())
                <ul class="list-disc list-inside space-y-0.5 text-[11.5px] text-rose-300/90">
                    @foreach($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
                @endif
            </div>
        </div>
        @endif

        {{-- Clean Standard Service Request Form --}}
        <div class="mp-surface p-4">
            <form method="POST" action="{{ route('guest.service.store', $token) }}" id="serviceForm" class="space-y-4">
                @csrf

                {{-- 1. Quick Select (6 Most Common Requests in Clean 2-Column Grid) --}}
                <div>
                    <div class="flex items-center justify-between mb-2">
                        <label class="mp-label !mb-0">Quick Select</label>
                        <span class="text-[11px] text-[#7D8696]">Optional · 1 tap</span>
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <button type="button" class="quick-chip mp-quick-tile"
                                data-category="towel" data-text="Please send 2 extra clean bath towels to the room.">
                            <i class="bi bi-layers"></i>
                            <span>Extra Towels</span>
                        </button>
                        <button type="button" class="quick-chip mp-quick-tile"
                                data-category="clean" data-text="Room makeup requested. Please clean the room and change bedsheets.">
                            <i class="bi bi-brush"></i>
                            <span>Room Makeup</span>
                        </button>
                        <button type="button" class="quick-chip mp-quick-tile"
                                data-category="amenities" data-text="Please provide 2 additional complimentary bottles of drinking water.">
                            <i class="bi bi-droplet"></i>
                            <span>Bottled Water</span>
                        </button>
                        <button type="button" class="quick-chip mp-quick-tile"
                                data-category="amenities" data-text="Please provide extra toiletries set (shampoo, conditioner, soap, and dental kit).">
                            <i class="bi bi-droplet-half"></i>
                            <span>Toiletries Kit</span>
                        </button>
                        <button type="button" class="quick-chip mp-quick-tile"
                                data-category="pillow" data-text="Please send 2 extra pillows and a warm blanket.">
                            <i class="bi bi-moon-stars"></i>
                            <span>Pillows &amp; Blanket</span>
                        </button>
                        <button type="button" class="quick-chip mp-quick-tile"
                                data-category="clean" data-text="Trash bin in room is full. Kindly send staff for trash collection.">
                            <i class="bi bi-trash"></i>
                            <span>Trash Pickup</span>
                        </button>
                    </div>
                </div>

                {{-- 2. Request Category (Auto-synced with Quick Select or pick manually) --}}
                <div>
                    <label for="categorySelect" class="mp-label">Category</label>
                    <select name="category_id" id="categorySelect" class="mp-input appearance-none">
                        <option value="">— Select Category (Optional) —</option>
                        @foreach($categories as $cat)
                        <option value="{{ $cat->id }}" data-name="{{ strtolower($cat->name) }}" {{ old('category_id') == $cat->id ? 'selected' : '' }}>
                            {{ $cat->name }}
                        </option>
                        @endforeach
                    </select>
                </div>

                {{-- 3. Request Details --}}
                <div>
                    <div class="flex items-center justify-between mb-1.5">
                        <label for="descTextarea" class="mp-label !mb-0">
                            Details <span class="text-rose-400">*</span>
                        </label>
                        <span id="charCounter" class="text-[11px] text-[#7D8696] mp-num">0 / 1000</span>
                    </div>
                    <textarea name="description" id="descTextarea" rows="3" required minlength="10" maxlength="1000"
                              placeholder="Tell us how we can make your stay more comfortable..."
                              class="mp-input resize-none">{{ old('description', request('desc')) }}</textarea>
                    @error('description')
                        <div class="text-xs text-rose-400 mt-1.5">{{ $message }}</div>
                    @enderror
                </div>

                {{-- 4. Optional Guest Name --}}
                <div>
                    <label for="guestNameInput" class="mp-label">Your Name <span class="normal-case font-normal text-[#7D8696]">(Optional)</span></label>
                    <input type="text" id="guestNameInput" name="guest_name" value="{{ old('guest_name') }}"
                           placeholder="e.g. Juan dela Cruz" class="mp-input !py-2.5">
                </div>

                {{-- Primary Submit CTA --}}
                <button type="submit" id="submitBtn" class="mp-btn w-full">
                    <i class="bi bi-send"></i>
                    <span>Submit Request</span>
                </button>
            </form>
        </div>

    </div>

    {{-- 2. Fixed Bottom Navigation Bar --}}
    @include('guest.partials.bottom-nav', ['active' => 'service'])

</div>

@push('scripts')
<script>
const textarea = document.getElementById('descTextarea');
const counter = document.getElementById('charCounter');
const catSelect = document.getElementById('categorySelect');

function updateCount() {
    const len = textarea.value.length;
    counter.textContent = `${len} / 1000`;
    counter.className = len > 0 && len < 10
        ? 'text-[11px] text-rose-400 mp-num'
        : 'text-[11px] text-[#7D8696] mp-num';
}

textarea.addEventListener('input', updateCount);
updateCount();

document.querySelectorAll('.quick-chip').forEach(chip => {
    chip.addEventListener('click', function() {
        const text = this.getAttribute('data-text');
        const catKey = this.getAttribute('data-category');
        const wasActive = this.classList.contains('is-active');

        document.querySelectorAll('.quick-chip').forEach(c => c.classList.remove('is-active'));

        if (wasActive && textarea.value.trim() === text) {
            textarea.value = '';
            if (catSelect) catSelect.selectedIndex = 0;
            updateCount();
            return;
        }

        this.classList.add('is-active');
        textarea.value = text;

        if (catSelect && catKey) {
            for (let i = 0; i < catSelect.options.length; i++) {
                const optText = (catSelect.options[i].getAttribute('data-name') || catSelect.options[i].text).toLowerCase();
                if (optText.includes(catKey)) {
                    catSelect.selectedIndex = i;
                    break;
                }
            }
        }

        updateCount();
        textarea.focus();
    });
});

window.addEventListener('DOMContentLoaded', () => {
    updateCount();
    const urlParams = new URLSearchParams(window.location.search);
    const catParam = urlParams.get('category');
    if (catParam && catSelect) {
        for (let i = 0; i < catSelect.options.length; i++) {
            const optText = (catSelect.options[i].getAttribute('data-name') || catSelect.options[i].text).toLowerCase();
            if (optText.includes(catParam.toLowerCase())) {
                catSelect.selectedIndex = i;
                break;
            }
        }
    }
});

document.getElementById('serviceForm').addEventListener('submit', function() {
    const btn = document.getElementById('submitBtn');
    btn.innerHTML = '<span class="inline-block w-3.5 h-3.5 border-2 border-[#140F04] border-t-transparent rounded-full animate-spin mr-1.5"></span>Submitting...';
    btn.disabled = true;
});
</script>
@endpush
@endsection
