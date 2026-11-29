@extends('layouts.app')
@section('title', 'Product bewerken')

@section('content')
<div class="card" style="max-width:560px;">
    <div class="card-header">
        <span class="card-title">{{ $asset->name }}</span>
        <a href="{{ route('assets.index') }}" class="btn btn-sm btn-secondary">Terug</a>
    </div>

    @if($errors->any())
        <div class="alert alert-danger">
            @foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach
        </div>
    @endif

    <form method="POST" action="{{ route('assets.update', $asset) }}">
        @csrf @method('PUT')

        <div class="form-grid">
            <div class="form-group" style="grid-column:span 2;">
                <label>Naam *</label>
                <input type="text" name="name" value="{{ old('name', $asset->name) }}" required>
            </div>
            <div class="form-group">
                <label>Categorie *</label>
                <select name="category" id="asset-category" required onchange="assetRenderUnitNames()">
                    <option value="">Kies categorie...</option>
                    <option value="photobooth"  @selected(old('category', $asset->category)==='photobooth')>Photobooth</option>
                    <option value="background"  @selected(old('category', $asset->category)==='background')>Achtergrond</option>
                    <option value="prop_box"    @selected(old('category', $asset->category)==='prop_box')>Attributenkist</option>
                    <option value="extra"       @selected(old('category', $asset->category)==='extra')>Extra</option>
                </select>
            </div>
            <div class="form-group">
                <label>Prijs (€) *</label>
                <input type="number" name="price" value="{{ old('price', $asset->price) }}" step="0.01" min="0" required>
            </div>
            <div class="form-group">
                <label>Voorraad *</label>
                <input type="number" name="stock" id="asset-stock" value="{{ old('stock', $asset->stock) }}" min="0" required oninput="assetRenderUnitNames()">
                <label style="display:flex;align-items:center;gap:.5rem;cursor:pointer;margin-top:.5rem;font-size:.8rem;color:#64748b;">
                    <input type="checkbox" name="ignore_stock" value="1" {{ old('ignore_stock', $asset->ignore_stock) ? 'checked' : '' }}
                        style="width:14px;height:14px;">
                    Niet tonen in planning (bijv. reiskosten, wegwerpartikelen)
                </label>
            </div>
            <div class="form-group" style="grid-column:span 2;">
                <label>Beschrijving</label>
                <textarea name="description" rows="3" style="resize:vertical;">{{ old('description', $asset->description) }}</textarea>
            </div>
            <div class="form-group">
                <label style="display:flex;align-items:center;gap:.5rem;cursor:pointer;">
                    <input type="checkbox" name="is_active" value="1" {{ old('is_active', $asset->is_active) ? 'checked' : '' }}
                        style="width:16px;height:16px;">
                    Actief (zichtbaar bij boekingen)
                </label>
            </div>

            {{-- Bezorger-instellingen --}}
            <div class="form-group" style="grid-column:span 2;border-top:1px solid #e2e8f0;padding-top:1rem;">
                <label style="display:flex;align-items:center;gap:.5rem;cursor:pointer;">
                    <input type="hidden" name="hide_from_delivery" value="0">
                    <input type="checkbox" name="hide_from_delivery" value="1" {{ old('hide_from_delivery', $asset->hide_from_delivery) ? 'checked' : '' }}
                        style="width:16px;height:16px;">
                    🙈 Verbergen in de laadlijst van de bezorger <span style="color:#94a3b8;font-weight:400;font-size:.8rem;">(bijv. Reiskosten)</span>
                </label>
            </div>

            {{-- Meeneem-lijstje bij dit product (geen assets) --}}
            <div class="form-group" style="grid-column:span 2;border-top:1px solid #e2e8f0;padding-top:1rem;">
                <label>📦 Meenemen bij dit product</label>
                <div style="font-size:.75rem;color:#94a3b8;margin:.15rem 0 .6rem;">Losse dingen die bij dit product mee moeten (bijv. statief, verlengsnoer). Deze verschijnen in de laadlijst van de bezorger zodra dit product op een boeking staat. Ze worden nergens als voorraad geregistreerd.</div>
                <div id="load-items-list" style="display:flex;flex-direction:column;gap:.4rem;"></div>
                <button type="button" onclick="loadItemsAddRow()" class="btn btn-sm btn-secondary" style="margin-top:.5rem;">+ Regel toevoegen</button>
            </div>

            {{-- Booth-namen (alleen photobooth) --}}
            <div class="form-group" id="unit-names-wrap" style="grid-column:span 2;border-top:1px solid #e2e8f0;padding-top:1rem;">
                <label>Namen per photobooth</label>
                <div style="font-size:.75rem;color:#94a3b8;margin:.15rem 0 .6rem;">Geef elke fysieke booth een naam. Die wordt overal gebruikt (bezorger, planning, briefing). Leeg laten = "unit N". Bestaande boekingen blijven aan dezelfde unit gekoppeld.</div>
                <div id="unit-names-list" style="display:flex;flex-direction:column;gap:.4rem;"></div>
            </div>
            <div class="form-group" style="grid-column:span 2;border-top:1px solid #e2e8f0;padding-top:1rem;">
                <label style="display:flex;align-items:center;gap:.5rem;cursor:pointer;font-weight:600;">
                    <input type="hidden" name="is_upsell" value="0">
                    <input type="checkbox" name="is_upsell" value="1" id="is_upsell" {{ old('is_upsell', $asset->is_upsell) ? 'checked' : '' }}
                        style="width:16px;height:16px;" onchange="document.getElementById('upsell_price_wrap').style.display=this.checked?'block':'none';">
                    ⭐ Upsell &mdash; klant kan dit zelf toevoegen in het portaal
                </label>
                <div id="upsell_price_wrap" style="margin-top:.6rem;{{ old('is_upsell', $asset->is_upsell) ? '' : 'display:none;' }}">
                    <label>Actietarief (&euro;)</label>
                    <input type="number" name="upsell_price" value="{{ old('upsell_price', $asset->upsell_price) }}" step="0.01" min="0" placeholder="bijv. 25.00">
                    <div style="font-size:.75rem;color:#94a3b8;margin-top:.2rem;">Speciale portaalprijs. Alleen zichtbaar als het product op de eventdatum op voorraad is.</div>
                </div>
            </div>
        </div>

        <div style="display:flex;gap:.75rem;margin-top:.5rem;">
            <button type="submit" class="btn btn-primary">Opslaan</button>
            <a href="{{ route('assets.index') }}" class="btn btn-secondary">Annuleren</a>
        </div>
    </form>
