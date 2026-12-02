@php
    /**
     * The fields of the vehicle, in the same order in the read and the edit mode.
     *
     * @var list<array{name: string, label: string, valore: string|null, placeholder?: string}> $campi
     */
    $campi = [
        ["name" => "nome", "label" => "Nome", "valore" => $mezzo->nome],
        ["name" => "telaio", "label" => "Numero di Telaio", "valore" => $mezzo->numero_telaio],
        ["name" => "gomme_ant", "label" => "Gomme Anteriori", "valore" => $mezzo->gommeAnt?->nome, "placeholder" => "es. 420/85 R30"],
        ["name" => "gomme_post", "label" => "Gomme Posteriori", "valore" => $mezzo->gommePos?->nome, "placeholder" => "es. 420/85 R30"],
        ["name" => "olio", "label" => "Filtro Olio", "valore" => $mezzo->filtro_olio],
        ["name" => "gasolio", "label" => "Filtro Gasolio", "valore" => $mezzo->filtro_gasolio],
        ["name" => "servizi", "label" => "Filtro Servizi", "valore" => $mezzo->filtro_servizi],
        ["name" => "aria_int", "label" => "Filtro Aria Interno", "valore" => $mezzo->filtro_aria_int],
        ["name" => "aria_ext", "label" => "Filtro Aria Esterno", "valore" => $mezzo->filtro_aria_ext],
    ];
@endphp

<div class="card card-mod mb-3 @if ($modifica) border-warning @endif">
  <div class="card-header d-flex justify-content-between align-items-center">
    <h3 class="card-title mb-0">
      Anagrafica Mezzo
      @if ($modifica)
        <span class="badge bg-warning text-dark ms-2 align-middle">
          in modifica
        </span>
      @endif
    </h3>
    @unless ($modifica)
      <a
        href="{{ route("agraria.vehicle.edit", ["id" => $mezzo->id]) }}"
        class="btn btn-sm btn-warning"
      >
        Modifica
      </a>
    @endunless
  </div>

  @if ($modifica)
    <form action="{{ route("agraria.vehicle.update") }}" method="POST">
      @csrf
      @method("PUT")
      <input type="hidden" name="id" value="{{ $mezzo->id }}" />
  @endif

  <div class="card-body">
    <div
      class="d-flex justify-content-between align-items-center mb-3 p-2 bg-body-tertiary rounded"
    >
      <div>
        <div class="small text-muted">Ore Totali</div>
        <div class="fs-5 fw-semibold">
          {{ number_format($mezzo->tot_ore, 0, ",", ".") }} ore
        </div>
      </div>
      @if ($modifica)
        <span class="small text-muted">
          Le ore si aggiornano con "Aggiorna ore"
        </span>
      @else
        @include("agraria.mezzi.partials.aggiorna-ore")
      @endif
    </div>

    <div class="row">
      @foreach ($campi as $campo)
        <div class="col-md-6 mb-3">
          @if ($modifica)
            <label
              class="form-label small text-muted mb-1"
              for="{{ $campo["name"] }}"
            >
              {{ $campo["label"] }}
            </label>
            <input
              type="text"
              class="form-control @error($campo["name"]) is-invalid @enderror"
              id="{{ $campo["name"] }}"
              name="{{ $campo["name"] }}"
              value="{{ old($campo["name"], $campo["valore"]) }}"
              placeholder="{{ $campo["placeholder"] ?? "" }}"
            />
            @error($campo["name"])
              <div class="invalid-feedback">{{ $message }}</div>
            @enderror
          @else
            <div class="small text-muted mb-1">{{ $campo["label"] }}</div>
            <div class="form-control-plaintext fw-semibold py-1">
              {{ $campo["valore"] ?: "—" }}
            </div>
          @endif
        </div>
      @endforeach
    </div>
  </div>

  @if ($modifica)
    <div class="card-footer d-flex justify-content-end gap-2">
      <a
        href="{{ route("agraria.vehicle.show", ["id" => $mezzo->id]) }}"
        class="btn btn-secondary"
      >
        Annulla
      </a>
      <button type="submit" class="btn btn-success">Salva</button>
    </div>
    </form>
  @else
    <div class="card-footer text-end">
      <a
        href="{{ route("agraria.maintenanace.create", ["mezzo" => $mezzo->id]) }}"
        class="btn btn-success"
      >
        + Nuova Manutenzione
      </a>
    </div>
  @endif
</div>
