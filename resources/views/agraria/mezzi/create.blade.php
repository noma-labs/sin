@extends("agraria.index")
@section("title", "Mezzo")

@section("content")
  @include("partials.header", ["title" => "Inserimento mezzo agricolo"])
  <form action="{{ route("agraria.vehicle.store") }}" method="POST">
    @csrf
    <div class="row mb-3">
      <div class="col-md-4">
        <label class="form-label" for="nome">Nome:</label>
        <input
          type="text"
          class="form-control"
          name="nome"
          id="nome"
          value="{{ old("nome") }}"
        />
      </div>
      <div class="col-md-4">
        <label class="form-label" for="telaio">Numero di Telaio:</label>
        <input
          type="text"
          class="form-control"
          name="telaio"
          id="telaio"
          value="{{ old("telaio") }}"
        />
      </div>
      <div class="col-md-4">
        <label class="form-label" for="ore">Ore Totali:</label>
        <input
          type="number"
          class="form-control"
          name="ore"
          id="ore"
          min="0"
          value="{{ old("ore") }}"
        />
      </div>
    </div>
    <div class="row mb-3">
      <div class="col-md-3">
        <label class="form-label" for="gomme_ant">Gomme Anteriori:</label>
        <input
          name="gomme_ant"
          id="gomme_ant"
          type="text"
          class="form-control"
          value="{{ old("gomme_ant") }}"
        />
      </div>
      <div class="col-md-3">
        <label class="form-label" for="gomme_post">Gomme Posteriori:</label>
        <input
          name="gomme_post"
          id="gomme_post"
          type="text"
          class="form-control"
          value="{{ old("gomme_post") }}"
        />
      </div>
      <div class="col-md-3">
        <label class="form-label" for="aria_int">Filtro Aria Interno:</label>
        <input
          name="aria_int"
          id="aria_int"
          type="text"
          class="form-control"
          value="{{ old("aria_int") }}"
        />
      </div>
      <div class="col-md-3">
        <label class="form-label" for="aria_ext">Filtro Aria Esterno:</label>
        <input
          name="aria_ext"
          id="aria_ext"
          type="text"
          class="form-control"
          value="{{ old("aria_ext") }}"
        />
      </div>
    </div>
    <div class="row mb-3">
      <div class="col-md-4">
        <label class="form-label" for="olio">Filtro Olio:</label>
        <input
          name="olio"
          id="olio"
          type="text"
          class="form-control"
          value="{{ old("olio") }}"
        />
      </div>
      <div class="col-md-4">
        <label class="form-label" for="gasolio">Filtro Gasolio:</label>
        <input
          name="gasolio"
          id="gasolio"
          type="text"
          class="form-control"
          value="{{ old("gasolio") }}"
        />
      </div>
      <div class="col-md-4">
        <label class="form-label" for="servizi">Filtro Servizi:</label>
        <input
          name="servizi"
          id="servizi"
          type="text"
          class="form-control"
          value="{{ old("servizi") }}"
        />
      </div>
    </div>
    <div class="d-flex justify-content-end gap-2">
      <a
        href="{{ route("agraria.vehichles.index") }}"
        class="btn btn-secondary"
      >
        Annulla
      </a>
      <button class="btn btn-success" type="submit">Salva</button>
    </div>
  </form>
@endsection
