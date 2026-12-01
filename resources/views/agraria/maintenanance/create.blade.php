@extends("agraria.index")

@section("title", "Manutenzione")

@section("content")
  @include("partials.header", ["title" => "Nuova Manutenzione"])
  <form action="{{ route("agraria.maintenanace.store") }}" method="post">
    @csrf
    <div class="row mb-3">
      <div class="col-md-9 mb-3">
        <div class="row">
          <div class="col-md-4">
            <label class="form-label" for="mezzo">Mezzo</label>
            <select class="form-control" name="mezzo" id="mezzo">
              <option value="" hidden>Seleziona il mezzo</option>
              @foreach ($mezzi as $m)
                <option
                  value="{{ $m->id }}"
                  @selected((string) $m->id === (string) old("mezzo", request("mezzo")))
                >
                  {{ $m->nome }}
                </option>
              @endforeach
            </select>
          </div>
          <div class="col-md-4">
            <label class="form-label" for="data">Data</label>
            <input
              name="data"
              id="data"
              type="date"
              class="form-control"
              placeholder="Seleziona la data"
              value="{{ old("data") }}"
            />
          </div>
          <div class="col-md-4">
            <label class="form-label" for="ore">Ore</label>
            <input
              name="ore"
              id="ore"
              type="number"
              class="form-control"
              placeholder="Ore totali del mezzo"
              value="{{ old("ore") }}"
            />
          </div>
        </div>
        <div class="row">
          <div class="col-md-4">
            <label class="form-label" for="spesa">Spesa</label>
            <div class="input-group">
              <input
                name="spesa"
                id="spesa"
                class="form-control"
                type="number"
                step="0.01"
                min="0"
                placeholder="Spesa totale"
                value="{{ old("spesa") }}"
              />
              <span class="input-group-text">€</span>
            </div>
          </div>
          <div class="col-md-4">
            <label class="form-label" for="persona">Persona</label>
            <input
              name="persona"
              id="persona"
              class="form-control"
              type="text"
              placeholder="Persona che ha fatto i lavori"
              value="{{ old("persona") }}"
            />
          </div>
        </div>
        <div class="row">
          <div class="col">
            <label class="form-label" for="straordinarie">
              Manutenzioni Straordinarie
            </label>
            <textarea
              name="straordinarie"
              id="straordinarie"
              class="form-control"
              rows="3"
              placeholder="Inserire lavori straordinari eseguiti sul mezzo"
              >{{ old("straordinarie") }}</textarea
            >
          </div>
        </div>
      </div>
      <div class="col-md-3">
        <div class="card card-mod">
          <div class="card-header">
            <h3 class="card-title">Manutenzioni Programmate</h3>
          </div>
          <div class="card-body">
            <ul class="list-group list-group-flush">
              @foreach ($programmate as $p)
                <li class="list-group-item px-0">
                  <div class="form-check">
                    <input
                      type="checkbox"
                      class="form-check-input"
                      name="programmate[]"
                      id="programmata_{{ $p->id }}"
                      value="{{ $p->id }}"
                      @checked(in_array((string) $p->id, array_map("strval", (array) old("programmate", [])), true))
                    />
                    <label
                      class="form-check-label"
                      for="programmata_{{ $p->id }}"
                    >
                      {{ $p->nome }}
                    </label>
                  </div>
                </li>
              @endforeach
            </ul>
          </div>
        </div>
      </div>
    </div>
    <div
      class="sticky-bottom bg-body-tertiary border-top py-2 d-flex justify-content-end gap-2"
    >
      <a
        href="{{ request()->filled("mezzo") ? route("agraria.vehicle.show", ["id" => request("mezzo")]) : route("agraria.maintenanace.search.show") }}"
        class="btn btn-secondary"
      >
        Annulla
      </a>
      <button type="submit" class="btn btn-success">Salva</button>
    </div>
  </form>
@endsection
