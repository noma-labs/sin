@extends("photo.main")

@section("title", "Foto – " . $photo->file_name)

@section("content")
  {{-- Hovering a person of the list (or their face) spotlights their face on the photo and rings the person in the list: the rules are written per number of the face (integers, so printed raw in the CSS) --}}
  @php
    $numeriVolti = $volti->pluck("numero")->filter(fn ($numero) => $numero !== null)->unique()->values();
  @endphp

  @if ($numeriVolti->isNotEmpty())
    <style>
      {!! $numeriVolti->map(fn ($numero) => ".foto-dettaglio:has([data-volto=\"{$numero}\"]:is(:hover, :focus-within)) .foto-volto[data-volto=\"{$numero}\"]")->join(", ") !!} {
        display: block;
        z-index: 2;
        border-color: #fff;
        box-shadow: 0 0 0 1px rgba(0, 0, 0, 0.4), 0 0 0 100vmax rgba(0, 0, 0, 0.45);
      }
      {!! $numeriVolti->map(fn ($numero) => ".foto-dettaglio:has([data-volto=\"{$numero}\"]:is(:hover, :focus-within)) .foto-volto[data-volto=\"{$numero}\"]::after")->join(", ") !!} {
        display: block;
      }
      {!! $numeriVolti->map(fn ($numero) => ".foto-dettaglio:has(.foto-volto[data-volto=\"{$numero}\"]:hover) .profile-persona[data-volto=\"{$numero}\"] .profile-person-foto")->join(", ") !!} {
        box-shadow: 0 0 0 2px var(--bs-body-bg), 0 0 0 4px var(--bs-secondary);
      }
    </style>
  @endif

  {{-- Opened from the photos of a person: the photo before and after among them, also with the arrows of the keyboard --}}
  @if ($navigazione)
    <nav
      class="foto-navigazione"
      aria-label="Foto di {{ $navigazione["nome"] }}"
    >
      <a
        class="foto-navigazione-indietro"
        href="{{ $navigazione["timeline"] }}"
      >
        &larr; Foto di {{ $navigazione["nome"] }}
      </a>
      <div class="foto-navigazione-scorri">
        <span class="foto-navigazione-tasti d-none d-md-inline">
          <kbd>&larr;</kbd>
          <kbd>&rarr;</kbd>
        </span>
        @if ($navigazione["precedente"])
          <a
            class="btn btn-sm btn-outline-secondary"
            href="{{ route("photos.show", ["id" => $navigazione["precedente"], ...$navigazione["contesto"]]) }}"
            rel="prev"
            data-tasto="ArrowLeft"
            aria-label="Foto precedente"
          >
            &lsaquo; Precedente
          </a>
        @else
          <span
            class="btn btn-sm btn-outline-secondary disabled"
            aria-hidden="true"
          >
            &lsaquo; Precedente
          </span>
        @endif
        <span class="foto-navigazione-posizione">
          {{ $navigazione["posizione"] }} di {{ $navigazione["totale"] }}
        </span>
        @if ($navigazione["successiva"])
          <a
            class="btn btn-sm btn-outline-secondary"
            href="{{ route("photos.show", ["id" => $navigazione["successiva"], ...$navigazione["contesto"]]) }}"
            rel="next"
            data-tasto="ArrowRight"
            aria-label="Foto successiva"
          >
            Successiva &rsaquo;
          </a>
          {{-- the next photo is loaded while this one is looked at --}}
          <link
            rel="prefetch"
            href="{{ route("photos.preview", $navigazione["successiva"]) }}"
            as="image"
          />
        @else
          <span
            class="btn btn-sm btn-outline-secondary disabled"
            aria-hidden="true"
          >
            Successiva &rsaquo;
          </span>
        @endif
      </div>
    </nav>

    <script>
      // the arrows of the keyboard go to the photo before and after, unless typing in a field or with a modifier (Alt+← is the back of the browser)
      document.addEventListener("keydown", (evento) => {
        if (
          evento.altKey ||
          evento.ctrlKey ||
          evento.metaKey ||
          evento.shiftKey ||
          evento.target.closest("input, textarea, select, [contenteditable]")
        ) {
          return;
        }
        const link = document.querySelector(
          `.foto-navigazione [data-tasto="${evento.key}"]`,
        );
        if (link) {
          evento.preventDefault();
          window.location.href = link.href;
        }
      });
    </script>
  @endif

  <div class="row mt-1 g-4 foto-dettaglio">
    <div class="col-md-8">
      <div class="foto-immagine">
        <img
          src="{{ route("photos.preview", ["id" => $photo->id]) }}"
          alt="{{ $photo->file_name }}"
          class="rounded"
        />
        @foreach ($volti as $volto)
          <span
            class="foto-volto"
            @if ($volto["numero"] !== null) data-volto="{{ $volto["numero"] }}" @endif
            data-nome="{{ $volto["nome"] }}"
            title="{{ $volto["nome"] }}"
            style="left: {{ round($volto["riquadro"]["left"] * 100, 3) }}%; top: {{ round($volto["riquadro"]["top"] * 100, 3) }}%; width: {{ round($volto["riquadro"]["width"] * 100, 3) }}%; height: {{ round($volto["riquadro"]["height"] * 100, 3) }}%"
          ></span>
        @endforeach
      </div>
    </div>

    <div class="col-md-4 d-flex flex-column gap-3">
      {{-- People: the first information of a photo, then its details --}}
      @if ($people->isNotEmpty())
        {{-- in a group photo smaller tiles, without the age (on hover), to see more people at once --}}
        @php
          $compatte = $people->count() > 6;
        @endphp

        <div class="card">
          <div class="card-header fw-semibold">
            Persone
            <span class="text-body-secondary fw-normal">
              ({{ $people->count() }})
            </span>
          </div>
          {{-- The people as tiles with their face, as in the parentele of the profile --}}
          <div
            @class(["card-body person-profile foto-persone", "foto-persone-compatte" => $compatte])
          >
            <div class="profile-persone mb-0">
              @foreach ($people as $person)
                @php
                  // the age of the persona when the photo was taken: in months in the first year, none when a date is missing or the photo is before the birth
                  $nascita = $person->data_nascita ? Carbon::parse($person->data_nascita) : null;
                  $mesiNellaFoto = $nascita && $photo->taken_at && $photo->taken_at >= $nascita ? (int) $nascita->diffInMonths($photo->taken_at) : null;
                  $etaNellaFoto = match (true) {
                      $mesiNellaFoto === null => null,
                      $mesiNellaFoto < 12 => $mesiNellaFoto === 1 ? "1 mese" : $mesiNellaFoto . " mesi",
                      intdiv($mesiNellaFoto, 12) === 1 => "1 anno",
                      default => intdiv($mesiNellaFoto, 12) . " anni",
                  };
                  // only the nome and cognome (cut when too long) and the age on the tile, all of them and the nominativo on hover; ringed in red only who surely cannot be in the photo (not born or dead): out of Nomadelfia they can be in a photo taken outside
                  $avviso = $person->anni?->avviso($photo->taken_at?->year);
                  $nomeVisibile = $person->id !== null ? Illuminate\Support\Str::title($person->nome) . " " . Illuminate\Support\Str::title($person->cognome) : $person->persona_nome;
                  $suggerimento = implode("\n", array_unique(array_filter([$nomeVisibile, $person->persona_nome, $avviso ?? $etaNellaFoto])));
                @endphp

                <div
                  @class(["profile-persona", "profile-persona-incongruente" => $avviso])
                  data-volto="{{ $person->volto }}"
                >
                  <a
                    class="profile-person"
                    href="{{ route("photos.index", $person->id !== null ? ["persona" => $person->id] : ["name" => $person->persona_nome]) }}"
                    title="{{ $suggerimento }}"
                  >
                    <x-persona-avatar
                      :persona="$person"
                      size="md"
                      class="profile-person-foto"
                    />
                    {{-- who cannot be in the photo: a warning sign on their face and the reason in place of the age --}}
                    @if ($avviso)
                      <span
                        class="profile-person-avviso-segno"
                        aria-hidden="true"
                      >
                        !
                      </span>
                    @endif
                    <span class="profile-person-nome">
                      {{ $nomeVisibile }}
                    </span>
                    @if ($etaNellaFoto && ! $avviso && ! $compatte)
                      <span class="profile-person-dettagli">
                        {{ $etaNellaFoto }}
                      </span>
                    @endif

                    @if ($person->id !== null)
                      <span class="visually-hidden">
                        {{ $person->persona_nome }}
                      </span>
                    @endif

                    @if ($avviso)
                      <span class="profile-person-avviso">{{ $avviso }}</span>
                    @endif
                  </a>
                </div>
              @endforeach
            </div>
          </div>
        </div>
      @endif

      {{-- Details: of the photo, then of its striscia, apart in the same box --}}
      <div class="card">
        <div class="card-header fw-semibold">Dettagli</div>
        <div class="card-body p-0">
          <dl class="row g-0 mb-0 px-3 py-2">
            <dt class="col-5 text-muted small py-1">Data</dt>
            <dd class="col-7 py-1 mb-0">
              {{ $photo->taken_at ? $photo->taken_at->format("d/m/Y") : "—" }}
            </dd>
            <dt class="col-5 text-muted small py-1">File</dt>
            <dd class="col-7 py-1 mb-0">
              <span class="text-break small"> {{ $photo->file_name }} </span>
            </dd>
            <dt class="col-5 text-muted small py-1">Percorso</dt>
            <dd class="col-7 py-1 mb-0">
              <span class="text-break small text-muted">
                {{ $photo->source_file }}
              </span>
            </dd>
          </dl>

          @if ($stripe)
            <div class="border-top px-3 pt-2">
              <div class="d-flex justify-content-between align-items-center">
                <h3 class="h6 fw-semibold mb-0">Striscia</h3>
                <a
                  href="{{ route("photos.stripes.show", $stripe->id) }}"
                  target="_blank"
                  class="btn btn-sm btn-outline-secondary py-0"
                >
                  {{ $stripe->datnum }} ↗
                </a>
              </div>
              <dl class="row g-0 mb-0 py-2">
                <dt class="col-5 text-muted small py-1">Sorgente</dt>
                <dd class="col-7 py-1 mb-0">{{ $stripe->source }}</dd>
                @if ($stripe->data)
                  <dt class="col-5 text-muted small py-1">Data</dt>
                  <dd class="col-7 py-1 mb-0">
                    {{ \Illuminate\Support\Carbon::parse($stripe->data)->format("Y-m-d") }}
                  </dd>
                @endif

                @if ($stripe->localita)
                  <dt class="col-5 text-muted small py-1">Luogo</dt>
                  <dd class="col-7 py-1 mb-0">{{ $stripe->localita }}</dd>
                @endif

                @if ($stripe->argomento)
                  <dt class="col-5 text-muted small py-1">Argomento</dt>
                  <dd class="col-7 py-1 mb-0">{{ $stripe->argomento }}</dd>
                @endif

                @if ($stripe->descrizione)
                  <dt class="col-5 text-muted small py-1">Descrizione</dt>
                  <dd class="col-7 py-1 mb-0">{{ $stripe->descrizione }}</dd>
                @endif
              </dl>
            </div>
          @endif
        </div>
      </div>

      {{-- Actions --}}
      @can("photo.download")
        <a
          href="{{ route("photos.download", $photo->id) }}"
          class="btn btn-outline-secondary"
        >
          Download
        </a>
      @endcan
    </div>
  </div>
@endsection
