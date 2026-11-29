{{-- Velden voor de booth-instellingen. $s = de nu geldende waarden (standaard → account → boeking). --}}
@php $check = fn (string $key) => ! empty($s[$key]) ? 'checked' : ''; @endphp
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(210px,1fr));gap:1rem;">
    <div>
        <label>Wat kan de gast maken?</label>
        <label style="font-weight:400;display:flex;gap:.4rem;align-items:center;"><input type="checkbox" name="modes[]" value="photo" @checked(in_array('photo', $s['modes']))> Foto's (met print)</label>
        <label style="font-weight:400;display:flex;gap:.4rem;align-items:center;"><input type="checkbox" name="modes[]" value="boomerang" @checked(in_array('boomerang', $s['modes']))> Boomerang</label>
        <input type="hidden" name="gif" value="0">
        <label style="font-weight:400;display:flex;gap:.4rem;align-items:center;"><input type="checkbox" name="gif" value="1" {{ $check('gif') }}> Filmpje van elke fotosessie</label>
    </div>
    <div>
        <label>Aftellen eerste / volgende foto (sec)</label>
        <div style="display:flex;gap:.5rem;">
            <input type="number" name="countdownFirst" min="1" max="15" value="{{ $s['countdownFirst'] }}">
            <input type="number" name="countdownNext" min="1" max="15" value="{{ $s['countdownNext'] }}">
        </div>
        <input type="hidden" name="allowRetake" value="0">
        <label style="font-weight:400;display:flex;gap:.4rem;align-items:center;margin-top:.4rem;"><input type="checkbox" name="allowRetake" value="1" {{ $check('allowRetake') }}> Gast mag opnieuw</label>
    </div>
    <div>
        <label>Vanzelf printen na (sec, 0 = nooit)</label>
        <input type="number" name="autoPrintSeconds" min="0" max="120" value="{{ $s['autoPrintSeconds'] }}">
    </div>
    <div>
        <label>Max. vellen per sessie</label>
        <input type="number" name="maxSheetsPerSession" min="1" max="10" value="{{ $s['maxSheetsPerSession'] }}">
        <div style="font-size:.72rem;color:#64748b;">Eén vel = twee strips of één foto.</div>
    </div>
    <div>
        <label>Max. vellen voor het hele event</label>
        <input type="number" name="maxSheetsPerEvent" min="0" value="{{ $s['maxSheetsPerEvent'] }}" placeholder="geen maximum">
    </div>
    <div>
        <label>Delen</label>
        <input type="hidden" name="shareQr" value="0">
        <label style="font-weight:400;display:flex;gap:.4rem;align-items:center;"><input type="checkbox" name="shareQr" value="1" {{ $check('shareQr') }}> QR-code</label>
        <input type="hidden" name="shareMail" value="0">
        <label style="font-weight:400;display:flex;gap:.4rem;align-items:center;"><input type="checkbox" name="shareMail" value="1" {{ $check('shareMail') }}> Mailadres intikken</label>
        <input type="hidden" name="guestsSeeGallery" value="0">
        <label style="font-weight:400;display:flex;gap:.4rem;align-items:center;"><input type="checkbox" name="guestsSeeGallery" value="1" {{ $check('guestsSeeGallery') }}> Gasten zien de hele galerij</label>
    </div>
    <div>
        <label>Extra's</label>
        <input type="hidden" name="glam" value="0">
        <label style="font-weight:400;display:flex;gap:.4rem;align-items:center;"><input type="checkbox" name="glam" value="1" {{ $check('glam') }}> Glam-filter</label>
        <input type="hidden" name="aiPortrait" value="0">
        <label style="font-weight:400;display:flex;gap:.4rem;align-items:center;"><input type="checkbox" name="aiPortrait" value="1" {{ $check('aiPortrait') }}> AI-portret</label>
    </div>
    <div>
        <label>Naam en mailadres vragen</label>
        <select name="leadCapture">
            <option value="off" @selected($s['leadCapture'] === 'off')>Nee</option>
            <option value="optional" @selected($s['leadCapture'] === 'optional')>Ja, overslaan mag</option>
            <option value="required" @selected($s['leadCapture'] === 'required')>Ja, verplicht</option>
        </select>
        <input type="text" name="leadConsentText" value="{{ $s['leadConsentText'] }}" maxlength="200" style="margin-top:.4rem;" placeholder="Tekst bij het vinkje">
    </div>
    <div>
        <label>Tekst op het startscherm</label>
        <input type="text" name="startText" value="{{ $s['startText'] }}" maxlength="60">
    </div>
    <div>
        <label>Kleur van de knoppen</label>
        <input type="color" name="accent" value="{{ $s['accent'] }}" style="height:2.4rem;padding:.15rem;">
    </div>
</div>
