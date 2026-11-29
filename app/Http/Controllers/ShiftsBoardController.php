<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\Shift;
use Carbon\Carbon;
use Illuminate\View\View;

class ShiftsBoardController extends Controller
{
    /**
     * Publiek, read-only bord met openstaande shifts — bedoeld om in de WhatsApp-groep te delen.
     * Toont alleen plaats(en), datum en tijden (geen klantgegevens). Aanmelden gebeurt via de
     * persoonlijke medewerker-link, niet hier.
     */
    public function show(Account $account): View
    {
        $now = Carbon::now()->startOfDay();

        // Let op: de globale 'account'-scope filtert alleen bij een ingelogde gebruiker; op dit
        // publieke bord filteren we daarom expliciet op het account uit de URL.
        $shifts = Shift::withoutGlobalScope('account')
            ->where('account_id', $account->id)
            ->where('is_open', true)
            ->whereDate('shift_date', '>=', $now->toDateString())
            ->with(['jobs.booking'])
            ->orderBy('shift_date')
            ->orderBy('start_at')
            ->get()
            ->filter(fn (Shift $s) => $s->freeSlots() > 0)
            ->values();

        return view('shifts.board', compact('account', 'shifts'));
    }
}
