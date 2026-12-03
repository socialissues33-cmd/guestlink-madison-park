{{-- File: guestlink/resources/views/guest/food-menu.blade.php --}}
@extends('layouts.guest')
@section('title', 'In-Room Dining')

@push('styles')
<style>
    #cartBottomSheet {
        transition: transform 0.35s cubic-bezier(0.22, 1, 0.36, 1), opacity 0.25s ease;
    }
    #cartBottomSheet.translate-y-full {
        transform: translateY(105%);
        pointer-events: none;
    }
    #cartBottomSheet:not(.translate-y-full) {
        transform: translateY(0);
        pointer-events: auto;
    }
    .food-item-card.is-selected {
        border-color: var(--mp-line-strong);
        background: linear-gradient(180deg, rgba(201,162,74,0.09) 0%, rgba(14,21,35,0.96) 100%);
    }
</style>
@endpush

@section('content')
<div class="mp-shell pb-48 antialiased">

    {{-- 1. Shared Sticky Frosted Header --}}
    @include('guest.partials.header', ['subtitle' => 'In-Room Dining'])

    {{-- Sticky Horizontal Category Tabs --}}
    <div class="sticky top-[60px] z-30 bg-[#080C14]/92 backdrop-blur-xl border-b border-[color:var(--mp-hairline)] px-4 py-2.5">
        <div class="flex gap-2 overflow-x-auto no-scrollbar">
            <button type="button" class="cat-pill mp-chip is-active shrink-0"
                    onclick="filterCategory('all', this)">
                All Menu
            </button>
            @foreach($categories as $category)
            @if($category->foodItems->count() > 0)
            <button type="button" class="cat-pill mp-chip shrink-0"
                    onclick="filterCategory('cat-{{ $category->id }}', this)">
                {{ $category->name }}
                <span class="opacity-65 text-[11px] mp-num">{{ $category->foodItems->count() }}</span>
            </button>
            @endif
            @endforeach
        </div>
    </div>

    {{-- Main Food Menu Content --}}
    <div class="px-4 pt-4 space-y-6">

        {{-- Kitchen Paused Banner (controlled from Admin Overview) --}}
        @if(!\Illuminate\Support\Facades\Cache::get('guestlink_kitchen_ordering_open', true))
        <div class="mp-note is-warn text-xs">
            <i class="bi bi-clock-history text-amber-400 text-base shrink-0 mt-0.5"></i>
            <div>
                <div class="font-semibold mb-0.5">Kitchen Ordering Currently Paused</div>
                <p class="text-[11.5px] opacity-85 m-0">You may browse our Times Square menu, and ordering will reopen shortly. For urgent dining requests, message Front Desk.</p>
            </div>
        </div>
        @endif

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

        {{-- Editorial Restaurant Hero Card --}}
        <section class="mp-page-hero min-h-[156px] p-5 flex flex-col justify-between"
                 style="background-image: linear-gradient(180deg, rgba(8,12,20,.25) 0%, rgba(8,12,20,.82) 62%, #080C14 100%), url('{{ asset('images/hotel/madison-times-square-restaurant.jpg') }}'); background-position: center; background-size: cover;">
            <span class="mp-photo-badge inline-flex items-center gap-1.5 self-start px-2.5 py-1 rounded-full bg-[#080C14]/75 backdrop-blur-md border border-[color:var(--mp-line)] text-[11px] font-medium text-[#F4DC8B]">
                <i class="bi bi-clock"></i> 6:00 AM – 11:00 PM
            </span>
            <div class="pt-6">
                <p class="mp-eyebrow">Times Square Restaurant</p>
                <h1 class="font-serif text-[1.35rem] font-semibold text-[#F6F1E7] leading-tight mt-0.5">
                    In-Room Dining Menu
                </h1>
                <p class="text-xs text-[#C8C2B5] mt-1">
                    Freshly prepared &amp; delivered to Room <strong class="text-[color:var(--mp-gold-bright)]">{{ $room->room_number }}</strong>.
                </p>
            </div>
        </section>

        {{-- Categories & Editorial Dish Rows --}}
        @foreach($categories as $category)
        @if($category->foodItems->count() > 0)
        <section class="category-block space-y-2.5" id="cat-{{ $category->id }}">
            <div class="mp-section-head pb-1.5 border-b border-[color:var(--mp-hairline)]">
                <h2>{{ $category->name }}</h2>
                <span class="mp-meta mp-num">{{ $category->foodItems->count() }} {{ $category->foodItems->count() === 1 ? 'dish' : 'dishes' }}</span>
            </div>

            <div class="space-y-2.5">
                @foreach($category->foodItems as $item)
                <div class="food-item-card mp-card p-3.5 flex items-center justify-between gap-3.5"
                     id="card-{{ $item->id }}"
                     data-id="{{ $item->id }}"
                     data-name="{{ $item->name }}"
                     data-price="{{ $item->price }}"
                     data-description="{{ $item->description ?? '' }}"
                     data-category="{{ $category->name }}"
                     data-image="{{ $item->image ? asset($item->image) : '' }}">

                    @if($item->image)
                    <button type="button"
                            onclick="openDishPreview('{{ $item->id }}')"
                            aria-label="View full photo of {{ $item->name }}"
                            title="Tap to view photo"
                            class="group relative w-16 h-16 rounded-xl overflow-hidden border border-[color:var(--mp-hairline-md)] hover:border-[color:var(--mp-gold)] shrink-0 cursor-pointer focus:outline-none focus:ring-2 focus:ring-[color:var(--mp-gold)] transition">
                        <img src="{{ asset($item->image) }}" alt="{{ $item->name }}" loading="lazy" decoding="async"
                             class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-200">
                        <span class="mp-photo-control absolute bottom-1 right-1 w-5 h-5 rounded-md bg-black/65 backdrop-blur-sm text-[#F6F1E7] flex items-center justify-center text-[9px] border border-white/15">
                            <i class="bi bi-arrows-fullscreen" aria-hidden="true"></i>
                        </span>
                    </button>
                    @endif

                    <div class="flex-1 min-w-0 cursor-pointer" onclick="openDishPreview('{{ $item->id }}')">
                        <div class="font-serif font-semibold text-[0.95rem] text-[#F6F1E7] leading-snug">{{ $item->name }}</div>
                        @if($item->description)
                        <div class="text-xs text-[#98A0AE] line-clamp-2 mt-0.5 leading-relaxed">{{ $item->description }}</div>
                        @endif
                        <div class="text-[13px] font-semibold text-[color:var(--mp-gold-bright)] mt-2 mp-num">
                            ₱{{ number_format($item->price, 2) }}
                        </div>
                    </div>

                    {{-- Tactile Minimalist Stepper --}}
                    <div class="flex items-center gap-1 shrink-0 bg-[#080C14]/90 border border-[color:var(--mp-hairline-md)] rounded-full p-1">
                        <button type="button" aria-label="Decrease quantity of {{ $item->name }}"
                                class="qty-btn minus w-8 h-8 rounded-full bg-white/[0.04] hover:bg-white/10 text-[#C8C2B5] hover:text-white flex items-center justify-center text-sm transition-colors cursor-pointer active:scale-90"
                                data-id="{{ $item->id }}">
                            <i class="bi bi-dash"></i>
                        </button>
                        <span class="qty-display w-6 text-center text-xs font-semibold text-[#F6F1E7] mp-num" id="qty-{{ $item->id }}">0</span>
                        <button type="button" aria-label="Increase quantity of {{ $item->name }}"
                                class="qty-btn plus w-8 h-8 rounded-full flex items-center justify-center text-sm font-bold transition-transform cursor-pointer active:scale-90"
                                style="background:var(--mp-metal);color:#140F04;"
                                data-id="{{ $item->id }}">
                            <i class="bi bi-plus"></i>
                        </button>
                    </div>
                </div>
                @endforeach
            </div>
        </section>
        @endif
        @endforeach

    </div>

    {{-- Floating Cart Checkout Pill (Cleanly docked above 5-tab nav & raised AI center orb) --}}
    <div id="floatingCartBar"
         class="hidden fixed bottom-[102px] inset-x-0 z-30 max-w-md mx-auto px-4">
        <button type="button" onclick="openCartDrawer()"
                class="mp-cart-pill w-full rounded-full px-3.5 py-2.5 flex items-center justify-between gap-3 cursor-pointer active:scale-[0.985] transition-[background-color,transform] duration-150"
                style="background:#C9A24A; color:#141006; border:1px solid rgba(181,137,46,0.85); box-shadow:0 14px 34px rgba(0,0,0,0.52), inset 0 1px 0 rgba(255,255,255,0.32);">
            <span class="flex items-center gap-2.5 min-w-0">
                <span class="h-7 min-w-[28px] px-2 rounded-full bg-[#141006] text-[#F4DC8B] inline-flex items-center justify-center text-xs font-bold mp-num shrink-0">
                    <span id="cartCount">0</span>
                </span>
                <span class="flex items-center gap-1.5 min-w-0">
                    <i class="bi bi-bag-check-fill text-sm shrink-0" aria-hidden="true"></i>
                    <span class="text-[13px] font-bold tracking-wide truncate">View Order</span>
                </span>
            </span>
            <span class="flex items-center gap-2 shrink-0">
                <span class="text-[14px] font-bold mp-num">₱<span id="cartTotal">0.00</span></span>
                <span class="w-7 h-7 rounded-full bg-[#141006]/15 inline-flex items-center justify-center">
                    <i class="bi bi-arrow-right text-xs" aria-hidden="true"></i>
                </span>
            </span>
        </button>
    </div>

    {{-- Slide-up Bottom Sheet Cart Drawer --}}
    <div id="cartDrawerBackdrop"
         class="hidden fixed inset-0 z-50 bg-black/75 backdrop-blur-sm transition-opacity"
         onclick="closeCartDrawer()"></div>

    <div id="cartBottomSheet" role="dialog" aria-modal="true" aria-label="Dining Cart"
         class="fixed bottom-0 inset-x-0 z-50 max-w-md mx-auto rounded-t-[24px] bg-[#0B111D] border-t border-[color:var(--mp-line-strong)] shadow-[0_-24px_60px_rgba(0,0,0,0.9)] translate-y-full max-h-[88dvh] flex flex-col overflow-hidden">

        {{-- Fixed Sheet Header --}}
        <div class="px-5 pt-3 pb-3 border-b border-[color:var(--mp-hairline)] shrink-0">
            <div class="w-10 h-1 rounded-full bg-white/15 mx-auto mb-3"></div>
            <div class="flex items-center justify-between gap-2">
                <div class="flex items-center gap-3 min-w-0">
                    <span class="mp-icon !w-9 !h-9 shrink-0"><i id="cartHeaderIcon" class="bi bi-receipt"></i></span>
                    <div class="min-w-0">
                        <h2 id="cartHeaderTitle" class="font-serif text-base font-semibold text-[#F6F1E7] leading-tight">Room Delivery Ticket</h2>
                        <p id="cartHeaderSubtitle" class="text-[11.5px] text-[#98A0AE] mt-0.5 truncate">Room <strong class="text-[color:var(--mp-gold-bright)]">{{ $room->room_number }}</strong> &middot; Pay on delivery (Cash)</p>
                    </div>
                </div>
                <button type="button" onclick="closeCartDrawer()" aria-label="Close cart"
                        class="w-8 h-8 rounded-full bg-white/[0.05] border border-[color:var(--mp-hairline-md)] text-[#A8A397] hover:text-white flex items-center justify-center cursor-pointer shrink-0">
                    <i class="bi bi-x-lg text-xs"></i>
                </button>
            </div>
        </div>

        {{-- Food Order Form (Scrollable Middle + Sticky Confirm Footer) --}}
        <form method="POST" action="{{ route('guest.food.order', $token) }}" id="foodOrderForm" class="flex-1 min-h-0 flex flex-col overflow-hidden">
            @csrf
            <div id="orderItemsInput"></div>

            <div class="flex-1 min-h-0 overflow-y-auto overscroll-contain no-scrollbar px-5 py-3.5 space-y-3.5">
                {{-- Editable Order Items Summary List --}}
                <div>
                    <div class="flex items-center justify-between mb-1.5">
                        <label class="mp-label !mb-0">Your Items</label>
                        <button type="button" onclick="clearAllCart()"
                                class="text-[11px] font-medium text-[#8C94A4] hover:text-rose-400 transition-colors cursor-pointer">
                            Clear all
                        </button>
                    </div>
                    <div id="orderSummary" class="max-h-52 overflow-y-auto no-scrollbar divide-y divide-[color:var(--mp-hairline)]"></div>
                </div>

            {{-- 1. Dining Mode Selector --}}
            <div>
                <div class="flex items-center justify-between mb-1.5">
                    <label class="mp-label !mb-0">How Would You Like to Dine?</label>
                    <span class="text-[11px] text-[#7D8696]">Choose 1</span>
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <label class="cursor-pointer">
                        <input type="radio" name="dining_mode" value="room_delivery" class="sr-only peer" checked onchange="syncOrderPreferences()">
                        <div class="h-full p-2.5 rounded-xl border border-[color:var(--mp-hairline-md)] bg-white/[0.025] peer-checked:border-[color:var(--mp-gold)] peer-checked:bg-[rgba(201,162,74,0.12)] transition">
                            <div class="flex items-center gap-1.5 text-xs font-semibold text-[#F6F1E7]">
                                <i class="bi bi-door-open text-[color:var(--mp-gold-bright)]"></i>
                                <span>Deliver to Room</span>
                            </div>
                            <p class="text-[11px] text-[#8C94A4] mt-0.5 leading-snug">Bring tray to Room {{ $room->room_number }}</p>
                        </div>
                    </label>
                    <label class="cursor-pointer">
                        <input type="radio" name="dining_mode" value="dine_in" class="sr-only peer" onchange="syncOrderPreferences()">
                        <div class="h-full p-2.5 rounded-xl border border-[color:var(--mp-hairline-md)] bg-white/[0.025] peer-checked:border-[color:var(--mp-gold)] peer-checked:bg-[rgba(201,162,74,0.12)] transition">
                            <div class="flex items-center gap-1.5 text-xs font-semibold text-[#F6F1E7]">
                                <i class="bi bi-cup-hot text-[color:var(--mp-gold-bright)]"></i>
                                <span>Dine-In · Times Sq.</span>
                            </div>
                            <p class="text-[11px] text-[#8C94A4] mt-0.5 leading-snug">Pre-order &amp; eat at Ground Floor</p>
                        </div>
                    </label>
                </div>
            </div>

            {{-- 1B. Meal Schedule Selector (ASAP vs. Schedule for Breakfast / Lunch / Dinner) --}}
            <div>
                <div class="flex items-center justify-between mb-1.5">
                    <label class="mp-label !mb-0">When Would You Like It?</label>
                    <span class="text-[11px] text-[#7D8696]">Now or Later</span>
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <label class="cursor-pointer">
                        <input type="radio" name="schedule_mode" value="asap" class="sr-only peer" checked onchange="syncOrderPreferences()">
                        <div class="h-full p-2.5 rounded-xl border border-[color:var(--mp-hairline-md)] bg-white/[0.025] peer-checked:border-[color:var(--mp-gold)] peer-checked:bg-[rgba(201,162,74,0.12)] transition">
                            <div class="flex items-center gap-1.5 text-xs font-semibold text-[#F6F1E7]">
                                <i class="bi bi-lightning-charge text-[color:var(--mp-gold-bright)]"></i>
                                <span>Order Now</span>
                            </div>
                            <p class="text-[11px] text-[#8C94A4] mt-0.5 leading-snug">Prepare right away (~25m)</p>
                        </div>
                    </label>
                    <label class="cursor-pointer">
                        <input type="radio" name="schedule_mode" value="scheduled" class="sr-only peer" onchange="syncOrderPreferences()">
                        <div class="h-full p-2.5 rounded-xl border border-[color:var(--mp-hairline-md)] bg-white/[0.025] peer-checked:border-[color:var(--mp-gold)] peer-checked:bg-[rgba(201,162,74,0.12)] transition">
                            <div class="flex items-center gap-1.5 text-xs font-semibold text-[#F6F1E7]">
                                <i class="bi bi-calendar2-check text-[color:var(--mp-gold-bright)]"></i>
                                <span>Schedule Later</span>
                            </div>
                            <p class="text-[11px] text-[#8C94A4] mt-0.5 leading-snug">Plan Lunch, Dinner &amp; more</p>
                        </div>
                    </label>
                </div>

                {{-- Expandable Meal Slot & Time Picker --}}
                <div id="schedulePickerPanel" class="hidden mt-2.5 p-3 rounded-xl bg-white/[0.025] border border-[color:var(--mp-line)] space-y-2.5">
                    <div class="grid grid-cols-2 gap-1.5">
                        <label class="cursor-pointer">
                            <input type="radio" name="schedule_date" id="schedDateToday" value="today" class="sr-only peer" checked onchange="syncOrderPreferences()">
                            <div class="py-1.5 px-2.5 rounded-lg text-center text-[11px] font-semibold border border-[color:var(--mp-hairline-md)] bg-white/[0.02] text-[#A8A397] peer-checked:border-[color:var(--mp-gold)] peer-checked:bg-[rgba(201,162,74,0.16)] peer-checked:text-[color:var(--mp-gold-bright)] transition">
                                Today
                            </div>
                        </label>
                        <label class="cursor-pointer">
                            <input type="radio" name="schedule_date" id="schedDateTomorrow" value="tomorrow" class="sr-only peer" onchange="syncOrderPreferences()">
                            <div class="py-1.5 px-2.5 rounded-lg text-center text-[11px] font-semibold border border-[color:var(--mp-hairline-md)] bg-white/[0.02] text-[#A8A397] peer-checked:border-[color:var(--mp-gold)] peer-checked:bg-[rgba(201,162,74,0.16)] peer-checked:text-[color:var(--mp-gold-bright)] transition">
                                Tomorrow
                            </div>
                        </label>
                    </div>

                    <div>
                        <div class="text-[10.5px] text-[#8C94A4] mb-1.5">Quick meal presets</div>
                        <div class="grid grid-cols-2 gap-1.5">
                            <button type="button" onclick="pickMealPreset('08:00', this)" class="meal-preset-btn mp-chip justify-center !text-[11px] !py-1.5 !px-2">
                                <i class="bi bi-sunrise"></i> Breakfast · 8:00 AM
                            </button>
                            <button type="button" onclick="pickMealPreset('12:00', this)" class="meal-preset-btn mp-chip justify-center !text-[11px] !py-1.5 !px-2">
                                <i class="bi bi-sun"></i> Lunch · 12:00 PM
                            </button>
                            <button type="button" onclick="pickMealPreset('15:30', this)" class="meal-preset-btn mp-chip justify-center !text-[11px] !py-1.5 !px-2">
                                <i class="bi bi-cup-straw"></i> Snacks · 3:30 PM
                            </button>
                            <button type="button" onclick="pickMealPreset('19:00', this)" class="meal-preset-btn mp-chip justify-center !text-[11px] !py-1.5 !px-2">
                                <i class="bi bi-moon-stars"></i> Dinner · 7:00 PM
                            </button>
                        </div>
                    </div>

                    <div class="flex items-center justify-between gap-2 pt-0.5">
                        <label for="scheduleTimeInput" class="text-[11px] text-[#A8A397] font-medium shrink-0">Exact Time (6AM–11PM)</label>
                        <input type="time" name="schedule_time" id="scheduleTimeInput" value="19:00" min="06:00" max="23:00"
                               onchange="syncOrderPreferences()"
                               class="mp-input !w-auto !py-1.5 !px-2.5 !text-xs font-mono">
                    </div>
                    <p id="scheduleHelperNote" class="text-[10.5px] text-[color:var(--mp-gold-bright)] leading-snug m-0"></p>
                </div>
            </div>

            {{-- 2. Payment Method Selector (Mid-scale hotel default: Pay on Delivery / Cashier) --}}
            <div>
                <div class="flex items-center justify-between mb-1.5">
                    <label class="mp-label !mb-0">Payment Method</label>
                    <span class="text-[11px] text-[#7D8696]">Cash / Room Bill</span>
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <label class="cursor-pointer">
                        <input type="radio" name="payment_method" value="pay_on_arrival" class="sr-only peer" checked onchange="syncOrderPreferences()">
                        <div class="h-full p-2.5 rounded-xl border border-[color:var(--mp-hairline-md)] bg-white/[0.025] peer-checked:border-[color:var(--mp-gold)] peer-checked:bg-[rgba(201,162,74,0.12)] transition">
                            <div class="flex items-center gap-1.5 text-xs font-semibold text-[#F6F1E7]">
                                <i class="bi bi-cash-coin text-[color:var(--mp-gold-bright)]"></i>
                                <span id="payDirectTitle">Pay on Delivery</span>
                            </div>
                            <p id="payDirectSub" class="text-[11px] text-[#8C94A4] mt-0.5 leading-snug">Cash to server upon arrival</p>
                        </div>
                    </label>
                    <label class="cursor-pointer">
                        <input type="radio" name="payment_method" value="charge_to_room" class="sr-only peer" onchange="syncOrderPreferences()">
                        <div class="h-full p-2.5 rounded-xl border border-[color:var(--mp-hairline-md)] bg-white/[0.025] peer-checked:border-[color:var(--mp-gold)] peer-checked:bg-[rgba(201,162,74,0.12)] transition">
                            <div class="flex items-center gap-1.5 text-xs font-semibold text-[#F6F1E7]">
                                <i class="bi bi-receipt-cutoff text-[color:var(--mp-gold-bright)]"></i>
                                <span>Charge to Room</span>
                            </div>
                            <p class="text-[11px] text-[#8C94A4] mt-0.5 leading-snug">Settle at FO check-out (+10% SC)</p>
                        </div>
                    </label>
                </div>
            </div>

            <div>
                <label class="mp-label">Guest Name (Optional)</label>
                <input type="text" name="guest_name" placeholder="e.g. Pedro Santos" class="mp-input !py-2.5 !text-xs">
            </div>

            <div>
                <div class="flex items-center justify-between mb-1.5">
                    <label class="mp-label !mb-0">Kitchen Notes</label>
                    <span class="text-[11px] text-[#7D8696]">Tap to add</span>
                </div>
                <div class="flex flex-wrap gap-1.5 mb-2.5">
                    <button type="button" class="instruction-chip mp-chip !text-[11px] !py-1 !px-2.5" data-text="Extra spicy please.">
                        <i class="bi bi-fire"></i> Extra Spicy
                    </button>
                    <button type="button" class="instruction-chip mp-chip !text-[11px] !py-1 !px-2.5" data-text="No onions or garlic please.">
                        <i class="bi bi-slash-circle"></i> No Onions
                    </button>
                    <button type="button" class="instruction-chip mp-chip !text-[11px] !py-1 !px-2.5" data-text="Include extra steamed rice.">
                        <i class="bi bi-plus-circle"></i> Extra Rice
                    </button>
                    <button type="button" class="instruction-chip mp-chip !text-[11px] !py-1 !px-2.5" data-text="Provide extra sauce and gravy.">
                        <i class="bi bi-droplet"></i> Extra Gravy
                    </button>
                    <button type="button" class="instruction-chip mp-chip !text-[11px] !py-1 !px-2.5" data-text="Please bring extra cutlery & napkins.">
                        <i class="bi bi-cup-straw"></i> Extra Cutlery
                    </button>
                    <button type="button" class="instruction-chip mp-chip !text-[11px] !py-1 !px-2.5" data-text="Deliver as soon as prepared.">
                        <i class="bi bi-lightning-charge"></i> Priority
                    </button>
                </div>
                <textarea name="notes" id="orderNotes" rows="2"
                          placeholder="Dietary preferences, allergies, or cutlery requests..."
                          class="mp-input !py-2.5 !text-xs resize-none"></textarea>
            </div>
            </div>

            {{-- Sticky Bottom Total & Confirm Action (Always Visible on Mobile & PC) --}}
            <div class="px-5 pt-3 pb-[max(0.95rem,env(safe-area-inset-bottom))] border-t border-[color:var(--mp-hairline-md)] shadow-[0_-10px_24px_rgba(0,0,0,0.28)] space-y-2.5 shrink-0">
                <div class="flex items-center justify-between px-3.5 py-2.5 rounded-xl bg-[rgba(201,162,74,0.08)] border border-[color:var(--mp-line)]">
                    <div class="min-w-0 pr-2">
                        <span id="cartTotalLabel" class="block text-[10.5px] uppercase tracking-wider text-[#A8A397] font-semibold">Amount to Pay</span>
                        <span id="cartTotalSub" class="text-[11px] text-[#8C94A4] block truncate">Pay Cash upon room delivery</span>
                    </div>
                    <span class="text-lg font-serif font-semibold text-[color:var(--mp-gold-bright)] mp-num shrink-0">
                        ₱<span id="finalTotal">0.00</span>
                    </span>
                </div>

                <button type="submit" id="placeOrderBtn" class="mp-btn w-full">
                    <i class="bi bi-bag-check"></i>
                    <span id="placeOrderBtnText">Confirm &amp; Send to Kitchen</span>
                </button>
            </div>
        </form>
    </div>

    {{-- Dish Photo Preview Lightbox Modal --}}
    <div id="dishPreviewModal" role="dialog" aria-modal="true" aria-labelledby="dishPreviewTitle"
         class="hidden fixed inset-0 z-[60] flex items-center justify-center p-4 bg-black/80 backdrop-blur-md"
         onclick="if(event.target === this) closeDishPreview()">
        <div id="dishPreviewCard"
             class="mp-dish-modal w-full max-w-[360px] rounded-[24px] bg-[#0B111D] border border-[rgba(201,162,74,0.34)] shadow-[0_28px_72px_rgba(0,0,0,0.88)] overflow-hidden transition-transform duration-200 scale-95">
            <div id="dishPreviewMedia" class="relative bg-[#070B12]">
                <img id="dishPreviewImg" src="" alt="" class="w-full aspect-square max-h-[300px] object-cover block">
                <span id="dishPreviewCategory"
                      class="mp-photo-badge absolute top-3 left-3 inline-flex items-center px-2.5 py-1 rounded-full bg-[#080C14]/80 backdrop-blur-md border border-[rgba(201,162,74,0.38)] text-[10.5px] font-semibold uppercase tracking-wider text-[#F4DC8B]">
                    Dish
                </span>
                <button type="button" onclick="closeDishPreview()" aria-label="Close dish preview"
                        class="mp-photo-control absolute top-3 right-3 w-8 h-8 rounded-full bg-[#080C14]/80 backdrop-blur-md border border-white/20 text-[#F6F1E7] hover:bg-black/95 flex items-center justify-center cursor-pointer transition">
                    <i class="bi bi-x-lg text-xs"></i>
                </button>
            </div>
            <div class="p-5 space-y-4">
                <div class="space-y-1.5">
                    <div class="flex items-start justify-between gap-3">
                        <h3 id="dishPreviewTitle" class="font-serif font-semibold text-lg text-[#F6F1E7] leading-snug">Dish Name</h3>
                        <span id="dishPreviewPrice" class="font-serif font-semibold text-base text-[color:var(--mp-gold-bright)] mp-num shrink-0">₱0.00</span>
                    </div>
                    <p id="dishPreviewDesc" class="text-xs text-[#98A0AE] leading-relaxed"></p>
                </div>

                <div class="pt-1 flex items-center justify-between gap-3">
                    <button type="button" id="dishPreviewAddBtn" onclick="adjustPreviewItem(1)"
                            class="mp-btn w-full !min-h-[42px] !py-2 !text-[13px]">
                        <i class="bi bi-plus-lg"></i>
                        <span>Add to Order</span>
                    </button>

                    <div id="dishPreviewStepperWrap" class="hidden w-full flex items-center justify-between gap-2">
                        <div class="mp-dish-stepper flex items-center gap-1.5 bg-[#080C14]/90 border border-[color:var(--mp-hairline-md)] rounded-full p-1">
                            <button type="button" onclick="adjustPreviewItem(-1)" aria-label="Decrease quantity"
                                    class="w-9 h-9 rounded-full bg-white/[0.06] hover:bg-white/15 text-[#C8C2B5] hover:text-white flex items-center justify-center text-sm transition cursor-pointer active:scale-90">
                                <i id="dishPreviewMinusIcon" class="bi bi-dash"></i>
                            </button>
                            <span id="dishPreviewQty" class="w-8 text-center text-sm font-bold text-[#F6F1E7] mp-num">1</span>
                            <button type="button" onclick="adjustPreviewItem(1)" aria-label="Increase quantity"
                                    class="w-9 h-9 rounded-full flex items-center justify-center text-sm font-bold transition cursor-pointer active:scale-90"
                                    style="background:#C9A24A;color:#141006;">
                                <i class="bi bi-plus"></i>
                            </button>
                        </div>
                        <button type="button" onclick="closeDishPreview()"
                                class="mp-btn flex-1 !min-h-[42px] !py-2 !px-4 !text-xs">
                            <i class="bi bi-check2"></i>
                            <span>Done</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- 2. Fixed Bottom Navigation Bar --}}
    @include('guest.partials.bottom-nav', ['active' => 'food'])

