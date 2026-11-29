<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Openstaande shifts — {{ $account->name }}</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif; background: #f8fafc; color: #1e293b; min-height: 100vh; }
        .header { background: #fff; border-bottom: 1px solid #e2e8f0; padding: 1rem 1.25rem; display: flex; align-items: center; gap: .75rem; }
        .logo { height: 32px; }
        .header-title { font-size: 1rem; font-weight: 700; color: #1e293b; }
        .header-sub { font-size: .8rem; color: #64748b; margin-top: .1rem; }
        .content { max-width: 680px; margin: 0 auto; padding: 1.5rem 1rem 3rem; }
        .intro { background: #ede9fe; border: 1px solid #ddd6fe; color: #5b21b6; border-radius: .75rem; padding: .85rem 1rem; margin-bottom: 1.25rem; font-size: .85rem; line-height: 1.5; }
        .card { background: #fff; border: 1px solid #e2e8f0; border-radius: .75rem; margin-bottom: .75rem; padding: .9rem 1rem; }
        .card-top { display: flex; align-items: center; justify-content: space-between; gap: .75rem; margin-bottom: .5rem; }
        .card-date { font-weight: 700; color: #0f172a; font-size: .95rem; }
        .slots { font-size: .72rem; font-weight: 700; color: #7c3aed; background: #f5f3ff; border: 1px solid #ddd6fe; border-radius: 999px; padding: .15rem .55rem; white-space: nowrap; }
        .job { display: flex; align-items: center; gap: .5rem; font-size: .84rem; color: #475569; padding: .2rem 0; }
        .job-time { font-weight: 700; color: #0f172a; min-width: 3.1rem; }
        .month-header { font-size: .75rem; font-weight: 700; text-transform: uppercase; letter-spacing: .05em; color: #64748b; margin: 1.25rem 0 .6rem; }
        .month-header:first-of-type { margin-top: 0; }
        .empty { text-align: center; padding: 2.5rem 1rem; color: #94a3b8; }
        .empty-icon { font-size: 2rem; margin-bottom: .5rem; }
        .foot { font-size: .78rem; color: #94a3b8; margin-top: 1.25rem; text-align: center; line-height: 1.5; }
    </style>
</head>
<body>

<div class="header">
    <img src="/logo.png?v=3" alt="Flitsmoment" class="logo">
    <div>
        <div class="header-title">Openstaande shifts</div>
        <div class="header-sub">{{ $account->name }}</div>
    </div>
</div>

<div class="content">
    <div class="intro">
        📣 Hieronder staan de shifts waarvoor we nog iemand zoeken. Wil je er een doen? Meld je aan via je eigen medewerkers-link; wij bevestigen wie 'm doet.
    </div>

    @if($shifts->isEmpty())
        <div class="empty">
            <div class="empty-icon">✅</div>
            <p style="font-weight:600;margin-bottom:.25rem;">Geen openstaande shifts</p>
            <p style="font-size:.85rem;">Er staan op dit moment geen shifts open.</p>
        </div>
    @else
        @php $lastMonth = null; @endphp
        @foreach($shifts as $shift)
            @php $month = $shift->shift_date?->format('Y-m'); @endphp
            @if($month !== $lastMonth)
                <div class="month-header">{{ $shift->shift_date?->translatedFormat('F Y') }}</div>
                @php $lastMonth = $month; @endphp
            @endif
            <div class="card">
                <div class="card-top">
                    <span class="card-date">{{ $shift->shift_date?->translatedFormat('l j F') }}</span>
                    {{-- Bord werft max. 1 persoon per shift; de optionele 2e persoon wordt niet actief getoond --}}
                    <span class="slots">1 plek vrij</span>
                </div>
                @forelse($shift->jobs as $job)
                    @php $job->setRelation('shift', $shift); $req = $job->requiredAt(); @endphp
                    <div class="job">
                        <span class="job-time">{{ $req ? $req->format('H:i') : '—' }}</span>
                        <span>{{ $job->icon() }} {{ $job->label() }}</span>
                        <span style="color:#94a3b8;">· 📍 {{ $job->locationLabel() }}</span>
                    </div>
                @empty
                    <div class="job" style="color:#94a3b8;">Nog geen klussen ingepland</div>
                @endforelse
            </div>
        @endforeach
    @endif

    <p class="foot">Aanmelden kan alleen via je persoonlijke medewerkers-link.<br>Geen link? Vraag 'm even op.</p>
</div>

</body>
</html>
