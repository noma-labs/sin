@extends("photo.main")

@section("title", "Persone")

@section("content")
  <div class="foto-volti-elenco">
    <div class="foto-volti-intestazione d-print-none">
      <h1 class="foto-volti-titolo">
        Persone
        <span class="foto-volti-totale">({{ $faces->total() }})</span>
      </h1>
      <div class="foto-volti-filtri">
        {{-- the persone without an avatar, to choose one among their faces: the search is kept --}}
        <a
          @class(["btn btn-sm rounded-pill", "btn-secondary" => $isSenzaAvatar, "btn-outline-secondary" => ! $isSenzaAvatar])
          href="{{ route("photos.face.index", array_filter(["search" => request("search"), "senza_avatar" => $isSenzaAvatar ? null : 1])) }}"
          aria-pressed="{{ $isSenzaAvatar ? "true" : "false" }}"
        >
          Senza avatar
        </a>
        <form
          method="GET"
          action="{{ route("photos.face.index") }}"
          class="foto-volti-cerca"
          role="search"
        >
          @if ($isSenzaAvatar)
            <input type="hidden" name="senza_avatar" value="1" />
          @endif
          <svg
            class="foto-volti-cerca-icona"
            viewBox="0 0 16 16"
            width="16"
            height="16"
            aria-hidden="true"
          >
            <path
              fill="currentColor"
              d="M11.74 10.34a6.5 6.5 0 1 0-1.4 1.4l3.85 3.85a1 1 0 0 0 1.4-1.4l-3.85-3.85ZM12 6.5a5.5 5.5 0 1 1-11 0 5.5 5.5 0 0 1 11 0Z"
            />
          </svg>
          <input
            type="search"
            name="search"
            class="form-control"
            placeholder="Cerca persone"
            aria-label="Cerca persone"
            value="{{ request("search") }}"
          />
        </form>
      </div>
    </div>

    @if ($faces->isEmpty())
      <p class="text-muted my-4">Nessuna persona trovata.</p>
    @else
      {{-- The people of the photos as round faces, the most photographed first: the names not joined to a persona in grey --}}
      <div class="foto-volti">
        @foreach ($faces as $face)
          @php
            $nome = $face->id !== null ? Illuminate\Support\Str::title($face->nome) . " " . Illuminate\Support\Str::title($face->cognome) : $face->name;
          @endphp

          <a
            @class(["foto-volto-scheda", "foto-volto-senza-persona" => $face->id === null])
            href="{{ route("photos.index", $face->id !== null ? ["persona" => $face->id] : ["name" => $face->name]) }}"
            title="{{ $nome }}"
          >
            <x-persona-avatar
              :persona="$face"
              size="lg"
              class="foto-volto-immagine"
            />
            <span class="foto-volto-nome">{{ $nome }}</span>
          </a>
        @endforeach
      </div>

      <div class="d-flex justify-content-center mt-3">
        {{ $faces->appends(request()->except("page"))->links("vendor.pagination.bootstrap-5") }}
      </div>
    @endif
  </div>
@endsection
