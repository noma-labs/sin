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

  {{-- The photo before and after among the photos of the person it was opened from, or among all the photos, also with the arrows of the keyboard --}}
  @if ($navigazione)
    <nav class="foto-navigazione" aria-label="{{ $navigazione["titolo"] }}">
      <a
        class="foto-navigazione-indietro"
        href="{{ $navigazione["timeline"] }}"
      >
        &larr; {{ $navigazione["titolo"] }}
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
          {{-- as the photo apps show them: an icon, the main value and below it the details, each row only when the photo has it --}}
          <dl class="foto-scatto">
            <div class="foto-scatto-riga">
              <dt>
                <svg viewBox="0 0 24 24" aria-hidden="true">
                  <path
                    d="M19 4h-1V2h-2v2H8V2H6v2H5a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6a2 2 0 0 0-2-2zm0 16H5V10h14v10zm0-12H5V6h14v2z"
                  />
                </svg>
                <span class="visually-hidden">Data</span>
              </dt>
              <dd>
                @if ($filtraPer["giorno"])
                  <a
                    href="{{ $filtraPer["giorno"] }}"
                    title="Le foto di questo giorno"
                  >
                    {{ $scatto->giorno }}
                  </a>
                @else
                  {{ $scatto->giorno ?? "Senza data" }}
                @endif
                @if ($scatto->ora)
                  <small>{{ $scatto->ora }}</small>
                @endif
              </dd>
            </div>
            <div class="foto-scatto-riga">
              <dt>
                <svg viewBox="0 0 24 24" aria-hidden="true">
                  <path
                    d="M21 19V5a2 2 0 0 0-2-2H5a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2zM8.5 13.5l2.5 3 3.5-4.5 4.5 6H5l3.5-4.5z"
                  />
                </svg>
                <span class="visually-hidden">File</span>
              </dt>
              <dd>
                <span class="text-break">{{ $photo->file_name }}</span>
                @if ($scatto->immagine !== [])
                  <small>{{ implode(" · ", $scatto->immagine) }}</small>
                @endif
                <small class="text-break">{{ $photo->source_file }}</small>
              </dd>
            </div>
            @if ($scatto->fotocamera || $scatto->esposizione !== [])
              <div class="foto-scatto-riga">
                <dt>
                  <svg viewBox="0 0 24 24" aria-hidden="true">
                    <circle cx="12" cy="12" r="3.2" />
                    <path
                      d="M9 2 7.17 4H4a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V6a2 2 0 0 0-2-2h-3.17L15 2H9zm3 15a5 5 0 1 1 0-10 5 5 0 0 1 0 10z"
                    />
                  </svg>
                  <span class="visually-hidden">Fotocamera</span>
                </dt>
                <dd>
                  @if ($filtraPer["fotocamera"] && $scatto->fotocamera)
                    <a
                      href="{{ $filtraPer["fotocamera"] }}"
                      title="Le foto di questa fotocamera"
                    >
                      {{ $scatto->fotocamera }}
                    </a>
                  @else
                    {{ $scatto->fotocamera ?? implode(" · ", $scatto->esposizione) }}
                  @endif
                  @if ($scatto->fotocamera && $scatto->esposizione !== [])
                    <small>{{ implode(" · ", $scatto->esposizione) }}</small>
                  @endif
                </dd>
              </div>
            @endif

            @if ($scatto->apertura !== [] || $scatto->obiettivo)
              <div class="foto-scatto-riga">
                <dt>
                  <svg viewBox="0 0 24 24" aria-hidden="true">
                    <path
                      d="M9.4 10.5l4.77-8.26A10 10 0 0 0 5.68 4.25l3.66 6.35.06-.1zM21.54 9a10.03 10.03 0 0 0-6-6.34L11.88 9h9.66zm.26 1h-7.49l.29.5 4.76 8.25A9.96 9.96 0 0 0 22 12c0-.69-.07-1.35-.2-2zM8.54 12l-3.9-6.75A9.96 9.96 0 0 0 2 12c0 .69.07 1.35.2 2h7.49l-1.15-2zm-6.08 3a10.03 10.03 0 0 0 6 6.34L12.12 15H2.46zm11.27 0-3.9 6.76A10 10 0 0 0 18.32 19.75l-3.66-6.35-.93 1.6z"
                    />
                  </svg>
                  <span class="visually-hidden">Obiettivo</span>
                </dt>
                <dd>
                  @if ($scatto->apertura !== [])
                    {{ implode(" · ", $scatto->apertura) }}
                  @else
                    <a
                      href="{{ $filtraPer["obiettivo"] }}"
                      title="Le foto di questo obiettivo"
                    >
                      {{ $scatto->obiettivo }}
                    </a>
                  @endif
                  @if ($scatto->apertura !== [] && $scatto->obiettivo)
                    <small>
                      <a
                        href="{{ $filtraPer["obiettivo"] }}"
                        title="Le foto di questo obiettivo"
                      >
                        {{ $scatto->obiettivo }}
                      </a>
                    </small>
                  @endif
                </dd>
              </div>
            @endif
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
