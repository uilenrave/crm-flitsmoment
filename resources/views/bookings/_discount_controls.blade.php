{{-- Gratis/Korting per product (compact). Bij Korting voer je de NIEUWE prijs in (wat de regel kost);
     de korting = oude prijs − nieuwe prijs. $asset vereist; $free en $newAmount (incl, netto) optioneel. --}}
@php
    $dcFree       = !empty($free);
    $dcNew        = ($newAmount ?? null);
    $dcHasKorting = !$dcFree && $dcNew !== null && $dcNew !== '';
@endphp
<div class="asset-disc" onclick="event.stopPropagation()" style="margin-top:.35rem;display:flex;flex-wrap:wrap;gap:.9rem;align-items:center;font-size:.74rem;color:#475569;">
    <label style="display:flex;align-items:center;gap:.3rem;cursor:pointer;">
        <input type="checkbox" name="assets[{{ $asset->id }}][free]" value="1" class="asset-free" onchange="onFreeToggle(this)" {{ $dcFree ? 'checked' : '' }}>
        Gratis
    </label>
    <label style="display:flex;align-items:center;gap:.3rem;cursor:pointer;">
        <input type="checkbox" class="asset-disc-toggle" onchange="onDiscToggle(this)" {{ $dcHasKorting ? 'checked' : '' }}>
        Korting
    </label>
    <span class="asset-disc-amt" style="{{ $dcHasKorting ? 'display:inline-flex;' : 'display:none;' }}align-items:center;gap:.25rem;color:#64748b;">
        Nieuwe prijs €
        <input type="number" name="assets[{{ $asset->id }}][new_amount]" class="asset-disc-input"
               value="{{ $dcHasKorting ? number_format((float) $dcNew, 2, '.', '') : '' }}" data-incl="{{ $dcHasKorting ? number_format((float) $dcNew, 2, '.', '') : 0 }}"
               min="0" step="0.01" placeholder="0,00"
               style="width:78px;padding:.15rem .35rem;font-size:.74rem;border:1px solid #d1d5db;border-radius:.25rem;"
               oninput="onDiscInput(this)">
    </span>
    <span class="asset-disc-hint" style="font-weight:800;color:#15803d;"></span>
</div>