</div>

@if($asset->category === 'photobooth')
@php
    $incidents = $asset->incidents ?? collect();
    $byUnit    = $incidents->groupBy(fn ($i) => $i->unit_number ?? 0);
    $units     = max(1, (int) $asset->stock);
@endphp
<div class="card" style="max-width:560px;margin-top:1.25rem;">
    <div class="card-header"><span class="card-title">⚠️ Storingen — {{ $asset->name }}</span></div>
    <div style="padding:1.25rem;">
        <p style="font-size:.8rem;color:#64748b;margin:0 0 1rem;">Log storingen per booth, dan zie je of één booth vaker uitvalt. {{ $incidents->count() }} storing(en) in totaal.</p>

        {{-- Telling per booth --}}
        <div style="display:flex;flex-wrap:wrap;gap:.4rem;margin-bottom:1.1rem;">
            @for($u = 1; $u <= $units; $u++)
                @php $c = ($byUnit[$u] ?? collect())->count(); @endphp
                <span style="font-size:.75rem;font-weight:600;padding:.25rem .6rem;border-radius:999px;background:{{ $c > 0 ? '#fef3c7' : '#f1f5f9' }};color:{{ $c > 0 ? '#92400e' : '#64748b' }};">{{ $asset->unitTag($u) }}: {{ $c }}</span>
            @endfor
            @php $cu = ($byUnit[0] ?? collect())->count(); @endphp
            @if($cu > 0)<span style="font-size:.75rem;font-weight:600;padding:.25rem .6rem;border-radius:999px;background:#fef3c7;color:#92400e;">Onbekend: {{ $cu }}</span>@endif
        </div>

        {{-- Handmatig loggen --}}
        <form method="POST" action="{{ route('assets.incidents.store', $asset) }}" style="border:1px solid #e2e8f0;border-radius:.6rem;padding:.9rem;margin-bottom:1.1rem;">
            @csrf
            <div style="font-weight:600;font-size:.85rem;margin-bottom:.6rem;">Storing loggen</div>
            <div style="display:flex;gap:.5rem;flex-wrap:wrap;margin-bottom:.5rem;">
                <select name="unit_number" style="flex:1;min-width:150px;padding:.5rem .6rem;border:1px solid #e2e8f0;border-radius:.5rem;font-size:.9rem;background:#fff;">
                    @for($u = 1; $u <= $units; $u++)
                        <option value="{{ $u }}">{{ $asset->unitTag($u) }}</option>
                    @endfor
                    <option value="">Onbekend / nvt</option>
                </select>
                <input type="date" name="occurred_on" value="{{ now()->toDateString() }}" style="padding:.5rem .6rem;border:1px solid #e2e8f0;border-radius:.5rem;font-size:.9rem;">
            </div>
            <textarea name="note" required rows="2" placeholder="Wat was er aan de hand?" style="width:100%;padding:.5rem .6rem;border:1px solid #e2e8f0;border-radius:.5rem;font-size:.9rem;resize:vertical;box-sizing:border-box;"></textarea>
            <textarea name="resolution" rows="2" placeholder="Hoe is het opgelost? (optioneel)" style="width:100%;margin-top:.5rem;padding:.5rem .6rem;border:1px solid #e2e8f0;border-radius:.5rem;font-size:.9rem;resize:vertical;box-sizing:border-box;"></textarea>
            <button type="submit" class="btn btn-primary" style="margin-top:.6rem;">Storing loggen</button>
        </form>

        {{-- Historie --}}
        @forelse($incidents as $inc)
        <div style="border:1px solid #f1f5f9;border-radius:.5rem;padding:.7rem .8rem;margin-bottom:.5rem;">
            <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:.5rem;">
                <div style="font-size:.8rem;color:#475569;">
                    <strong>{{ $inc->occurred_on->format('d-m-Y') }}</strong>
                    · {{ $inc->unit_number ? $asset->unitTag($inc->unit_number) : 'onbekende booth' }}
                    · <span style="color:#94a3b8;">{{ $inc->reporter?->name ?? 'handmatig' }}</span>
                </div>
                <form method="POST" action="{{ route('incidents.destroy', $inc) }}" data-confirm="Deze storing verwijderen?" style="margin:0;">
                    @csrf @method('DELETE')
                    <button type="submit" title="Verwijderen" style="background:none;border:none;color:#dc2626;cursor:pointer;font-size:.85rem;">🗑</button>
                </form>
            </div>
            <div style="font-size:.85rem;color:#1e293b;margin-top:.35rem;white-space:pre-line;">{{ $inc->note }}</div>
            @if($inc->resolved)
                <div style="font-size:.8rem;color:#15803d;margin-top:.35rem;">✅ Opgelost:<span style="color:#334155;"> {{ $inc->resolution }}</span></div>
            @else
                <form method="POST" action="{{ route('incidents.resolve', $inc) }}" style="margin-top:.5rem;display:flex;gap:.4rem;">
                    @csrf
                    <input type="text" name="resolution" required placeholder="Hoe opgelost?" style="flex:1;padding:.4rem .55rem;border:1px solid #e2e8f0;border-radius:.4rem;font-size:.82rem;">
                    <button type="submit" class="btn btn-sm btn-secondary" style="white-space:nowrap;">Oplossen</button>
                </form>
            @endif
        </div>
        @empty
        <p style="font-size:.85rem;color:#94a3b8;">Nog geen storingen gelogd. 🎉</p>
        @endforelse
    </div>
