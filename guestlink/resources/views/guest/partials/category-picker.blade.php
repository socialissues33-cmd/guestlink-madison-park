@php
    $placeholderText = $placeholder ?? 'Select Category (Optional)';
    $eyebrowText = $eyebrow ?? 'Request Category';
    $sheetTitleText = $sheetTitle ?? 'Choose a Category';
@endphp

<div class="relative">
    <label for="mpCategoryTrigger" class="mp-label">{{ $label ?? 'Category' }}</label>

    {{-- Hidden native <select> preserves form submission, old() state, Quick Chips & AI Vision JS --}}
    <select name="category_id" id="categorySelect" class="sr-only" tabindex="-1" aria-hidden="true">
        <option value="">{{ $placeholderText }}</option>
        @foreach($categories as $cat)
        <option value="{{ $cat->id }}" data-name="{{ strtolower($cat->name) }}" {{ old('category_id') == $cat->id ? 'selected' : '' }}>
            {{ $cat->name }}
        </option>
        @endforeach
    </select>

    {{-- Luxury Interactive Category Trigger --}}
    <button type="button"
            id="mpCategoryTrigger"
            aria-haspopup="listbox"
            aria-expanded="false"
            aria-controls="mpCategorySheetDialog"
            class="mp-cat-trigger">
        <span class="mp-cat-trigger-ico" id="mpCategoryTriggerIconWrap">
            <i class="bi bi-tag" id="mpCategoryTriggerIcon"></i>
        </span>
        <span class="mp-cat-trigger-text is-placeholder" id="mpCategoryTriggerLabel">
            {{ $placeholderText }}
        </span>
        <span class="mp-cat-trigger-badge" id="mpCategoryTriggerBadge">Optional</span>
        <i class="bi bi-chevron-down mp-cat-trigger-chevron" id="mpCategoryTriggerChevron"></i>
    </button>
</div>

{{-- Mobile-First Slide-Up Category Bottom Sheet --}}
<div id="mpCategorySheetBackdrop"
     class="hidden fixed inset-0 z-[9996] flex items-end justify-center bg-black/70 backdrop-blur-sm transition-opacity duration-200 opacity-0"
     role="dialog"
     aria-modal="true"
     aria-labelledby="mpCategorySheetHeading">
    <div id="mpCategorySheetDialog"
         class="mp-cat-sheet w-full max-w-md mx-auto rounded-t-[24px] px-4 pt-3 pb-6 translate-y-full transition-transform duration-200">
        {{-- Top drag handle --}}
        <div class="w-10 h-1 rounded-full bg-white/15 mx-auto mb-3 mp-cat-handle"></div>

        <div class="flex items-start justify-between gap-3 pb-3 mb-3 border-b border-[color:var(--mp-hairline)]">
            <div class="min-w-0">
                <p class="mp-eyebrow !mb-0.5">{{ $eyebrowText }}</p>
                <h2 id="mpCategorySheetHeading" class="font-serif text-[1.1rem] font-semibold text-[#F6F1E7] leading-snug mp-cat-heading">
                    {{ $sheetTitleText }}
                </h2>
                <p class="text-[11.5px] text-[#8C94A4] mt-0.5 mp-cat-sub">
                    Tap an option below to route your request directly.
                </p>
            </div>
            <button type="button"
                    id="mpCategorySheetClose"
                    aria-label="Close category selector"
                    class="mp-cat-close w-8 h-8 rounded-full flex items-center justify-center shrink-0 cursor-pointer transition-colors">
                <i class="bi bi-x-lg text-xs"></i>
            </button>
        </div>

        <div id="mpCategorySheetList"
             role="listbox"
             aria-label="{{ $sheetTitleText }}"
             class="space-y-1.5 max-h-[54dvh] overflow-y-auto pr-0.5 no-scrollbar">
        </div>
    </div>
</div>

