@extends('todo.layout')

@section('inhoud')
    <div class="kop">
        <div>
            <h1>
                {{ $titel }}
                @if ($weergave === 'lijst')
                    <button class="pen" onclick="toonLijstform()" aria-label="Lijst aanpassen" title="Naam of kleur wijzigen">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M17 3a2.828 2.828 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5L17 3z"/>
                        </svg>
                    </button>
                @endif
            </h1>
            <p>{{ $onderschrift }}</p>
        </div>
        <button class="menuknop" onclick="menuOpen()" aria-label="Menu">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                <line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/>
            </svg>
        </button>
    </div>

    @if ($weergave === 'zoeken')
        <div class="zoekbalk open" id="zoekbalk">
            <form method="GET" action="{{ route('todo.zoeken') }}">
                <input type="search" name="q" value="{{ $zoekterm ?? '' }}" placeholder="Zoek in alles…" autofocus>
            </form>
        </div>
    @endif

    @if ($weergave === 'lijst')
        <div class="lijstform" id="lijstform">
            <form method="POST" action="{{ route('todo.lijsten.update', $lijst) }}">
                @csrf
                @method('PATCH')
                <div class="detail-grid" style="max-width:420px">
                    <div class="veld">
                        <label for="lijstnaam">Naam</label>
                        <input type="text" id="lijstnaam" name="title" maxlength="100" required
                               value="{{ old('title', $lijst->title) }}">
                    </div>
                    <div class="veld">
                        <label for="lijstkleur">Kleur</label>
                        <input type="color" id="lijstkleur" name="color" value="{{ old('color', $lijst->color) }}">
                    </div>
                </div>
                @error('title') <div class="foutje">{{ $message }}</div> @enderror
                <div class="detail-acties">
                    <button type="submit" class="knopje">Bewaren</button>
                    <button type="button" class="knopje" onclick="toonLijstform()">Annuleren</button>
                </div>
            </form>

            <form method="POST" action="{{ route('todo.lijsten.destroy', $lijst) }}" class="verwijderform"
                  onsubmit="return confirm({{ $lijstTotaal > 0
                        ? json_encode('Deze lijst en de ' . $lijstTotaal . ' items erin worden verwijderd. Doorgaan?')
                        : json_encode('Deze lege lijst verwijderen?') }})">
                @csrf
                @method('DELETE')
                <button type="submit" class="knopje weghalen">Lijst verwijderen</button>
            </form>
        </div>
    @endif

    <div id="lijst">
        @php $leeg = collect($secties)->every(fn ($s) => $s['items']->isEmpty()); @endphp

        @if ($leeg)
            <p class="leeg">{{ $leegTekst }}</p>
        @else
            @foreach ($secties as $sectie)
                @continue($sectie['items']->isEmpty())
                <div class="sectie">
                    @if ($sectie['titel'])
                        <div class="sectie-kop">{{ $sectie['titel'] }}</div>
                    @endif
                    @foreach ($sectie['items'] as $item)
                        @include('todo._item', ['item' => $item])
                    @endforeach
                </div>
            @endforeach
        @endif
    </div>
@endsection
