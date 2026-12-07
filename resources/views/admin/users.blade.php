@extends('layouts.app')
@section('title', 'Gebruikersbeheer')

@section('actions')
    <a href="{{ route('admin.users.create') }}" class="btn btn-primary">
        <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
        Nieuwe gebruiker
    </a>
@endsection

@section('content')
<div class="card">
    @if(session('success'))
        <div class="alert alert-success" style="margin-bottom:1rem;">{{ session('success') }}</div>
    @endif

    @php
        $gegroepeerd = $users->groupBy('account_id');
        $toonAccount = auth()->user()->account->type === 'headquarters' && $gegroepeerd->count() > 1;
    @endphp

    @foreach($gegroepeerd as $accountId => $groep)
        @if($toonAccount)
        <h3 style="font-size:.8rem;font-weight:600;color:#475569;text-transform:uppercase;letter-spacing:.04em;margin-bottom:.75rem;{{ !$loop->first ? 'margin-top:2rem;' : '' }}">
            {{ $groep->first()->account->name }}
        </h3>
        @endif
        <table>
            <thead>
                <tr>
                    <th>Naam</th>
                    <th>E-mail</th>
                    <th>Rol</th>
                    <th>Status</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @foreach($groep as $user)
                <tr>
                    <td><strong>{{ $user->first_name }} {{ $user->last_name }}</strong></td>
                    <td>{{ $user->email }}</td>
                    <td>
                        @php $rolKleur = ['admin'=>'#dbeafe;color:#1d4ed8','manager'=>'#fef3c7;color:#92400e','employee'=>'#f1f5f9;color:#475569'][$user->role] ?? '#f1f5f9;color:#475569'; @endphp
                        <span class="badge" style="background:{{ $rolKleur }}">{{ ucfirst($user->role) }}</span>
                    </td>
                    <td>
                        @if($user->status === 'active')
                            <span class="badge" style="background:#dcfce7;color:#16a34a;">Actief</span>
                        @else
                            <span class="badge" style="background:#fee2e2;color:#dc2626;">Inactief</span>
                        @endif
                    </td>
                    <td>
                        <a href="{{ route('admin.users.edit', $user) }}" class="btn btn-sm btn-secondary">Bewerken</a>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    @endforeach
</div>

{{-- Bezorgers / medewerkers met hun persoonlijke (login-loze) portaal-link --}}
<div class="card" style="margin-top:1.5rem;">
    <h2 style="font-size:1rem;font-weight:700;margin-bottom:.25rem;">🚚 Bezorgers &amp; medewerkers</h2>
    <p style="font-size:.82rem;color:#64748b;margin-bottom:1rem;">Persoonlijke links (zonder inloggen) naar het medewerkersportaal — deel ze alleen met de betreffende medewerker.</p>

    @php
        $staffGegroepeerd = $staff->groupBy('account_id');
        $toonAccountStaff = auth()->user()->account->type === 'headquarters' && $staffGegroepeerd->count() > 1;
    @endphp

    @forelse($staffGegroepeerd as $accountId => $groep)
        @if($toonAccountStaff)
        <h3 style="font-size:.8rem;font-weight:600;color:#475569;text-transform:uppercase;letter-spacing:.04em;margin-bottom:.75rem;{{ !$loop->first ? 'margin-top:2rem;' : '' }}">
            {{ $groep->first()->account->name }}
        </h3>
        @endif
        <table>
            <thead>
                <tr>
                    <th>Naam</th>
                    <th>Contact</th>
                    <th>Status</th>
                    <th>Persoonlijke link</th>
                </tr>
            </thead>
            <tbody>
                @foreach($groep as $s)
                @php $link = route('staff.portal', $s->public_token); @endphp
                <tr>
                    <td><strong>{{ $s->name }}</strong></td>
                    <td style="font-size:.82rem;color:#475569;">
                        @if($s->phone)<div>📞 {{ $s->phone }}</div>@endif
                        @if($s->email)<div>✉️ {{ $s->email }}</div>@endif
                    </td>
                    <td>
                        @if($s->is_active)
                            <span class="badge" style="background:#dcfce7;color:#16a34a;">Actief</span>
                        @else
                            <span class="badge" style="background:#fee2e2;color:#dc2626;">Inactief</span>
                        @endif
                    </td>
                    <td>
                        <div style="display:flex;gap:.4rem;align-items:center;flex-wrap:wrap;">
                            <a href="{{ route('staff.edit', ['staff' => $s, 'from' => 'gebruikers']) }}" class="btn btn-sm btn-secondary">✏️ Bewerken</a>
                            <button type="button" class="btn btn-sm btn-secondary" onclick="copyStaffLink(this, '{{ $link }}')">📋 Kopieer link</button>
                            <a href="{{ $link }}" target="_blank" rel="noopener" class="btn btn-sm btn-secondary">↗ Openen</a>
                        </div>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    @empty
        <p style="color:#94a3b8;font-style:italic;">Nog geen bezorgers/medewerkers aangemaakt.</p>
    @endforelse
</div>

<script>
function copyStaffLink(btn, link) {
    const done = () => { const t = btn.textContent; btn.textContent = '✓ Gekopieerd'; setTimeout(() => btn.textContent = t, 1500); };
    if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(link).then(done).catch(() => window.prompt('Kopieer de link:', link));
    } else {
        window.prompt('Kopieer de link:', link);
    }
}
</script>
@endsection
