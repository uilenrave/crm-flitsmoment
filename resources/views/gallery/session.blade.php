<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Jullie foto's — Flitsmoment</title>
    @include('gallery._style')
    @if(! $session || ! $session->fileNames() || $session->ai_status === 'pending')
        {{-- Nog niet geüpload, of het AI-portret is nog in de maak: vanzelf opnieuw proberen. --}}
        <meta http-equiv="refresh" content="20">
    @endif
</head>
<body>
@if(! $session || ! $session->fileNames())
    <div class="wait">
        <h1>Jullie foto's komen eraan 📸</h1>
        <p>De photobooth is nog bezig met versturen. Deze pagina ververst vanzelf; je kunt de link ook bewaren en later nog eens openen.</p>
        <a class="btn ghost" href="{{ route('booth-share.show', $token) }}">Opnieuw proberen</a>
    </div>
@else
    @php
        $url   = fn (string $name, bool $download = false) => route('booth-share.file', [$session->share_token, $name]) . ($download ? '?download=1' : '');
        $strip = $session->strip();
        $anim  = $session->animation();
    @endphp
    <header>
        <h1>Jullie foto's</h1>
        <p>{{ $session->booking?->customer_name }}@if($session->taken_at) · {{ $session->taken_at->setTimezone('Europe/Amsterdam')->format('d-m-Y H:i') }}@endif</p>
    </header>
    <main>
        <div class="hero">
            @if($strip)
                <img src="{{ $url($strip) }}" alt="Jullie foto">
            @elseif($anim)
                <video src="{{ $url($anim) }}" autoplay loop muted playsinline controls></video>
            @endif
        </div>
        <div class="actions">
            @if($strip)<a class="btn" href="{{ $url($strip, true) }}">Download</a>@endif
            @if($anim)<a class="btn {{ $strip ? 'ghost' : '' }}" href="{{ $url($anim, true) }}">Download filmpje</a>@endif
        </div>

        @if($session->aiPortrait())
            <h2>Jullie AI-portret</h2>
            <div class="hero"><img src="{{ $url($session->aiPortrait()) }}" alt="AI-portret" style="max-height:60dvh;"></div>
            <div class="actions"><a class="btn ghost" href="{{ $url($session->aiPortrait(), true) }}">Download AI-portret</a></div>
        @elseif($session->ai_status === 'pending')
            <h2>Jullie AI-portret wordt gemaakt…</h2>
            <p style="text-align:center;color:#94a3b8;">Dit duurt meestal een minuut. De pagina ververst vanzelf.</p>
        @endif

        @if($strip && $anim)
            <h2>Als filmpje</h2>
            <div class="hero"><video src="{{ $url($anim) }}" autoplay loop muted playsinline controls style="max-height:50dvh;"></video></div>
        @endif

        @php $guestsSeeGallery = $session->booking && $session->booking->gallery_token && \App\Services\BoothSettings::effective($session->booking)['guestsSeeGallery']; @endphp
        @if($guestsSeeGallery)
            <div class="actions"><a class="btn ghost" href="{{ route('gallery.show', $session->booking->gallery_token) }}">Bekijk alle foto's van het feest</a></div>
        @endif

        @if($session->photos())
            <h2>Losse foto's</h2>
            <div class="grid">
                @foreach($session->photos() as $photo)
                    <a href="{{ $url($photo, true) }}"><img src="{{ $url($photo) }}" alt="Foto {{ $loop->iteration }}" loading="lazy"></a>
                @endforeach
            </div>
        @endif
    </main>
@endif
<footer>Photobooth door Flitsmoment</footer>
</body>
</html>
