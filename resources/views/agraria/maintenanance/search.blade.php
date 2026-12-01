@extends("agraria.index")

@section("title", "Manutenzione")

@section("content")
  @include("partials.header", ["title" => "Ricerca Manutenzione"])
  <form action="{{ route("agraria.maintenanace.search.show") }}" method="get">
    <div class="row g-2 mb-3">
      <div class="col-md-2">
        <label class="form-label" for="mezzo">Mezzo</label>
        <select name="vehicle" class="form-select" id="mezzo">
          <option value="">Tutti i mezzi</option>
          @foreach ($vehichles as $m)
            <option
              value="{{ $m->id }}"
              @selected((string) $m->id === request("vehicle"))
            >
              {{ $m->nome }}
            </option>
          @endforeach
        </select>
      </div>
      <div class="col-md-2">
        <label class="form-label" for="from">Da</label>
        <input
          type="date"
          class="form-control"
          name="from"
          id="from"
          value="{{ request("from") }}"
        />
      </div>
      <div class="col-md-2">
        <label class="form-label" for="to">A</label>
        <input
          type="date"
          class="form-control"
          name="to"
          id="to"
          value="{{ request("to") }}"
        />
      </div>
      <div class="col-md-2">
        <label class="form-label" for="term">Lavori</label>
        <input
          type="text"
          class="form-control"
          name="term"
          id="term"
          value="{{ request("term") }}"
        />
      </div>
      <div class="col-md-auto d-flex align-items-end">
        <button type="submit" class="btn btn-primary">Cerca</button>
      </div>
      <div class="col-md d-flex align-items-end justify-content-md-end">
        <a
          href="{{ route("agraria.maintenanace.create") }}"
          class="btn btn-success"
        >
          + Nuova Manutenzione
        </a>
      </div>
    </div>
  </form>
  <div class="table-responsive">
    <table class="table">
      <thead>
        <tr class="table-warning">
          <th>#</th>
          <th>Mezzo</th>
          <th>Data</th>
          <th>Spesa</th>
          <th>Ore</th>
          <th>Persona</th>
          <th>Lavori Extra</th>
          <th>Dettaglio</th>
        </tr>
      </thead>
      <tbody>
        @foreach ($maintenances as $maintenance)
          <tr class="table-primary">
            <td>{{ $maintenance->id }}</td>
            <td>
              <a
                href="{{ route("agraria.vehicle.show", $maintenance->mezzo_agricolo) }}"
                class="fw-semibold link-body-emphasis"
              >
                {{ $maintenance->mezzo->nome }}
              </a>
            </td>
            <td>{{ $maintenance->data }}</td>
            <td>{{ $maintenance->spesa }}</td>
            <td>{{ $maintenance->ore }}</td>
            <td>{{ $maintenance->persona }}</td>
            <td>{{ $maintenance->lavori_extra }}</td>
            <td>
              <a
                href="{{ route("agraria.maintenanace.show", $maintenance->id) }}"
                class="btn btn-sm btn-secondary"
              >
                Dettaglio
              </a>
            </td>
          </tr>
        @endforeach
      </tbody>
    </table>
  </div>
  {{ $maintenances->appends(request()->except("page"))->links("vendor.pagination.bootstrap-5") }}
@endsection