</div>

@push('scripts')
<script>
const cart = {};
const prices = {};
const names  = {};
const images = {};
const descriptions = {};
const categoryNames = {};
let activePreviewId = null;

document.querySelectorAll('.food-item-card').forEach(card => {
    const id = card.dataset.id;
    prices[id] = parseFloat(card.dataset.price);
    names[id]  = card.dataset.name;
    images[id] = card.dataset.image || '';
    descriptions[id] = card.dataset.description || '';
    categoryNames[id] = card.dataset.category || 'Times Square Menu';
    cart[id]   = 0;
});

function openDishPreview(id) {
    const key = String(id);
    if (!names[key]) return;
    activePreviewId = key;

    const modal = document.getElementById('dishPreviewModal');
    const card  = document.getElementById('dishPreviewCard');
    const img   = document.getElementById('dishPreviewImg');
    const cat   = document.getElementById('dishPreviewCategory');
    const title = document.getElementById('dishPreviewTitle');
    const price = document.getElementById('dishPreviewPrice');
    const desc  = document.getElementById('dishPreviewDesc');

    const media = document.getElementById('dishPreviewMedia');
    if (img) {
        if (images[key]) {
            img.src = images[key];
            img.alt = names[key];
            img.classList.remove('hidden');
            if (media) media.classList.remove('min-h-[56px]', 'border-b', 'border-white/10');
        } else {
            img.classList.add('hidden');
            if (media) media.classList.add('min-h-[56px]', 'border-b', 'border-white/10');
        }
    }
    if (cat)   cat.textContent = categoryNames[key] || 'Times Square Menu';
    if (title) title.textContent = names[key];
    if (price) price.textContent = '₱' + (prices[key] || 0).toFixed(2);
    if (desc) {
        desc.textContent = descriptions[key] || 'Freshly prepared to order at Times Square Restaurant.';
    }

    syncDishPreviewStepper();

    modal.classList.remove('hidden');
    requestAnimationFrame(() => {
        if (card) {
            card.classList.remove('scale-95');
            card.classList.add('scale-100');
        }
    });
}

