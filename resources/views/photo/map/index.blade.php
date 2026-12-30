@extends("photo.main")

@section("title", "Mappa delle foto")

@section("content")
  <div class="foto-mappa">
    <header class="foto-mappa-intestazione">
      <h1 class="h4 mb-0">Mappa</h1>
      <p class="mb-0 text-body-secondary">
        {{ $conCoordinate }} foto sulla mappa, {{ $senzaCoordinate }} senza
        coordinate GPS
      </p>
    </header>

    @if ($conCoordinate === 0)
      <p>Nessuna foto ha le coordinate GPS.</p>
    @else
      <p class="alert alert-danger" role="alert" data-mappa-errore hidden>Non è stato possibile caricare le foto della mappa: ricarica la pagina.</p>
      <div class="foto-mappa-corpo">
        <div
          class="foto-mappa-carta"
          data-mappa
          data-punti="{{ route("photos.map.points") }}"
          data-foto="{{ route("photos.show", ":id") }}"
          data-anteprima="{{ route("photos.preview", ":id") }}"
          data-sfondo="{{ config("services.map.tiles") }}"
          role="region"
          aria-label="Mappa delle foto"
        ></div>

        {{-- the photos of a place, opened by its circle --}}
        <aside
          class="foto-mappa-pannello"
          data-mappa-pannello
          aria-labelledby="foto-mappa-pannello-titolo"
          hidden
        >
          <div class="foto-mappa-pannello-testata">
            <h2
              id="foto-mappa-pannello-titolo"
              class="h6 mb-0"
              tabindex="-1"
              data-mappa-titolo
            ></h2>
            <button
              type="button"
              class="btn-close"
              aria-label="Chiudi"
              data-mappa-chiudi
            ></button>
          </div>
          <div class="foto-mappa-miniature" data-mappa-miniature></div>
          <button
            type="button"
            class="btn btn-outline-primary btn-sm"
            data-mappa-altre
            hidden
          >
            Mostra altre
          </button>
        </aside>
      </div>
      <script defer src="{{ asset("js/foto-mappa.js") }}"></script>
    @endif
  </div>
@endsection