</div>
@endif

<script>
(function(){
    const existing = @json(old('unit_names', $asset->unit_names ?? new \stdClass));
    window.assetRenderUnitNames = function(){
        const cat  = document.getElementById('asset-category')?.value;
        const wrap = document.getElementById('unit-names-wrap');
        const list = document.getElementById('unit-names-list');
        if (!wrap || !list) return;
        if (cat !== 'photobooth'){ wrap.style.display = 'none'; return; }
        wrap.style.display = '';
        const stock = Math.max(0, parseInt(document.getElementById('asset-stock')?.value || '0', 10) || 0);
        // Bewaar reeds ingetypte namen vóór her-render
        const current = {};
        list.querySelectorAll('input[data-unit]').forEach(i => { current[i.dataset.unit] = i.value; });
        list.innerHTML = '';
        if (stock === 0){
            list.innerHTML = '<div style="font-size:.8rem;color:#94a3b8;">Zet de voorraad op 1 of meer om booths te benoemen.</div>';
            return;
        }
        for (let u = 1; u <= stock; u++){
            const val = (current[u] !== undefined) ? current[u] : ((existing && existing[u] != null) ? existing[u] : '');
            const row = document.createElement('div');
            row.style.cssText = 'display:flex;align-items:center;gap:.5rem;';
            const label = document.createElement('span');
            label.style.cssText = 'flex:0 0 3.5rem;font-size:.8rem;color:#64748b;font-weight:600;';
            label.textContent = 'Unit ' + u;
            row.appendChild(label);
            const inp = document.createElement('input');
            inp.type = 'text'; inp.name = 'unit_names[' + u + ']'; inp.dataset.unit = u;
            inp.maxLength = 100; inp.placeholder = 'bijv. Booth Bella'; inp.value = val; inp.style.flex = '1';
            row.appendChild(inp);
            list.appendChild(row);
        }
    };
    assetRenderUnitNames();
})();

(function(){
    const seed = @json(old('load_items', $asset->load_items ?? []));
    const list = document.getElementById('load-items-list');
    window.loadItemsAddRow = function(value){
        if (!list) return;
        const row = document.createElement('div');
        row.style.cssText = 'display:flex;align-items:center;gap:.5rem;';
        const inp = document.createElement('input');
        inp.type = 'text'; inp.name = 'load_items[]'; inp.maxLength = 150;
        inp.placeholder = 'bijv. Statief'; inp.value = value || ''; inp.style.flex = '1';
        const del = document.createElement('button');
        del.type = 'button'; del.textContent = '✕'; del.className = 'btn btn-sm btn-secondary';
        del.title = 'Regel verwijderen';
        del.onclick = () => row.remove();
        row.appendChild(inp); row.appendChild(del);
        list.appendChild(row);
    };
    (Array.isArray(seed) ? seed : []).forEach(v => loadItemsAddRow(v));
})();
</script>
@endsection
