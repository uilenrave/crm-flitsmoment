<?php

namespace App\Http\Controllers;

use App\Models\ChecklistStep;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Beheer van de bezorger-checklist-stappen per fase (alleen de afvink-stappen; foto's,
 * storingen en feedback zijn vaste onderdelen van de checklist).
 */
class ChecklistStepController extends Controller
{
    private function authorizeAdmin(): void
    {
        abort_unless(auth()->user()->isAdmin(), 403);
    }

    public function index(): View
    {
        $this->authorizeAdmin();

        $stepsByPhase = ChecklistStep::orderBy('sort_order')->orderBy('id')->get()->groupBy('phase');

        return view('admin.checklist-steps', compact('stepsByPhase'));
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorizeAdmin();

        $data = $request->validate([
            'phase' => ['required', 'string', 'in:' . implode(',', array_keys(ChecklistStep::PHASES))],
            'label' => ['required', 'string', 'max:160'],
            'icon'  => ['nullable', 'string', 'max:16'],
        ]);

        $max = ChecklistStep::where('phase', $data['phase'])->max('sort_order');

        ChecklistStep::create([
            'phase'      => $data['phase'],
            'label'      => $data['label'],
            'icon'       => $data['icon'] ?: null,
            'sort_order' => ($max ?? -1) + 1,
            'is_active'  => true,
        ]);

        return back()->with('success', 'Stap toegevoegd ✓');
    }

    public function update(Request $request, ChecklistStep $step): RedirectResponse
    {
        $this->authorizeAdmin();

        $data = $request->validate([
            'label'      => ['required', 'string', 'max:160'],
            'icon'       => ['nullable', 'string', 'max:16'],
            'is_active'  => ['nullable', 'boolean'],
            'sort_order' => ['nullable', 'integer'],
        ]);

        $step->update([
            'label'      => $data['label'],
            'icon'       => $data['icon'] ?: null,
            'is_active'  => (bool) ($data['is_active'] ?? $step->is_active),
            'sort_order' => $data['sort_order'] ?? $step->sort_order,
        ]);

        return back()->with('success', 'Stap bijgewerkt ✓');
    }

    public function destroy(ChecklistStep $step): RedirectResponse
    {
        $this->authorizeAdmin();
        $step->delete();

        return back()->with('success', 'Stap verwijderd');
    }
}
