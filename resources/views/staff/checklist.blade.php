<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Checklist — {{ $booking->customer_name }}</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; -webkit-tap-highlight-color: transparent; }
        body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif; background: #f1f5f9; color: #1e293b; min-height: 100vh; }
        .header { background: #fff; border-bottom: 1px solid #e2e8f0; padding: .85rem 1.1rem; position: sticky; top: 0; z-index: 20; }
        .back { font-size: .85rem; color: #7c3aed; text-decoration: none; font-weight: 600; }
        .h-title { font-size: 1.05rem; font-weight: 800; margin-top: .35rem; }
        .h-meta { font-size: .82rem; color: #64748b; margin-top: .15rem; line-height: 1.5; }
        .content { max-width: 640px; margin: 0 auto; padding: 1rem .9rem 4rem; }

        .flash { background: #dcfce7; color: #15803d; border: 1px solid #bbf7d0; border-radius: .6rem; padding: .6rem .8rem; font-size: .85rem; font-weight: 600; margin-bottom: .8rem; }

        .phase { background: #fff; border: 1px solid #e2e8f0; border-radius: .9rem; margin-bottom: .85rem; overflow: hidden; box-shadow: 0 1px 2px rgba(0,0,0,.03); }
        .phase[open] { box-shadow: 0 4px 14px rgba(0,0,0,.06); }
        .phase > summary { list-style: none; cursor: pointer; padding: .95rem 1rem; display: flex; align-items: center; gap: .7rem; }
        .phase > summary::-webkit-details-marker { display: none; }
        .ph-ico { font-size: 1.5rem; line-height: 1; }
        .ph-main { flex: 1; min-width: 0; }
        .ph-name { font-weight: 800; font-size: 1rem; }
        .ph-hint { font-size: .76rem; color: #94a3b8; margin-top: .1rem; }
        .ph-prog { font-size: .72rem; font-weight: 800; padding: .25rem .55rem; border-radius: 999px; white-space: nowrap; background: #f1f5f9; color: #64748b; }
        .ph-prog.done { background: #dcfce7; color: #15803d; }
        .ph-chevron { color: #cbd5e1; transition: transform .2s; }
        .phase[open] .ph-chevron { transform: rotate(90deg); }
        .ph-body { padding: 0 1rem 1rem; }

        /* Stappen */
        .step { display: flex; align-items: center; gap: .75rem; padding: .8rem .2rem; border-top: 1px solid #f1f5f9; cursor: pointer; user-select: none; }
        .step:first-child { border-top: none; }
        .step-box { flex: 0 0 1.6rem; width: 1.6rem; height: 1.6rem; border: 2px solid #cbd5e1; border-radius: .5rem; display: flex; align-items: center; justify-content: center; font-size: 1rem; color: #fff; transition: background .12s, border-color .12s; }
        .step.on .step-box { background: #16a34a; border-color: #16a34a; }
        .step-ico { font-size: 1.15rem; }
        .step-label { flex: 1; font-size: .95rem; font-weight: 600; }
        .step.on .step-label { color: #94a3b8; text-decoration: line-through; }

        .block-title { font-size: .78rem; font-weight: 800; text-transform: uppercase; letter-spacing: .04em; color: #64748b; margin: 1.1rem 0 .5rem; }

        /* Foto's */
        .photos { display: grid; grid-template-columns: repeat(3, 1fr); gap: .5rem; }
        .photo { position: relative; aspect-ratio: 1; border-radius: .6rem; overflow: hidden; border: 1px solid #e2e8f0; }
        .photo img { width: 100%; height: 100%; object-fit: cover; display: block; }
        .photo .insta { position: absolute; top: .25rem; left: .25rem; border: none; border-radius: 999px; width: 1.7rem; height: 1.7rem; font-size: .9rem; background: rgba(0,0,0,.45); color: #fff; cursor: pointer; }
        .photo .insta.on { background: linear-gradient(45deg,#f09433,#dc2743,#bc1888); }
        .photo .del { position: absolute; top: .25rem; right: .25rem; border: none; border-radius: 999px; width: 1.5rem; height: 1.5rem; font-size: .8rem; background: rgba(0,0,0,.45); color: #fff; cursor: pointer; line-height: 1; }
        .photo-cap { grid-column: 1 / -1; }
        .cap-row { display: none; grid-column: 1 / -1; margin-top: -.2rem; }
        .cap-row.show { display: block; }
        .cap-row textarea { width: 100%; border: 1px solid #e2e8f0; border-radius: .5rem; padding: .5rem; font: inherit; font-size: .85rem; resize: vertical; }
        .cap-hint { font-size: .72rem; color: #be185d; font-weight: 700; margin: .3rem 0 .15rem; }

        .add-photo { display: flex; align-items: center; justify-content: center; gap: .5rem; width: 100%; margin-top: .6rem; padding: .8rem; border: 2px dashed #cbd5e1; border-radius: .7rem; background: #f8fafc; color: #475569; font-weight: 700; font-size: .9rem; cursor: pointer; }
        .add-photo input { display: none; }

        textarea.note { width: 100%; border: 1px solid #e2e8f0; border-radius: .6rem; padding: .7rem; font: inherit; font-size: .9rem; resize: vertical; min-height: 4.5rem; }
        .btn { display: inline-flex; align-items: center; justify-content: center; gap: .4rem; border: none; border-radius: .6rem; padding: .7rem 1rem; font-weight: 700; font-size: .9rem; cursor: pointer; }
        .btn-primary { background: #7c3aed; color: #fff; }
        .btn-light { background: #f1f5f9; color: #334155; }
        .btn-full { width: 100%; margin-top: .6rem; }

        /* Storing */
        .storing-toggle { width: 100%; margin-top: .4rem; padding: .75rem; border: 1px solid #fed7aa; background: #fff7ed; color: #c2410c; border-radius: .7rem; font-weight: 700; cursor: pointer; font-size: .9rem; }
        .storing-form { display: none; margin-top: .6rem; padding: .8rem; background: #fff7ed; border: 1px solid #fed7aa; border-radius: .7rem; }
        .storing-form.show { display: block; }
        .storing-form select, .storing-form textarea { width: 100%; border: 1px solid #fed7aa; border-radius: .5rem; padding: .55rem; font: inherit; font-size: .88rem; margin-bottom: .5rem; }
        .done-banner { text-align: center; padding: 1.5rem 1rem; color: #15803d; font-weight: 700; }
        label.chk { display: flex; align-items: center; gap: .5rem; font-size: .85rem; font-weight: 600; margin-bottom: .5rem; }
    </style>
</head>
<body>
    <div class="header">
        <a href="{{ route('staff.portal', $staff->public_token) }}" class="back">← Terug naar planning</a>
        <div class="h-title">📋 Checklist · {{ $booking->customer_name }}</div>
        <div class="h-meta">
            {{ $booking->event_date?->isoFormat('dddd D MMMM YYYY') }}<br>
            📍 {{ $booking->event_location ?: ($booking->event_city ?: 'locatie onbekend') }}
        </div>
    </div>

    <div class="content">
        @if(session('success'))
            <div class="flash">{{ session('success') }}</div>
        @endif

        @php
            $phaseMeta = \App\Models\ChecklistStep::PHASES;
            // Bepaal welke fase standaard open staat: de eerste die nog niet af is
            $firstOpen = null;
            foreach ($phaseMeta as $pk => $pm) {
                $steps = $stepsByPhase->get($pk, collect());
                $checked = collect(optional($checklists->get($pk))->checked_steps ?? []);
                $complete = $steps->isNotEmpty() && $steps->pluck('id')->diff($checked)->isEmpty();
                if (! $complete && $firstOpen === null) $firstOpen = $pk;
            }
        @endphp

        @foreach($phaseMeta as $phase => $meta)
            @php
                $steps    = $stepsByPhase->get($phase, collect());
                $cl       = $checklists->get($phase);
                $checked  = collect($cl->checked_steps ?? []);
                $total    = $steps->count();
                $doneCnt  = $steps->pluck('id')->intersect($checked)->count();
                $complete = $total > 0 && $doneCnt === $total;
                $phPhotos = $photos->get($phase, collect());
            @endphp
            <details class="phase" data-phase="{{ $phase }}" {{ $phase === $firstOpen ? 'open' : '' }}>
                <summary>
                    <span class="ph-ico">{{ $meta['icon'] }}</span>
                    <span class="ph-main">
                        <span class="ph-name">{{ $meta['label'] }}</span>
                        <span class="ph-hint">{{ $meta['hint'] }}</span>
                    </span>
                    <span class="ph-prog {{ $complete ? 'done' : '' }}" data-prog="{{ $phase }}">
                        {{ $complete ? '✓ klaar' : $doneCnt . '/' . $total }}
                    </span>
                    <svg class="ph-chevron" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                </summary>
                <div class="ph-body">
                    {{-- Afvink-stappen --}}
                    @forelse($steps as $step)
                        <div class="step {{ $checked->contains($step->id) ? 'on' : '' }}"
                             data-step="{{ $step->id }}"
                             onclick="toggleStep(this, '{{ $phase }}', {{ $step->id }})">
                            <span class="step-box">✓</span>
                            @if($step->icon)<span class="step-ico">{{ $step->icon }}</span>@endif
                            <span class="step-label">{{ $step->label }}</span>
                        </div>
                    @empty
                        <p style="color:#94a3b8;font-size:.85rem;padding:.6rem 0;">Nog geen stappen ingesteld voor deze fase.</p>
                    @endforelse

                    {{-- Foto's (opbouw + ophalen) --}}
                    @if(in_array($phase, ['opbouw', 'ophalen']))
                        <div class="block-title">📸 Foto's {{ $phase === 'opbouw' ? '(opstelling · bewijs + social)' : '(hoe achtergelaten)' }}</div>
                        <div class="photos">
                            @foreach($phPhotos as $p)
                                <div class="photo">
                                    <img src="{{ $p->url }}" alt="foto">
                                    <button type="button" class="insta {{ $p->insta_worthy ? 'on' : '' }}"
                                            title="Insta-waardig?" onclick="toggleInsta(this, {{ $p->id }})">✨</button>
                                    <form method="POST" action="{{ route('staff.checklist.photo.delete', [$staff->public_token, $p->id]) }}"
                                          onsubmit="return confirm('Foto verwijderen?')" style="margin:0;">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="del" title="Verwijderen">✕</button>
                                    </form>
                                </div>
                            @endforeach
                        </div>
                        <form method="POST" action="{{ route('staff.checklist.photo', [$staff->public_token, $booking->id]) }}"
                              enctype="multipart/form-data" class="photo-form">
                            @csrf
                            <input type="hidden" name="phase" value="{{ $phase }}">
                            <label class="add-photo">
                                📷 Foto's toevoegen
                                <input type="file" name="photos[]" accept="image/*" capture="environment" class="photo-input" multiple>
                            </label>
                        </form>

                        {{-- Klaar voor social (alleen opbouw) --}}
                        @if($phase === 'opbouw' && $booking->social_allowed)
                            @php $hasInsta = $phPhotos->where('insta_worthy', true)->isNotEmpty(); @endphp
                            @if($phPhotos->isNotEmpty() && ! $booking->social_ready_at)
                                <div class="cap-hint" style="margin-top:.8rem;">✨ Tik ✨ op de foto's die Insta-waardig zijn. Tekst voor bij de post:</div>
                                <textarea class="note" placeholder="Bijschrift voor de hele post…"
                                          onblur="saveSocialCaption(this.value)">{{ $booking->social_caption }}</textarea>
                            @endif
                            @if($booking->social_ready_at)
                                <div style="margin-top:.6rem;text-align:center;background:#dcfce7;color:#15803d;border-radius:.7rem;padding:.7rem;font-weight:700;font-size:.9rem;">✓ Naar social gestuurd</div>
                            @elseif($phPhotos->isNotEmpty())
                                <form method="POST" action="{{ route('staff.checklist.social-ready', [$staff->public_token, $booking->id]) }}"
                                      id="social-ready-wrap" style="{{ $hasInsta ? '' : 'display:none;' }}">
                                    @csrf
                                    <button type="submit" class="btn btn-full" style="background:linear-gradient(45deg,#f09433,#dc2743,#bc1888);color:#fff;margin-top:.6rem;">📸 Klaar, stuur naar social</button>
                                </form>
                                <p id="social-hint" style="margin-top:.6rem;font-size:.78rem;color:#94a3b8;text-align:center;{{ $hasInsta ? 'display:none;' : '' }}">Markeer een foto als ✨ Insta-waardig om 'm naar social te kunnen sturen.</p>
                            @endif
                        @endif
                    @endif

                    {{-- Storing/schade + feedback (ophalen) --}}
                    @if($phase === 'ophalen')
                        <div class="block-title">⚠️ Storing of schade?</div>
                        <button type="button" class="storing-toggle" onclick="document.getElementById('storing-form').classList.toggle('show')">
                            ⚠️ Meld een storing of schade
                        </button>
                        <form method="POST" action="{{ route('staff.checklist.storing', [$staff->public_token, $booking->id]) }}"
                              enctype="multipart/form-data" id="storing-form" class="storing-form photo-form">
                            @csrf
                            @if(count($booths))
                                <select name="booth" required>
                                    <option value="">— Welke booth? —</option>
                                    @foreach($booths as $key => $label)
                                        <option value="{{ $key }}">{{ $label }}</option>
                                    @endforeach
                                </select>
                            @else
                                <p style="font-size:.82rem;color:#c2410c;margin-bottom:.5rem;">Geen photobooth aan deze boeking — meld algemene schade in de tekst.</p>
                                <input type="hidden" name="booth" value=":">
                            @endif
                            <textarea name="note" rows="3" placeholder="Wat is er aan de hand?" required></textarea>
                            <label class="add-photo" style="margin-top:0;">
                                📷 Foto van de storing (optioneel)
                                <input type="file" name="photo" accept="image/*" capture="environment" class="photo-input">
                            </label>
                            <button type="submit" class="btn btn-primary btn-full">Storing melden</button>
                        </form>

                        <div class="block-title">💬 Feedback van de avond</div>
                        <form method="POST" action="{{ route('staff.checklist.note', [$staff->public_token, $booking->id]) }}">
                            @csrf
                            <input type="hidden" name="phase" value="ophalen">
                            <textarea name="note" class="note" placeholder="Bijzonderheden, reactie van de klant, tips voor de volgende keer…">{{ optional($checklists->get('ophalen'))->note }}</textarea>
                            <button type="submit" class="btn btn-light btn-full">Feedback opslaan</button>
                        </form>
                    @endif
                </div>
            </details>
        @endforeach
    </div>

    <script>
        const TOKEN = @json($staff->public_token);
        const BOOKING = {{ $booking->id }};
        const CSRF = document.querySelector('meta[name=csrf-token]').content;

        function api(url, body) {
            return fetch(url, {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json' },
                body: body,
            }).then(r => r.json());
        }

        // Stap aan/uitvinken — optimistisch
        function toggleStep(el, phase, stepId) {
            const willOn = !el.classList.contains('on');
            el.classList.toggle('on', willOn);
            const fd = new FormData();
            fd.append('phase', phase); fd.append('step_id', stepId); fd.append('checked', willOn ? 1 : 0);
            api(`/medewerker/${TOKEN}/checklist/${BOOKING}/stap`, fd)
                .then(d => { if (d && d.ok) updateProgress(phase, d.checked.length, d.completed); })
                .catch(() => el.classList.toggle('on', !willOn));
        }

        function updateProgress(phase, done, completed) {
            const badge = document.querySelector(`[data-prog="${phase}"]`);
            const total = document.querySelectorAll(`[data-phase="${phase}"] .step`).length;
            if (!badge) return;
            if (completed) { badge.textContent = '✓ klaar'; badge.classList.add('done'); }
            else { badge.textContent = done + '/' + total; badge.classList.remove('done'); }
        }

        // Insta-vink op bestaande foto
        function toggleInsta(btn, photoId) {
            const willOn = !btn.classList.contains('on');
            btn.classList.toggle('on', willOn);
            const fd = new FormData(); fd.append('insta_worthy', willOn ? 1 : 0);
            api(`/medewerker/${TOKEN}/checklist-foto/${photoId}`, fd).catch(() => btn.classList.toggle('on', !willOn));
            updateSocialReady();
        }
        // Toon de "Klaar, stuur naar social"-knop zodra er minstens één Insta-foto is
        function updateSocialReady() {
            const any = document.querySelectorAll('.insta.on').length > 0;
            const wrap = document.getElementById('social-ready-wrap');
            const hint = document.getElementById('social-hint');
            if (wrap) wrap.style.display = any ? '' : 'none';
            if (hint) hint.style.display = any ? 'none' : '';
        }
        // Eén bijschrift voor de hele post
        function saveSocialCaption(value) {
            const fd = new FormData(); fd.append('caption', value);
            api(`/medewerker/${TOKEN}/checklist/${BOOKING}/social-tekst`, fd);
        }

        // Bestandsnaam saneren (Hostinger WAF blokkeert o.a. apostrofs) + auto-submit foto
        document.querySelectorAll('.photo-input').forEach(inp => {
            inp.addEventListener('change', function () {
                if (!this.files || !this.files.length) return;
                try {
                    const dt = new DataTransfer();
                    Array.from(this.files).forEach((f, i) => {
                        const ext = (f.name.split('.').pop() || 'jpg').toLowerCase().replace(/[^a-z0-9]/g, '');
                        const safe = 'foto-' + Date.now() + '-' + i + '.' + (ext || 'jpg');
                        dt.items.add(new File([f], safe, { type: f.type }));
                    });
                    this.files = dt.files;
                } catch (e) { /* oudere browser: laat origineel staan */ }
                // Alleen de simpele foto-upload direct verzenden; de storing-form heeft een eigen knop
                if (this.closest('form') && !this.closest('#storing-form')) {
                    this.closest('form').submit();
                }
            });
        });
    </script>
</body>
</html>
