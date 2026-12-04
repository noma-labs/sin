@extends("photo.main")

@section("title", "Album " . $album->title)

@section("content")
  {{-- The photos of the album as the timeline: by day from the newest, with the years on the side; a photo opens among the photos of the album --}}
  <div class="foto-timeline">
    <div class="foto-timeline-corpo">
      <header class="foto-timeline-intestazione">
        <div class="foto-timeline-chi">
          <a
            class="small text-decoration-none"
            href="{{ route("photos.albums.index") }}"
          >
            ← Album
          </a>
          <h1 class="foto-timeline-nome text-break">{{ $album->title }}</h1>
          <p class="foto-timeline-totale">
            {{ $photos->total() }} foto
            @php($anniDatati = $anni->whereNotNull("anno"))
            @if ($anniDatati->isNotEmpty())
              &middot;
              {{ $anniDatati->last()["anno"] }}
              @if ($anniDatati->count() > 1) –{{ $anniDatati->first()["anno"] }}@endif
            @endif
          </p>
        </div>
        @can("photo.update")
          <a
            class="btn btn-outline-secondary btn-sm ms-auto"
            href="{{ route("photos.albums.edit", $album) }}"
          >
            Modifica
          </a>
        @endcan
      </header>

      @if ($album->description)
        <p class="foto-album-descrizione">{{ $album->description }}</p>
      @endif

      @include("photo.partials.timeline-giorni", [
        "contesto" => ["album" => $album->id],
        "vuoto" => "L'album è vuoto. Per aggiungere una foto, aprila e scegli «Aggiungi all'album» in alto.",
      ])
    </div>

    @include("photo.partials.timeline-anni")
  </div>
@endsection
