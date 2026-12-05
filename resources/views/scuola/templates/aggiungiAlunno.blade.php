<x-modal
  modal-title="Aggiungi alunni"
  :button-title="$buttonTitle ?? 'Aggiungi Alunno'"
  :button-style="$buttonStyle ?? 'btn-primary my-2'"
  size="lg"
>
  <x-slot:body>
    <form
      class="form"
      method="POST"
      id="formComponente"
      action="{{ route("scuola.classi.alunno.assegna", ["id" => $classe->id]) }}"
    >
      @csrf
      <div class="mb-3">
        <livewire:alunni-da-assegnare :classe-id="$classe->id" lazy />
      </div>
      <div class="row">
        <div class="col-sm-6">
          <label for="alunniDataInizio{{ $classe->id }}" class="form-label">
            Data inizio
          </label>
          <input
            type="date"
            name="data_inizio"
            id="alunniDataInizio{{ $classe->id }}"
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
    <button class="btn btn-primary" form="formComponente">Aggiungi</button>
  </x-slot:footer>
</x-modal>
