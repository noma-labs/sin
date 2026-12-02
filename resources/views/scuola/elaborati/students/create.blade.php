@extends("scuola.index")

@section("title", "Studenti di " . $elaborato->titolo)

@section("content")
  <div class="d-flex justify-content-between align-items-baseline my-3">
    <h1 class="h4 mb-0">
      Studenti di
      <a href="{{ route("scuola.elaborati.show", $elaborato->id) }}">
        {{ $elaborato->collocazione }} {{ $elaborato->titolo }}
      </a>
    </h1>
  </div>

  <livewire:studenti-elaborato :elaborato="$elaborato" />
@endsection
