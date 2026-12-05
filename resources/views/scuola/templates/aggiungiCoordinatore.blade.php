<x-modal
  modal-title="Aggiungi coordinatore"
  :button-title="$buttonTitle ?? 'Aggiungi coordinatore'"
  :button-style="$buttonStyle ?? 'btn-primary my-2'"
>
  <x-slot:body>
    <form
      class="form"
      method="POST"
      id="formAggiungiCoord"
      action="{{ route("scuola.classi.coordinatore.assegna", ["id" => $classe->id]) }}"
    >
      @csrf
      <div class="mb-3">
        <label class="form-label">Coordinatore</label>
        <livewire:search-coordinatore-classe
          :classe-id="$classe->id"
          name_input="coord_id"
          placeholder="Cerca per nome o cognome"
        />
      </div>
      <div class="row g-3">
        <div class="col-sm-6">
          <label for="coordTipo{{ $classe->id }}" class="form-label"
            >Tipo</label
          >
          <select
            class="form-select"
            name="coord_tipo"
            id="coordTipo{{ $classe->id }}"
            required
          >
            <option value="" selected>Scegli il tipo</option>
            @foreach (App\Scuola\Models\Coordinatore::getPossibleEnumValues("tipo", "db_scuola.coordinatori_classi") as $p)
              <option value="{{ $p }}">{{ ucfirst($p) }}</option>
            @endforeach
          </select>
        </div>
        <div class="col-sm-6">
          <label for="coordDataInizio{{ $classe->id }}" class="form-label">
            Data inizio
          </label>
          <input
            type="date"
            name="data_inizio"
            id="coordDataInizio{{ $classe->id }}"
            value="{{ old("data_inizio") }}"
            class="form-control"
          />
          <div class="form-text">
            Vuota se coincide con l'inizio dell'anno scolastico.
          </div>
        </div>
      </div>
    </form>
  </x-slot:body>
  <x-slot:footer>
    <button class="btn btn-primary" form="formAggiungiCoord">Aggiungi</button>
  </x-slot:footer>
</x-modal>
