{{-- The years on the side of a timeline: $anni, $photos and, for a persona, $anniPersona --}}
{{-- The years of the photos, each as tall as its photos: a year on another page links to that page --}}
@if ($anni->isNotEmpty())
  <nav class="foto-timeline-anni d-print-none" aria-label="Anni delle foto">
    @foreach ($anni as $anno)
      @php($ancora = "#anno-" . ($anno["anno"] ?? "senza-data"))
      @php($avvisoAnno = ($anniPersona ?? null)?->avviso($anno["anno"] === null ? null : (int) $anno["anno"]))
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
