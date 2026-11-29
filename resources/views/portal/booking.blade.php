<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Uw boeking — {{ $booking->account->name }}</title>
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        :root {
            --primary: #2563eb;
            --primary-light: #eff6ff;
            --green: #16a34a;
            --green-light: #dcfce7;
            --orange: #d97706;
            --orange-light: #fef3c7;
            --border: #e5e7eb;
            --text: #111827;
            --muted: #6b7280;
            --bg: #f9fafb;
        }

        body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; background: var(--bg); color: var(--text); min-height: 100vh; }

        .header {
            background: #fff;
            border-bottom: 1px solid var(--border);
            padding: 1.25rem 1.5rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            position: sticky;
            top: 0;
            z-index: 10;
        }
        .header-logo { font-size: 1.1rem; font-weight: 700; color: var(--text); }
        .header-badge { font-size: .8rem; color: var(--muted); }

        .portal-wrap { max-width: 1180px; margin: 0 auto; padding: 1.75rem 1.5rem 4rem; display: grid; grid-template-columns: 340px minmax(0, 1fr); gap: 1.75rem; align-items: start; }
        .main-col { min-width: 0; }
        @media (max-width: 900px) { .portal-wrap { grid-template-columns: 1fr; gap: 1.25rem; padding: 1.25rem 1rem 3rem; } }

        /* Verticale checklist-menu */
        .checklist { position: sticky; top: 1.25rem; background: #fff; border: 1px solid var(--border); border-radius: 1rem; padding: 1.25rem 1.1rem; box-shadow: 0 4px 20px rgba(15,23,42,.07); }
        @media (max-width: 900px) { .checklist { position: static; } }
        .cl-head { margin: 0 0 1.1rem; padding: 0 .35rem; }
        .cl-head h2 { font-size: 1.2rem; font-weight: 800; margin: 0 0 .25rem; letter-spacing: -.01em; }
        .cl-head p { font-size: .84rem; margin: 0; font-weight: 700; }
        .cl-head p.has-open { color: #c2410c; }
        .cl-head p.all-done { color: #16a34a; }
        .cl-item { display: flex; align-items: center; gap: .85rem; padding: .85rem .75rem; border-radius: .8rem; text-decoration: none; color: var(--text); border: 1.5px solid transparent; margin-bottom: .5rem; transition: background .12s, border-color .12s, transform .12s; }
        .cl-item:last-child { margin-bottom: 0; }
        .cl-item:hover { background: #f8fafc; transform: translateX(2px); }
        .cl-mark { width: 2.5rem; height: 2.5rem; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 1.2rem; flex-shrink: 0; font-weight: 800; line-height: 1; }
        .cl-body { flex: 1; min-width: 0; }
        .cl-label { font-weight: 700; font-size: 1.02rem; line-height: 1.15; }
        .cl-status { font-size: .82rem; font-weight: 600; margin-top: .15rem; }
        .cl-arrow { color: #cbd5e1; font-size: 1.3rem; flex-shrink: 0; line-height: 1; }
        .cl-item.is-action { background: #fff7ed; border-color: #fdba74; animation: clpulse 2.2s ease-in-out infinite; }
        .cl-item.is-action .cl-mark { background: #ef4444; color: #fff; }
        .cl-item.is-action .cl-status { color: #c2410c; }
        @keyframes clpulse { 0%,100% { box-shadow: 0 0 0 0 rgba(239,68,68,0); } 50% { box-shadow: 0 0 0 5px rgba(239,68,68,.12); } }
        .cl-item.is-done .cl-mark { background: #dcfce7; color: #16a34a; }
        .cl-item.is-done .cl-status { color: #16a34a; }
        .cl-item.is-todo .cl-mark { background: #dbeafe; color: #2563eb; }
        .cl-item.is-todo .cl-status { color: #2563eb; }
        .cl-item.is-info .cl-mark { background: #f1f5f9; color: #475569; }
        .cl-item.is-info .cl-status { color: #94a3b8; }

        .greeting { margin-bottom: 2rem; }
        .greeting h1 { font-size: 1.5rem; font-weight: 700; margin-bottom: .25rem; }
        .greeting p { color: var(--muted); font-size: .9375rem; }

        .section { background: #fff; border: 1px solid var(--border); border-radius: .75rem; margin-bottom: 1.25rem; overflow: hidden; }
        .section-header { padding: 1rem 1.25rem; border-bottom: 1px solid var(--border); display: flex; align-items: center; gap: .625rem; }
        .section-icon { width: 2rem; height: 2rem; border-radius: .5rem; display: flex; align-items: center; justify-content: center; font-size: 1rem; flex-shrink: 0; }
        .section-title { font-weight: 600; font-size: .9375rem; }
        .section-body { padding: 1.25rem; }

        .detail-grid { display: grid; grid-template-columns: 1fr 1fr; gap: .875rem; }
        .detail-item label { display: block; font-size: .75rem; font-weight: 500; color: var(--muted); text-transform: uppercase; letter-spacing: .04em; margin-bottom: .2rem; }
        .detail-item .value { font-size: .9375rem; color: var(--text); }
        .detail-item.full { grid-column: span 2; }

        .map-link { display: inline-flex; align-items: center; gap: .375rem; font-size: .875rem; color: var(--primary); text-decoration: none; margin-top: .375rem; }
        .map-link:hover { text-decoration: underline; }
        .map-link svg { width: 1rem; height: 1rem; flex-shrink: 0; }

        .whatsapp-link { display: inline-flex; align-items: center; gap: .375rem; background: #25d366; color: #fff; padding: .35rem .75rem; border-radius: 9999px; font-size: .8rem; font-weight: 600; text-decoration: none; margin-top: .25rem; }
        .whatsapp-link svg { width: .9rem; height: .9rem; }

        .strip-badge { display: inline-flex; align-items: center; gap: .375rem; padding: .35rem .75rem; border-radius: 9999px; font-size: .8125rem; font-weight: 600; }
        .strip-waiting  { background: var(--orange-light); color: var(--orange); }
        .strip-progress { background: #dbeafe; color: #1d4ed8; }
        .strip-review   { background: #f3e8ff; color: #7c3aed; }
        .strip-accepted { background: var(--green-light); color: var(--green); }
        .strip-done     { background: var(--green-light); color: var(--green); }

        /* Design review */
        .design-img { max-width: 100%; border-radius: .75rem; border: 1px solid var(--border); display: block; margin: 1rem 0; }
        .btn-accept { display: inline-flex; align-items: center; justify-content: center; gap: .5rem; background: var(--green); color: #fff; padding: .875rem 2rem; border-radius: .5rem; font-weight: 700; font-size: 1rem; border: none; cursor: pointer; width: 100%; max-width: 340px; transition: background .15s; }
        .btn-accept:hover { background: #15803d; }
        .btn-comment-toggle { background: #fff; color: var(--primary); border: 2px solid var(--primary); padding: .625rem 1.25rem; border-radius: .5rem; font-weight: 600; cursor: pointer; font-size: .9rem; width: 100%; max-width: 340px; margin-top: .5rem; }
        .comment-form { display: none; margin-top: 1rem; background: var(--bg); border: 1px solid var(--border); border-radius: .5rem; padding: 1rem; }
        .comment-form textarea { width: 100%; padding: .625rem .75rem; border: 1px solid var(--border); border-radius: .375rem; font-size: .9375rem; resize: vertical; min-height: 90px; font-family: inherit; }
        .btn-submit { background: var(--primary); color: #fff; padding: .625rem 1.25rem; border-radius: .5rem; font-weight: 600; border: none; cursor: pointer; margin-top: .5rem; font-size: .9375rem; }

        .type-badge { display: inline-flex; align-items: center; gap: .375rem; background: var(--primary-light); color: var(--primary); padding: .3rem .75rem; border-radius: 9999px; font-size: .8125rem; font-weight: 600; }

        /* Items tabel */
        .items-table { width: 100%; border-collapse: collapse; font-size: .875rem; }
        .items-table th { text-align: left; padding: .5rem .75rem; font-size: .75rem; font-weight: 600; text-transform: uppercase; letter-spacing: .03em; color: var(--muted); background: var(--bg); border-bottom: 1px solid var(--border); }
        .items-table td { padding: .75rem; border-bottom: 1px solid var(--border); }
        .items-table tr:last-child td { border-bottom: none; }
        .items-table .total-row td { font-weight: 700; font-size: 1rem; background: var(--bg); }

        /* Betaalblok */
        .payment-section { background: #fff; border: 2px solid var(--primary); border-radius: .75rem; padding: 1.75rem; margin-top: 1.5rem; text-align: center; }
        .payment-amount { font-size: 2.5rem; font-weight: 800; color: var(--text); margin: .5rem 0 1.25rem; }
        .payment-amount span { font-size: 1.25rem; font-weight: 500; color: var(--muted); }
        .payment-paid { color: var(--green); font-size: 1.125rem; font-weight: 600; display: flex; align-items: center; justify-content: center; gap: .5rem; }
        .btn-pay { display: inline-flex; align-items: center; justify-content: center; gap: .5rem; background: var(--primary); color: #fff; padding: .875rem 2.5rem; border-radius: .5rem; font-size: 1rem; font-weight: 700; text-decoration: none; border: none; cursor: pointer; transition: background .15s; width: 100%; max-width: 360px; }
        .btn-pay:hover { background: #1d4ed8; }
        .payment-note { font-size: .8rem; color: var(--muted); margin-top: .75rem; }

        /* Alerts */
        .alert { padding: .875rem 1.125rem; border-radius: .5rem; margin-bottom: 1.25rem; font-size: .9rem; }
        .alert-success { background: var(--green-light); color: #166534; border: 1px solid #bbf7d0; }
        .alert-info    { background: var(--primary-light); color: #1e40af; border: 1px solid #bfdbfe; }
        .alert-error   { background: #fee2e2; color: #991b1b; border: 1px solid #fecaca; }

        .divider { border: none; border-top: 1px solid var(--border); margin: .875rem 0; }

        @media (max-width: 480px) {
            .detail-grid { grid-template-columns: 1fr; }
            .detail-item.full { grid-column: span 1; }
            .header { padding: 1rem; }
            .container { padding: 1.25rem 1rem 3rem; }
        }

        /* Contactpersoon + wijzigingsverzoek */
        .pc-label { display:block; font-size:.8rem; font-weight:600; color:#334155; margin-bottom:.3rem; }
        .pc-input, .pc-select { width:100%; box-sizing:border-box; padding:.6rem .75rem; border:1px solid var(--border); border-radius:.55rem; font-size:.9rem; font-family:inherit; background:#fff; }
        .pc-input:focus, .pc-select:focus { outline:none; border-color:#93c5fd; box-shadow:0 0 0 3px rgba(59,130,246,.12); }
        .pc-btn { display:inline-block; background:#2563eb; color:#fff; border:none; padding:.65rem 1.4rem; border-radius:.55rem; font-weight:700; font-size:.9rem; cursor:pointer; }
        .pc-btn:hover { background:#1d4ed8; }
        .pc-btn-ghost { background:#fff; color:#334155; border:1px solid var(--border); }
        .pc-btn-ghost:hover { background:#f8fafc; }
        .moment-card { border-radius:12px; padding:14px 18px; margin:12px 0; }
        .moment-card .mc-label { font-weight:700; font-size:.85rem; margin:0 0 4px; }
        .moment-card .mc-time { font-weight:800; font-size:1.15rem; margin:0; }
        .moment-note { background:#fef2f2; border-left:4px solid #ef4444; color:#991b1b; padding:.7rem 1rem; border-radius:6px; font-size:.85rem; }
        .pending-banner { background:#fffbeb; border:1px solid #fcd34d; color:#92400e; padding:.7rem 1rem; border-radius:.5rem; font-size:.88rem; margin-bottom:1rem; }
        html { scroll-behavior: smooth; }
        [id] { scroll-margin-top: 90px; }
    </style>
</head>
<body>

<header class="header">
    <div class="header-logo">{{ $booking->account->name }}</div>
    <div class="header-badge">Boeking {{ $booking->booking_number }}</div>
</header>

@php
    $stripDone = in_array($booking->strip_status, ['accepted', 'ready']);
    $hasUpsells = $availableUpsells->isNotEmpty() || $booking->items->where('via_upsell', true)->isNotEmpty();
    // Volgorde gelijk aan de content op de pagina: Boekingdetails → Contactpersoon → Fotostrip → Extra's → Betaling
    $checkItems = [];
    $checkItems[] = ['href' => '#boekingdetails', 'icon' => '📋', 'label' => 'Boekingdetails', 'state' => 'info', 'status' => 'Bekijk je gegevens'];
    if ($booking->booking_type === 'full_service') {
        $checkItems[] = $notify['contact']
            ? ['href' => '#contactpersoon', 'icon' => '📇', 'label' => 'Contactpersoon', 'state' => 'action', 'status' => 'Nog invullen']
            : ['href' => '#contactpersoon', 'icon' => '📇', 'label' => 'Contactpersoon', 'state' => 'done', 'status' => 'Ingevuld'];
    }
    if ($notify['fotostrip']) {
        $checkItems[] = ['href' => '#fotostrip-ontwerp', 'icon' => '🎨', 'label' => 'Fotostrip', 'state' => 'action', 'status' => 'Klaar om goed te keuren'];
    } elseif ($stripDone) {
        $checkItems[] = ['href' => '#fotostrip-ontwerp', 'icon' => '🎨', 'label' => 'Fotostrip', 'state' => 'done', 'status' => 'Goedgekeurd'];
    } else {
        $checkItems[] = ['href' => '#fotostrip-ontwerp', 'icon' => '🎨', 'label' => 'Fotostrip', 'state' => 'todo', 'status' => 'In ontwerp'];
    }
    if ($hasUpsells) {
        $checkItems[] = ['href' => '#upsells', 'icon' => '✨', 'label' => "Extra's toevoegen", 'state' => 'info', 'status' => 'Bekijk de opties'];
    }
    if (! $booking->hide_prices) {
        $checkItems[] = $notify['betaling']
            ? ['href' => '#betaling', 'icon' => '💶', 'label' => 'Betaling', 'state' => 'action', 'status' => 'Nog te voldoen']
            : ['href' => '#betaling', 'icon' => '💶', 'label' => 'Betaling', 'state' => 'done', 'status' => 'Voldaan'];
    }
    $openCount = collect($checkItems)->where('state', 'action')->count();
@endphp

<div class="portal-wrap">

    <aside class="checklist">
        <div class="cl-head">
            <h2>Jouw checklist</h2>
            @if($openCount > 0)
                <p class="has-open">{{ $openCount }} {{ $openCount === 1 ? 'onderdeel heeft' : 'onderdelen hebben' }} je aandacht</p>
            @else
                <p class="all-done">Alles is up-to-date ✨</p>
            @endif
        </div>
        @foreach($checkItems as $ci)
            <a href="{{ $ci['href'] }}" class="cl-item is-{{ $ci['state'] }}">
                <span class="cl-mark">{{ $ci['state'] === 'done' ? '✓' : ($ci['state'] === 'action' ? '!' : $ci['icon']) }}</span>
                <span class="cl-body">
                    <span class="cl-label">{{ $ci['label'] }}</span>
                    <span class="cl-status">{{ $ci['status'] }}</span>
                </span>
                <span class="cl-arrow">&rsaquo;</span>
            </a>
        @endforeach
    </aside>

    <main class="main-col">

    {{-- Alerts --}}
    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif
    @if(session('info'))
        <div class="alert alert-info">{{ session('info') }}</div>
    @endif
    @if(session('error'))
        <div class="alert alert-error">{{ session('error') }}</div>
    @endif
    @if($errors->any())
        <div class="alert alert-error">{{ $errors->first() }}</div>
    @endif

    {{-- Begroeting --}}
    <div class="greeting">
        <h1>Hallo {{ explode(' ', $booking->customer_name)[0] }}!</h1>
        <p>Hier vindt u alle details van uw boeking bij {{ $booking->account->name }}.</p>
    </div>

    @php
        $isToGo = $booking->booking_type === 'to_go';
        $contactLabels = [
            'ceremoniemeester' => 'Ceremoniemeester', 'eventmanager' => 'Eventmanager',
            'eventlocatie' => 'Eventlocatie', 'wij_zelf' => 'Wij zelf', 'anders' => 'Anders',
        ];
    @endphp

    {{-- ─── Boekingdetails ─── --}}
    <div class="section">
        <div class="section-header">
            <div class="section-icon" style="background:#eff6ff;">📋</div>
            <span class="section-title" id="boekingdetails">Boekingdetails</span>
        </div>
        <div class="section-body">
            <div class="detail-grid">
                <div class="detail-item">
                    <label>Boekingsnummer</label>
                    <div class="value" style="font-family:monospace;font-weight:600;">{{ $booking->booking_number }}</div>
                </div>
                <div class="detail-item">
                    <label>Type boeking</label>
                    <div class="value">
                        <span class="type-badge">
                            {{ $booking->booking_type === 'full_service' ? '🚚 Full Service' : '🏠 To Go' }}
                        </span>
                    </div>
                </div>

                <div class="detail-item">
                    <label>{{ $booking->is_multi_day && $booking->event_end_date ? 'Eventperiode' : 'Eventdatum' }}</label>
                    <div class="value">
                        @if($booking->is_multi_day && $booking->event_end_date)
                            {{ $booking->event_date->translatedFormat('l j F') }} – {{ $booking->event_end_date->translatedFormat('l j F Y') }}
                            <span style="font-size:.8rem;color:var(--muted);">({{ $booking->duration_formatted }})</span>
                        @else
                            {{ $booking->event_date->translatedFormat('l j F Y') }}
                        @endif
                    </div>
                </div>
                <div class="detail-item">
                    <label>Tijdstip</label>
                    <div class="value">
                        @if($booking->event_start_time && $booking->event_end_time)
                            {{ \Carbon\Carbon::parse($booking->event_start_time)->format('H:i') }} – {{ \Carbon\Carbon::parse($booking->event_end_time)->format('H:i') }}
                        @elseif($booking->event_start_time)
                            Vanaf {{ \Carbon\Carbon::parse($booking->event_start_time)->format('H:i') }}
                        @else
                            —
                        @endif
                    </div>
                </div>

                {{-- Bezorg/ophaaltijden staan prominent bovenaan in het eigen blok; hier alleen nog het ophaaladres voor To Go. --}}
                @unless($booking->booking_type === 'full_service')
                    <div class="detail-item full">
                        <label>Ophaaladres</label>
                        <div class="value">Ravenswade 132, 3439 LD Nieuwegein</div>
                        <a href="https://maps.google.com/?q=Ravenswade+132+3439+LD+Nieuwegein" target="_blank" class="map-link">
                            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                            Bekijk op Google Maps
                        </a>
                    </div>
                @endunless

                <div class="detail-item full">
                    <label>Locatie</label>
                    <div class="value">{{ $booking->event_location ?: '—' }}</div>
                    @php
                        $adres = collect([$booking->event_address, $booking->event_postcode, $booking->event_city])
                            ->filter()->implode(', ');
                    @endphp
                    @if($adres)
                        <div style="font-size:.875rem;color:var(--muted);margin-top:.2rem;">{{ $adres }}</div>
                        <a href="https://maps.google.com/?q={{ urlencode($adres) }}" target="_blank" class="map-link">
                            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                            Bekijk op Google Maps
                        </a>
                    @endif
                </div>

                {{-- Toegewezen medewerkers (alleen tonen als minstens één persoon ingepland is) --}}
                @if($booking->deliveryStaff || $booking->pickupStaff)
                @php $isToGo = $booking->booking_type === 'to_go'; @endphp
                <div class="detail-item full">
                    <label>Wie staat er voor je klaar?</label>
                    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:.75rem;margin-top:.4rem;">
                        @if($booking->deliveryStaff)
                            @php $s = $booking->deliveryStaff; @endphp
                            <div style="display:flex;align-items:center;gap:.75rem;background:#f8fafc;border:1px solid #e2e8f0;border-radius:.75rem;padding:.75rem;">
                                <div style="width:52px;height:52px;border-radius:50%;background:#e2e8f0;overflow:hidden;display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                                    @if($s->photo_path)
                                        <img src="{{ $s->photo_url }}" alt="{{ $s->name }}" style="width:100%;height:100%;object-fit:cover;">
                                    @else
                                        <span style="font-size:1.4rem;color:#94a3b8;">👤</span>
                                    @endif
                                </div>
                                <div style="flex:1;min-width:0;">
                                    <div style="font-size:.72rem;font-weight:600;color:#64748b;text-transform:uppercase;letter-spacing:.04em;">
                                        {{ $isToGo ? '📦 Bij afhalen' : '🚚 Bezorging' }}
                                    </div>
                                    <div style="font-size:.95rem;color:#1e293b;line-height:1.35;margin-top:.15rem;">
                                        {{ $isToGo ? 'Je haalt de photobooth op bij ' : 'De photobooth wordt bezorgd door ' }}<strong>{{ $s->name }}</strong>@if($booking->deliveryStaff2) en <strong>{{ $booking->deliveryStaff2->name }}</strong>@endif
                                    </div>
                                </div>
                            </div>
                        @endif
                        @if($booking->pickupStaff)
                            @php $s = $booking->pickupStaff; @endphp
                            <div style="display:flex;align-items:center;gap:.75rem;background:#f8fafc;border:1px solid #e2e8f0;border-radius:.75rem;padding:.75rem;">
                                <div style="width:52px;height:52px;border-radius:50%;background:#e2e8f0;overflow:hidden;display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                                    @if($s->photo_path)
                                        <img src="{{ $s->photo_url }}" alt="{{ $s->name }}" style="width:100%;height:100%;object-fit:cover;">
                                    @else
                                        <span style="font-size:1.4rem;color:#94a3b8;">👤</span>
                                    @endif
                                </div>
                                <div style="flex:1;min-width:0;">
                                    <div style="font-size:.72rem;font-weight:600;color:#64748b;text-transform:uppercase;letter-spacing:.04em;">
                                        {{ $isToGo ? '↩️ Bij terugbrengen' : '↩️ Ophalen' }}
                                    </div>
                                    <div style="font-size:.95rem;color:#1e293b;line-height:1.35;margin-top:.15rem;">
                                        {{ $isToGo ? 'Je brengt de photobooth terug bij ' : 'De photobooth wordt opgehaald door ' }}<strong>{{ $s->name }}</strong>@if($booking->pickupStaff2) en <strong>{{ $booking->pickupStaff2->name }}</strong>@endif
                                    </div>
                                </div>
                            </div>
                        @endif
                    </div>
                </div>
                @endif

                <div class="detail-item full">
                    <label>Fotostrip status</label>
                    <div class="value">
                        @php
                            // Klantgerichte labels (afwijkend van de interne admin-labels). Legacy
                            // 'waiting_input' is samengevoegd met 'awaiting_customer_design'.
                            $st = $booking->strip_status === 'waiting_input' ? 'awaiting_customer_design' : $booking->strip_status;
                            $strips = [
                                'awaiting_customer_design' => ['label' => '⏳ Nog te ontwerpen',           'class' => 'strip-waiting'],
                                'customer_self_designing'  => ['label' => '✍️ Jij ontwerpt zelf',          'class' => 'strip-progress'],
                                'designing'                => ['label' => '🎨 Wij ontwerpen',              'class' => 'strip-progress'],
                                'review'                   => ['label' => '👀 Wachten op jouw goedkeuring', 'class' => 'strip-review'],
                                'accepted'                 => ['label' => '✅ Goedgekeurd',                'class' => 'strip-accepted'],
                                'ready'                    => ['label' => '🎉 Ontwerp staat klaar',        'class' => 'strip-done'],
                            ];
                            $strip = $strips[$st] ?? ['label' => '⏳ Nog te kiezen', 'class' => 'strip-waiting'];
                        @endphp
                        <span class="strip-badge {{ $strip['class'] }}">{{ $strip['label'] }}</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- ─── Contactpersoon op locatie (alleen Full Service) ─── --}}
    @if(! $isToGo)
    <div class="section">
        <div class="section-header">
            <div class="section-icon" style="background:#eff6ff;">📇</div>
            <span class="section-title" id="contactpersoon">Contactpersoon op locatie</span>
        </div>
        <div class="section-body">
            <p style="font-size:.85rem;color:var(--muted);margin:0 0 1rem;">Wie kunnen we op de dag zelf bereiken op de eventlocatie?</p>
            <form method="POST" action="{{ route('portal.location-contact', $booking->public_token) }}" style="display:flex;flex-direction:column;gap:.9rem;">
                @csrf
                <div>
                    <label class="pc-label" for="location_contact_type">Wie is de contactpersoon?</label>
                    <select id="location_contact_type" name="location_contact_type" class="pc-select"
                            data-phone="{{ $booking->customer_phone }}" data-name="{{ $booking->customer_name }}"
                            onchange="pcContactTypeChanged(this)">
                        <option value="">— maak een keuze —</option>
                        @foreach($contactLabels as $val => $lbl)
                            <option value="{{ $val }}" @selected($booking->location_contact_type === $val)>{{ $lbl }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="pc-label" for="location_contact_name">Naam contactpersoon <span style="color:#dc2626;">*</span></label>
                    <input id="location_contact_name" name="location_contact_name" class="pc-input" type="text" required
                           value="{{ old('location_contact_name', $booking->location_contact_name) }}" placeholder="bijv. Sanne de Vries">
                </div>
                <div>
                    <label class="pc-label" for="location_contact_phone">Telefoonnummer <span style="color:#dc2626;">*</span></label>
                    <input id="location_contact_phone" name="location_contact_phone" class="pc-input" type="tel" required
                           value="{{ old('location_contact_phone', $booking->location_contact_phone) }}" placeholder="bijv. 06 12345678">
                </div>
                <div><button type="submit" class="pc-btn">Opslaan</button></div>
            </form>
            @if($booking->location_contact_type)
                <p style="margin:1rem 0 0;font-size:.82rem;color:#16a34a;">✅ Opgeslagen: <strong>{{ $contactLabels[$booking->location_contact_type] ?? $booking->location_contact_type }}</strong>@if($booking->location_contact_name) · {{ $booking->location_contact_name }}@endif · {{ $booking->location_contact_phone }}</p>
            @endif
        </div>
    </div>
    @endif

    {{-- ─── Bezorg-/ophaalmoment (beide types) — prominent + wijziging aanvragen ─── --}}
    <div class="section" style="border:2px solid #fdba74;">
        <div class="section-header" style="background:#fff7ed;">
            <div class="section-icon" style="background:#ffedd5;">{{ $isToGo ? '📦' : '🚚' }}</div>
            <span class="section-title">{{ $isToGo ? 'Ophaal- & retourmoment' : 'Bezorg- & ophaalmoment' }}</span>
        </div>
        <div class="section-body">
            @if($booking->pending_change)
                <div class="pending-banner">⏳ Je <strong>wijzigingsverzoek is in behandeling</strong>. Zodra we het bevestigen krijg je bericht en zie je hier de nieuwe tijden.</div>
            @endif

            @php
                $moments = $isToGo
                    ? [['📦 Ophalen bij ons', $booking->customer_pickup_at, '#c2410c', '#fff7ed', '#fed7aa'], ['🔄 Terugbrengen bij ons', $booking->customer_return_at, '#c2410c', '#fff7ed', '#fed7aa']]
                    : [['🚚 Wij bezorgen', $booking->delivery_at, '#1d4ed8', '#eff6ff', '#bfdbfe'], ['📦 Wij halen op', $booking->pickup_at, '#1d4ed8', '#eff6ff', '#bfdbfe']];
            @endphp
            @foreach($moments as [$label, $at, $color, $bg, $border])
                <div class="moment-card" style="background:{{ $bg }};border:1px solid {{ $border }};">
                    <p class="mc-label" style="color:{{ $color }};">{{ $label }}</p>
                    <p class="mc-time">{{ $at ? $at->translatedFormat('l j F') . ' · ' . $at->format('H:i') . '–' . $at->copy()->addMinutes(30)->format('H:i') . ' uur' : 'Nog niet ingepland' }}</p>
                </div>
            @endforeach

            @unless($booking->pending_change)
            <button type="button" class="pc-btn pc-btn-ghost" style="margin-top:1rem;" onclick="pcToggleChange()">🕑 Wijziging aanvragen</button>
            <form id="pc-change-form" method="POST" action="{{ route('portal.request-time-change', $booking->public_token) }}" style="display:none;margin-top:1rem;flex-direction:column;gap:.9rem;">
                @csrf
                <p style="font-size:.82rem;color:var(--muted);margin:0;">Vul alleen het moment in dat je wilt wijzigen. We beoordelen je verzoek en bevestigen het per mail.</p>
                @php
                    $fields = $isToGo
                        ? [['customer_pickup_at', 'Nieuw ophaalmoment', $booking->customer_pickup_at], ['customer_return_at', 'Nieuw retourmoment', $booking->customer_return_at]]
                        : [['delivery_at', 'Nieuw bezorgmoment', $booking->delivery_at], ['pickup_at', 'Nieuw ophaalmoment', $booking->pickup_at]];
                @endphp
                @foreach($fields as [$name, $lbl, $cur])
                    <div>
                        <label class="pc-label" for="pc-{{ $name }}">{{ $lbl }} @if($cur)<span style="color:#94a3b8;font-weight:400;">— huidig: {{ $cur->format('d-m-Y H:i') }}</span>@endif</label>
                        <input id="pc-{{ $name }}" name="{{ $name }}" class="pc-input" type="datetime-local">
                    </div>
                @endforeach
                <div>
                    <label class="pc-label" for="pc-note">Toelichting <span style="color:#94a3b8;font-weight:400;">— optioneel</span></label>
                    <textarea id="pc-note" name="note" class="pc-input" rows="2" placeholder="bijv. we willen iets later ophalen i.v.m. opbouw"></textarea>
                </div>
                <div style="display:flex;gap:.5rem;">
                    <button type="submit" class="pc-btn">Verzoek versturen</button>
                    <button type="button" class="pc-btn pc-btn-ghost" onclick="pcToggleChange()">Annuleren</button>
                </div>
            </form>
            @endunless
        </div>
    </div>

    <script>
        function pcContactTypeChanged(sel) {
            if (sel.value === 'wij_zelf') {
                var p = document.getElementById('location_contact_phone');
                var n = document.getElementById('location_contact_name');
                if (p && sel.dataset.phone) p.value = sel.dataset.phone;
                if (n && sel.dataset.name) n.value = sel.dataset.name;
            }
        }
        function pcToggleChange() {
            var f = document.getElementById('pc-change-form');
            f.style.display = (f.style.display === 'none' || !f.style.display) ? 'flex' : 'none';
        }
    </script>

    {{-- Bezorg- & ophaalgegevens voortgang --}}
    @php
        $isToGoBooking = $booking->booking_type === 'to_go';
        $sectionTitle  = $isToGoBooking ? 'Ophaal- & retourgegevens' : 'Bezorg- & ophaalgegevens';
        if ($isToGoBooking) {
            $intakeSteps = [
                3 => ['icon' => '📦', 'label' => 'Ophaal- & retourmoment', 'desc' => 'Kies een tijdstip voor ophalen en terugbrengen'],
            ];
            $totalSteps = 1;
            $currentStep = (int) $booking->intake_current_step;
            $completedSteps = $currentStep >= 3 ? 1 : 0;
        } else {
            $intakeSteps = [
                2 => ['icon' => '🚚', 'label' => 'Bezorging', 'desc' => 'Wanneer en hoe bezorgen we de booth?'],
                3 => ['icon' => '📦', 'label' => 'Ophalen',   'desc' => 'Ophaalmoment en contactpersoon'],
            ];
            $totalSteps = 2;
            $currentStep = (int) $booking->intake_current_step;
            $completedSteps = $currentStep >= 3 ? 2 : ($currentStep >= 2 ? 1 : 0);
        }
        $progressPercent = $booking->intake_completed ? 100 : round(($completedSteps / $totalSteps) * 100);
    @endphp

    {{-- Oude intake-wizard is uitgefaseerd: alleen nog de samenvatting tonen voor boekingen die 'm al hadden ingevuld (dataretentie). --}}
    @if($booking->intake_completed)
    <div class="section" style="border:2px solid {{ $booking->intake_completed ? '#86efac' : '#fcd34d' }};">
        <div class="section-header" style="background:{{ $booking->intake_completed ? '#f0fdf4' : '#fffbeb' }};">
            <span class="section-title">{{ $sectionTitle }}</span>
            @if($booking->intake_completed)
                <span style="margin-left:auto;font-size:.8rem;font-weight:600;color:#16a34a;background:#dcfce7;padding:.25rem .75rem;border-radius:9999px;">✅ Compleet</span>
            @else
                <span style="margin-left:auto;font-size:.8rem;font-weight:600;color:#92400e;background:#fef3c7;padding:.25rem .75rem;border-radius:9999px;">{{ $completedSteps }}/{{ $totalSteps }} ingevuld</span>
            @endif
        </div>
        <div class="section-body" style="padding:0;">
            {{-- Voortgangsbalk --}}
            <div style="padding:1rem 1.25rem .5rem;">
                <div style="height:6px;background:#f3f4f6;border-radius:9999px;overflow:hidden;">
                    <div style="height:100%;width:{{ $progressPercent }}%;background:{{ $booking->intake_completed ? '#22c55e' : 'linear-gradient(90deg,#fcd34d,#f59e0b)' }};border-radius:9999px;transition:width .5s ease;"></div>
                </div>
            </div>

            {{-- Stappenlijst --}}
            <div style="padding:.5rem 0;">
                @php $displayIndex = 0; @endphp
                @foreach($intakeSteps as $stepNum => $step)
                    @php
                        $displayIndex++;
                        $isDone = $booking->intake_completed || $displayIndex <= $completedSteps;
                        $isCurrent = !$booking->intake_completed && $displayIndex === $completedSteps + 1;
                        $isUpcoming = !$isDone && !$isCurrent;
                        $isLast = $displayIndex === $totalSteps;
                    @endphp
                    <div style="display:flex;align-items:center;gap:.875rem;padding:.75rem 1.25rem;{{ $isCurrent ? 'background:#fffbeb;' : '' }}{{ !$isLast ? 'border-bottom:1px solid #f3f4f6;' : '' }}">
                        {{-- Status indicator --}}
                        <div style="width:2rem;height:2rem;border-radius:50%;display:flex;align-items:center;justify-content:center;flex-shrink:0;font-size:.85rem;
                            {{ $isDone ? 'background:#dcfce7;' : ($isCurrent ? 'background:#fef3c7;box-shadow:0 0 0 3px rgba(252,211,77,0.3);' : 'background:#f3f4f6;') }}">
                            @if($isDone)
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#16a34a" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg>
                            @elseif($isCurrent)
                                <span style="display:block;width:10px;height:10px;background:#f59e0b;border-radius:50%;animation:intake-pulse 1.5s ease-in-out infinite;"></span>
                            @else
                                <span style="display:block;width:8px;height:8px;background:#d1d5db;border-radius:50%;"></span>
                            @endif
                        </div>

                        {{-- Stap icon + label --}}
                        <div style="flex:1;min-width:0;">
                            <div style="display:flex;align-items:center;gap:.5rem;">
                                <span style="font-size:1rem;">{{ $step['icon'] }}</span>
                                <span style="font-weight:600;font-size:.9rem;{{ $isUpcoming ? 'color:#9ca3af;' : 'color:#111827;' }}">{{ $step['label'] }}</span>
                            </div>
                            <div style="font-size:.8rem;color:#9ca3af;margin-top:.1rem;padding-left:1.5rem;">{{ $step['desc'] }}</div>
                        </div>

                        {{-- Stap status tekst --}}
                        <div style="flex-shrink:0;font-size:.75rem;font-weight:500;">
                            @if($isDone)
                                <span style="color:#16a34a;">Ingevuld</span>
                            @elseif($isCurrent)
                                <span style="color:#d97706;">Volgende</span>
                            @else
                                <span style="color:#d1d5db;">—</span>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>

            {{-- CTA --}}
            @if(!$booking->intake_completed)
            <div style="padding:1.25rem;border-top:1px solid #e5e7eb;text-align:center;background:#fffbeb;">
                <a href="{{ route('portal.intake', $booking->public_token) }}"
                   style="display:inline-flex;align-items:center;gap:.5rem;background:linear-gradient(135deg,#fcd34d,#f59e0b);color:#78350f;padding:.875rem 2rem;border-radius:.5rem;font-weight:700;font-size:1rem;text-decoration:none;box-shadow:0 4px 12px rgba(252,211,77,0.3);transition:transform .15s,box-shadow .15s;">
                    {{ $completedSteps > 0 ? '▶ Ga verder met stap ' . ($completedSteps + 1) : '▶ Start het formulier' }}
                </a>
                <p style="font-size:.8rem;color:#92400e;margin-top:.75rem;">Duurt minder dan een minuut · {{ $totalSteps === 1 ? '1 stap' : $totalSteps . ' stappen' }}</p>
            </div>
            @elseif($booking->intake_completed_at)
            {{-- To Go: wachten op goedkeuring tijden --}}
            @if($isToGoBooking && !$booking->customer_pickup_approved)
            <div style="padding:1rem 1.25rem;border-top:1px solid #fed7aa;background:#fff7ed;display:flex;align-items:center;gap:.75rem;">
                <span style="font-size:1.25rem;">⏳</span>
                <div>
                    <p style="font-size:.875rem;font-weight:600;color:#92400e;margin:0 0 .15rem 0;">We beoordelen nog je gekozen tijdstippen</p>
                    <p style="font-size:.8rem;color:#b45309;margin:0;">Je hoort zo snel mogelijk van ons ter bevestiging.</p>
                </div>
            </div>
            @endif
            {{-- Samenvatting ingevulde antwoorden --}}
            @php
                $s2 = $booking->intake_data['step_2'] ?? [];
                $s3 = $booking->intake_data['step_3'] ?? [];
                $isToGo = $booking->booking_type === 'to_go';
            @endphp
            <div style="border-top:1px solid #e5e7eb;">
                <div style="padding:.75rem 1.25rem;background:#f0fdf4;display:flex;align-items:center;justify-content:space-between;">
                    <span style="font-size:.85rem;color:#16a34a;font-weight:600;">✅ Ingevuld op {{ $booking->intake_completed_at->translatedFormat('j F Y \o\m H:i') }}</span>
                    <button onclick="var b=this.parentElement.parentElement.querySelector('.intake-summary-body');b.style.display=b.style.display==='none'?'flex':'none';this.textContent=b.style.display==='none'?'Bekijk antwoorden ▾':'Verberg antwoorden ▴';" style="font-size:.8rem;color:#16a34a;background:none;border:none;cursor:pointer;font-weight:600;">Bekijk antwoorden ▾</button>
                </div>
                <div class="intake-summary-wrap">
                    <div class="intake-summary-body" style="padding:1rem 1.25rem;display:none;flex-direction:column;gap:1rem;">

                        {{-- Stap 2: Bezorging --}}
                        @if($s2)
                        <div>
                            <div style="font-size:.75rem;font-weight:700;text-transform:uppercase;letter-spacing:.05em;color:#6b7280;margin-bottom:.5rem;">🚚 {{ $isToGo ? 'Ophaalmoment voorkeur' : 'Bezorging' }}</div>
                            <div style="background:#f9fafb;border:1px solid #e5e7eb;border-radius:.5rem;padding:.75rem 1rem;font-size:.875rem;display:flex;flex-direction:column;gap:.375rem;">
                                @if($s2['delivery_time_preference'] ?? '')
                                    <div><span style="color:#6b7280;">Voorkeur:</span> {{ $s2['delivery_time_preference'] }}</div>
                                @endif
                                @if($s2['delivery_notes'] ?? '')
                                    <div><span style="color:#6b7280;">Bijzonderheden:</span> {{ $s2['delivery_notes'] }}</div>
                                @endif
                                @if(!($s2['delivery_time_preference'] ?? '') && !($s2['delivery_notes'] ?? ''))
                                    <span style="color:#9ca3af;">Geen bijzonderheden opgegeven</span>
                                @endif
                            </div>
                        </div>
                        @endif

                        {{-- Stap 3: Ophalen --}}
                        @if($s3)
                        <div>
                            <div style="font-size:.75rem;font-weight:700;text-transform:uppercase;letter-spacing:.05em;color:#6b7280;margin-bottom:.5rem;">📦 {{ $isToGo ? 'Ophaal- & retourmoment' : 'Ophalen' }}</div>
                            <div style="background:#f9fafb;border:1px solid #e5e7eb;border-radius:.5rem;padding:.75rem 1rem;font-size:.875rem;display:flex;flex-direction:column;gap:.375rem;">
                                @if($isToGo)
                                    @if(($s3['pickup_option'] ?? '') === 'suggested')
                                        @if($s3['pickup_date'] ?? '')
                                            <div><span style="color:#6b7280;">Ophalen:</span> {{ \Carbon\Carbon::parse($s3['pickup_date'])->translatedFormat('j F Y') }} om {{ $s3['pickup_time'] ?? '—' }}</div>
                                        @endif
                                        @if($s3['return_date'] ?? '')
                                            <div><span style="color:#6b7280;">Terugbrengen:</span> {{ \Carbon\Carbon::parse($s3['return_date'])->translatedFormat('j F Y') }} om {{ $s3['return_time'] ?? '—' }}</div>
                                        @endif
                                    @else
                                        <div><span style="color:#d97706;font-weight:600;">Tegenvoorstel ingediend:</span></div>
                                        @if($s3['custom_proposal'] ?? '')
                                            <div style="background:#fffbeb;border:1px solid #fcd34d;border-radius:.375rem;padding:.5rem .75rem;white-space:pre-line;">{{ $s3['custom_proposal'] }}</div>
                                        @endif
                                    @endif
                                @else
                                    @if($s3['pickup_preference'] ?? '')
                                        <div><span style="color:#6b7280;">Voorkeur:</span> {{ $s3['pickup_preference'] === 'same_evening' ? 'Zelfde avond ophalen' : 'Volgende ochtend ophalen' }}</div>
                                    @endif
                                    @if($s3['pickup_time'] ?? '')
                                        <div><span style="color:#6b7280;">Gewenst tijdstip:</span> {{ $s3['pickup_time'] }}</div>
                                    @endif
                                    @if($s3['pickup_contact_person'] ?? '')
                                        <div><span style="color:#6b7280;">Contactpersoon bij ophalen:</span> {{ $s3['pickup_contact_person'] }}</div>
                                    @endif
                                @endif
                            </div>
                        </div>
                        @endif

                    </div>
                </div>
            </div>
            @endif
        </div>
    </div>

    <style>
        @keyframes intake-pulse {
            0%, 100% { opacity: 1; transform: scale(1); }
            50% { opacity: .5; transform: scale(.8); }
        }
    </style>
    @endif

    {{-- ─── Fotostrip: kiezen hoe je het ontwerp wilt maken (+ beoordelen als er een voorstel is) ─── --}}
    <div id="fotostrip-ontwerp"></div>
    @include('portal._strip_options', ['booking' => $booking])

    {{-- ─── Fotostrip input (read-back) ─── --}}
    {{-- Toon alleen als de klant via het hulp-formulier al wensen/bestanden heeft aangeleverd. --}}
    @if($booking->strip_intake_data)
    <div class="section">
        <div class="section-header">
            <div class="section-icon" style="background:#fef3c7;">✏️</div>
            <span class="section-title">Jouw aangeleverde input</span>
        </div>
        <div class="section-body">
            <div class="alert alert-success" style="margin-bottom:1.25rem;">
                ✅ Je input is ontvangen op {{ \Carbon\Carbon::parse($booking->strip_intake_data['submitted_at'])->format('d M Y \o\m H:i') }}. We zijn bezig met je ontwerp!
            </div>
            @if($booking->strip_intake_data['text'] ?? null)
            <div style="margin-bottom:1rem;padding:.875rem 1rem;background:#f8fafc;border:1px solid #e2e8f0;border-radius:.5rem;">
                <div style="font-size:.75rem;font-weight:700;color:#374151;margin-bottom:.4rem;">Jouw omschrijving:</div>
                <p style="margin:0;font-size:.9rem;white-space:pre-line;color:#374151;line-height:1.6;">{{ $booking->strip_intake_data['text'] }}</p>
            </div>
            @endif
            @if(! empty($booking->strip_intake_data['files']))
            <div style="margin-bottom:1rem;">
                <div style="font-size:.75rem;font-weight:700;color:#374151;margin-bottom:.5rem;">Meegestuurde bestanden:</div>
                @foreach($booking->strip_intake_data['files'] as $file)
                <a href="{{ $file['url'] }}" target="_blank" style="display:inline-flex;align-items:center;gap:.4rem;padding:.4rem .75rem;background:#eff6ff;border:1px solid #bfdbfe;border-radius:6px;font-size:.8rem;color:#1d4ed8;text-decoration:none;margin:.25rem .25rem .25rem 0;">
                    📎 {{ $file['filename'] }}
                </a>
                @endforeach
            </div>
            @endif
            {{-- Bijwerken kan zolang het ontwerp nog niet ter beoordeling / goedgekeurd / klaar is. --}}
            @unless(in_array($booking->strip_status, ['review', 'accepted', 'ready']))
            <details style="margin-top:1rem;">
                <summary style="font-size:.8rem;color:#6b7280;cursor:pointer;">Input bijwerken</summary>
                <div style="margin-top:.75rem;">
                    @include('portal._strip_input_form', ['token' => $booking->public_token])
                </div>
            </details>
            @endunless
        </div>
    </div>
    @endif

    {{-- ─── Fotostrip ontwerp beoordelen ─── --}}
    @if($booking->strip_design_url && in_array($booking->strip_status, ['designing', 'review', 'accepted', 'ready']))
    <div class="section">
        <div class="section-header">
            <div class="section-icon" style="background:#f3e8ff;">🎨</div>
            <span class="section-title">Uw fotostrip ontwerp</span>
        </div>
        <div class="section-body">
            @if($booking->strip_status === 'designing')
                @if($booking->strip_feedback)
                <div class="alert" style="background:#fef3c7;border:1px solid #fcd34d;color:#92400e;border-radius:.5rem;padding:.875rem 1rem;margin-bottom:1rem;">
                    ✏️ Je feedback is ontvangen! We verwerken je opmerkingen en sturen een nieuw ontwerp zodra dat klaar is.
                </div>
                @else
                <div class="alert" style="background:#eff6ff;border:1px solid #bfdbfe;color:#1e40af;border-radius:.5rem;padding:.875rem 1rem;margin-bottom:1rem;">
                    🎨 We werken aan je ontwerp! Je ontvangt een bericht zodra het klaar staat ter beoordeling.
                </div>
                @endif
            @elseif($booking->strip_status === 'accepted')
                <div class="alert alert-success" style="margin-bottom:1rem;">
                    ✅ U heeft dit ontwerp goedgekeurd. We zetten het in op uw evenement!
                </div>
            @elseif($booking->strip_status === 'ready')
                <div class="alert alert-success" style="margin-bottom:1rem;">
                    🎉 Je fotostrip ontwerp staat klaar voor jouw evenement!
                </div>
            @endif

            @php
                $isImage = preg_match('/\.(jpg|jpeg|png|gif|webp)$/i', parse_url($booking->strip_design_url, PHP_URL_PATH));
            @endphp

            @if($isImage)
                <img src="{{ $booking->strip_design_url }}" alt="Fotostrip ontwerp" class="design-img">
            @else
                <p style="margin-bottom:1rem;">
                    <a href="{{ $booking->strip_design_url }}" target="_blank" style="color:var(--primary);font-weight:600;font-size:1rem;">
                        📄 Bekijk het ontwerp (opent in nieuw venster)
                    </a>
                </p>
            @endif

            {{-- Opmerkingen gekoppeld aan het huidige ontwerp --}}
            @php
                $huidigeOpmerkingen = collect($booking->strip_comments ?? [])
                    ->filter(fn($c) => ($c['design_url'] ?? null) === $booking->strip_design_url)
                    ->reverse()
                    ->values();
            @endphp
            @if($huidigeOpmerkingen->count() > 0)
            <div style="margin:1rem 0;">
                <div style="font-size:.75rem;font-weight:700;color:#92400e;text-transform:uppercase;letter-spacing:.04em;margin-bottom:.5rem;">
                    💬 Jouw opmerkingen ({{ $huidigeOpmerkingen->count() }})
                </div>
                @foreach($huidigeOpmerkingen as $comment)
                @php $commentDate = \Carbon\Carbon::parse($comment['created_at']); @endphp
                <div style="padding:.875rem 1rem;background:#fef3c7;border:1px solid #fcd34d;border-radius:.5rem;margin-bottom:.5rem;">
                    <div style="font-size:.75rem;color:#92400e;margin-bottom:.4rem;">
                        {{ $commentDate->format('d M Y \o\m H:i') }}
                    </div>
                    <p style="margin:0;font-size:.9rem;white-space:pre-line;line-height:1.6;color:#1e293b;">{{ $comment['text'] }}</p>
                </div>
                @endforeach
            </div>
            @endif

            @if($booking->strip_status === 'review')
                <hr class="divider">
                <p style="font-weight:600;margin-bottom:1rem;">Wat vind je van het ontwerp?</p>

                {{-- Goedkeuren --}}
                <form method="POST" action="{{ route('portal.strip-review', $booking->public_token) }}" style="margin-bottom:.75rem;">
                    @csrf
                    <input type="hidden" name="action" value="accept">
                    <button type="submit" class="btn-accept"
                        onclick="crmConfirm('Weet u zeker dat u het ontwerp goedkeurt?', () => this.closest('form').submit()); return false;">
                        ✅ Ontwerp goedkeuren
                    </button>
                </form>

                {{-- Feedback --}}
                <button type="button" class="btn-comment-toggle" onclick="this.style.display='none';document.getElementById('feedback-form').style.display='block'">
                    💬 Ik heb opmerkingen
                </button>

                <div id="feedback-form" class="comment-form">
                    <form method="POST" action="{{ route('portal.strip-review', $booking->public_token) }}">
                        @csrf
                        <input type="hidden" name="action" value="comment">
                        <label style="font-weight:600;display:block;margin-bottom:.375rem;">Uw opmerkingen:</label>
                        <textarea name="strip_notes" placeholder="Beschrijf wat u anders zou willen zien..." required>{{ old('strip_notes') }}</textarea>
                        <button type="submit" class="btn-submit">Feedback verzenden</button>
                    </form>
                </div>
            @endif
        </div>
    </div>
    @endif

    {{-- ─── Klantgegevens ─── --}}
    <div class="section">
        <div class="section-header">
            <div class="section-icon" style="background:#f0fdf4;">👤</div>
            <span class="section-title">Uw gegevens</span>
        </div>
        <div class="section-body">
            <div class="detail-grid">
                <div class="detail-item">
                    <label>Naam</label>
                    <div class="value">{{ $booking->customer_name }}</div>
                </div>
                <div class="detail-item">
                    <label>E-mailadres</label>
                    <div class="value">{{ $booking->customer_email ?: '—' }}</div>
                </div>
                <div class="detail-item">
                    <label>Telefoonnummer</label>
                    <div class="value">{{ $booking->customer_phone ?: '—' }}</div>
                    @if($booking->whatsapp_number)
                        <a href="https://wa.me/{{ ltrim($booking->whatsapp_number, '+') }}" target="_blank" class="whatsapp-link">
                            <svg viewBox="0 0 24 24" fill="currentColor"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/></svg>
                            WhatsApp
                        </a>
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- ─── Galerij link ─── --}}
    @if($booking->gallery_url)
    <div class="section">
        <div class="section-header">
            <div class="section-icon" style="background:#f0fdf4;">📸</div>
            <span class="section-title">Uw foto's</span>
        </div>
        <div class="section-body" style="text-align:center;">
            <p style="margin-bottom:1.25rem;color:var(--muted);">Uw foto's van het evenement staan klaar!</p>
            <a href="{{ $booking->gallery_url }}" target="_blank" class="btn-pay" style="background:var(--green);max-width:300px;display:inline-flex;">
                📸 Bekijk de foto's
            </a>
        </div>
    </div>
    @endif

    {{-- ─── Factuur downloaden ─── --}}
    @unless($booking->hide_prices)
    @if($booking->eboekhouden_invoice_id)
    <div class="section">
        <div class="section-header">
            <div class="section-icon" style="background:#f0fdf4;">📄</div>
            <span class="section-title">Factuur</span>
        </div>
        <div class="section-body">
            <p style="font-size:.875rem;color:var(--muted);margin:0 0 .75rem;">
                Jouw factuur is beschikbaar als PDF.
                @if($booking->eboekhouden_invoice_number)
                    Factuurnummer: <strong>{{ $booking->eboekhouden_invoice_number }}</strong>
                @endif
            </p>
            <a href="{{ route('portal.factuur-download', $booking->public_token) }}"
               target="_blank"
               style="display:inline-flex;align-items:center;gap:.5rem;background:#16a34a;color:#fff;padding:.625rem 1.25rem;border-radius:.5rem;font-size:.875rem;font-weight:600;text-decoration:none;">
                <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                Download factuur PDF
            </a>
        </div>
    </div>
    @endif
    @endunless

    {{-- ─── Boekingsoverzicht & kosten ─── --}}
    @unless($booking->hide_prices)
    <div class="section">
        <div class="section-header">
            <div class="section-icon" style="background:#fefce8;">💰</div>
            <span class="section-title">Overzicht & kosten</span>
        </div>
        <div class="section-body" style="padding:0;">
            @if($booking->items->count())
                <table class="items-table">
                    <thead>
                        <tr>
                            <th>Omschrijving</th>
                            <th style="text-align:center;width:80px;">Aantal</th>
                            <th style="text-align:right;width:100px;">Prijs</th>
                            <th style="text-align:right;width:100px;">Totaal</th>
                        </tr>
                    </thead>
                    <tbody>
                        @php $kortingTotaal = $booking->items->sum('discount'); @endphp
                        @foreach($booking->items as $item)
                        <tr>
                            <td>
                                {{ $item->name_snapshot }}
                                @if($item->is_free)
                                    <span style="display:inline-block;margin-left:.35rem;font-size:.7rem;font-weight:700;color:#15803d;background:#dcfce7;padding:.05rem .4rem;border-radius:999px;">🎁 Gratis</span>
                                @elseif($item->discount > 0)
                                    <span style="display:inline-block;margin-left:.35rem;font-size:.7rem;font-weight:700;color:#15803d;background:#dcfce7;padding:.05rem .4rem;border-radius:999px;">Korting − € {{ number_format($item->discount, 2, ',', '.') }}</span>
                                @endif
                            </td>
                            <td style="text-align:center;">{{ $item->quantity }}×</td>
                            <td style="text-align:right;">€ {{ number_format($item->price_snapshot, 2, ',', '.') }}</td>
                            <td style="text-align:right;">€ {{ number_format($item->linetotal, 2, ',', '.') }}</td>
                        </tr>
                        @endforeach
                        @if($kortingTotaal > 0)
                        <tr>
                            <td colspan="3" style="text-align:right;font-weight:700;color:#15803d;">🎉 Jouw korting</td>
                            <td style="text-align:right;font-weight:700;color:#15803d;">− € {{ number_format($kortingTotaal, 2, ',', '.') }}</td>
                        </tr>
                        @endif
                        @if($booking->payment_method !== 'bij_levering')
                        @php $exBtw = $booking->total_price / 1.21; $btw = $booking->total_price - $exBtw; @endphp
                        <tr>
                            <td colspan="3" style="text-align:right;font-size:.8rem;color:var(--muted);">Subtotaal excl. BTW</td>
                            <td style="text-align:right;font-size:.8rem;color:var(--muted);">€ {{ number_format($exBtw, 2, ',', '.') }}</td>
                        </tr>
                        <tr>
                            <td colspan="3" style="text-align:right;font-size:.8rem;color:var(--muted);">BTW 21%</td>
                            <td style="text-align:right;font-size:.8rem;color:var(--muted);">€ {{ number_format($btw, 2, ',', '.') }}</td>
                        </tr>
                        <tr class="total-row">
                            <td colspan="3" style="text-align:right;">Totaal incl. BTW</td>
                            <td style="text-align:right;">€ {{ number_format($booking->total_price, 2, ',', '.') }}</td>
                        </tr>
                        @else
                        <tr class="total-row">
                            <td colspan="3" style="text-align:right;">Totaal</td>
                            <td style="text-align:right;">€ {{ number_format($booking->total_price, 2, ',', '.') }}</td>
                        </tr>
                        @endif
                    </tbody>
                </table>
            @else
                <div style="padding:1.25rem;color:var(--muted);font-size:.875rem;">
                    Geen regels toegevoegd.
                    <div style="margin-top:.25rem;font-size:.875rem;font-weight:600;color:var(--text);">Totaal: € {{ number_format($booking->total_price, 2, ',', '.') }}</div>
                </div>
            @endif

            @php
                $betaald = $booking->payments->where('status','paid')->sum('amount');
                $openstaand = $booking->amount_due;
            @endphp
            @if($betaald > 0)
            <div style="padding:.875rem 1.25rem;border-top:1px solid var(--border);display:flex;justify-content:space-between;font-size:.875rem;color:var(--green);">
                <span>Al betaald</span>
                <span>− € {{ number_format($betaald, 2, ',', '.') }}</span>
            </div>
            @endif
        </div>
    </div>

    @endunless

    {{-- ─── Extra's / upsells ─── --}}
    @php $addedUpsells = $booking->items->where('via_upsell', true); @endphp
    @if($availableUpsells->isNotEmpty() || $addedUpsells->isNotEmpty())
    <div class="section" id="upsells">
        <div class="section-header">
            <div class="section-icon" style="background:#fef3c7;">✨</div>
            <span class="section-title">Extra's toevoegen</span>
        </div>
        <div class="section-body">
            @if($addedUpsells->isNotEmpty())
            <div style="margin-bottom:1rem;">
                <div style="font-size:.72rem;font-weight:700;text-transform:uppercase;letter-spacing:.04em;color:#16a34a;margin-bottom:.5rem;">✓ Toegevoegd aan je boeking</div>
                @foreach($addedUpsells as $item)
                <div style="display:flex;align-items:center;justify-content:space-between;gap:.75rem;background:#f0fdf4;border:1px solid #bbf7d0;border-radius:.5rem;padding:.6rem .8rem;margin-bottom:.4rem;">
                    <div><strong>{{ $item->name_snapshot }}</strong> &middot; <span style="color:#15803d;font-weight:700;">€ {{ number_format($item->price_snapshot, 2, ',', '.') }}</span></div>
                    @if($booking->amount_due > 0)
                    <form method="POST" action="{{ route('portal.upsell.remove', $booking->public_token) }}">
                        @csrf
                        <input type="hidden" name="item_id" value="{{ $item->id }}">
                        <button type="submit" style="background:none;border:none;color:#dc2626;font-size:.8rem;font-weight:600;cursor:pointer;">✕ verwijderen</button>
                    </form>
                    @endif
                </div>
                @endforeach
            </div>
            @endif

            @if($availableUpsells->isNotEmpty())
            <div style="font-size:.85rem;color:var(--muted);margin-bottom:.75rem;">Maak je dag compleet &mdash; voeg eenvoudig een extra toe voor een speciaal actietarief. Alleen getoond als het beschikbaar is voor jouw datum.</div>
            <div style="display:grid;gap:.6rem;">
                @foreach($availableUpsells as $asset)
                <div style="display:flex;align-items:center;gap:.75rem;border:1px solid var(--border);border-radius:.6rem;padding:.75rem .9rem;">
                    <div style="flex:1;min-width:0;">
                        <div style="font-weight:700;">{{ $asset->name }}</div>
                        @if($asset->description)<div style="font-size:.82rem;color:var(--muted);line-height:1.4;">{{ $asset->description }}</div>@endif
                        <div style="margin-top:.25rem;"><span style="font-weight:800;color:var(--primary);font-size:1.05rem;">€ {{ number_format($asset->upsell_price, 2, ',', '.') }}</span> <span style="font-size:.72rem;color:#16a34a;font-weight:700;background:#dcfce7;padding:.1rem .4rem;border-radius:999px;">actietarief</span></div>
                    </div>
                    <form method="POST" action="{{ route('portal.upsell.add', $booking->public_token) }}">
                        @csrf
                        <input type="hidden" name="asset_id" value="{{ $asset->id }}">
                        <button type="submit" class="pc-btn" style="white-space:nowrap;">+ Toevoegen</button>
                    </form>
                </div>
                @endforeach
            </div>
            @endif
        </div>
    </div>
    @endif

    <div id="betaling"></div>
    {{-- ─── Betaling ─── --}}
    @unless($booking->hide_prices)
    @if($openstaand > 0)
    <div class="payment-section">
        @php $toonBtw = $booking->payment_method !== 'bij_levering' && $booking->account->mollie_enabled; @endphp
        @if($booking->customer_type === 'zakelijk' && $toonBtw)
        @php $openExBtw = $openstaand / 1.21; $openBtw = $openstaand - $openExBtw; @endphp
        <div style="font-size:.875rem;font-weight:600;text-transform:uppercase;letter-spacing:.05em;color:var(--muted);">Openstaand bedrag</div>
        <div class="payment-amount">
            <span>€</span> {{ number_format($openExBtw, 2, ',', '.') }}
        </div>
        <p class="payment-note" style="margin-top:.25rem;font-size:.95rem;">
            € {{ number_format($openstaand, 2, ',', '.') }} incl. BTW
            <span style="color:var(--muted);font-size:.8rem;">(BTW € {{ number_format($openBtw, 2, ',', '.') }})</span>
        </p>
        @elseif($toonBtw)
        <div style="font-size:.875rem;font-weight:600;text-transform:uppercase;letter-spacing:.05em;color:var(--muted);">Openstaand bedrag</div>
        <div class="payment-amount">
            <span>€</span> {{ number_format($openstaand, 2, ',', '.') }}
        </div>
        @php $openExBtw2 = $openstaand / 1.21; $openBtw2 = $openstaand - $openExBtw2; @endphp
        <p class="payment-note" style="margin-top:.25rem;">excl. BTW € {{ number_format($openExBtw2, 2, ',', '.') }} &nbsp;|&nbsp; BTW € {{ number_format($openBtw2, 2, ',', '.') }}</p>
        @endif
        @if($booking->payment_method === 'bij_levering' || !$booking->account->mollie_enabled)
        <p style="font-size:1rem;font-weight:600;color:var(--text);margin:.5rem 0 0;">Betaling vindt plaats bij levering.</p>
        <p class="payment-note">U hoeft nu niets te betalen.</p>
        @elseif($booking->account->eboekhouden_enabled && $booking->eboekhouden_pay_url)
        {{-- e-Boekhouden-betaallink: betaling wordt automatisch aan de factuur gekoppeld --}}
        <a href="{{ $booking->eboekhouden_pay_url }}" class="btn-pay" style="text-decoration:none;">
            <svg width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/></svg>
            Betaal nu via iDEAL
        </a>
        <p class="payment-note">Veilig betalen via Mollie &mdash; iDEAL, creditcard en meer</p>
        @else
        <form method="POST" action="{{ route('portal.payment-start', $booking->public_token) }}">
            @csrf
            <button type="submit" class="btn-pay">
                <svg width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/></svg>
                Betaal nu via iDEAL
            </button>
        </form>
        <p class="payment-note">Veilig betalen via Mollie &mdash; iDEAL, creditcard en meer</p>
        @endif
    </div>
    @else
    <div class="payment-section" style="border-color:var(--green);">
        <div class="payment-paid">
            <svg width="24" height="24" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            Betaling volledig voldaan
        </div>
    </div>
    @endif
    @endunless

    </main>
</div>

{{-- Confirm modal (WKWebView ondersteunt geen native confirm()) --}}
<div id="crm-confirm-overlay" style="display:none;position:fixed;inset:0;background:rgba(15,23,42,.5);z-index:99999;align-items:center;justify-content:center;padding:1rem;">
    <div style="background:#fff;border-radius:.875rem;padding:1.5rem;max-width:360px;width:100%;box-shadow:0 20px 60px rgba(0,0,0,.25);">
        <p id="crm-confirm-msg" style="margin:0 0 1.25rem;font-size:.95rem;color:#1e293b;line-height:1.55;"></p>
        <div style="display:flex;gap:.625rem;justify-content:flex-end;">
            <button id="crm-confirm-cancel" style="padding:.5rem 1.1rem;border:1px solid #e2e8f0;border-radius:.5rem;background:#fff;color:#64748b;font-size:.875rem;cursor:pointer;">Annuleer</button>
            <button id="crm-confirm-ok" style="padding:.5rem 1.1rem;border:none;border-radius:.5rem;background:#2563eb;color:#fff;font-size:.875rem;font-weight:600;cursor:pointer;">Doorgaan</button>
        </div>
    </div>
</div>
<script>
(function(){
    var overlay=document.getElementById('crm-confirm-overlay'),msgEl=document.getElementById('crm-confirm-msg'),btnOk=document.getElementById('crm-confirm-ok'),btnCancel=document.getElementById('crm-confirm-cancel'),_cb=null;
    window.crmConfirm=function(msg,cb){msgEl.textContent=msg;_cb=cb;overlay.style.display='flex';btnOk.focus();};
    btnOk.addEventListener('click',function(){overlay.style.display='none';if(_cb){var c=_cb;_cb=null;c();}});
    btnCancel.addEventListener('click',function(){overlay.style.display='none';_cb=null;});
    overlay.addEventListener('click',function(e){if(e.target===overlay){overlay.style.display='none';_cb=null;}});
    document.addEventListener('keydown',function(e){if(overlay.style.display!=='flex')return;if(e.key==='Escape'){overlay.style.display='none';_cb=null;}if(e.key==='Enter'){btnOk.click();}});
})();
</script>
</body>
</html>
