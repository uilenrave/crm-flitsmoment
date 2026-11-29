@extends('layouts.app')
@section('title', 'Nieuw product')

@section('content')
<div class="card" style="max-width:560px;">
    <div class="card-header">
        <span class="card-title">Nieuw product</span>
        <a href="{{ route('assets.index') }}" class="btn btn-sm btn-secondary">Terug</a>
    </div>

    @if($errors->any())
        <div class="alert alert-danger">
            @foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach
        </div>
    @endif

    <form method="POST" action="{{ route('assets.store') }}">
        @csrf

        <div class="form-grid">
            <div class="form-group" style="grid-column:span 2;">
                <label>Naam *</label>
                <input type="text" name="name" value="{{ old('name') }}" required>
            </div>
            <div class="form-group">
                <label>Categorie *</label>
                <select name="category" id="asset-category" required onchange="assetRenderUnitNames()">
                    <option value="">Kies categorie...</option>
                    <option value="photobooth"  @selected(old('category')==='photobooth')>Photobooth</option>
                    <option value="background"  @selected(old('category')==='background')>Achtergrond</option>
                    <option value="prop_box"    @selected(old('category')==='prop_box')>Attributenkist</option>
                    <option value="extra"       @selected(old('category')==='extra')>Extra</option>
                </select>
            </div>
            <div class="form-group">
                <label>Prijs (€) *</label>
                <input type="number" name="price" value="{{ old('price', '0.00') }}" step="0.01" min="0" required>
            </div>
            <div class="form-group">
                <label>Voorraad *</label>
                <input type="number" name="stock" id="asset-stock" value="{{ old('stock', 1) }}" min="0" required oninput="assetRenderUnitNames()">
                <label style="display:flex;align-items:center;gap:.5rem;cursor:pointer;margin-top:.5rem;font-size:.8rem;color:#64748b;">
                    <input type="checkbox" name="ignore_stock" value="1" {{ old('ignore_stock') ? 'checked' : '' }}
                        style="width:14px;height:14px;">
                    Niet tonen in planning (bijv. reiskosten, wegwerpartikelen)
                </label>
            </div>
            <div class="form-group" style="grid-column:span 2;">
                <label>Beschrijving</label>
                <textarea name="description" rows="3" style="resize:vertical;">{{ old('description') }}</textarea>
            </div>
            <div class="form-group">
                <label style="display:flex;align-items:center;gap:.5rem;cursor:pointer;">
                    <input type="checkbox" name="is_active" value="1" {{ old('is_active', '1') ? 'checked' : '' }}
                        style="width:16px;height:16px;">
                    Actief (zichtbaar bij boekingen)
                </label>
            </div>

            {{-- Bezorger-instellingen --}}
            <div class="form-group" style="grid-column:span 2;border-top:1px solid #e2e8f0;padding-top:1rem;">
                <label style="display:flex;align-items:center;gap:.5rem;cursor:pointer;">
                    <input type="hidden" name="hide_from_delivery" value="0">
                    <input type="checkbox" name="hide_from_delivery" value="1" {{ old('hide_from_delivery') ? 'checked' : '' }}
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
            <div class="form-group" id="unit-names-wrap" style="grid-column:span 2;border-top:1px solid #e2e8f0;padding-top:1rem;display:none;">
                <label>Namen per photobooth</label>
                <div style="font-size:.75rem;color:#94a3b8;margin:.15rem 0 .6rem;">Geef elke fysieke booth een naam. Die wordt overal gebruikt (bezorger, planning, briefing). Leeg laten = "unit N".</div>
                <div id="unit-names-list" style="display:flex;flex-direction:column;gap:.4rem;"></div>
            </div>
            <div class="form-group" style="grid-column:span 2;border-top:1px solid #e2e8f0;padding-top:1rem;">
                <label style="display:flex;align-items:center;gap:.5rem;cursor:pointer;font-weight:600;">
                    <input type="hidden" name="is_upsell" value="0">
                    <input type="checkbox" name="is_upsell" value="1" id="is_upsell" {{ old('is_upsell') ? 'checked' : '' }}
                        style="width:16px;height:16px;" onchange="document.getElementById('upsell_price_wrap').style.display=this.checked?'block':'none';">
                    &#11088; Upsell &mdash; klant kan dit zelf toevoegen in het portaal
                </label>
                <div id="upsell_price_wrap" style="margin-top:.6rem;{{ old('is_upsell') ? '' : 'display:none;' }}">
                    <label>Actietarief (&euro;)</label>
                    <input type="number" name="upsell_price" value="{{ old('upsell_price') }}" step="0.01" min="0" placeholder="bijv. 25.00">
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

<script>
(function(){
    const existing = @json(old('unit_names', new \stdClass));
    window.assetRenderUnitNames = function(){
        const cat  = document.getElementById('asset-category')?.value;
        const wrap = document.getElementById('unit-names-wrap');
        const list = document.getElementById('unit-names-list');
        if (!wrap || !list) return;
        if (cat !== 'photobooth'){ wrap.style.display = 'none'; return; }
        wrap.style.display = '';
        const stock = Math.max(0, parseInt(document.getElementById('asset-stock')?.value || '0', 10) || 0);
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
    const seed = @json(old('load_items', []));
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
