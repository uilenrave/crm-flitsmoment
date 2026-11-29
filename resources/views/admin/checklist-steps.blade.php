@extends('layouts.app')
@section('title', 'Bezorger-checklist')

@section('content')
<div class="card">
    @if(session('success'))
        <div class="alert alert-success" style="margin-bottom:1rem;">{{ session('success') }}</div>
    @endif

    <h2 style="font-size:1.1rem;font-weight:800;margin-bottom:.25rem;">📋 Bezorger-checklist</h2>
    <p style="font-size:.85rem;color:#64748b;margin-bottom:1.5rem;">
        Stel de afvink-stappen in per fase. Foto's, storing-melden en feedback zijn vaste onderdelen en hoef je niet te beheren.
    </p>

    @php $phaseMeta = \App\Models\ChecklistStep::PHASES; @endphp

    @foreach($phaseMeta as $phase => $meta)
        @php $steps = $stepsByPhase->get($phase, collect()); @endphp
        <div style="margin-bottom:2rem;">
            <h3 style="font-size:.95rem;font-weight:800;margin-bottom:.1rem;">{{ $meta['icon'] }} {{ $meta['label'] }}</h3>
            <p style="font-size:.78rem;color:#94a3b8;margin-bottom:.75rem;">{{ $meta['hint'] }}</p>

            <table style="width:100%;">
                <tbody>
                    @forelse($steps as $step)
                    <tr>
                        <td style="width:100%;padding:.35rem 0;">
                            <form method="POST" action="{{ route('admin.checklist.update', $step) }}"
                                  style="display:flex;gap:.4rem;align-items:center;flex-wrap:wrap;">
                                @csrf @method('PUT')
                                <input type="text" name="icon" value="{{ $step->icon }}" maxlength="16"
                                       style="width:3.2rem;text-align:center;padding:.45rem;border:1px solid #e2e8f0;border-radius:.5rem;" placeholder="icoon">
                                <input type="text" name="label" value="{{ $step->label }}" maxlength="160" required
                                       style="flex:1;min-width:180px;padding:.45rem .6rem;border:1px solid #e2e8f0;border-radius:.5rem;">
                                <label style="display:inline-flex;align-items:center;gap:.3rem;font-size:.8rem;color:#475569;white-space:nowrap;">
                                    <input type="checkbox" name="is_active" value="1" @checked($step->is_active)> actief
                                </label>
                                <button type="submit" class="btn btn-sm btn-secondary">Opslaan</button>
                            </form>
                        </td>
                        <td style="padding:.35rem 0 .35rem .4rem;vertical-align:middle;">
                            <form method="POST" action="{{ route('admin.checklist.destroy', $step) }}"
                                  onsubmit="return confirm('Stap verwijderen?')" style="margin:0;">
                                @csrf @method('DELETE')
                                <button type="submit" class="btn btn-sm" style="background:#fee2e2;color:#dc2626;">✕</button>
                            </form>
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="2" style="color:#94a3b8;font-style:italic;padding:.5rem 0;">Nog geen stappen.</td></tr>
                    @endforelse
                </tbody>
            </table>

            <form method="POST" action="{{ route('admin.checklist.store') }}"
                  style="display:flex;gap:.4rem;align-items:center;flex-wrap:wrap;margin-top:.6rem;padding-top:.6rem;border-top:1px dashed #e2e8f0;">
                @csrf
                <input type="hidden" name="phase" value="{{ $phase }}">
                <input type="text" name="icon" maxlength="16" placeholder="icoon"
                       style="width:3.2rem;text-align:center;padding:.45rem;border:1px solid #e2e8f0;border-radius:.5rem;">
                <input type="text" name="label" maxlength="160" required placeholder="Nieuwe stap toevoegen…"
                       style="flex:1;min-width:180px;padding:.45rem .6rem;border:1px solid #e2e8f0;border-radius:.5rem;">
                <button type="submit" class="btn btn-sm btn-primary">+ Toevoegen</button>
            </form>
        </div>
    @endforeach
</div>
@endsection
