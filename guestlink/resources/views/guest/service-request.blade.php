{{-- File: guestlink/resources/views/guest/service-request.blade.php --}}
@extends('layouts.guest')
@section('title', 'Guest Service Request')

@push('styles')
<style>
    @keyframes svcShimmerAnim {
        0% { background-position: -200% 0; }
        100% { background-position: 200% 0; }
    }
    .svc-shimmer-bg {
        background: linear-gradient(90deg, rgba(201,162,74,0.08) 0%, rgba(201,162,74,0.26) 50%, rgba(201,162,74,0.08) 100%);
        background-size: 200% 100%;
        animation: svcShimmerAnim 2s infinite linear;
    }
    .mp-viewfinder {
        position: relative;
        background: rgba(7, 11, 19, 0.72);
        border: 1px dashed rgba(201, 162, 74, 0.35);
        border-radius: 16px;
        transition: border-color .25s ease, background .25s ease;
    }
    .mp-viewfinder:hover, .mp-viewfinder.is-drag {
        border-color: var(--mp-gold-bright);
        background: rgba(201, 162, 74, 0.05);
    }
    html[data-theme="light"] body .mp-viewfinder {
        background: #F8FAFC !important;
        border-color: #CBD5E1 !important;
    }
    html[data-theme="light"] body .mp-viewfinder:hover,
    html[data-theme="light"] body .mp-viewfinder.is-drag {
        background: #FEFBF2 !important;
        border-color: #C49B3E !important;
    }
