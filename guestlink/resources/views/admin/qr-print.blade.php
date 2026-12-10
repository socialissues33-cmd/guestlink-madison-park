<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>QR Code – Room {{ $room->room_number }} | Madison Park Hotel</title>
    <script>(function(){try{var t=localStorage.getItem('guestlink_theme');if(t==='light'||t==='dark'){document.documentElement.setAttribute('data-theme',t);}}catch(e){}})();</script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet" media="print" onload="this.media='all'">
    <noscript><link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet"></noscript>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: 'Inter', sans-serif;
            background: #0B1422;
            color: #FFFFFF;
            min-height: 100vh;
            display: flex; align-items: center; justify-content: center;
            padding: 1rem;
        }
        .card {
            background: linear-gradient(180deg, #162236 0%, #0F1B2D 100%);
            border-radius: 24px;
            padding: 1.5rem 1.5rem;
            max-width: 440px;
            width: 100%;
            text-align: center;
            box-shadow: 0 20px 60px rgba(0,0,0,0.6), 0 0 40px rgba(201,168,76,0.15);
            border: 1px solid rgba(201,168,76,0.3);
        }
        .hotel-header {
            display: flex; align-items: center; justify-content: center; gap: 0.75rem;
            margin-bottom: 0.85rem;
        }
        .logo-img {
            width: 40px; height: 40px;
            object-fit: contain;
            filter: drop-shadow(0 2px 8px rgba(201,168,76,0.4));
        }
        .hotel-name { font-family: 'Playfair Display', serif; font-size: 1.25rem; color: #C9A84C; font-weight: 700; }
        .hotel-sub { font-size: 0.68rem; color: #8899AA; text-transform: uppercase; letter-spacing: 2px; }

        .room-label {
            background: rgba(201,168,76,0.15);
            color: #E8D08D;
            font-family: 'Playfair Display', serif;
            font-size: 1.3rem; font-weight: 700;
            border-radius: 12px;
            padding: 0.32rem 1.35rem;
            display: inline-block;
            margin-bottom: 0.3rem;
            border: 1px solid rgba(201,168,76,0.3);
        }
        .room-type { color: #8899AA; font-size: 0.8rem; margin-bottom: 0.9rem; line-height: 1.45; }

        .tabs-nav {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 0.3rem;
            background: rgba(0,0,0,0.3);
            padding: 0.28rem;
            border-radius: 12px;
            margin-bottom: 0.9rem;
            border: 1px solid rgba(255,255,255,0.08);
        }
        .tab-btn {
            padding: 0.45rem 0.35rem;
            border-radius: 8px;
            border: none;
            background: transparent;
            color: #94A3B8;
            font-size: 0.73rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.28rem;
        }
        .tab-btn.active {
            background: linear-gradient(135deg, #C9A84C, #E0C06E);
            color: #0B1422;
            font-weight: 700;
            box-shadow: 0 4px 10px rgba(201,168,76,0.3);
        }

        .qr-wrapper {
            background: white;
            border: 3px solid #FFFFFF;
            border-radius: 16px;
            padding: 0.85rem;
            display: inline-block;
            margin: 0.25rem 0 0.7rem 0;
            box-shadow: 0 10px 25px rgba(0,0,0,0.35);
        }
        .qr-wrapper svg { display: block; width: 205px; height: 205px; }
        .qr-caption { font-size: 0.8rem; color: #CBD5E1; margin-top: 0.2rem; font-weight: 500; line-height: 1.45; }

        .url-text {
            font-family: monospace; font-size: 0.7rem; color: #E8D08D;
            word-break: break-all; margin-top: 0.55rem;
            background: rgba(0,0,0,0.4);
            padding: 0.4rem 0.6rem;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.5rem;
        }

        .actions {
            display: flex;
            gap: 0.55rem;
            margin-top: 0.95rem;
        }
        .btn-gold {
            flex: 1;
            background: linear-gradient(135deg, #C9A84C, #E0C06E);
            color: #0F1B2D; font-weight: 700;
            border: none; border-radius: 10px;
            padding: 0.65rem 1rem; font-size: 0.84rem;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.4rem;
            transition: all 0.2s;
            white-space: nowrap;
        }
        .btn-gold:hover { transform: translateY(-1px); box-shadow: 0 4px 15px rgba(201,168,76,0.4); color: #0F1B2D; }
        .btn-ghost {
            background: rgba(255,255,255,0.08);
            color: #FFFFFF; font-weight: 600;
            border: 1px solid rgba(255,255,255,0.15);
            border-radius: 10px;
            padding: 0.65rem 0.85rem; font-size: 0.84rem;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.35rem;
            transition: all 0.2s;
            white-space: nowrap;
        }
        .btn-ghost:hover { background: rgba(255,255,255,0.15); color: #FFFFFF; }
        .back-link { display: inline-block; margin-top: 0.75rem; color: #8899AA; font-size: 0.78rem; text-decoration: none; }
        .back-link:hover { color: #C9A84C; }

        /* Light Mode Support */
        html[data-theme="light"] body {
            background: #F4F1EA;
            color: #0F172A;
        }
        html[data-theme="light"] .card {
            background: #FFFFFF;
            border-color: #D9C79B;
            box-shadow: 0 18px 46px rgba(15, 23, 42, 0.12);
        }
        html[data-theme="light"] .hotel-name { color: #8A6114; }
        html[data-theme="light"] .hotel-sub,
        html[data-theme="light"] .room-type,
        html[data-theme="light"] .back-link { color: #475569; }
        html[data-theme="light"] .room-label {
            background: #FBF6E8;
            color: #7A5408;
            border-color: #DFC57E;
        }
        html[data-theme="light"] .tabs-nav {
            background: #F1F5F9;
            border-color: #CBD5E1;
        }
        html[data-theme="light"] .tab-btn { color: #475569; }
        html[data-theme="light"] .tab-btn.active { color: #0F172A; }
        html[data-theme="light"] .qr-wrapper {
            border-color: #E2E8F0;
            box-shadow: 0 8px 20px rgba(15, 23, 42, 0.08);
        }
        html[data-theme="light"] .qr-caption { color: #334155; }
        html[data-theme="light"] .url-text {
            background: #F8FAFC;
            color: #7A5408;
            border: 1px solid #E2E8F0;
        }
        html[data-theme="light"] .btn-ghost {
            background: #F8FAFC;
            color: #0F172A;
            border-color: #CBD5E1;
        }
        html[data-theme="light"] .btn-ghost:hover { background: #E2E8F0; color: #0F172A; }
        html[data-theme="light"] .perm-qr-tag { color: #7A5408 !important; }

        @media (max-width: 440px) {
            .card { padding: 1.25rem 1rem; }
            .tab-btn { font-size: 0.68rem; padding: 0.42rem 0.25rem; }
            .qr-wrapper svg { width: 190px; height: 190px; }
        }

        @media print {
            body { background: white; color: black; }
            .tabs-nav, .actions, .back-link, .no-print { display: none !important; }
            .card { box-shadow: none; border: 1px solid #ccc; background: white; color: black; }
            .hotel-name { color: #0F1B2D; }
            .room-label { background: #0F1B2D; color: #C9A84C; }
            .qr-caption { color: #1E293B; }
            .url-text { color: #333; background: #eee; }
        }
    </style>
</head>
<body>
    <div class="card">
        <div class="hotel-header">
            <img src="{{ asset('images/hotel/madison-logo.png') }}" alt="Madison Park Logo" class="logo-img">
            <div>
                <div class="hotel-name">Madison Park Hotel</div>
                <div class="hotel-sub">GuestLink Room QR Access</div>
            </div>
        </div>

        <div class="room-label">Room {{ $room->room_number }}</div>
        <div class="room-type">
            {{ $room->room_type }} — Floor {{ $room->floor }}
            @if(in_array($room->room_number, \App\Models\Room::PERMANENT_QR_ALIASES, true))
                &middot; <span class="perm-qr-tag" style="color:#E8D08D; font-weight:600;"><i class="bi bi-shield-lock"></i> Permanent Print QR</span>
            @endif
        </div>

        {{-- Tabs: Permanent Cloud vs Local Wi-Fi vs Free Internet --}}
        @php
            $isPermanent = in_array($room->room_number, \App\Models\Room::PERMANENT_QR_ALIASES, true);
            $defaultPub = $isPermanent || (($preferredMode ?? 'local') === 'public' && $hasTunnel);
            $effectivePublicUrl = ($hasTunnel ?? false) ? $publicUrl : ($cloudUrl ?? $publicUrl);
            $effectivePublicQr  = ($hasTunnel ?? false) ? $publicQr  : ($cloudQr ?? $publicQr);
        @endphp
        <div class="tabs-nav no-print">
            <button type="button" class="tab-btn {{ $defaultPub ? 'active' : '' }}" id="tabPublicBtn" onclick="switchQrMode('public')">
                <i class="bi bi-globe"></i><span>Cloud QR</span>
            </button>
            <button type="button" class="tab-btn {{ $defaultPub ? '' : 'active' }}" id="tabLocalBtn" onclick="switchQrMode('local')">
                <i class="bi bi-wifi"></i><span>Local Wi-Fi</span>
            </button>
            <button type="button" class="tab-btn" id="tabWifiBtn" onclick="switchQrMode('wifi')">
                <i class="bi bi-router"></i><span>Free Wi-Fi</span>
            </button>
        </div>

        {{-- Permanent Cloud QR Pane (Safe to Print & Laminate) --}}
        <div id="panePublic" style="{{ $defaultPub ? '' : 'display:none;' }}">
            <div class="qr-wrapper" id="qrWrapperPublic">
                {!! $effectivePublicQr !!}
            </div>
            <div class="qr-caption">
                Scan with your phone camera to access Room {{ $room->room_number }} Concierge &amp; Dining
            </div>
            <div class="url-text no-print">
                <span style="overflow:hidden; text-overflow:ellipsis; white-space:nowrap;">{{ $effectivePublicUrl }}</span>
                <button type="button" onclick="copyToClipboard({{ \Illuminate\Support\Js::from($effectivePublicUrl) }})" style="background:rgba(201,168,76,0.2); color:#B5831B; border:1px solid rgba(201,168,76,0.45); border-radius:5px; padding:2px 8px; font-size:0.68rem; font-weight:700; cursor:pointer; flex-shrink:0;">
                    Copy
                </button>
            </div>
        </div>

        {{-- Local Wi-Fi QR Pane --}}
        <div id="paneLocal" style="{{ $defaultPub ? 'display:none;' : '' }}">
            <div class="qr-wrapper" id="qrWrapperLocal">
                {!! $localQr !!}
            </div>
            <div class="qr-caption">
                Scan with your phone camera to access Room {{ $room->room_number }} Concierge &amp; Dining
            </div>
        </div>

        {{-- Free Hotel Wi-Fi Auto-Connect QR Pane (Tab 3 on screen, scan-only) --}}
        <div id="paneWifi" style="display:none;" data-wifi-payload="{{ $wifiPayload }}">
            <div class="qr-wrapper" id="qrWrapperWifi">
                {!! $wifiQr !!}
            </div>
            <div class="qr-caption">
                Free Hotel Wi-Fi (No Voucher Needed) &mdash; Scan to auto-connect to <strong>{{ $wifiSsid }}</strong>
            </div>
        </div>

        <div class="actions no-print">
            <button class="btn-gold" onclick="window.print()">
                <i class="bi bi-printer"></i> Print QR
            </button>
            <button type="button" class="btn-ghost" onclick="downloadActiveQrPng()">
                <i class="bi bi-download"></i> Save PNG
            </button>
            <a id="btnTestPortal" href="{{ $defaultPub ? $effectivePublicUrl : $localUrl }}" target="_blank" class="btn-ghost">
                <i class="bi bi-box-arrow-up-right"></i> Open
            </a>
        </div>

        <a href="{{ route('admin.rooms') }}" class="back-link no-print">
            ← Back to Rooms Management
        </a>
    </div>

    <script>
        let currentQrTab = '{{ $defaultPub ? 'public' : 'local' }}';

        function switchQrMode(mode) {
            currentQrTab = mode;
            const pPub = document.getElementById('panePublic');
            const pLoc = document.getElementById('paneLocal');
            const pWifi = document.getElementById('paneWifi');
            const bPub = document.getElementById('tabPublicBtn');
            const bLoc = document.getElementById('tabLocalBtn');
            const bWifi = document.getElementById('tabWifiBtn');
            const btnTest = document.getElementById('btnTestPortal');

            pPub.style.display = mode === 'public' ? 'block' : 'none';
            pLoc.style.display = mode === 'local' ? 'block' : 'none';
            if (pWifi) pWifi.style.display = mode === 'wifi' ? 'block' : 'none';

            bPub.classList.toggle('active', mode === 'public');
            bLoc.classList.toggle('active', mode === 'local');
            if (bWifi) bWifi.classList.toggle('active', mode === 'wifi');

            if (btnTest && mode !== 'wifi') {
                btnTest.href = mode === 'public' ? "{{ $effectivePublicUrl }}" : "{{ $localUrl }}";
            }
        }

        function downloadActiveQrPng() {
            const paneId = currentQrTab === 'local' ? 'paneLocal' : (currentQrTab === 'wifi' ? 'paneWifi' : 'panePublic');
            const svgEl = document.querySelector('#' + paneId + ' svg');
            if (!svgEl) return;

            const serializer = new XMLSerializer();
            const svgStr = serializer.serializeToString(svgEl);
            const blob = new Blob([svgStr], { type: 'image/svg+xml;charset=utf-8' });
            const url = URL.createObjectURL(blob);
            const img = new Image();
            img.onload = function() {
                const canvas = document.createElement('canvas');
                const size = 1000;
                const pad = 60;
                canvas.width = size;
                canvas.height = size;
                const ctx = canvas.getContext('2d');
                ctx.fillStyle = '#FFFFFF';
                ctx.fillRect(0, 0, size, size);
                ctx.drawImage(img, pad, pad, size - pad * 2, size - pad * 2);
                URL.revokeObjectURL(url);

                const link = document.createElement('a');
                const modeTag = currentMode === 'wifi' ? 'WiFi' : 'QR';
                link.download = `MadisonPark-Room-{{ $room->room_number }}-${modeTag}.png`;
                link.href = canvas.toDataURL('image/png');
                link.click();
            };
            img.src = url;
        }

        function copyToClipboard(text) {
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(text).then(() => {
                    alert('Copied permanent link to clipboard!\n' + text);
                }).catch(() => {
                    prompt('Copy link:', text);
                });
            } else {
                prompt('Copy link:', text);
            }
        }
    </script>
</body>
</html>