function closeDishPreview() {
    const modal = document.getElementById('dishPreviewModal');
    const card  = document.getElementById('dishPreviewCard');
    if (card) {
        card.classList.remove('scale-100');
        card.classList.add('scale-95');
    }
    modal.classList.add('hidden');
    activePreviewId = null;
}

function syncDishPreviewStepper() {
    if (!activePreviewId) return;
    const qty = cart[activePreviewId] || 0;
    const addBtn = document.getElementById('dishPreviewAddBtn');
    const wrap   = document.getElementById('dishPreviewStepperWrap');
    const qtyEl  = document.getElementById('dishPreviewQty');
    const minusI = document.getElementById('dishPreviewMinusIcon');

    if (qty > 0) {
        if (addBtn) addBtn.classList.add('hidden');
        if (wrap)   wrap.classList.remove('hidden');
        if (qtyEl)  qtyEl.textContent = qty;
        if (minusI) minusI.className = qty === 1 ? 'bi bi-trash3' : 'bi bi-dash';
    } else {
        if (addBtn) addBtn.classList.remove('hidden');
        if (wrap)   wrap.classList.add('hidden');
    }
}

function adjustPreviewItem(delta) {
    if (!activePreviewId) return;
    adjustCartItem(activePreviewId, delta);
    syncDishPreviewStepper();
}

