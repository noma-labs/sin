<x-modal
  modal-title="Aggiungi anno scolastico"
  :button-title="$buttonTitle ?? 'Aggiungi Anno'"
  :button-style="$buttonStyle ?? 'btn-primary my-2'"
>
  <x-slot:body>
    <form
      class="form"
      method="POST"
      id="addClasse"
      action="{{ route("scuola.anno.aggiungi") }}"
    >
      @csrf
      <div class="row">
        <label for="example-text-input" class="col-4 form-label">
          Data Inizio
        </label>
        <div class="col-md-8">
          <input
            type="date"
            name="data_inizio"
            value="{{ old("data_inizio") }}"
            class="form-control"
          />
        </div>
      </div>
    </form>
  </x-slot:body>
  <x-slot:footer>
    <button class="btn btn-danger" form="addClasse">Aggiungi</button>
  </x-slot:footer>
</x-modal>
