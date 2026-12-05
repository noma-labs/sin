@extends("photo.main")

@section("title", "Modifica album " . $album->title)

@section("content")
  <div class="row my-3">
    <div class="col-md-8 offset-md-2">
      <h1 class="h3 mb-3">Modifica album</h1>
      <form method="POST" action="{{ route("photos.albums.update", $album) }}">
        @csrf
        @method("PUT")
        @include("photo.albums._form")
        <div class="d-flex gap-2">
          <button class="btn btn-primary" type="submit">Salva</button>
          <a
            class="btn btn-outline-secondary"
            href="{{ route("photos.albums.show", $album) }}"
          >
            Annulla
          </a>
        </div>
      </form>

      <hr class="my-4" />

      <form
        method="POST"
        action="{{ route("photos.albums.destroy", $album) }}"
        onsubmit="
          return confirm('Eliminare l\'album? Le foto restano dove sono.');
        "
      >
        @csrf
        @method("DELETE")
        <button class="btn btn-outline-danger" type="submit">
          Elimina album
        </button>
        <small class="text-muted ms-2">Le foto non vengono eliminate.</small>
      </form>
    </div>
  </div>
@endsection
