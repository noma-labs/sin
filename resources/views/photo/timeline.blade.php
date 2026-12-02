@extends("photo.main")

@section("title", "Foto di " . $nome)

@section("content")
  <div class="foto-timeline">
    <div class="foto-timeline-corpo">
      <header class="foto-timeline-intestazione">
        <x-persona-avatar
          :persona="$soggetto"
          size="lg"
          class="foto-timeline-avatar"
        />
        <div class="foto-timeline-chi">
          <h1 class="foto-timeline-nome">
            @if ($persona)
              @can("popolazione.persona.visualizza")
                <a
                  href="{{ route("nomadelfia.person.profile", $persona->id) }}"
                  >{{ $nome }}</a
                >
              @else
                {{ $nome }}
              @endcan
            @else
              {{ $nome }}
            @endif
          </h1>
          <p class="foto-timeline-totale">
            {{ $photos->total() }} foto
            @php($anniDatati = $anni->whereNotNull("anno"))
            @if ($anniDatati->isNotEmpty())
              &middot;
              {{ $anniDatati->first()["anno"] }}
              @if ($anniDatati->count() > 1) –{{ $anniDatati->last()["anno"] }}@endif
            @endif
          </p>
          {{-- the years of the persona, to tell if the photos fit them without opening their profile --}}
          @if ($anniPersona && ($anniPersona->vita() || $anniPersona->inNomadelfia() !== []))
            <p class="foto-timeline-totale">
              {{ $anniPersona->vita() }}
              @if ($anniPersona->vita() && $anniPersona->inNomadelfia() !== [])
                &middot;
              @endif
              @if ($anniPersona->inNomadelfia() !== [])
                In Nomadelfia:
                {{ implode(", ", $anniPersona->inNomadelfia()) }}
              @endif
            </p>
          @endif
        </div>
        <a
          href="{{ route("photos.slideshow", request()->except("page")) }}"
          class="btn btn-sm btn-outline-secondary ms-auto d-print-none"
          target="_blank"
        >
          Slideshow
        </a>
      </header>

      @if ($giorni->isEmpty())
        <p class="text-muted my-4">Nessuna foto.</p>
      @endif

      {{-- The photos grouped by the day they were taken, in rows that fill the width keeping the shape of each photo: the first day of each year is where its year on the side jumps to --}}
      @php($annoPrecedente = false)
      @foreach ($giorni as $giorno)
        @php($primoDellAnno = $giorno["anno"] !== $annoPrecedente)
        @php($annoPrecedente = $giorno["anno"])
        <section
          class="foto-timeline-giorno"
          @if ($primoDellAnno)
            id="anno-{{ $giorno["anno"] ?? "senza-data" }}"
            data-anno="{{ $giorno["anno"] ?? "senza-data" }}"
          @endif
        >
          <h2 class="foto-timeline-data">{{ $giorno["titolo"] }}</h2>
          <div class="foto-timeline-righe">
            @foreach ($giorno["foto"] as $photo)
              @php($rapporto = $photo->image_width && $photo->image_height ? round($photo->image_width / $photo->image_height, 3) : 1.5)
              <a
                class="foto-timeline-foto"
                id="foto-{{ $photo->id }}"
                href="{{ route("photos.show", ["id" => $photo->id, ...$contesto]) }}"
                style="--rapporto: {{ $rapporto }}"
                title="{{ $photo->description ?: $photo->file_name }}"
              >
                <img
                  src="{{ route("photos.preview", $photo->id) }}"
                  alt="{{ $photo->description }}"
                  loading="lazy"
                  decoding="async"
                />
              </a>
            @endforeach
          </div>
        </section>
      @endforeach

      <div class="d-flex justify-content-center mt-4">
        {{ $photos->links("vendor.pagination.bootstrap-5") }}
      </div>
    </div>

    {{-- The years of the photos, each as tall as its photos: a year on another page links to that page --}}
    @if ($anni->isNotEmpty())
      <nav class="foto-timeline-anni d-print-none" aria-label="Anni delle foto">
        @foreach ($anni as $anno)
          @php($ancora = "#anno-" . ($anno["anno"] ?? "senza-data"))
          @php($avvisoAnno = $anniPersona?->avviso($anno["anno"] === null ? null : (int) $anno["anno"]))
          <a
            @class(["foto-timeline-anno", "foto-timeline-anno-avviso" => $avvisoAnno])
            href="{{ $anno["pagina"] === $photos->currentPage() ? $ancora : $photos->url($anno["pagina"]) . $ancora }}"
            style="--foto: {{ $anno["count"] }}"
            data-anno="{{ $anno["anno"] ?? "senza-data" }}"
            data-etichetta="{{ $anno["anno"] ?? "Senza data" }} · {{ $anno["count"] }} foto{{ $avvisoAnno ? " · " . $avvisoAnno : "" }}"
            aria-label="{{ $anno["anno"] ?? "Senza data" }}, {{ $anno["count"] }} foto{{ $avvisoAnno ? ", " . $avvisoAnno : "" }}"
          >
            <span
              class="foto-timeline-anno-testo"
              >{{ $anno["anno"] ?? "s.d." }}</span
            >
          </a>
        @endforeach
      </nav>
    @endif
  </div>

  <script>
    // marks on the side the year of the photos at the top of the screen
    (() => {
      const anni = new Map(
        [...document.querySelectorAll(".foto-timeline-anno")].map((anno) => [
          anno.dataset.anno,
          anno,
        ]),
      );
      const inizi = [
        ...document.querySelectorAll(".foto-timeline-giorno[data-anno]"),
      ];
      if (inizi.length === 0) {
        return;
      }
      const segna = () => {
        const corrente =
          inizi
            .filter((inizio) => inizio.getBoundingClientRect().top < 140)
            .pop() ?? inizi[0];
        anni.forEach((anno, chiave) => {
          if (chiave === corrente.dataset.anno) {
            anno.setAttribute("aria-current", "true");
          } else {
            anno.removeAttribute("aria-current");
          }
        });
      };
      document.addEventListener("scroll", () => requestAnimationFrame(segna), {
        passive: true,
      });
      segna();
    })();
  </script>
@endsection