document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        const preview = document.getElementById('dishPreviewModal');
        if (preview && !preview.classList.contains('hidden')) {
            closeDishPreview();
        }
    }
});

function adjustCartItem(id, delta) {
    const key = String(id);
    if (cart[key] === undefined) return;
    const next = Math.max(0, Math.min(20, (cart[key] || 0) + delta));
    cart[key] = next;
    const qtyEl = document.getElementById('qty-' + key);
    if (qtyEl) qtyEl.textContent = next;
    updateCart();
    if (activePreviewId === key) syncDishPreviewStepper();
}

function clearAllCart() {
    for (const id of Object.keys(cart)) {
        cart[id] = 0;
        const qtyEl = document.getElementById('qty-' + id);
        if (qtyEl) qtyEl.textContent = '0';
    }
    updateCart();
}

function updateCart() {
    let count = 0, total = 0;
    let summaryHtml = '';
    let inputsHtml  = '';

    for (const [id, qty] of Object.entries(cart)) {
        const card = document.getElementById('card-' + id);
        if (qty > 0) {
            count += qty;
            const sub = qty * prices[id];
            total += sub;
            const thumb = images[id]
                ? `<button type="button" onclick="openDishPreview('${escapeHtml(id)}')" aria-label="Preview ${escapeHtml(names[id])}" class="shrink-0 rounded-lg overflow-hidden border border-[color:var(--mp-hairline-md)] hover:border-[color:var(--mp-gold)] cursor-pointer transition"><img src="${escapeHtml(images[id])}" alt="${escapeHtml(names[id])}" class="w-10 h-10 object-cover block"></button>`
                : '';
            const minusIcon = qty === 1 ? 'bi-trash3' : 'bi-dash';
            const minusTitle = qty === 1 ? 'Remove item' : 'Decrease quantity';
            const minusHover = qty === 1 ? 'hover:bg-rose-500/20 hover:text-rose-300' : 'hover:bg-white/10 hover:text-white';
            summaryHtml += `
                <div class="flex items-center justify-between gap-2.5 py-2.5">
                    <div class="flex items-center gap-2.5 min-w-0 flex-1">
                        ${thumb}
                        <div class="min-w-0 flex-1">
                            <div class="text-[13px] text-[#F6F1E7] font-semibold leading-snug truncate">${escapeHtml(names[id])}</div>
                            <div class="text-[11px] text-[#8C94A4] mp-num mt-0.5">₱${prices[id].toFixed(2)} each &middot; <span class="text-[color:var(--mp-gold-bright)] font-semibold">₱${sub.toFixed(2)}</span></div>
                        </div>
                    </div>
                    <div class="cart-drawer-stepper flex items-center gap-1 shrink-0 bg-[#080C14]/90 border border-[color:var(--mp-hairline-md)] rounded-full p-0.5">
                        <button type="button" onclick="adjustCartItem('${escapeHtml(id)}', -1)" aria-label="${minusTitle}" title="${minusTitle}"
                                class="w-7 h-7 rounded-full bg-white/[0.05] ${minusHover} text-[#C8C2B5] inline-flex items-center justify-center text-xs transition-colors cursor-pointer active:scale-90">
                            <i class="bi ${minusIcon}"></i>
                        </button>
                        <span class="w-5 text-center text-xs font-semibold text-[#F6F1E7] mp-num">${qty}</span>
                        <button type="button" onclick="adjustCartItem('${escapeHtml(id)}', 1)" aria-label="Increase quantity" title="Add one more"
                                class="w-7 h-7 rounded-full inline-flex items-center justify-center text-xs font-bold transition-transform cursor-pointer active:scale-90"
                                style="background:#C9A24A;color:#141006;">
                            <i class="bi bi-plus"></i>
                        </button>
                    </div>
                </div>`;
            inputsHtml += `<input type="hidden" name="items[${id}][id]" value="${id}">
                           <input type="hidden" name="items[${id}][quantity]" value="${qty}">`;
            if (card) card.classList.add('is-selected');
        } else {
            if (card) card.classList.remove('is-selected');
        }
    }

    document.getElementById('cartCount').textContent = count;
    document.getElementById('cartTotal').textContent  = total.toFixed(2);
    document.getElementById('finalTotal').textContent = total.toFixed(2);

    const floatingBar = document.getElementById('floatingCartBar');
    if (floatingBar) {
        if (count > 0) {
            floatingBar.classList.remove('hidden');
        } else {
            floatingBar.classList.add('hidden');
            closeCartDrawer();
        }
    }

    document.getElementById('orderSummary').innerHTML   = summaryHtml || '<div class="text-xs text-[#7D8696] py-4 text-center">Your delivery ticket is empty.</div>';
    document.getElementById('orderItemsInput').innerHTML = inputsHtml;
}

