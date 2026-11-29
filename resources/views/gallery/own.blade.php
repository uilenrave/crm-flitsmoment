<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Jullie foto's — Flitsmoment</title>
    @include('gallery._style')
</head>
<body>
@php
    $url = fn ($session, string $name, bool $download = false) => route('gallery.file', [$token, $session->session_id, $name]) . ($download ? '?download=1' : '');
    $photoCount = $sessions->sum(fn ($s) => count($s->photos()));
@endphp
<header>
    <h1>{{ $booking->customer_name }}</h1>
    <p>{{ optional($booking->event_date)->format('d-m-Y') }} · {{ $sessions->count() }} {{ $sessions->count() === 1 ? 'opname' : 'opnames' }} · {{ $photoCount }} losse foto's</p>
</header>
<main>
    <div class="actions">
        <a class="btn" href="{{ route('gallery.zip', $token) }}">Alles downloaden</a>
    </div>

    <h2>Strips en filmpjes</h2>
    <div class="grid strips">
        @foreach($sessions as $session)
            @if($session->strip())
                <a href="{{ $url($session, $session->strip(), true) }}"><img src="{{ $url($session, $session->strip()) }}" alt="Opname {{ $loop->iteration }}" loading="lazy"></a>
            @elseif($session->animation())
                <a href="{{ $url($session, $session->animation(), true) }}"><video src="{{ $url($session, $session->animation()) }}" autoplay loop muted playsinline></video></a>
            @endif
        @endforeach
    </div>

    @if($photoCount)
        <h2>Losse foto's</h2>
        <div class="grid">
            @foreach($sessions as $session)
                @foreach($session->photos() as $photo)
                    <a href="{{ $url($session, $photo, true) }}"><img src="{{ $url($session, $photo) }}" alt="Foto" loading="lazy"></a>
                @endforeach
            @endforeach
        </div>
    @endif
</main>
<footer>Photobooth door Flitsmoment</footer>
</body>
</html>