</style>
@endpush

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
            <form method="POST" action="{{ route('guest.service.store', $token) }}" enctype="multipart/form-data" id="serviceForm" class="space-y-4">
                @csrf

                {{-- 0. Photo Evidence (Recommended) --}}
                <div>
                    <div class="flex items-center justify-between mb-2">
                        <label class="mp-label !mb-0 flex items-center gap-1.5">
                            <span>Photo Evidence</span>
                            <span class="normal-case tracking-normal text-[11px] font-medium text-[color:var(--mp-gold)]">(Recommended)</span>
                        </label>
                        <span class="text-[11px] text-[#98A0AE] inline-flex items-center gap-1">
                            <i class="bi bi-stars text-[color:var(--mp-gold)]"></i> AI Vision
                        </span>
                    </div>

                    <input type="file" id="svcCameraInput" accept="image/*" capture="environment" class="hidden">
                    <input type="file" id="svcGalleryInput" name="photo" accept="image/*" class="hidden">

                    <div id="svcDropzoneArea" class="mp-viewfinder p-4 text-center cursor-pointer">
                        <div class="flex flex-col items-center space-y-2">
                            <span class="mp-icon !w-10 !h-10 !rounded-full text-base">
                                <i class="bi bi-camera"></i>
                            </span>
                            <div>
                                <div class="text-[13px] font-medium text-[#F6F1E7]">Capture or upload a photo</div>
                                <p class="text-[11px] text-[#7D8696] mt-0.5">Show what you need for faster housekeeping help</p>
                            </div>
                            <div class="grid grid-cols-2 gap-2 w-full pt-1.5">
                                <button type="button" id="btnSvcCaptureCamera" class="mp-btn !min-h-[38px] !py-1.5 !px-3 !text-xs">
                                    <i class="bi bi-camera-fill"></i> Take Photo
                                </button>
                                <button type="button" id="btnSvcUploadGallery" class="mp-btn-ghost !min-h-[38px] !py-1.5 !px-3 !text-xs">
                                    <i class="bi bi-image"></i> Gallery
                                </button>
                            </div>
                        </div>
                    </div>

                    {{-- Live Photo Preview --}}
                    <div id="svcPhotoPreviewContainer" class="hidden mt-2.5 rounded-2xl border border-[color:var(--mp-line)] bg-[#080C14] p-3 relative">
                        <div class="relative rounded-xl overflow-hidden max-h-52 bg-black flex items-center justify-center border border-[color:var(--mp-hairline)]">
                            <img id="svcPhotoPreviewImg" alt="Attached request photo" class="w-full max-h-52 object-cover">
                            <button type="button" id="btnSvcRemovePhoto" aria-label="Remove Photo" title="Remove Photo"
                                    class="mp-photo-control absolute top-2.5 right-2.5 w-8 h-8 rounded-full bg-[#080C14]/85 backdrop-blur-md border border-white/15 text-[#E7E2D7] hover:bg-rose-600 hover:text-white flex items-center justify-center text-xs transition-colors cursor-pointer">
                                <i class="bi bi-x-lg"></i>
                            </button>
                        </div>
                        <div class="flex flex-wrap items-center justify-between gap-2 mt-2.5 pt-2 border-t border-[color:var(--mp-hairline)] text-xs">
                            <div class="flex items-center gap-1.5 text-[#C8C2B5] min-w-0 max-w-full">
                                <i class="bi bi-check-circle-fill text-emerald-400 shrink-0"></i>
                                <span id="svcPhotoFileName" class="truncate max-w-[160px] font-mono text-[11px]">photo.jpg</span>
                            </div>
                            <div class="flex items-center gap-1.5 flex-wrap shrink-0">
                                <button type="button" id="btnSvcRetake" class="mp-chip !py-1 !px-2 !text-[11px]">
                                    <i class="bi bi-camera"></i> Retake
                                </button>
                                <button type="button" id="btnSvcReplace" class="mp-chip !py-1 !px-2 !text-[11px]">
                                    <i class="bi bi-image"></i> Replace
                                </button>
                                <button type="button" id="btnSvcReanalyze" class="mp-chip is-active !py-1 !px-2 !text-[11px]">
                                    <i class="bi bi-stars"></i> Re-Scan
                                </button>
                            </div>
                        </div>
                    </div>

                    {{-- AI Photo Inspection Banner --}}
                    <div id="svcAiScanBanner" class="hidden mt-2.5 rounded-2xl border border-[color:var(--mp-line-strong)] bg-[rgba(201,162,74,0.06)] p-3.5 space-y-2">
                        <div class="flex items-center justify-between gap-2">
                            <div class="flex items-center gap-2 min-w-0">
                                <span class="inline-block w-3.5 h-3.5 border-2 border-[color:var(--mp-gold)] border-t-transparent rounded-full animate-spin shrink-0" id="svcAiScanSpinner"></span>
                                <span id="svcAiScanIcon" class="hidden text-[color:var(--mp-gold-bright)]"><i class="bi bi-stars"></i></span>
                                <span id="svcAiScanTitle" class="text-xs font-semibold text-[#F6F1E7] truncate">Inspecting photo with Gemini AI...</span>
                            </div>
                            <span id="svcAiScanBadge" class="hidden mp-status-pill !py-0.5 !px-2 !text-[10px]">AI Vision</span>
                        </div>
                        <div id="svcAiScanShimmer" class="space-y-1.5">
                            <div class="h-2 rounded-full svc-shimmer-bg w-full"></div>
                            <div class="h-2 rounded-full svc-shimmer-bg w-3/4"></div>
                        </div>
                        <div id="svcAiScanResult" class="hidden space-y-2"></div>
                    </div>
                </div>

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

                {{-- 2. Request Category (Luxury slide-up sheet synced with Quick Select & AI Vision) --}}
                @include('guest.partials.category-picker', [
                    'categories'  => $categories,
                    'label'       => 'Category',
                    'placeholder' => 'Select Category (Optional)',
                    'eyebrow'     => 'Housekeeping & Concierge',
                    'sheetTitle'  => 'Select Service Category',
                ])

                {{-- 3. Request Details --}}
                <div>
                    <div class="flex items-center justify-between mb-1.5">
                        <label for="descTextarea" class="mp-label !mb-0">
                            Details <span class="text-rose-400" id="descRequiredAsterisk">*</span>
                        </label>
                        <span id="charCounter" class="text-[11px] text-[#7D8696] mp-num">0 / 1000</span>
                    </div>
                    <textarea name="description" id="descTextarea" rows="3" required minlength="10" maxlength="1000"
                              placeholder="Tell us how we can make your stay more comfortable (or attach a photo above)..."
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

