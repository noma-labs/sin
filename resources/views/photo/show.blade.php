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

  {{-- The photo on the whole screen as in the photo apps: on black, with the actions above it, the photo before and after on its sides and its information in a panel on the right, that stays open or closed from a photo to the next --}}
  <div class="foto-visore foto-dettaglio" data-info="aperta">
    <script>
      // the panel as it was left on the last photo; open the first time only on a wide screen. Set before the page is drawn, so it does not flicker
      (() => {
        const visore = document.currentScript.parentElement;
        const scelta = localStorage.getItem("foto-info");
        visore.dataset.info =
          scelta ??
          (window.matchMedia("(min-width: 992px)").matches
            ? "aperta"
            : "chiusa");
      })();
    </script>

    <div class="foto-visore-palco">
      <div class="foto-visore-barra">
        <a
          class="foto-visore-pulsante foto-visore-indietro"
          href="{{ $indietro["url"] }}"
          title="{{ $indietro["titolo"] }} (Esc)"
          data-tasto="Escape"
        >
          <svg viewBox="0 0 24 24" aria-hidden="true">
            <path
              d="M20 11H7.83l5.59-5.59L12 4l-8 8 8 8 1.41-1.41L7.83 13H20v-2z"
            />
          </svg>
          <span class="foto-visore-indietro-testo">
            {{ $indietro["titolo"] }}
          </span>
        </a>

        <div class="foto-visore-azioni">
          @if ($volti->isNotEmpty())
            <button
              type="button"
              class="foto-visore-pulsante"
              data-azione="volti"
              aria-pressed="false"
              title="Mostra i volti"
            >
              <svg viewBox="0 0 24 24" aria-hidden="true">
                <path
                  d="M9 11.75a1.25 1.25 0 1 0 0 2.5 1.25 1.25 0 0 0 0-2.5zm6 0a1.25 1.25 0 1 0 0 2.5 1.25 1.25 0 0 0 0-2.5zM12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm0 18c-4.41 0-8-3.59-8-8 0-.29.02-.58.05-.86 2.36-1.05 4.23-2.98 5.21-5.37a9.97 9.97 0 0 0 10.41 3.97c.21.71.33 1.47.33 2.26 0 4.41-3.59 8-8 8z"
                />
              </svg>
              <span class="visually-hidden">Mostra i volti</span>
            </button>
          @endif

          @can("photo.download")
            <a
              class="foto-visore-pulsante"
              href="{{ route("photos.download", $photo->id) }}"
              title="Scarica"
            >
              <svg viewBox="0 0 24 24" aria-hidden="true">
                <path d="M5 20h14v-2H5v2zM19 9h-4V3H9v6H5l7 7 7-7z" />
              </svg>
              <span class="visually-hidden">Scarica</span>
            </a>
          @endcan

          <button
            type="button"
            class="foto-visore-pulsante"
            data-azione="info"
            aria-controls="foto-info"
            aria-expanded="true"
            title="Info (i)"
          >
            <svg viewBox="0 0 24 24" aria-hidden="true">
              <path
                d="M11 7h2v2h-2zm0 4h2v6h-2zm1-9C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm0 18c-4.41 0-8-3.59-8-8s3.59-8 8-8 8 3.59 8 8-3.59 8-8 8z"
              />
            </svg>
            <span class="visually-hidden">Info</span>
          </button>
        </div>
      </div>

      {{-- The photo before and after among the photos of the person it was opened from, or among all the photos, also with the arrows of the keyboard --}}
      @if ($navigazione)
        <nav class="foto-navigazione" aria-label="{{ $navigazione["titolo"] }}">
          @if ($navigazione["precedente"])
            <a
              class="foto-visore-pulsante foto-navigazione-precedente"
              href="{{ route("photos.show", ["id" => $navigazione["precedente"], ...$navigazione["contesto"]]) }}"
              rel="prev"
              data-tasto="ArrowLeft"
              title="Foto precedente (←)"
            >
              <svg viewBox="0 0 24 24" aria-hidden="true">
                <path d="M15.41 7.41 14 6l-6 6 6 6 1.41-1.41L10.83 12z" />
              </svg>
              <span class="visually-hidden">Foto precedente</span>
            </a>
            <link
              rel="prefetch"
              href="{{ route("photos.preview", $navigazione["precedente"]) }}"
              as="image"
            />
          @endif
          <span class="foto-navigazione-posizione">
            {{ $navigazione["posizione"] }} di {{ $navigazione["totale"] }}
          </span>
          @if ($navigazione["successiva"])
            <a
              class="foto-visore-pulsante foto-navigazione-successiva"
              href="{{ route("photos.show", ["id" => $navigazione["successiva"], ...$navigazione["contesto"]]) }}"
              rel="next"
              data-tasto="ArrowRight"
              title="Foto successiva (→)"
            >
              <svg viewBox="0 0 24 24" aria-hidden="true">
                <path d="M10 6 8.59 7.41 13.17 12l-4.58 4.59L10 18l6-6z" />
              </svg>
              <span class="visually-hidden">Foto successiva</span>
            </a>
            {{-- the next photo is loaded while this one is looked at --}}
            <link
              rel="prefetch"
              href="{{ route("photos.preview", $navigazione["successiva"]) }}"
              as="image"
            />
          @endif
        </nav>
      @endif

      <div class="foto-visore-area">
        <div class="foto-immagine">
          <img
            src="{{ route("photos.preview", ["id" => $photo->id]) }}"
            alt="{{ $photo->description ?: $photo->file_name }}"
            @if ($photo->image_width && $photo->image_height) width="{{ $photo->image_width }}" height="{{ $photo->image_height }}" @endif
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
    </div>

    <aside
      id="foto-info"
      class="foto-visore-info"
      aria-labelledby="foto-info-titolo"
    >
      <div class="foto-info-testata">
        <button
          type="button"
          class="foto-visore-pulsante"
          data-azione="info"
          aria-controls="foto-info"
          title="Chiudi (i)"
        >
          <svg viewBox="0 0 24 24" aria-hidden="true">
            <path
              d="M19 6.41 17.59 5 12 10.59 6.41 5 5 6.41 10.59 12 5 17.59 6.41 19 12 13.41 17.59 19 19 17.59 13.41 12z"
            />
          </svg>
          <span class="visually-hidden">Chiudi</span>
        </button>
        <h2 id="foto-info-titolo" class="h5 mb-0">Info</h2>
      </div>

      @if ($photo->description)
        <p class="foto-info-descrizione">{{ $photo->description }}</p>
      @endif

      {{-- People: the first information of a photo, then its details --}}
      @if ($people->isNotEmpty())
        {{-- in a group photo smaller tiles, without the age (on hover), to see more people at once --}}
        @php
          $compatte = $people->count() > 6;
        @endphp

        <section class="foto-info-sezione">
          <h3 class="foto-info-sezione-titolo">
            Persone
            <span class="text-body-secondary fw-normal">
              ({{ $people->count() }})
            </span>
          </h3>
          {{-- The people as tiles with their face, as in the parentele of the profile --}}
          <div
            @class(["person-profile foto-persone", "foto-persone-compatte" => $compatte])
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
        </section>
      @endif

      <section class="foto-info-sezione">
        <h3 class="foto-info-sezione-titolo">Dettagli</h3>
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
          @if ($photo->location)
            <div class="foto-scatto-riga">
              <dt>
                <svg viewBox="0 0 24 24" aria-hidden="true">
                  <path
                    d="M12 2C8.13 2 5 5.13 5 9c0 5.25 7 13 7 13s7-7.75 7-13c0-3.87-3.13-7-7-7zm0 9.5a2.5 2.5 0 0 1 0-5 2.5 2.5 0 0 1 0 5z"
                  />
                </svg>
                <span class="visually-hidden">Luogo</span>
              </dt>
              <dd>{{ $photo->location }}</dd>
            </div>
          @endif
        </dl>
      </section>

      {{-- Where the photo is, as the albums of the photo apps: its folder and its striscia --}}
      @if ($photo->directory || $stripe)
        <section class="foto-info-sezione">
          <h3 class="foto-info-sezione-titolo">Si trova in</h3>
          <ul class="foto-info-raccolte">
            @if ($photo->directory)
              <li>
                <a
                  class="foto-info-raccolta"
                  href="{{ route("photos.folders.show", ["path" => trim($photo->directory, "/")]) }}"
                >
                  <span class="foto-info-raccolta-icona" aria-hidden="true">
                    <svg viewBox="0 0 24 24">
                      <path
                        d="M10 4H4c-1.1 0-2 .9-2 2v12c0 1.1.9 2 2 2h16c1.1 0 2-.9 2-2V8c0-1.1-.9-2-2-2h-8l-2-2z"
                      />
                    </svg>
                  </span>
                  <span class="foto-info-raccolta-testo">
                    <span class="text-break">
                      {{ \Illuminate\Support\Str::afterLast(trim($photo->directory, "/"), "/") }}
                    </span>
                    <small class="text-break">
                      Cartella · {{ trim($photo->directory, "/") }}
                    </small>
                  </span>
                </a>
              </li>
            @endif

            @if ($stripe)
              <li>
                <a
                  class="foto-info-raccolta"
                  href="{{ route("photos.stripes.show", $stripe->id) }}"
                >
                  <span class="foto-info-raccolta-icona" aria-hidden="true">
                    <svg viewBox="0 0 24 24">
                      <path
                        d="M22 16V4c0-1.1-.9-2-2-2H8c-1.1 0-2 .9-2 2v12c0 1.1.9 2 2 2h12c1.1 0 2-.9 2-2zm-11-4 2.03 2.71L16 11l4 5H8l3-4zM2 6v14c0 1.1.9 2 2 2h14v-2H4V6H2z"
                      />
                    </svg>
                  </span>
                  <span class="foto-info-raccolta-testo">
                    <span>
                      Striscia {{ $stripe->datnum }}
                      @if ($stripe->argomento)
                        · {{ $stripe->argomento }}
                      @endif
                    </span>
                    <small>
                      {{ implode(" · ", array_filter([$stripe->data ? \Illuminate\Support\Carbon::parse($stripe->data)->translatedFormat("j M Y") : null, $stripe->localita, $stripe->source])) }}
                    </small>
                    @if ($stripe->descrizione)
                      <small>{{ $stripe->descrizione }}</small>
                    @endif
                  </span>
                </a>
              </li>
            @endif
          </ul>
        </section>
      @endif
    </aside>
  </div>

  <script>
    (() => {
      const visore = document.querySelector(".foto-visore");
      const pulsantiInfo = visore.querySelectorAll('[data-azione="info"]');
      const pulsanteVolti = visore.querySelector('[data-azione="volti"]');

      const mostraInfo = (aperta) => {
        visore.dataset.info = aperta ? "aperta" : "chiusa";
        pulsantiInfo.forEach((pulsante) =>
          pulsante.setAttribute("aria-expanded", String(aperta)),
        );
      };
      const cambiaInfo = () => {
        mostraInfo(visore.dataset.info !== "aperta");
        localStorage.setItem("foto-info", visore.dataset.info);
      };
      const cambiaVolti = () => {
        const visibili = visore.classList.toggle("foto-visore-volti");
        pulsanteVolti.setAttribute("aria-pressed", String(visibili));
      };

      mostraInfo(visore.dataset.info === "aperta");
      pulsantiInfo.forEach((pulsante) =>
        pulsante.addEventListener("click", cambiaInfo),
      );
      pulsanteVolti?.addEventListener("click", cambiaVolti);

      // the arrows of the keyboard go to the photo before and after, Esc back to the photos, i opens and closes the information; not while typing in a field or with a modifier (Alt+← is the back of the browser)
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
        if (evento.key === "i") {
          evento.preventDefault();
          cambiaInfo();
          return;
        }
        const link = visore.querySelector(`a[data-tasto="${evento.key}"]`);
        if (link) {
          evento.preventDefault();
          window.location.href = link.href;
        }
      });
    })();
  </script>
@endsection
