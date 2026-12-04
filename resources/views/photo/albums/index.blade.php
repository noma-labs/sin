@extends("photo.main")

@section("title", "Album")

@section("content")
  <div class="d-flex justify-content-between align-items-center my-3">
    <h1 class="h3 mb-0">Album</h1>
    @can("photo.store")
      <a class="btn btn-primary" href="{{ route("photos.albums.create") }}">
        Nuovo album
      </a>
    @endcan
  </div>

  @if ($albums->isEmpty())
    <div class="alert alert-info">
      Non c'è ancora nessun album. Crea un album e aggiungi le foto dalla pagina
      di ogni foto.
    </div>
  @else
    <div class="row row-cols-2 row-cols-md-4 row-cols-xl-6 g-3">
      @foreach ($albums as $album)
        <div class="col">
          <a
            href="{{ route("photos.albums.show", $album) }}"
            class="text-decoration-none text-reset"
          >
            <div class="card h-100 shadow-sm">
              @if ($album->cover_id)
                <img
                  src="{{ route("photos.preview", $album->cover_id) }}"
                  class="card-img-top"
                  alt="Copertina dell'album {{ $album->title }}"
                  style="height: 160px; object-fit: cover"
                />
              @else
                <div
                  class="card-img-top bg-light d-flex align-items-center justify-content-center"
                  style="height: 160px"
                >
                  <span class="text-muted">Album vuoto</span>
                </div>
              @endif
              <div class="card-body">
                <h2 class="h6 card-title text-break mb-1">
                  {{ $album->title }}
                </h2>
                <div class="small text-muted">
                  {{ $album->photos_count }} foto
                </div>
                @if ($album->description)
                  <p class="small text-muted mb-0 mt-1">
                    {{ \Illuminate\Support\Str::limit($album->description, 80) }}
                  </p>
                @endif
              </div>
            </div>
          </a>
        </div>
      @endforeach
    </div>

    <div class="mt-3">
      {{ $albums->links("vendor.pagination.bootstrap-5") }}
    </div>
  @endif
@endsection
