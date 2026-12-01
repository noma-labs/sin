@extends("agraria.index")

@section("title", "Mezzo")

@section("content")
  @include("partials.header", ["title" => $mezzo->nome])
  <form action="{{ route("agraria.vehicle.update") }}" method="POST">
    @csrf
    @method("PUT")
    <input type="hidden" value="{{ $mezzo->id }}" name="id" />
    <div class="row mb-3">
      <div class="col-md-4">
        <label class="form-label" for="nome">Nome:</label>
        <input
          type="text"
          class="form-control"
          value="{{ old("nome", $mezzo->nome) }}"
          name="nome"
          id="nome"
        />
      </div>
      <div class="col-md-4">
        <label class="form-label" for="telaio">Numero di Telaio:</label>
        <input
          type="text"
          class="form-control"
          value="{{ old("telaio", $mezzo->numero_telaio) }}"
          name="telaio"
          id="telaio"
        />
      </div>
      <div class="col-md-4">
        <label class="form-label" for="ore">Ore Totali:</label>
        <input
          type="number"
          id="ore"
          class="form-control @error("ore") is-invalid @enderror"
          value="{{ old("ore", $mezzo->tot_ore) }}"
          min="{{ $manutenzioneOreMax?->ore ?? 0 }}"
          name="ore"
        />
        @if ($manutenzioneOreMax)
          <div class="form-text">
            Ultima manutenzione registrata a {{ $manutenzioneOreMax->ore }} ore
            il {{ \Illuminate\Support\Facades\Date::parse($manutenzioneOreMax->data)->format("d/m/Y") }}:
            le ore totali non possono essere minori.
            <a
              href="{{ route("agraria.maintenanace.edit", $manutenzioneOreMax->id) }}"
            >
              Correggi la manutenzione
            </a>
          </div>
        @endif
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
          value="{{ old("gomme_ant", $mezzo->gommeAnt?->nome) }}"
        />
      </div>
      <div class="col-md-3">
        <label class="form-label" for="gomme_post">Gomme Posteriori:</label>
        <input
          name="gomme_post"
          id="gomme_post"
          type="text"
          class="form-control"
          value="{{ old("gomme_post", $mezzo->gommePos?->nome) }}"
        />
      </div>
      <div class="col-md-3">
        <label class="form-label" for="aria_int">Filtro Aria Interno:</label>
        <input
          name="aria_int"
          id="aria_int"
          type="text"
          class="form-control"
          value="{{ old("aria_int", $mezzo->filtro_aria_int) }}"
        />
      </div>
      <div class="col-md-3">
        <label class="form-label" for="aria_ext">Filtro Aria Esterno:</label>
        <input
          name="aria_ext"
          id="aria_ext"
          type="text"
          class="form-control"
          value="{{ old("aria_ext", $mezzo->filtro_aria_ext) }}"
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
          value="{{ old("olio", $mezzo->filtro_olio) }}"
        />
      </div>
      <div class="col-md-4">
        <label class="form-label" for="gasolio">Filtro Gasolio:</label>
        <input
          name="gasolio"
          id="gasolio"
          type="text"
          class="form-control"
          value="{{ old("gasolio", $mezzo->filtro_gasolio) }}"
        />
      </div>
      <div class="col-md-4">
        <label class="form-label" for="servizi">Filtro Servizi:</label>
        <input
          name="servizi"
          id="servizi"
          type="text"
          class="form-control"
          value="{{ old("servizi", $mezzo->filtro_servizi) }}"
        />
      </div>
    </div>
    <div class="d-flex justify-content-end gap-2">
      <a
        href="{{ route("agraria.vehicle.show", ["id" => $mezzo->id]) }}"
        class="btn btn-secondary"
      >
        Annulla
      </a>
      <button class="btn btn-success" type="submit">Salva</button>
    </div>
  </form>
@endsection
