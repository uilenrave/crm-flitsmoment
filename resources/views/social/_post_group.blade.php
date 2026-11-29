@php
    $b = $photos->first()->booking;
    $uploader = $photos->first()->uploadedBy?->name;
@endphp
<div class="pg-card {{ $posted ? 'posted' : '' }}">
    <div class="pg-head">
        @if($b)<a href="{{ route('bookings.show', $b->id) }}" style="color:#7c3aed;text-decoration:none;">{{ $b->booking_number }} · {{ $b->customer_name }}</a>@else Onbekende boeking @endif
        <span style="color:#94a3b8;font-weight:500;"> · {{ $photos->count() }} foto{{ $photos->count() === 1 ? '' : "'s" }} @if($uploader)· {{ $uploader }}@endif</span>
    </div>
    <div class="pg-gallery">
        @foreach($photos as $p)
            <a href="{{ $p->url }}" target="_blank" rel="noopener" title="Open/download"><img src="{{ $p->url }}" alt="foto"></a>
        @endforeach
    </div>
    <div class="pg-caption {{ $b?->social_caption ? '' : 'empty' }}">{{ $b?->social_caption ?: 'Geen bijschrift toegevoegd' }}</div>
    <div style="display:flex;gap:.5rem;flex-wrap:wrap;">
        <form method="POST" action="{{ route('social.posted', $b->id) }}" style="margin:0;">
            @csrf
            <button type="submit" class="btn btn-sm {{ $posted ? 'btn-secondary' : 'btn-primary' }}">
                {{ $posted ? '↩ Terug naar wachtrij' : '✓ Post geplaatst' }}
            </button>
        </form>
    </div>
</div>