@once
<script>
(() => {
    function iconForCategory(name, isEmpty) {
        if (isEmpty) return 'bi-slash-circle';
        const n = (name || '').toLowerCase();
        if (n.includes('towel')) return 'bi-layers';
        if (n.includes('clean') || n.includes('makeup') || n.includes('house')) return 'bi-brush';
        if (n.includes('pillow') || n.includes('bed') || n.includes('blanket')) return 'bi-moon-stars';
        if (n.includes('laundry')) return 'bi-basket';
        if (n.includes('wake')) return 'bi-alarm';
        if (n.includes('event') || n.includes('hall') || n.includes('banquet')) return 'bi-bank';
        if (n.includes('dining') || n.includes('reserv') || n.includes('food')) return 'bi-cup-hot';
        if (n.includes('concierge') || n.includes('front')) return 'bi-bell';
        if (n.includes('air') || n.includes('ac') || n.includes('cool')) return 'bi-snow';
        if (n.includes('plumb') || n.includes('water') || n.includes('leak') || n.includes('bath')) return 'bi-droplet';
        if (n.includes('electr') || n.includes('light') || n.includes('power')) return 'bi-lightning-charge';
        if (n.includes('door') || n.includes('lock') || n.includes('key')) return 'bi-key';
        if (n.includes('tv') || n.includes('wifi') || n.includes('internet') || n.includes('tech')) return 'bi-tv';
        if (n.includes('ai classified')) return 'bi-stars';
        return 'bi-tag';
    }

    function initCategoryPicker() {
        const select   = document.getElementById('categorySelect');
        const trigger  = document.getElementById('mpCategoryTrigger');
        const lbl      = document.getElementById('mpCategoryTriggerLabel');
        const ico      = document.getElementById('mpCategoryTriggerIcon');
        const badge    = document.getElementById('mpCategoryTriggerBadge');
        const chevron  = document.getElementById('mpCategoryTriggerChevron');
        const backdrop = document.getElementById('mpCategorySheetBackdrop');
        const dialog   = document.getElementById('mpCategorySheetDialog');
        const closeBtn = document.getElementById('mpCategorySheetClose');
        const listEl   = document.getElementById('mpCategorySheetList');
        if (!select || !trigger || !backdrop || !dialog || !listEl) return;

        let lastSelectedVal = select.value;

        function renderOptions() {
            const currVal = select.value;
            listEl.innerHTML = '';

            Array.from(select.options).forEach((opt) => {
                const isEmpty = opt.value === '';
                const isActive = opt.value === currVal;
                const cleanLabel = isEmpty ? 'No Category (Let Staff / Madi AI Route)' : opt.textContent.trim();
                const iconCls = iconForCategory(opt.textContent, isEmpty);

                const row = document.createElement('button');
                row.type = 'button';
                row.setAttribute('role', 'option');
                row.setAttribute('aria-selected', isActive ? 'true' : 'false');
                row.className = 'mp-cat-option' + (isActive ? ' is-selected' : '');

                const icoWrap = document.createElement('span');
                icoWrap.className = 'mp-cat-option-ico';
                const icoEl = document.createElement('i');
                icoEl.className = 'bi ' + iconCls;
                icoWrap.appendChild(icoEl);

                const textWrap = document.createElement('span');
                textWrap.className = 'flex-1 min-w-0 text-left';

                const titleSpan = document.createElement('span');
                titleSpan.className = 'mp-cat-option-title block truncate';
                titleSpan.textContent = cleanLabel;
                textWrap.appendChild(titleSpan);

                if (isEmpty) {
                    const subSpan = document.createElement('span');
                    subSpan.className = 'mp-cat-option-sub block';
                    subSpan.textContent = 'Default optional selection';
                    textWrap.appendChild(subSpan);
                }

                const checkWrap = document.createElement('span');
                checkWrap.className = 'mp-cat-option-check';
                const checkEl = document.createElement('i');
                checkEl.className = isActive ? 'bi bi-check-circle-fill' : 'bi bi-circle';
                checkWrap.appendChild(checkEl);

                row.appendChild(icoWrap);
                row.appendChild(textWrap);
                row.appendChild(checkWrap);

                row.addEventListener('click', () => {
                    select.value = opt.value;
                    select.dispatchEvent(new Event('change', { bubbles: true }));
                    syncUI(true);
                    closeSheet();
                });

                listEl.appendChild(row);
            });
        }

        function syncUI(flash = false) {
            const opt = select.options[select.selectedIndex] || select.options[0];
            const isEmpty = !opt || opt.value === '';
            const text = isEmpty ? @json($placeholderText) : opt.textContent.trim();

            lbl.textContent = text;
            lbl.classList.toggle('is-placeholder', isEmpty);
            trigger.classList.toggle('is-selected', !isEmpty);
            ico.className = 'bi ' + (isEmpty ? 'bi-tag' : iconForCategory(text, false));

            if (badge) {
                badge.textContent = isEmpty ? 'Optional' : 'Selected';
                badge.classList.toggle('is-active', !isEmpty);
            }

            if (flash && !isEmpty) {
                trigger.classList.add('is-highlighted');
                setTimeout(() => trigger.classList.remove('is-highlighted'), 1600);
            }
            lastSelectedVal = select.value;
        }

        let catCloseTimer = null;

        function openSheet() {
            clearTimeout(catCloseTimer);
            renderOptions();
            backdrop.classList.remove('hidden');
            trigger.setAttribute('aria-expanded', 'true');
            if (chevron) chevron.style.transform = 'rotate(180deg)';
            requestAnimationFrame(() => {
                backdrop.classList.remove('opacity-0');
                dialog.classList.remove('translate-y-full');
            });
        }

        function closeSheet() {
            trigger.setAttribute('aria-expanded', 'false');
            if (chevron) chevron.style.transform = '';
            backdrop.classList.add('opacity-0');
            dialog.classList.add('translate-y-full');
            clearTimeout(catCloseTimer);
            catCloseTimer = setTimeout(() => backdrop.classList.add('hidden'), 190);
        }

        trigger.addEventListener('click', openSheet);
        if (closeBtn) closeBtn.addEventListener('click', closeSheet);
        backdrop.addEventListener('click', (e) => {
            if (e.target === backdrop) closeSheet();
        });
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && !backdrop.classList.contains('hidden')) closeSheet();
        });

        select.addEventListener('change', () => {
            const changed = select.value !== lastSelectedVal;
            syncUI(changed);
        });

        const obs = new MutationObserver(() => syncUI(true));
        obs.observe(select, { childList: true });

        window.syncCategoryPicker = (flash = true) => syncUI(flash);
        syncUI(false);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initCategoryPicker);
    } else {
        initCategoryPicker();
    }
})();
</script>
@endonce