let categorySource = '';
let settingCatProgrammatically = false;

function escapeDetailRegExp(str) {
    return str.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
}

function appendDetailSnippet(current, snippet) {
    const trimmed = (current || '').trim();
    const cleanSnippet = (snippet || '').trim();
    if (!cleanSnippet) return trimmed;
    if (!trimmed) return cleanSnippet;
    if (trimmed.includes(cleanSnippet)) return current;
    return `${trimmed}\n${cleanSnippet}`;
}

function removeDetailSnippet(current, snippet) {
    const cleanSnippet = (snippet || '').trim();
    if (!current || !cleanSnippet) return (current || '').trim();
    const escaped = escapeDetailRegExp(cleanSnippet);
    return current
        .replace(new RegExp(`(^|\\n)[ \\t]*(?:\\[(?:AI Photo Description|AI Diagnostic Inspection)\\]:\\s*)?${escaped}[ \\t]*(?:\\n|$)`, 'g'), '$1')
        .replace(new RegExp(`[ \\t]*(?:\\[(?:AI Photo Description|AI Diagnostic Inspection)\\]:\\s*)?${escaped}[ \\t]*`, 'g'), ' ')
        .replace(/^[ \t]*\n+|\n+[ \t]*$/g, '')
        .replace(/\n{3,}/g, '\n\n')
        .trim();
}

function applyCategorySelection(index, source) {
    if (!catSelect) return;
    settingCatProgrammatically = true;
    catSelect.selectedIndex = index;
    catSelect.dispatchEvent(new Event('change'));
    if (window.syncCategoryPicker) window.syncCategoryPicker(source === 'ai');
    settingCatProgrammatically = false;
    categorySource = index > 0 ? source : '';
}

function selectCategoryByKey(catKey, source) {
    if (!catSelect || !catKey) return false;
    const key = catKey.toLowerCase();
    for (let i = 1; i < catSelect.options.length; i++) {
        const optText = (catSelect.options[i].getAttribute('data-name') || catSelect.options[i].text).toLowerCase();
        if (optText.includes(key)) {
            applyCategorySelection(i, source);
            return true;
        }
    }
    return false;
}

function syncQuickChipsFromTextarea() {
    const val = textarea ? textarea.value : '';
    document.querySelectorAll('.quick-chip').forEach(chip => {
        const chipText = (chip.getAttribute('data-text') || '').trim();
        chip.classList.toggle('is-active', Boolean(chipText && val.includes(chipText)));
    });
}

if (catSelect) {
    catSelect.addEventListener('change', function() {
        if (!settingCatProgrammatically) {
            categorySource = this.value ? 'manual' : '';
        }
    });
}

if (textarea) {
    textarea.addEventListener('input', () => {
        updateCount();
        syncQuickChipsFromTextarea();
    });
}
updateCount();

document.querySelectorAll('.quick-chip').forEach(chip => {
    chip.addEventListener('click', function() {
        const text = (this.getAttribute('data-text') || '').trim();
        const catKey = this.getAttribute('data-category');
        const wasActive = this.classList.contains('is-active');

        if (wasActive) {
            this.classList.remove('is-active');
            if (textarea) {
                textarea.value = removeDetailSnippet(textarea.value, text);
            }
            if (catSelect && categorySource === 'chip') {
                const remainingChips = Array.from(document.querySelectorAll('.quick-chip.is-active'));
                const nextChipWithCat = remainingChips.reverse().find(c => c.getAttribute('data-category'));
                if (nextChipWithCat) {
                    selectCategoryByKey(nextChipWithCat.getAttribute('data-category'), 'chip');
                } else {
                    applyCategorySelection(0, '');
                }
            }
            updateCount();
            syncQuickChipsFromTextarea();
            if (textarea) textarea.focus();
            return;
        }

        this.classList.add('is-active');
        if (textarea) {
            textarea.value = appendDetailSnippet(textarea.value, text);
        }

        if (catSelect && catKey && (!catSelect.value || categorySource === 'chip')) {
            selectCategoryByKey(catKey, 'chip');
        }

        updateCount();
        syncQuickChipsFromTextarea();
        if (textarea) textarea.focus();
    });
});

