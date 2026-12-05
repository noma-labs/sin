{{-- The groups of the strisce on the side (years, or hundreds of the number), each as tall as its strisce: a group on another page links to that page --}}
@if ($indice->isNotEmpty())
  <nav
    class="foto-timeline-anni d-print-none"
    aria-label="Gruppi delle strisce"
  >
    @foreach ($indice as $voce)
      @php($ancora = "#gruppo-" . ($voce["chiave"] ?? "senza-data"))
      <a
        class="foto-timeline-anno"
        href="{{ $voce["pagina"] === $pagina->currentPage() ? $ancora : $pagina->url($voce["pagina"]) . $ancora }}"
        style="--foto: {{ $voce["count"] }}"
        data-gruppo="{{ $voce["chiave"] ?? "senza-data" }}"
        data-etichetta="{{ $voce["etichetta"] }} · {{ $voce["count"] }} {{ $voce["count"] === 1 ? "striscia" : "strisce" }}"
        aria-label="{{ $voce["etichetta"] }}, {{ $voce["count"] }} {{ $voce["count"] === 1 ? "striscia" : "strisce" }}"
      >
        <span class="foto-timeline-anno-testo">{{ $voce["etichetta"] }}</span>
      </a>
    @endforeach
  </nav>
@endif

<script>
  // marks on the side the group of the strisce at the top of the screen
  (() => {
    const voci = new Map(
      [...document.querySelectorAll(".foto-timeline-anno[data-gruppo]")].map(
        (voce) => [voce.dataset.gruppo, voce],
      ),
    );
    const inizi = [
      ...document.querySelectorAll(".foto-strisce-gruppo[data-gruppo]"),
    ];
    if (inizi.length === 0) {
      return;
    }
    const segna = () => {
      const corrente =
        inizi
          .filter((inizio) => inizio.getBoundingClientRect().top < 140)
          .pop() ?? inizi[0];
      voci.forEach((voce, chiave) => {
        if (chiave === corrente.dataset.gruppo) {
          voce.setAttribute("aria-current", "true");
        } else {
          voce.removeAttribute("aria-current");
        }
      });
    };
    document.addEventListener("scroll", () => requestAnimationFrame(segna), {
      passive: true,
    });
    segna();
  })();
</script>
