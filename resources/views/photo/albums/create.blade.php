@extends("photo.main")

@section("title", "Nuovo album")

@section("content")
  <div class="row my-3">
    <div class="col-md-8 offset-md-2">
      <h1 class="h3 mb-3">Nuovo album</h1>
      <form method="POST" action="{{ route("photos.albums.store") }}">
        @csrf
        @include("photo.albums._form")
        <div class="d-flex gap-2">
          <button class="btn btn-primary" type="submit">Crea album</button>
          <a
            class="btn btn-outline-secondary"
            href="{{ route("photos.albums.index") }}"
          >
            Annulla
          </a>
        </div>
      </form>
    </div>
  </div>
@endsection