document.querySelectorAll('.qty-btn.plus').forEach(btn => {
    btn.addEventListener('click', () => adjustCartItem(btn.dataset.id, 1));
});

document.querySelectorAll('.qty-btn.minus').forEach(btn => {
    btn.addEventListener('click', () => adjustCartItem(btn.dataset.id, -1));
});

function openCartDrawer() {
    const backdrop = document.getElementById('cartDrawerBackdrop');
    const sheet    = document.getElementById('cartBottomSheet');
    backdrop.classList.remove('hidden');
    sheet.classList.remove('translate-y-full');
    document.documentElement.style.overflow = 'hidden';
    document.body.style.overflow = 'hidden';
}

function closeCartDrawer() {
    const backdrop = document.getElementById('cartDrawerBackdrop');
    const sheet    = document.getElementById('cartBottomSheet');
    sheet.classList.add('translate-y-full');
    document.documentElement.style.overflow = '';
    document.body.style.overflow = '';
    setTimeout(() => {
        backdrop.classList.add('hidden');
    }, 250);
}

function filterCategory(catId, btn) {
    document.querySelectorAll('.cat-pill').forEach(p => {
        p.classList.remove('is-active');
    });
    btn.classList.add('is-active');

    if (catId === 'all') {
        document.querySelectorAll('.category-block').forEach(b => b.classList.remove('hidden'));
    } else {
        document.querySelectorAll('.category-block').forEach(b => {
            b.classList.toggle('hidden', b.id !== catId);
        });
    }
}

