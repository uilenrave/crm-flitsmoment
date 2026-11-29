@extends('layouts.app')
@section('title', 'Social media')

@section('content')
<style>
    .sq-grid { display:grid; grid-template-columns:repeat(auto-fill,minmax(230px,1fr)); gap:1rem; }
    .sq-card { border:1px solid #e2e8f0; border-radius:.75rem; overflow:hidden; display:flex; flex-direction:column; background:#fff; }
    .sq-card.posted { opacity:.6; }
    .sq-img { aspect-ratio:1; background:#f1f5f9; }
    .sq-img img { width:100%; height:100%; object-fit:cover; display:block; }
    .sq-body { padding:.7rem .8rem; display:flex; flex-direction:column; gap:.4rem; flex:1; }
    .sq-cap { font-size:.85rem; color:#1e293b; white-space:pre-wrap; }
    .sq-cap.empty { color:#94a3b8; font-style:italic; }
    .sq-meta { font-size:.72rem; color:#94a3b8; }
    .sq-actions { display:flex; gap:.4rem; margin-top:auto; flex-wrap:wrap; }
    .sq-sectie { font-size:.8rem;font-weight:700;color:#475569;text-transform:uppercase;letter-spacing:.04em;margin:0 0 .75rem; }
    .badge-status { font-size:.7rem;font-weight:800;padding:.15rem .5rem;border-radius:999px; }
    .st-concept{background:#f1f5f9;color:#475569;} .st-goedgekeurd{background:#dcfce7;color:#15803d;}
    .st-gepubliceerd{background:#dbeafe;color:#1d4ed8;} .st-afgewezen{background:#fee2e2;color:#dc2626;}
    .pg-card{border:1px solid #e2e8f0;border-radius:.75rem;padding:1rem;margin-bottom:1rem;background:#fff;}
    .pg-card.posted{opacity:.6;}
    .pg-head{font-weight:700;font-size:.9rem;margin-bottom:.6rem;}
    .pg-gallery{display:flex;gap:.5rem;flex-wrap:wrap;margin-bottom:.7rem;}
    .pg-gallery a{width:110px;height:110px;border-radius:.5rem;overflow:hidden;border:1px solid #e2e8f0;display:block;}
    .pg-gallery img{width:100%;height:100%;object-fit:cover;display:block;}
    .pg-caption{font-size:.9rem;white-space:pre-wrap;margin-bottom:.7rem;line-height:1.5;}
    .pg-caption.empty{color:#94a3b8;font-style:italic;}
    .log-table{width:100%;font-size:.8rem;border-collapse:collapse;}
    .log-table td,.log-table th{padding:.35rem .5rem;border-bottom:1px solid #f1f5f9;text-align:left;vertical-align:top;}
    .tok-code{font-family:ui-monospace,monospace;background:#0f172a;color:#86efac;padding:.5rem .7rem;border-radius:.5rem;word-break:break-all;font-size:.82rem;}
</style>

<div class="card">
    @if(session('success'))<div class="alert alert-success" style="margin-bottom:1rem;">{{ session('success') }}</div>@endif
    @if(session('error'))<div class="alert" style="background:#fee2e2;color:#b91c1c;margin-bottom:1rem;padding:.6rem .9rem;border-radius:.5rem;">{{ session('error') }}</div>@endif

    <h2 style="font-size:1.1rem;font-weight:800;margin-bottom:.25rem;">✨ Social media</h2>
    <p style="font-size:.85rem;color:#64748b;margin-bottom:1.25rem;">Insta-waardige foto's uit de checklist, de Sociana-koppeling en de aangeleverde posts.</p>

    @if(session('new_social_token'))
        <div style="background:#0f172a;color:#e2e8f0;border-radius:.7rem;padding:1rem;margin-bottom:1.25rem;">
            <div style="font-weight:700;margin-bottom:.4rem;">🔑 Nieuw API-token — kopieer nu, wordt niet opnieuw getoond:</div>
            <div class="tok-code" style="color:#86efac;">{{ session('new_social_token') }}</div>
        </div>
    @endif

    {{-- API-token voor Sociana (admins) --}}
    @if(auth()->user()->isAdmin())
    <div style="border:1px solid #e2e8f0;border-radius:.75rem;padding:1rem;margin-bottom:1.5rem;background:#fafafa;">
        <h3 class="sq-sectie">🔌 Sociana-koppeling</h3>
        <div style="display:flex;gap:.6rem;flex-wrap:wrap;margin-bottom:.9rem;">
            <form method="POST" action="{{ route('social.token.create') }}">@csrf
                <button class="btn btn-sm btn-primary">+ Token aanmaken</button>
            </form>
            <form method="POST" action="{{ route('social.test-webhook') }}">@csrf
                <button class="btn btn-sm btn-secondary">📡 Testwebhook versturen</button>
            </form>
        </div>
        @if($tokens->isNotEmpty())
        <table class="log-table">
            <thead><tr><th>Token</th><th>Laatst gebruikt</th><th>Status</th><th></th></tr></thead>
            <tbody>
            @foreach($tokens as $t)
                <tr>
                    <td>{{ $t->name }}</td>
                    <td>{{ $t->last_used_at?->diffForHumans() ?? '—' }}</td>
                    <td>@if($t->revoked_at)<span style="color:#dc2626;">ingetrokken</span>@else<span style="color:#16a34a;">actief</span>@endif</td>
                    <td>@if(! $t->revoked_at)
                        <form method="POST" action="{{ route('social.token.revoke', $t->id) }}" onsubmit="return confirm('Token intrekken?')">@csrf @method('DELETE')
                            <button class="btn btn-sm" style="background:#fee2e2;color:#dc2626;">Intrekken</button>
                        </form>@endif</td>
                </tr>
            @endforeach
            </tbody>
        </table>
        @else
            <p style="font-size:.82rem;color:#94a3b8;">Nog geen token. Maak er een aan voor Sociana.</p>
        @endif
    </div>
    @endif

    {{-- Wacht op Sociana --}}
    @if($waiting->isNotEmpty())
    <h3 class="sq-sectie">⏳ Wacht op Sociana ({{ $waiting->count() }})</h3>
    <table class="log-table" style="margin-bottom:1.5rem;">
        <thead><tr><th>Boeking</th><th>Klaar gezet</th><th></th></tr></thead>
        <tbody>
        @foreach($waiting as $b)
            <tr>
                <td><a href="{{ route('bookings.show', $b->id) }}" style="color:#7c3aed;text-decoration:none;">{{ $b->booking_number }} · {{ $b->customer_name }}</a></td>
                <td>{{ $b->social_ready_at?->diffForHumans() }}</td>
                <td>
                    <form method="POST" action="{{ route('social.reset', $b->id) }}" onsubmit="return confirm('Social-status resetten?')">@csrf
                        <button class="btn btn-sm btn-secondary">Reset</button>
                    </form>
                </td>
            </tr>
        @endforeach
        </tbody>
    </table>
    @endif

    {{-- Posts --}}
    @if($posts->isNotEmpty())
    <h3 class="sq-sectie">📲 Posts ({{ $posts->count() }})</h3>
    <div class="sq-grid" style="margin-bottom:1.5rem;">
        @foreach($posts as $post)
            @php $firstMedia = collect($post->media ?? [])->first(); @endphp
            <div class="sq-card">
                <div class="sq-img">
                    @if($firstMedia)<img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($firstMedia['path'] ?? '') }}" alt="post">@endif
                </div>
                <div class="sq-body">
                    <span class="badge-status st-{{ $post->status }}">{{ $post->statusLabel() }}</span>
                    <div class="sq-cap {{ $post->caption ? '' : 'empty' }}">{{ Str::limit($post->caption, 120) ?: 'Geen tekst' }}</div>
                    <div class="sq-meta">
                        @if($post->booking)<a href="{{ route('bookings.show', $post->booking->id) }}" style="color:#7c3aed;text-decoration:none;">{{ $post->booking->booking_number }}</a> · @endif
                        {{ $post->created_at->isoFormat('D MMM') }}
                    </div>
                    @if($post->instagram_url || $post->facebook_url)
                        <div class="sq-meta">
                            @if($post->instagram_url)<a href="{{ $post->instagram_url }}" target="_blank" rel="noopener">Instagram ↗</a>@endif
                            @if($post->facebook_url) · <a href="{{ $post->facebook_url }}" target="_blank" rel="noopener">Facebook ↗</a>@endif
                        </div>
                    @endif
                    <div class="sq-actions">
                        @if(in_array($post->status, ['concept']))
                            <a href="{{ route('social.approval', $post->approval_token) }}" target="_blank" rel="noopener" class="btn btn-sm btn-primary">Akkoordpagina ↗</a>
                        @endif
                    </div>
                </div>
            </div>
        @endforeach
    </div>
    @endif

    {{-- Insta-waardige foto's, per boeking gegroepeerd = één post --}}
    @php
        $openGroups   = $instaGroups->filter(fn ($ph) => $ph->contains(fn ($p) => ! $p->posted_at));
        $postedGroups = $instaGroups->reject(fn ($ph) => $ph->contains(fn ($p) => ! $p->posted_at));
    @endphp
    <h3 class="sq-sectie">📸 Insta-waardige foto's (per boeking = 1 post)</h3>
    @if($instaGroups->isEmpty())
        <p style="color:#94a3b8;font-style:italic;">Nog geen Insta-waardige foto's gemarkeerd.</p>
    @endif
    @if($openGroups->isNotEmpty())
        <div style="font-size:.78rem;color:#64748b;margin-bottom:.5rem;">Te plaatsen ({{ $openGroups->count() }})</div>
        @foreach($openGroups as $photos)@include('social._post_group', ['photos' => $photos, 'posted' => false])@endforeach
    @endif
    @if($postedGroups->isNotEmpty())
        <div style="font-size:.78rem;color:#64748b;margin:1rem 0 .5rem;">Geplaatst ({{ $postedGroups->count() }})</div>
        @foreach($postedGroups as $photos)@include('social._post_group', ['photos' => $photos, 'posted' => true])@endforeach
    @endif

    {{-- Webhook-logs --}}
    @if($webhookLogs->isNotEmpty())
    <h3 class="sq-sectie">📡 Webhook-pogingen</h3>
    <table class="log-table">
        <thead><tr><th>Wanneer</th><th>Event</th><th>Status</th><th>Poging</th><th>Response</th></tr></thead>
        <tbody>
        @foreach($webhookLogs as $log)
            <tr>
                <td>{{ $log->created_at->format('d-m H:i') }}</td>
                <td>{{ $log->event }}</td>
                <td>@if($log->success)<span style="color:#16a34a;">✓ {{ $log->status_code }}</span>@else<span style="color:#dc2626;">✖ {{ $log->status_code ?? 'fout' }}</span>@endif</td>
                <td>{{ $log->attempt }}</td>
                <td style="max-width:280px;color:#64748b;">{{ Str::limit($log->response, 160) }}</td>
            </tr>
        @endforeach
        </tbody>
    </table>
    @endif
</div>
@endsection