window.addEventListener('DOMContentLoaded', () => {
    updateCount();
    syncQuickChipsFromTextarea();
    const urlParams = new URLSearchParams(window.location.search);
    const catParam = urlParams.get('category');
    if (catParam && catSelect) {
        for (let i = 0; i < catSelect.options.length; i++) {
            const optText = (catSelect.options[i].getAttribute('data-name') || catSelect.options[i].text).toLowerCase();
            if (optText.includes(catParam.toLowerCase())) {
                catSelect.selectedIndex = i;
                catSelect.dispatchEvent(new Event('change'));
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

// Photo Evidence Capture, Compression & Optional AI Vision
(function initServicePhotoUpload() {
    const camIn   = document.getElementById('svcCameraInput');
    const galIn   = document.getElementById('svcGalleryInput');
    const drop    = document.getElementById('svcDropzoneArea');
    const preview = document.getElementById('svcPhotoPreviewContainer');
    const imgEl   = document.getElementById('svcPhotoPreviewImg');
    const nameEl  = document.getElementById('svcPhotoFileName');
    const banner  = document.getElementById('svcAiScanBanner');
    const spinner = document.getElementById('svcAiScanSpinner');
    const iconEl  = document.getElementById('svcAiScanIcon');
    const titleEl = document.getElementById('svcAiScanTitle');
    const badgeEl = document.getElementById('svcAiScanBadge');
    const shimmer = document.getElementById('svcAiScanShimmer');
    const result  = document.getElementById('svcAiScanResult');
    if (!camIn || !galIn || !drop) return;

    const btnCam = document.getElementById('btnSvcCaptureCamera');
    const btnGal = document.getElementById('btnSvcUploadGallery');
    const btnRem = document.getElementById('btnSvcRemovePhoto');
    const btnRet = document.getElementById('btnSvcRetake');
    const btnRep = document.getElementById('btnSvcReplace');
    const btnRes = document.getElementById('btnSvcReanalyze');

    let currentSvcPhotoFile = null;
    let lastSvcAiDescription = '';

    if (btnCam) btnCam.addEventListener('click', (e) => { e.stopPropagation(); camIn.click(); });
    if (btnGal) btnGal.addEventListener('click', (e) => { e.stopPropagation(); galIn.click(); });
    if (btnRet) btnRet.addEventListener('click', (e) => { e.stopPropagation(); camIn.click(); });
    if (btnRep) btnRep.addEventListener('click', (e) => { e.stopPropagation(); galIn.click(); });
    if (btnRes) btnRes.addEventListener('click', (e) => { e.stopPropagation(); if (currentSvcPhotoFile) analyzeSvcPhotoWithAI(currentSvcPhotoFile); });
    drop.addEventListener('click', () => camIn.click());

    drop.addEventListener('dragover', (e) => { e.preventDefault(); drop.classList.add('is-drag'); });
    drop.addEventListener('dragleave', () => drop.classList.remove('is-drag'));
    drop.addEventListener('drop', (e) => {
        e.preventDefault();
        drop.classList.remove('is-drag');
        if (e.dataTransfer.files && e.dataTransfer.files[0]) {
            handleSvcPhoto(e.dataTransfer.files[0], galIn);
        }
    });

    function compressPhoto(file, maxW = 1200, q = 0.82) {
        return new Promise((resolve) => {
            if (!file || !file.type || !file.type.startsWith('image/') || file.size < 250 * 1024) {
                resolve(file);
                return;
            }
            const img = new Image();
            const url = URL.createObjectURL(file);
            img.onload = () => {
                URL.revokeObjectURL(url);
                let w = img.width, h = img.height;
                if (w > maxW || h > maxW) {
                    if (w > h) { h = Math.round((h * maxW) / w); w = maxW; }
                    else { w = Math.round((w * maxW) / h); h = maxW; }
                }
                const canvas = document.createElement('canvas');
                canvas.width = w; canvas.height = h;
                const ctx = canvas.getContext('2d');
                if (!ctx) { resolve(file); return; }
                try {
                    ctx.drawImage(img, 0, 0, w, h);
                    canvas.toBlob((blob) => {
                        if (blob && blob.size < file.size) {
                            resolve(new File([blob], file.name.replace(/\.[^/.]+$/, '') + '.jpg', { type: 'image/jpeg', lastModified: Date.now() }));
                        } else {
                            resolve(file);
                        }
                    }, 'image/jpeg', q);
                } catch (err) {
                    resolve(file);
                }
            };
            img.onerror = () => { URL.revokeObjectURL(url); resolve(file); };
            img.src = url;
        });
    }

    async function handleSvcPhoto(file, sourceInput) {
        if (!file) return;
        currentSvcPhotoFile = file;
        // Set form input name and optional description immediately so fast submit never loses photo
        if (sourceInput === camIn) {
            camIn.name = 'photo';
            galIn.removeAttribute('name');
        } else {
            galIn.name = 'photo';
            camIn.removeAttribute('name');
        }
        if (textarea) {
            textarea.removeAttribute('required');
            textarea.removeAttribute('minlength');
            const ast = document.getElementById('descRequiredAsterisk');
            if (ast) ast.classList.add('hidden');
        }

        nameEl.textContent = `${file.name || 'photo.jpg'} (${(file.size / 1024).toFixed(0)} KB)`;
        const reader = new FileReader();
        reader.onload = (e) => {
            imgEl.src = e.target.result;
            preview.classList.remove('hidden');
            drop.classList.add('hidden');
        };
        reader.readAsDataURL(file);

        const optimized = await compressPhoto(file);
        currentSvcPhotoFile = optimized;
        try {
            const dt = new DataTransfer();
            dt.items.add(optimized);
            sourceInput.files = dt.files;
        } catch (e) {}

        analyzeSvcPhotoWithAI(optimized);
    }

    async function analyzeSvcPhotoWithAI(file) {
        banner.classList.remove('hidden');
        spinner.classList.remove('hidden');
        iconEl.classList.add('hidden');
        badgeEl.classList.add('hidden');
        shimmer.classList.remove('hidden');
        result.classList.add('hidden');
        titleEl.textContent = 'Inspecting photo with Gemini AI...';

        const optimized = file;
        const currentText = textarea ? textarea.value.trim() : '';
        const guestNotesForAi = (currentText && currentText !== lastSvcAiDescription) ? currentText : '';

        const fd = new FormData();
        fd.append('photo', optimized);
        fd.append('filename', optimized.name || file.name || '');
        fd.append('notes', guestNotesForAi);
        fd.append('_token', '{{ csrf_token() }}');

        fetch('{{ route("guest.service.analyze", $token) }}', {
            method: 'POST',
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            body: fd,
        })
        .then(r => r.ok ? r.json() : Promise.reject(r.status))
        .then(data => {
            spinner.classList.add('hidden');
            iconEl.classList.remove('hidden');
            badgeEl.classList.remove('hidden');
            shimmer.classList.add('hidden');
            result.classList.remove('hidden');
            titleEl.textContent = 'Visual Inspection Complete';

            const prioLower = String(data.priority || 'low').toLowerCase();
            const priorityColor = prioLower === 'urgent'
                ? 'bg-rose-500/15 text-rose-300 border-rose-500/35'
                : (prioLower === 'high'
                    ? 'bg-[rgba(201,162,74,0.15)] text-[#E6CA7A] border-[rgba(201,162,74,0.4)]'
                    : 'bg-sky-500/15 text-sky-300 border-sky-500/30');

            result.innerHTML = `
                <div class="font-serif font-semibold text-sm text-[#F6F1E7]">${escapeHtml(data.issue_detected || 'Photo Reviewed')}</div>
                <div class="flex items-center gap-1.5 flex-wrap pt-0.5">
                    <span class="px-2 py-0.5 rounded-md text-[11px] font-semibold uppercase border ${priorityColor}">
                        ${escapeHtml(data.priority || 'Low')} Priority
                    </span>
                    <span class="px-2 py-0.5 rounded-md text-[11px] font-medium bg-white/[0.04] text-[#E6CA7A] border border-white/10">
                        ${escapeHtml(data.department || 'Housekeeping')}
                    </span>
                    <span class="px-2 py-0.5 rounded-md text-[11px] font-medium bg-white/[0.04] text-[#C8C2B5] border border-white/10">
                        ${escapeHtml(data.category || 'Room Cleaning')}
                    </span>
                </div>
                <div class="text-xs text-[#98A0AE] leading-relaxed pt-1">
                    ${escapeHtml(data.reason || 'Photo analyzed by Madison Park AI assistant.')}
                </div>
            `;

            if (data.category && catSelect && categorySource !== 'manual') {
                let matched = false;
                const searchCat = data.category.toLowerCase();
                for (let i = 1; i < catSelect.options.length; i++) {
                    const optVal = catSelect.options[i].value;
                    const optText = (catSelect.options[i].getAttribute('data-name') || catSelect.options[i].text).toLowerCase();
                    if ((data.category_id && optVal == data.category_id) || optText.includes(searchCat) || searchCat.includes(optText)) {
                        applyCategorySelection(i, 'ai');
                        matched = true;
                        break;
                    }
                }
                if (!matched && Number.isInteger(Number(data.category_id)) && Number(data.category_id) > 0) {
                    const arrangedOpt = document.createElement('option');
                    arrangedOpt.value = String(Number(data.category_id));
                    arrangedOpt.setAttribute('data-name', searchCat);
                    arrangedOpt.textContent = `${data.category} (AI Classified)`;
                    catSelect.appendChild(arrangedOpt);
                    applyCategorySelection(catSelect.options.length - 1, 'ai');
                }
            }

            if (data.suggested_description && textarea) {
                let base = textarea.value;
                if (lastSvcAiDescription) {
                    base = removeDetailSnippet(base, lastSvcAiDescription);
                }
                textarea.value = appendDetailSnippet(base, data.suggested_description);
                lastSvcAiDescription = data.suggested_description;
                updateCount();
                syncQuickChipsFromTextarea();
                textarea.classList.add('border-[color:var(--mp-gold-bright)]');
                setTimeout(() => textarea.classList.remove('border-[color:var(--mp-gold-bright)]'), 1800);
            }
        })
        .catch(() => {
            spinner.classList.add('hidden');
            iconEl.classList.remove('hidden');
            shimmer.classList.add('hidden');
            result.classList.remove('hidden');
            titleEl.textContent = 'Photo Attached';
            result.innerHTML = '<span class="text-xs text-[#C8C2B5]">Photo attached and ready to send to Front Desk &amp; Housekeeping.</span>';
        });
    }

    camIn.addEventListener('change', function() { if (this.files && this.files[0]) handleSvcPhoto(this.files[0], camIn); });
    galIn.addEventListener('change', function() { if (this.files && this.files[0]) handleSvcPhoto(this.files[0], galIn); });

    if (btnRem) {
        btnRem.addEventListener('click', (e) => {
            e.stopPropagation();
            currentSvcPhotoFile = null;
            if (textarea && lastSvcAiDescription) {
                textarea.value = removeDetailSnippet(textarea.value, lastSvcAiDescription);
                updateCount();
                syncQuickChipsFromTextarea();
            }
            lastSvcAiDescription = '';
            camIn.value = '';
            galIn.value = '';
            galIn.name = 'photo';
            camIn.removeAttribute('name');
            imgEl.removeAttribute('src');
            preview.classList.add('hidden');
            drop.classList.remove('hidden');
            banner.classList.add('hidden');
            if (textarea) {
                textarea.setAttribute('required', 'required');
                textarea.setAttribute('minlength', '10');
                const ast = document.getElementById('descRequiredAsterisk');
                if (ast) ast.classList.remove('hidden');
            }
        });
    }
})();
</script>
@endpush
@endsection
