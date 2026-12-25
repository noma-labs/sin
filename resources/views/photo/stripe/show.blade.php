@extends("photo.main")

@section("title", $striscia->titoloStriscia())

@section("content")
  {{-- A striscia: its description and its fotogrammi in their order, each with its year when it is not the year of the striscia; the strisce before and after it on the side of the title --}}
  <div class="foto-timeline foto-strisce foto-strisce-dettaglio">
    <div class="foto-timeline-corpo">
      <header class="foto-timeline-intestazione">
        <div class="foto-timeline-chi">
          <a
            class="small text-decoration-none"
            href="{{ route("photos.stripes.index") }}"
          >
            ← Strisce
          </a>
          <h1 class="foto-timeline-nome">{{ $striscia->titoloStriscia() }}</h1>
          <p class="foto-timeline-totale">
            {{ implode(" · ", array_filter([$striscia->dataLeggibile(), $formato, $striscia->photos->count() . ($striscia->photos->count() === 1 ? " fotogramma" : " fotogrammi")])) }}
            @include("photo.stripe.partials._controllo-fotogrammi", ["striscia" => $striscia, "collegati" => $striscia->photos->count()])
          </p>
        </div>
        <nav class="foto-strisce-vicine ms-auto" aria-label="Strisce vicine">
          @if ($precedente)
            <a
              class="btn btn-outline-secondary btn-sm"
              href="{{ route("photos.stripes.show", $precedente->id) }}"
              rel="prev"
              title="Striscia precedente"
            >
              ‹ {{ $precedente->numeroStriscia() }}
            </a>
          @endif

          @if ($successiva)
            <a
              class="btn btn-outline-secondary btn-sm"
              href="{{ route("photos.stripes.show", $successiva->id) }}"
              rel="next"
              title="Striscia successiva"
            >
              {{ $successiva->numeroStriscia() }} ›
            </a>
          @endif
        </nav>
      </header>

      <section class="foto-striscia-dettaglio">
        <h2 class="foto-striscia-argomento">
          {{ $striscia->argomento ?: "Senza argomento" }}
        </h2>
        @if ($striscia->localita)
          <p class="foto-striscia-luogo">{{ $striscia->localita }}</p>
        @endif

        @if ($striscia->descrizione)
          <p class="foto-album-descrizione foto-striscia-descrizione-intera">
            {{ $striscia->descrizione }}
          </p>
        @endif

        <details class="foto-striscia-archivio">
          <summary>Dati d'archivio</summary>
          <dl>
            <dt>Fotogrammi nel catalogo (NFO)</dt>
            <dd>{{ $striscia->nfo ?? "—" }}</dd>
            <dt>Fotogrammi collegati</dt>
            <dd>{{ $striscia->photos->count() }}</dd>
            <dt>Scansione (SC)</dt>
            <dd>{{ $striscia->sc ?: "—" }}</dd>
            <dt>File di partenza (FI)</dt>
            <dd>{{ $striscia->fi ?: "—" }}</dd>
            <dt>Tipo di pellicola (TP)</dt>
            <dd>{{ $striscia->tp ?: "—" }}</dd>
            <dt>CD/DVD</dt>
            <dd>{{ $striscia->cddvd ?: "—" }}</dd>
            <dt>Disco interno / esterno</dt>
            <dd>
              {{ $striscia->hdint ?: "—" }} / {{ $striscia->hdext ?: "—" }}
            </dd>
          </dl>
        </details>

        {{-- the date of the photos is changed in the bulk update of the issues, which keeps the old and the new date --}}
        @can("photo.update")
          @if ($striscia->photos->isNotEmpty())
            <form
              method="POST"
              action="{{ route("photos.stripes.issues.store", $striscia->id) }}"
              class="mb-3"
            >
              @csrf
              <button type="submit" class="btn btn-sm btn-outline-primary">
                Correggi la data delle foto nei problemi
              </button>
            </form>
          @endif
        @endcan

        {{-- the fotogrammi divided by their striscia when the row catalogues more strisce (00004–00009) --}}
        @php($piuStrisce = $striscia->numeroStriscia() !== $striscia->datnum)
        @if ($striscia->photos->isNotEmpty())
          {{-- only a row of more strisce is divided: a single striscia is one grid, whatever the names of its files --}}
          @php($gruppiDiFotogrammi = $piuStrisce ? $striscia->photos->groupBy(fn ($fotogramma) => $fotogramma->numeroStriscia()) : collect([$striscia->datnum => $striscia->photos]))
          @foreach ($gruppiDiFotogrammi as $numero => $fotogrammi)
            @if ($piuStrisce)
              <h3 class="foto-striscia-numero-fotogrammi">
                Striscia {{ $numero }}
                <span>
                  &middot; {{ $fotogrammi->count() . ($fotogrammi->count() === 1 ? " fotogramma" : " fotogrammi") }}
                </span>
              </h3>
            @endif

            <div class="foto-timeline-righe">
              @foreach ($fotogrammi as $fotogramma)
                @php($rapporto = $fotogramma->image_width && $fotogramma->image_height ? round($fotogramma->image_width / $fotogramma->image_height, 3) : 1.5)
                @php($annoDiverso = $striscia->annoDiversoDi($fotogramma))
                <a
                  class="foto-timeline-foto"
                  id="foto-{{ $fotogramma->id }}"
                  href="{{ route("photos.show", ["id" => $fotogramma->id, "striscia" => $striscia->id]) }}"
                  style="--rapporto: {{ $rapporto }}"
                  title="{{ $fotogramma->description ?: $fotogramma->file_name }}"
                >
                  <img
                    src="{{ route("photos.preview", $fotogramma->id) }}"
                    alt="{{ $fotogramma->description }}"
                    loading="lazy"
                    decoding="async"
                  />
                  @if ($annoDiverso)
                    <span
                      class="foto-pellicola-anno"
                      title="Fotogramma del {{ $annoDiverso }}"
                      >{{ $annoDiverso }}</span
                    >
                  @endif
                </a>
              @endforeach
            </div>
          @endforeach
        @else
          <p class="text-muted">Nessun fotogramma collegato a questa striscia.</p>
        @endif
      </section>
    </div>
  </div>
@endsection
