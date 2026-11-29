@extends('layouts.app')

@section('title', 'Bellijst')

@push('styles')
<style>
    .cl-wrap { max-width: 600px; margin: 0 auto; padding-bottom: 2rem; }

    /* Zoekbalk */
    .cl-search {
        position: sticky; top: 0; z-index: 50;
        background: #f8f7f5; padding: .35rem 0 .7rem;
    }
    .cl-search input {
        width: 100%; padding: .85rem 1rem; font-size: 16px; /* 16px voorkomt iOS-zoom */
        border: 1.5px solid #e2e8f0; border-radius: .85rem; background: #fff; box-sizing: border-box;
        box-shadow: -1px -1px 3px rgba(255,255,255,.8), 2px 2px 5px rgba(0,0,0,.06);
    }
    .cl-search input:focus { outline: none; border-color: #fcd34d; }

    /* Samenvatting chips (tik = spring naar groep) */
    .cl-summary { display: flex; gap: .4rem; flex-wrap: wrap; margin-bottom: .5rem; }
    .cl-sum-chip { font-size: .8rem; font-weight: 800; padding: .4rem .8rem; border-radius: 999px; text-decoration: none; border: 1.5px solid transparent; }
    .cl-sum-chip.overdue { background: #fee2e2; color: #b91c1c; }
    .cl-sum-chip.today   { background: #fef3c7; color: #92400e; }
    .cl-sum-chip.planned { background: #dbeafe; color: #1d4ed8; }
    .cl-sum-chip.unplanned { background: #f1f5f9; color: #475569; }

    /* Groep headers */
    .cl-group-title {
        font-size: .76rem; font-weight: 800; text-transform: uppercase; letter-spacing: .05em;
        color: #475569; margin: 1.3rem 0 .6rem; display: flex; align-items: center; gap: .45rem;
        scroll-margin-top: 70px;
    }
    .cl-group-title .count { background: #e2e8f0; color: #475569; font-size: .72rem; padding: .1rem .5rem; border-radius: 999px; }

    /* Lead kaart */
    .cl-card {
        background: #fff; border-radius: 1rem; margin-bottom: .7rem;
        box-shadow: -1px -1px 3px rgba(255,255,255,.8), 2px 2px 8px rgba(0,0,0,.07);
        overflow: hidden; border-left: 5px solid transparent;
    }
    .cl-card.is-overdue { border-left-color: #dc2626; }
    .cl-card.is-today   { border-left-color: #f59e0b; }
    .cl-card.is-planned { border-left-color: #3b82f6; }

    .cl-card-head { padding: .85rem 1rem .1rem; }
    .cl-name-row { display: flex; align-items: center; gap: .5rem; margin-bottom: .3rem; }
    .cl-name { font-size: 1.1rem; font-weight: 800; color: #0f172a; flex: 1; min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .cl-status { font-size: .68rem; font-weight: 700; padding: .14rem .55rem; border-radius: 999px; flex-shrink: 0; }

    .cl-meta { font-size: .86rem; color: #64748b; line-height: 1.55; }
    .cl-meta strong { color: #1e293b; }
    .cl-followup-pill {
        display: inline-flex; align-items: center; gap: .3rem;
        font-size: .74rem; font-weight: 800; padding: .18rem .6rem; border-radius: 999px; margin-top: .25rem;
    }
    .cl-followup-pill.overdue { background: #fee2e2; color: #b91c1c; }
    .cl-followup-pill.today   { background: #fef3c7; color: #92400e; }
    .cl-followup-pill.future  { background: #dbeafe; color: #1d4ed8; }

    .cl-lastnote {
        margin: .5rem 1rem 0; padding: .45rem .7rem; background: #fffbeb;
        border-left: 3px solid #fcd34d; border-radius: .4rem;
        font-size: .8rem; color: #78350f; line-height: 1.45;
        display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;
    }

    /* Grote actieknoppen: bellen (dominant) + whatsapp + mail */
    .cl-cta-row { display: flex; gap: .45rem; padding: .7rem 1rem .7rem; }
    .cl-cta {
        display: flex; align-items: center; justify-content: center; gap: .4rem;
        min-height: 50px; border-radius: .8rem; font-size: .95rem; font-weight: 800;
        text-decoration: none; border: none; cursor: pointer; transition: transform .1s;
    }
    .cl-cta:active { transform: scale(.97); }
    .cl-cta.bel { background: #1e293b; color: #fff; flex: 2; font-size: 1.02rem; }
    .cl-cta.wa  { background: #25d366; color: #fff; flex: 1; }
    .cl-cta.mail{ background: #f1f5f9; color: #334155; flex: 0 0 52px; font-size: 1.2rem; }
    .cl-cta[aria-disabled="true"] { opacity: .3; pointer-events: none; }

    /* Toggle: na het gesprek */
    .cl-after-toggle {
        width: 100%; min-height: 44px; border: none; border-top: 1px solid #f1f5f9;
        background: #fafafa; color: #475569; font-size: .85rem; font-weight: 700; cursor: pointer;
        display: flex; align-items: center; justify-content: center; gap: .4rem;
    }
    .cl-after-toggle:active { background: #f1f5f9; }
    .cl-after-toggle .chev { transition: transform .2s; font-size: .7rem; }
    .cl-after.open ~ .cl-after-toggle .chev,
    .cl-after-toggle.open .chev { transform: rotate(180deg); }

    /* Na-gesprek paneel (uitklap) */
    .cl-after { display: none; padding: .25rem 1rem 1rem; background: #fafafa; border-top: 1px solid #f1f5f9; }
    .cl-after.open { display: block; }

    .cl-fu-label { font-size: .68rem; font-weight: 800; color: #94a3b8; text-transform: uppercase; letter-spacing: .04em; margin: .55rem 0 .35rem; }
    .cl-fu-row { display: flex; gap: .4rem; flex-wrap: wrap; align-items: center; }
    .cl-fu-chip {
        border: 1.5px solid #e2e8f0; background: #fff; color: #334155;
        font-size: .82rem; font-weight: 700; padding: .5rem .8rem; border-radius: 999px;
        cursor: pointer; min-height: 42px;
    }
    .cl-fu-chip:active { background: #fef3c7; border-color: #fcd34d; }
    .cl-fu-date {
        border: 1.5px solid #e2e8f0; border-radius: 999px; padding: .5rem .7rem;
        font-size: 16px; background: #fff; color: #334155; min-height: 42px; font-weight: 600;
    }

    .cl-note-form { margin-top: .7rem; }
    .cl-note-form textarea {
        width: 100%; padding: .75rem .85rem; font-size: 16px; border: 1.5px solid #e2e8f0;
        border-radius: .7rem; resize: vertical; min-height: 72px; font-family: inherit; box-sizing: border-box;
    }
    .cl-note-form textarea:focus { outline: none; border-color: #fcd34d; }
    .cl-note-save {
        margin-top: .5rem; width: 100%; min-height: 46px; border: none; border-radius: .7rem;
        background: linear-gradient(135deg, #fcd34d, #f59e0b); color: #78350f;
        font-size: .92rem; font-weight: 800; cursor: pointer;
    }

    .cl-decide { display: flex; gap: .5rem; margin-top: .7rem; }
    .cl-decide button {
        display: flex; align-items: center; justify-content: center; gap: .35rem;
        min-height: 48px; border-radius: .7rem; font-size: .9rem; font-weight: 800; cursor: pointer; border: 1.5px solid;
    }
    .cl-decide .akkoord { flex: 1; border-color: #86efac; color: #15803d; background: #f0fdf4; }
    .cl-decide .afwijzen { flex: 0 0 56px; border-color: #fecaca; color: #b91c1c; background: #fef2f2; font-size: 1.1rem; }

    .cl-empty { text-align: center; padding: 3rem 1rem; color: #94a3b8; }
    .cl-empty .big { font-size: 2.5rem; margin-bottom: .5rem; }
    .cl-noresults { text-align: center; padding: 2rem 1rem; color: #94a3b8; font-size: .9rem; display: none; }
</style>
@endpush

@section('content')
@php
    $today = now()->startOfDay();
    $totalCount = $groups['overdue']->count() + $groups['today']->count() + $groups['planned']->count() + $groups['unplanned']->count();

    $groupMeta = [
        'overdue'   => ['title' => '🔥 Te laat — bel nu',  'class' => 'is-overdue'],
        'today'     => ['title' => '📞 Vandaag bellen',     'class' => 'is-today'],
        'planned'   => ['title' => '📅 Gepland',            'class' => 'is-planned'],
        'unplanned' => ['title' => '🆕 Geen belafspraak',   'class' => ''],
    ];
@endphp

<div class="cl-wrap">

    {{-- Zoeken --}}
    <div class="cl-search">
        <input type="search" id="cl-search-input" placeholder="🔍 Zoek op naam of plaats…" autocomplete="off">
    </div>

    {{-- Samenvatting (tik = spring naar groep) --}}
    <div class="cl-summary">
        @if($groups['overdue']->count()) <a href="#g-overdue" class="cl-sum-chip overdue">🔥 {{ $groups['overdue']->count() }} te laat</a> @endif
        @if($groups['today']->count())   <a href="#g-today" class="cl-sum-chip today">📞 {{ $groups['today']->count() }} vandaag</a> @endif
        @if($groups['planned']->count()) <a href="#g-planned" class="cl-sum-chip planned">📅 {{ $groups['planned']->count() }} gepland</a> @endif
        @if($groups['unplanned']->count()) <a href="#g-unplanned" class="cl-sum-chip unplanned">🆕 {{ $groups['unplanned']->count() }} zonder afspraak</a> @endif
    </div>

    @if($totalCount === 0)
        <div class="cl-empty">
            <div class="big">🎉</div>
            <p style="font-weight:700;margin-bottom:.3rem;">Niets na te bellen!</p>
            <p style="font-size:.85rem;">Alle actieve leads zijn bijgewerkt.</p>
        </div>
    @endif

    <div class="cl-noresults" id="cl-noresults">Geen leads gevonden voor je zoekopdracht.</div>

    @foreach($groupMeta as $key => $meta)
        @if($groups[$key]->isNotEmpty())
        <div class="cl-group" data-group="{{ $key }}">
            <div class="cl-group-title" id="g-{{ $key }}">{{ $meta['title'] }} <span class="count">{{ $groups[$key]->count() }}</span></div>

            @foreach($groups[$key] as $lead)
            @php
                // WhatsApp-nummer normaliseren
                $waNr = '';
                if ($lead->phone) {
                    $waNr = ltrim(preg_replace('/[^0-9+]/', '', $lead->phone), '+');
                    if (str_starts_with($waNr, '00')) $waNr = substr($waNr, 2);
                    if (str_starts_with($waNr, '0'))  $waNr = '31' . substr($waNr, 1);
                }
                $laatsteNotitie = $lead->activities->firstWhere('activity_type', 'note');
                $fuClass = $lead->follow_up_at
                    ? ($lead->follow_up_at->lt($today) ? 'overdue' : ($lead->follow_up_at->isSameDay($today) ? 'today' : 'future'))
                    : null;
            @endphp
            <div class="cl-card {{ $meta['class'] }}" data-search="{{ strtolower($lead->name . ' ' . $lead->event_city . ' ' . $lead->event_location) }}">

                {{-- Kop: naam + status + kerngegevens --}}
                <div class="cl-card-head">
                    <div class="cl-name-row">
                        <a href="{{ route('leads.show', $lead) }}" class="cl-name" style="text-decoration:none;color:inherit;">{{ $lead->name }}</a>
                        @if($lead->status)
                        <span class="cl-status" style="background:{{ $lead->status->color }}20;color:{{ $lead->status->color }};">{{ $lead->status->display_name }}</span>
                        @endif
                    </div>
                    <div class="cl-meta">
                        @if($lead->event_date)
                            🎉 <strong>{{ $lead->event_date->isoFormat('dd D MMM YYYY') }}</strong>@if($lead->eventType) · {{ $lead->eventType->name }}@endif<br>
                        @endif
                        @if($lead->event_location || $lead->event_city)
                            📍 {{ collect([$lead->event_location, $lead->event_city])->filter()->implode(' · ') }}<br>
                        @endif
                        @if($lead->total_price > 0)
                            💰 <strong>€ {{ number_format($lead->total_price, 0, ',', '.') }}</strong>
                        @endif
                        @if($lead->follow_up_at)
                            <div>
                                <span class="cl-followup-pill {{ $fuClass }}">
                                    ⏰ {{ $lead->follow_up_at->isSameDay($today) ? 'Vandaag' : $lead->follow_up_at->isoFormat('dd D MMM') }}
                                </span>
                            </div>
                        @endif
                    </div>
                </div>

                {{-- Laatste notitie --}}
                @if($laatsteNotitie)
                <div class="cl-lastnote">💬 {{ $laatsteNotitie->description }}</div>
                @endif

                {{-- Grote CTA's --}}
                <div class="cl-cta-row">
                    <a href="{{ $lead->phone ? 'tel:' . $lead->phone : '#' }}" class="cl-cta bel" @if(!$lead->phone) aria-disabled="true" @else onclick="clOpenAfter(this)" @endif>📞 Bellen</a>
                    <a href="{{ $waNr ? 'https://wa.me/' . $waNr : '#' }}" target="_blank" rel="noopener" class="cl-cta wa" @if(!$waNr) aria-disabled="true" @endif>
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="#fff"><path d="M12.04 2C6.58 2 2.13 6.45 2.13 11.91c0 1.75.46 3.45 1.32 4.95L2.05 22l5.25-1.38a9.86 9.86 0 0 0 4.74 1.21h.01c5.46 0 9.91-4.45 9.91-9.91 0-2.65-1.03-5.14-2.91-7.02A9.87 9.87 0 0 0 12.04 2zm0 18.15h-.01a8.23 8.23 0 0 1-4.19-1.15l-.3-.18-3.12.82.83-3.04-.2-.31a8.18 8.18 0 0 1-1.26-4.38c0-4.54 3.7-8.23 8.24-8.23 2.2 0 4.27.86 5.82 2.42a8.19 8.19 0 0 1 2.41 5.83c0 4.54-3.7 8.22-8.22 8.22zm4.52-6.16c-.25-.12-1.47-.72-1.69-.81-.23-.08-.39-.12-.56.13-.16.25-.64.81-.79.97-.14.17-.29.19-.54.06-.25-.12-1.04-.38-1.99-1.22-.74-.66-1.23-1.47-1.37-1.72-.14-.25-.02-.39.11-.51.11-.11.25-.29.37-.43.12-.14.16-.25.25-.41.08-.17.04-.31-.02-.43-.06-.12-.56-1.34-.76-1.84-.2-.48-.41-.42-.56-.43h-.48c-.17 0-.43.06-.66.31-.22.25-.86.84-.86 2.06s.88 2.39 1 2.55c.12.17 1.74 2.66 4.22 3.73.59.26 1.05.41 1.41.52.59.19 1.13.16 1.55.1.47-.07 1.47-.6 1.67-1.18.21-.58.21-1.07.14-1.17-.06-.11-.22-.17-.46-.29z"/></svg>
                    </a>
                    <a href="{{ $lead->email ? 'mailto:' . $lead->email : '#' }}" class="cl-cta mail" @if(!$lead->email) aria-disabled="true" @endif title="Mail">✉️</a>
                </div>

                {{-- Na het gesprek (uitklap) --}}
                <div class="cl-after">
                    <div class="cl-fu-label">⏰ Volgende belmoment</div>
                    <div class="cl-fu-row">
                        <form method="POST" action="{{ route('leads.follow-up', $lead) }}" style="display:inline;">
                            @csrf @method('PATCH')
                            <button type="submit" name="follow_up_at" value="{{ now()->addDay()->toDateString() }}" class="cl-fu-chip">Morgen</button>
                        </form>
                        <form method="POST" action="{{ route('leads.follow-up', $lead) }}" style="display:inline;">
                            @csrf @method('PATCH')
                            <button type="submit" name="follow_up_at" value="{{ now()->addDays(3)->toDateString() }}" class="cl-fu-chip">+3 dgn</button>
                        </form>
                        <form method="POST" action="{{ route('leads.follow-up', $lead) }}" style="display:inline;">
                            @csrf @method('PATCH')
                            <button type="submit" name="follow_up_at" value="{{ now()->addWeek()->toDateString() }}" class="cl-fu-chip">+1 wk</button>
                        </form>
                        <form method="POST" action="{{ route('leads.follow-up', $lead) }}" style="display:inline;">
                            @csrf @method('PATCH')
                            <input type="date" name="follow_up_at" class="cl-fu-date"
                                   value="{{ $lead->follow_up_at?->toDateString() }}"
                                   onchange="this.form.submit()">
                        </form>
                    </div>

                    {{-- Notitie --}}
                    <form method="POST" action="{{ route('leads.add-note', $lead) }}" class="cl-note-form">
                        @csrf
                        <textarea name="note" required maxlength="2000" placeholder="Wat is er besproken? bijv. Voicemail ingesproken, wil overleggen met partner…"></textarea>
                        <button type="submit" class="cl-note-save">💾 Notitie opslaan</button>
                    </form>

                    {{-- Beslissing --}}
                    <div class="cl-decide">
                        <form method="POST" action="{{ route('leads.akkoord', $lead) }}" style="flex:1;display:flex;">
                            @csrf
                            <button type="button" class="akkoord" style="flex:1;"
                                    onclick="crmConfirm('{{ addslashes($lead->name) }} akkoord? Status wordt Gewonnen — omzetten naar boeking doe je via de computer.', () => this.closest('form').submit()); return false;">
                                ✅ Akkoord
                            </button>
                        </form>
                        <form method="POST" action="{{ route('leads.afwijzen', $lead) }}" style="display:flex;">
                            @csrf
                            <button type="button" class="afwijzen"
                                    onclick="crmConfirm('{{ addslashes($lead->name) }} afwijzen en archiveren?', () => this.closest('form').submit()); return false;"
                                    title="Afwijzen">✕</button>
                        </form>
                    </div>
                </div>

                {{-- Toggle --}}
                <button type="button" class="cl-after-toggle" onclick="clToggleAfter(this)">📝 Resultaat &amp; vervolg <span class="chev">▾</span></button>

            </div>
            @endforeach
        </div>
        @endif
    @endforeach

</div>

<script>
function clToggleAfter(btn) {
    const card  = btn.closest('.cl-card');
    const panel = card.querySelector('.cl-after');
    const open  = panel.classList.toggle('open');
    btn.classList.toggle('open', open);
    if (open) panel.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
}

// Tikken op "Bellen" opent alvast het na-gesprek-paneel, zodat je na het bellen meteen kunt loggen
function clOpenAfter(bel) {
    const card  = bel.closest('.cl-card');
    const panel = card.querySelector('.cl-after');
    const btn   = card.querySelector('.cl-after-toggle');
    if (panel && !panel.classList.contains('open')) {
        panel.classList.add('open');
        if (btn) btn.classList.add('open');
    }
}

// Client-side zoeken
document.getElementById('cl-search-input').addEventListener('input', function () {
    const q = this.value.toLowerCase().trim();
    let anyVisible = false;
    document.querySelectorAll('.cl-card').forEach(card => {
        const show = !q || card.dataset.search.includes(q);
        card.style.display = show ? '' : 'none';
        if (show) anyVisible = true;
    });
    document.querySelectorAll('.cl-group').forEach(group => {
        const visible = [...group.querySelectorAll('.cl-card')].some(c => c.style.display !== 'none');
        group.style.display = visible ? '' : 'none';
    });
    const nores = document.getElementById('cl-noresults');
    if (nores) nores.style.display = (q && !anyVisible) ? 'block' : 'none';
});
</script>
@endsection