document.querySelectorAll('.instruction-chip').forEach(chip => {
    chip.addEventListener('click', function() {
        const text = this.getAttribute('data-text');
        const notes = document.getElementById('orderNotes');
        if (!notes.value.trim()) {
            notes.value = text;
        } else if (!notes.value.includes(text)) {
            notes.value = notes.value.trim() + ' ' + text;
        }
        this.classList.toggle('is-active');
    });
});

function formatTime12h(hhmm) {
    if (!hhmm || !hhmm.includes(':')) return '';
    const [hRaw, mRaw] = hhmm.split(':');
    const h = parseInt(hRaw, 10);
    const m = parseInt(mRaw, 10);
    if (isNaN(h) || isNaN(m)) return hhmm;
    const ampm = h >= 12 ? 'PM' : 'AM';
    const h12 = h % 12 === 0 ? 12 : h % 12;
    return `${h12}:${String(m).padStart(2, '0')} ${ampm}`;
}

function pickMealPreset(hhmm, btn) {
    const timeInput = document.getElementById('scheduleTimeInput');
    const todayRadio = document.getElementById('schedDateToday');
    const tomorrowRadio = document.getElementById('schedDateTomorrow');
    if (timeInput) timeInput.value = hhmm;

    const now = new Date();
    const [h, m] = hhmm.split(':').map(Number);
    const candidate = new Date(now.getFullYear(), now.getMonth(), now.getDate(), h, m, 0);
    if (candidate.getTime() <= now.getTime() + 15 * 60000) {
        if (tomorrowRadio) tomorrowRadio.checked = true;
    } else {
        if (todayRadio) todayRadio.checked = true;
    }

    document.querySelectorAll('.meal-preset-btn').forEach(b => b.classList.remove('is-active'));
    if (btn) btn.classList.add('is-active');
    syncOrderPreferences();
}

