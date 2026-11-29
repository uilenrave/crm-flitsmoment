<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Social post goedkeuren — Flitsmoment</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif; background: #f1f5f9; color: #1e293b; }
        .wrap { max-width: 560px; margin: 0 auto; padding: 1.25rem 1rem 3rem; }
        .logo { font-weight: 800; font-size: 1.1rem; margin-bottom: 1rem; }
        .card { background: #fff; border: 1px solid #e2e8f0; border-radius: 1rem; overflow: hidden; box-shadow: 0 2px 10px rgba(0,0,0,.05); }
        .carousel { display: flex; overflow-x: auto; scroll-snap-type: x mandatory; gap: 0; background: #0f172a; }
        .carousel img { width: 100%; flex: 0 0 100%; scroll-snap-align: center; object-fit: contain; max-height: 70vh; background: #0f172a; }
        .count { text-align: center; font-size: .78rem; color: #94a3b8; padding: .4rem; }
        .caption { padding: 1rem 1.1rem; white-space: pre-wrap; font-size: .95rem; line-height: 1.5; }
        .meta { padding: 0 1.1rem 1rem; font-size: .8rem; color: #64748b; }
        .flash { background: #dcfce7; color: #15803d; border: 1px solid #bbf7d0; border-radius: .7rem; padding: .8rem 1rem; margin-bottom: 1rem; font-weight: 600; }
        .state { background: #fff7ed; color: #9a3412; border: 1px solid #fed7aa; border-radius: .7rem; padding: .8rem 1rem; margin-bottom: 1rem; font-weight: 600; }
        .actions { display: flex; flex-direction: column; gap: .6rem; padding: 1rem 1.1rem 1.2rem; }
        .btn { border: none; border-radius: .7rem; padding: .95rem; font-weight: 800; font-size: 1rem; cursor: pointer; }
        .btn-ok { background: #16a34a; color: #fff; }
        .btn-no { background: #fff; color: #dc2626; border: 1.5px solid #fca5a5; }
        .reject { display: none; margin-top: .4rem; }
        .reject.show { display: block; }
        .reject textarea { width: 100%; border: 1px solid #e2e8f0; border-radius: .6rem; padding: .7rem; font: inherit; font-size: .9rem; resize: vertical; margin-bottom: .5rem; }
    </style>
</head>
<body>
    <div class="wrap">
        <div class="logo">📸 Flitsmoment · social post</div>

        @if(session('success'))
            <div class="flash">{{ session('success') }}</div>
        @endif

        @if($handled && ! session('success'))
            <div class="state">Deze post is al afgehandeld ({{ $post->statusLabel() }}).</div>
        @elseif($expired)
            <div class="state">Deze link is verlopen (ouder dan 14 dagen).</div>
        @endif

        <div class="card">
            @if($media->isNotEmpty())
                <div class="carousel">
                    @foreach($media as $url)
                        <img src="{{ $url }}" alt="post afbeelding">
                    @endforeach
                </div>
                @if($media->count() > 1)<div class="count">← {{ $media->count() }} afbeeldingen, veeg →</div>@endif
            @endif

            <div class="caption">{{ $post->caption ?: 'Geen tekst.' }}</div>
            <div class="meta">
                @if($post->booking) Boeking {{ $post->booking->booking_number }} · {{ $post->booking->customer_name }} @endif
            </div>

            @if($actionable)
            <div class="actions">
                <form method="POST" action="{{ route('social.approval.approve', $post->approval_token) }}">
                    @csrf
                    <button type="submit" class="btn btn-ok" style="width:100%;">✓ Akkoord, plaatsen</button>
                </form>
                <button type="button" class="btn btn-no" onclick="document.getElementById('rej').classList.add('show'); this.style.display='none';">✖️ Afwijzen</button>
                <form method="POST" action="{{ route('social.approval.reject', $post->approval_token) }}" id="rej" class="reject">
                    @csrf
                    <textarea name="comment" rows="3" placeholder="Wat moet er anders? (optioneel)"></textarea>
                    <button type="submit" class="btn btn-no" style="width:100%;">Afwijzen bevestigen</button>
                </form>
            </div>
            @endif
        </div>
    </div>
</body>
</html>
