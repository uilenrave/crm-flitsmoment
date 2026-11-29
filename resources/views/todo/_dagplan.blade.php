<div class="dagplan {{ $dagplan['totaal'] === 0 ? 'leeg' : '' }}" id="dagplan">
    <div class="dagplan-kop" onclick="dagplanUitklappen()">
        <span class="dp-titel">Dagplan</span>
        <span class="dp-samenvatting">
            @if ($dagplan['totaal'] === 0)
                nog niets ingepland voor vandaag
            @else
                {{ $dagplan['af'] }} van {{ $dagplan['totaal'] }} af
            @endif
        </span>
        <span class="dp-pijl" aria-hidden="true">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
                <polyline points="6 9 12 15 18 9"/>
            </svg>
        </span>
    </div>

    <div class="dagplan-blokken">
        @foreach ($dagplan['blokken'] as $blok)
            <div class="dp-blok {{ $blok['over'] ? 'over' : ($blok['vol'] ? 'vol' : '') }}">
                <div class="dp-blok-kop">
                    <span class="dp-label">{{ $blok['label'] }}</span>
                    <span class="dp-teller">{{ $blok['items']->count() }}/{{ $blok['max'] }}</span>
                </div>

                @forelse ($blok['items'] as $item)
                    <div class="dp-item {{ $item->is_completed ? 'af' : '' }}" data-id="{{ $item->id }}">
                        <button class="vink klein {{ $item->is_completed ? 'aan' : '' }}"
                                onclick="vinkAfInPlan(this)"
                                aria-label="{{ $item->is_completed ? 'Weer openzetten' : 'Afvinken' }}"></button>
                        <span class="dp-titel-item" title="{{ $item->title }}">{{ $item->title }}</span>
                        <button class="dp-uit" onclick="uitPlan(this)" title="Terug naar de lijst" aria-label="Terug naar de lijst">×</button>
                    </div>
                @empty
                    @for ($i = 0; $i < $blok['max']; $i++)
                        <div class="dp-plek"></div>
                    @endfor
                @endforelse

                @if ($blok['items']->isNotEmpty() && $blok['items']->count() < $blok['max'])
                    @for ($i = $blok['items']->count(); $i < $blok['max']; $i++)
                        <div class="dp-plek"></div>
                    @endfor
                @endif
            </div>
        @endforeach
    </div>
</div>