function syncOrderPreferences() {
    const modeInput = document.querySelector('input[name="dining_mode"]:checked');
    const payInput  = document.querySelector('input[name="payment_method"]:checked');
    const schedModeInput = document.querySelector('input[name="schedule_mode"]:checked');
    const schedDateInput = document.querySelector('input[name="schedule_date"]:checked');
    const schedTimeInput = document.getElementById('scheduleTimeInput');
    const schedPanel     = document.getElementById('schedulePickerPanel');
    const schedNote      = document.getElementById('scheduleHelperNote');

    const mode = modeInput ? modeInput.value : 'room_delivery';
    const pay  = payInput ? payInput.value : 'pay_on_arrival';
    const isScheduled = schedModeInput && schedModeInput.value === 'scheduled';
    const schedDay = (schedDateInput && schedDateInput.value === 'tomorrow') ? 'Tomorrow' : 'Today';
    const schedTimeVal = schedTimeInput ? schedTimeInput.value : '19:00';
    const schedTimePretty = formatTime12h(schedTimeVal);
    const roomNum = @json($room->room_number);

    if (schedPanel) {
        schedPanel.classList.toggle('hidden', !isScheduled);
    }
    if (schedTimeInput) {
        schedTimeInput.disabled = !isScheduled;
    }
    document.querySelectorAll('input[name="schedule_date"]').forEach(el => {
        el.disabled = !isScheduled;
    });
    if (schedNote && isScheduled) {
        schedNote.innerHTML = `<i class="bi bi-clock-history mr-1"></i>Kitchen will prepare this fresh for <strong>${schedDay} at ${schedTimePretty}</strong>. Planning both Lunch &amp; Dinner? Submit each meal separately.`;
    }

    const headerTitle = document.getElementById('cartHeaderTitle');
    const headerSub   = document.getElementById('cartHeaderSubtitle');
    const headerIcon  = document.getElementById('cartHeaderIcon');
    const payDirectTitle = document.getElementById('payDirectTitle');
    const payDirectSub   = document.getElementById('payDirectSub');
    const totalLabel  = document.getElementById('cartTotalLabel');
    const totalSub    = document.getElementById('cartTotalSub');
    const submitText  = document.getElementById('placeOrderBtnText');

    const isDineIn = mode === 'dine_in';
    const isDirect = pay === 'pay_on_arrival';

    if (payDirectTitle) payDirectTitle.textContent = isDineIn ? 'Pay at Cashier' : 'Pay on Delivery';
    if (payDirectSub) {
        payDirectSub.textContent = isDineIn
            ? 'Pay Cash at Times Square Cashier'
            : 'Cash to server upon arrival';
    }

    if (headerIcon) {
        headerIcon.className = isDineIn ? 'bi bi-cup-hot' : 'bi bi-receipt';
    }
    if (headerTitle) {
        headerTitle.textContent = isDineIn ? 'Times Square Pre-Order' : 'Room Delivery Ticket';
    }
    if (headerSub) {
        const payTag = isDirect
            ? (isDineIn ? 'Pay Cash at Times Square Cashier' : 'Pay on delivery (Cash)')
            : 'Charged to Room Folio';
        headerSub.innerHTML = isDineIn
            ? `Ground Floor Restaurant &middot; <strong class="text-[color:var(--mp-gold-bright)]">Room ${escapeHtml(roomNum)}</strong> &middot; ${payTag}`
            : `Room <strong class="text-[color:var(--mp-gold-bright)]">${escapeHtml(roomNum)}</strong> &middot; ${payTag}`;
    }

    if (totalLabel) {
        totalLabel.textContent = isDirect ? 'Amount to Pay' : 'Charge to Room Folio';
    }
    if (totalSub) {
        if (isDirect) {
            totalSub.textContent = isDineIn
                ? 'Pay Cash at Times Square Cashier'
                : `Pay Cash upon arrival at Room ${roomNum}`;
        } else {
            totalSub.textContent = `Room ${roomNum} Account Folio (+10% SC at FO Check-Out)`;
        }
    }
    if (submitText) {
        if (isScheduled) {
            submitText.textContent = `Schedule ${isDineIn ? 'Dine-In' : 'Order'} · ${schedDay} ${schedTimePretty}`;
        } else {
            submitText.textContent = isDineIn
                ? 'Pre-Order for Times Square Dine-In'
                : 'Confirm & Send to Kitchen';
        }
    }
}

(function initDefaultScheduleTime() {
    const timeInput = document.getElementById('scheduleTimeInput');
    const tomorrowRadio = document.getElementById('schedDateTomorrow');
    if (!timeInput) return;
    const now = new Date();
    const targetHour = now.getHours() + 2;
    if (targetHour >= 23 || targetHour < 6) {
        timeInput.value = '12:00';
        if (now.getHours() >= 21 && tomorrowRadio) tomorrowRadio.checked = true;
    } else {
        timeInput.value = String(targetHour).padStart(2, '0') + ':00';
    }
})();

syncOrderPreferences();

document.getElementById('foodOrderForm').addEventListener('submit', function(e) {
    let hasItems = false;
    for (const qty of Object.values(cart)) {
        if (qty > 0) { hasItems = true; break; }
    }
    if (!hasItems) {
        e.preventDefault();
        alert('Your delivery ticket is empty. Please add at least one dish.');
        return;
    }
    const btn = document.getElementById('placeOrderBtn');
    btn.innerHTML = '<span class="inline-block w-4 h-4 border-2 border-[#140F04] border-t-transparent rounded-full animate-spin mr-1.5"></span>Sending to Kitchen...';
    btn.disabled = true;
});
</script>
@endpush
@endsection
