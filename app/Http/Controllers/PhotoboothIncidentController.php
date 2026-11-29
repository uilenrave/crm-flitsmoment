<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\PhotoboothIncident;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PhotoboothIncidentController extends Controller
{
    /** Handmatig een storing loggen bij een photobooth (admin, vanaf de productpagina). */
    public function store(Request $request, Asset $asset): RedirectResponse
    {
        abort_if($asset->account_id !== auth()->user()->account_id, 403);
        abort_if($asset->category !== 'photobooth', 422, 'Storingen kunnen alleen bij photobooths.');

        $data = $request->validate([
            'unit_number' => ['nullable', 'integer', 'min:1', 'max:' . max(1, (int) $asset->stock)],
            'occurred_on' => ['required', 'date'],
            'note'        => ['required', 'string', 'max:1000'],
            'resolution'  => ['nullable', 'string', 'max:1000'],
        ]);

        $resolution = trim((string) ($data['resolution'] ?? ''));

        PhotoboothIncident::create([
            'account_id'  => $asset->account_id,
            'asset_id'    => $asset->id,
            'unit_number' => $data['unit_number'] ?? null,
            'occurred_on' => $data['occurred_on'],
            'note'        => trim($data['note']),
            'resolution'  => $resolution !== '' ? $resolution : null,
            'resolved'    => $resolution !== '',
        ]);

        return back()->with('success', '⚠️ Storing gelogd.');
    }

    /** Een openstaande storing als opgelost markeren (met omschrijving hoe). */
    public function resolve(Request $request, PhotoboothIncident $incident): RedirectResponse
    {
        abort_if($incident->account_id !== auth()->user()->account_id, 403);

        $data = $request->validate([
            'resolution' => ['required', 'string', 'max:1000'],
        ]);

        $incident->update(['resolution' => trim($data['resolution']), 'resolved' => true]);

        return back()->with('success', '✅ Storing gemarkeerd als opgelost.');
    }

    public function destroy(PhotoboothIncident $incident): RedirectResponse
    {
        abort_if($incident->account_id !== auth()->user()->account_id, 403);

        $incident->delete();

        return back()->with('success', '🗑 Storing verwijderd.');
    }
}
