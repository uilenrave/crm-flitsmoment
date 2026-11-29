<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\BookingItem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AssetController extends Controller
{
    public function index(): View
    {
        $assets = Asset::orderBy('category')->orderBy('name')->paginate(50);

        return view('assets.index', compact('assets'));
    }

    public function create(): View
    {
        return view('assets.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name'        => ['required', 'string', 'max:255'],
            'category'    => ['required', 'in:photobooth,background,prop_box,extra'],
            'description' => ['nullable', 'string'],
            'price'       => ['required', 'numeric', 'min:0'],
            'stock'        => ['required', 'integer', 'min:0'],
            'ignore_stock' => ['nullable', 'boolean'],
            'is_active'    => ['nullable', 'boolean'],
            'is_upsell'    => ['nullable', 'boolean'],
            'upsell_price' => ['nullable', 'numeric', 'min:0', 'required_if:is_upsell,1'],
            'hide_from_delivery' => ['nullable', 'boolean'],
            'unit_names'         => ['nullable', 'array'],
            'unit_names.*'       => ['nullable', 'string', 'max:100'],
            'load_items'         => ['nullable', 'array'],
            'load_items.*'       => ['nullable', 'string', 'max:150'],
        ]);

        $data['is_active']    = $request->boolean('is_active', true);
        $data['ignore_stock'] = $request->boolean('ignore_stock', false);
        $data['is_upsell'] = $request->boolean('is_upsell', false);
        if (! $data['is_upsell']) $data['upsell_price'] = null;
        $data['hide_from_delivery'] = $request->boolean('hide_from_delivery', false);
        $data['unit_names']         = $this->normalizeUnitNames($request, $data['category'], (int) $data['stock']);
        $data['load_items']         = $this->normalizeLoadItems($request);

        Asset::create($data);

        return redirect()->route('assets.index')->with('success', 'Product aangemaakt.');
    }

    public function show(Asset $asset): RedirectResponse
    {
        return redirect()->route('assets.edit', $asset);
    }

    public function edit(Asset $asset): View
    {
        if ($asset->category === 'photobooth') {
            $asset->load(['incidents' => fn ($q) => $q->with('reporter')->orderByDesc('occurred_on')->orderByDesc('id')]);
        }

        return view('assets.edit', compact('asset'));
    }

    public function update(Request $request, Asset $asset): RedirectResponse
    {
        $data = $request->validate([
            'name'        => ['required', 'string', 'max:255'],
            'category'    => ['required', 'in:photobooth,background,prop_box,extra'],
            'description' => ['nullable', 'string'],
            'price'       => ['required', 'numeric', 'min:0'],
            'stock'        => ['required', 'integer', 'min:0'],
            'ignore_stock' => ['nullable', 'boolean'],
            'is_active'    => ['nullable', 'boolean'],
            'is_upsell'    => ['nullable', 'boolean'],
            'upsell_price' => ['nullable', 'numeric', 'min:0', 'required_if:is_upsell,1'],
            'hide_from_delivery' => ['nullable', 'boolean'],
            'unit_names'         => ['nullable', 'array'],
            'unit_names.*'       => ['nullable', 'string', 'max:100'],
            'load_items'         => ['nullable', 'array'],
            'load_items.*'       => ['nullable', 'string', 'max:150'],
        ]);

        $data['is_active']    = $request->boolean('is_active', false);
        $data['ignore_stock'] = $request->boolean('ignore_stock', false);
        $data['is_upsell'] = $request->boolean('is_upsell', false);
        if (! $data['is_upsell']) $data['upsell_price'] = null;
        $data['hide_from_delivery'] = $request->boolean('hide_from_delivery', false);
        $data['load_items']         = $this->normalizeLoadItems($request);

        // Beveiliging: voorraad niet verlagen zolang een hogere unit (of een legacy-regel met
        // grotere hoeveelheid) nog in een lopende/toekomstige, niet-geannuleerde boeking zit.
        // Anders zouden die units stilletjes uit de boeking verdwijnen bij de eerstvolgende bewerking.
        $newStock = (int) $data['stock'];
        if ($asset->category === 'photobooth' && $newStock < (int) $asset->stock) {
            $conflicts = $this->bookingsBlockingStockReduction($asset, $newStock);
            if ($conflicts->isNotEmpty()) {
                $lijst = $conflicts->take(8)->implode('; ');
                $meer  = $conflicts->count() > 8 ? ' (en ' . ($conflicts->count() - 8) . ' meer)' : '';

                return back()->withInput()->withErrors(['stock' =>
                    "Voorraad kan niet naar {$newStock}: er staan nog booths boven dat aantal ingepland. "
                    . "Pas eerst deze boeking(en) aan of annuleer ze: {$lijst}{$meer}.",
                ]);
            }
        }

        // Unit-namen pas normaliseren nadat de voorraad-check geslaagd is.
        $data['unit_names'] = $this->normalizeUnitNames($request, $data['category'], $newStock);

        $asset->update($data);

        return redirect()->route('assets.index')->with('success', 'Product bijgewerkt.');
    }

    /**
     * Lopende/toekomstige, niet-geannuleerde boekingen die een voorraadverlaging naar $newStock
     * blokkeren: regels met een unit_number boven $newStock, of legacy-regels (zonder unit_number)
     * met een grotere hoeveelheid. Geeft per boeking één leesbare regel terug.
     *
     * @return \Illuminate\Support\Collection<int, string>
     */
    private function bookingsBlockingStockReduction(Asset $asset, int $newStock)
    {
        $today = now()->toDateString();

        return BookingItem::where('asset_id', $asset->id)
            ->where(function ($q) use ($newStock) {
                $q->where('unit_number', '>', $newStock)
                  ->orWhere(function ($q2) use ($newStock) {
                      $q2->whereNull('unit_number')->where('quantity', '>', $newStock);
                  });
            })
            ->whereHas('booking', function ($q) use ($today) {
                $q->where('status', '!=', 'cancelled')
                  ->whereRaw("(CASE
                        WHEN booking_type = 'to_go' AND customer_pickup_at IS NOT NULL THEN DATE(COALESCE(customer_return_at, customer_pickup_at))
                        WHEN delivery_at IS NOT NULL THEN DATE(COALESCE(pickup_at, delivery_at))
                        ELSE COALESCE(event_end_date, event_date)
                    END) >= ?", [$today]);
            })
            ->with('booking')
            ->get()
            ->groupBy('booking_id')
            ->map(function ($items) {
                $b       = $items->first()->booking;
                $units   = $items->pluck('unit_number')->filter()->sort()->values();
                $datum   = optional($b->event_date)->format('d-m-Y') ?: '';
                $wie     = $b->booking_number ?: ('#' . $b->id);
                $unitTxt = $units->isNotEmpty() ? ' (unit ' . $units->implode(', ') . ')' : '';

                return trim("{$wie}" . ($datum ? " op {$datum}" : '') . $unitTxt);
            })
            ->values();
    }

    /**
     * Maak van de losse unit_names[unit] velden een schone {unit_number: naam}-map.
     * Alleen voor photobooths, alleen niet-lege namen, en alleen binnen de huidige voorraad.
     */
    private function normalizeUnitNames(Request $request, string $category, int $stock): ?array
    {
        if ($category !== 'photobooth') return null;

        $input = (array) $request->input('unit_names', []);
        $out   = [];
        for ($u = 1; $u <= max(0, $stock); $u++) {
            $name = trim((string) ($input[$u] ?? ''));
            if ($name !== '') $out[$u] = $name;
        }

        return $out ?: null;
    }

    /**
     * Maak van de losse load_items[]-velden een schone lijst niet-lege strings
     * (het meeneem-lijstje bij een product). Geen items → null.
     */
    private function normalizeLoadItems(Request $request): ?array
    {
        $items = collect((array) $request->input('load_items', []))
            ->map(fn ($v) => trim((string) $v))
            ->filter(fn ($v) => $v !== '')
            ->values()
            ->all();

        return $items ?: null;
    }

    public function destroy(Asset $asset): RedirectResponse
    {
        abort_if($asset->account_id !== auth()->user()->account_id, 403);

        // Beveiliging: niet hard verwijderen als er boekingen of storingen aan hangen.
        // Hard verwijderen zou de koppeling in boekingsregels losmaken én (voor photobooths)
        // de storingenhistorie via cascadeOnDelete permanent wissen. Inactief zetten is veiliger.
        $bookingCount  = $asset->bookingItems()->count();
        $incidentCount = $asset->category === 'photobooth' ? $asset->incidents()->count() : 0;

        if ($bookingCount > 0 || $incidentCount > 0) {
            $delen = [];
            if ($bookingCount > 0)  $delen[] = "{$bookingCount} boeking(en)";
            if ($incidentCount > 0) $delen[] = "{$incidentCount} storing(en)";

            return back()->with('error',
                'Dit product kan niet verwijderd worden: het hangt nog aan ' . implode(' en ', $delen)
                . '. Zet het op inactief (bewerken → "niet actief") als je het niet meer gebruikt — '
                . 'dan blijft alle historie bewaard.',
            );
        }

        $asset->delete();

        return redirect()->route('assets.index')->with('success', 'Product verwijderd.');
    }
}
