<div class="sq-card {{ $posted ? 'posted' : '' }}">
    <div class="sq-img"><img src="{{ $p->url }}" alt="foto"></div>
    <div class="sq-body">
        <div class="sq-cap {{ $p->caption ? '' : 'empty' }}">{{ $p->caption ?: 'Geen tekst toegevoegd' }}</div>
        <div class="sq-meta">
            @if($p->booking)
                <a href="{{ route('bookings.show', $p->booking->id) }}" style="color:#7c3aed;text-decoration:none;">{{ $p->booking->customer_name }}</a> ·
            @endif
            {{ $p->uploadedBy?->name ?? 'onbekend' }} · {{ $p->created_at->isoFormat('D MMM') }}
        </div>
        <div class="sq-actions">
            <a href="{{ $p->url }}" download class="btn btn-sm btn-secondary">⬇ Download</a>
            <form method="POST" action="{{ route('social.posted', $p->id) }}" style="margin:0;">
                @csrf
                <button type="submit" class="btn btn-sm {{ $posted ? 'btn-secondary' : 'btn-primary' }}">
                    {{ $posted ? '↩ Terug naar wachtrij' : '✓ Geplaatst' }}
                </button>
            </form>
        </div>
    </div>
</div>
