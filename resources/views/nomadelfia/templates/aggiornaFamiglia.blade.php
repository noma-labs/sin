{{-- The correction of the nome, the tipo and the data di creazione of a famiglia; tornaIndietro brings back to the page of the form after saving. --}}
<x-modal
  modal-title="Aggiorna famiglia"
  :button-title="$buttonTitle ?? 'Modifica'"
  :button-style="$buttonStyle ?? 'btn-warning my-2'"
>
  <x-slot:body>
    <form
      class="form"
      method="POST"
      id="formAggiornaFamiglia{{ $famiglia->id }}"
      action="{{ route("anagrafe.families.update", $famiglia->id) }}"
    >
      @csrf
      @method("PUT")
      @if ($tornaIndietro ?? false)
        <input type="hidden" name="torna_indietro" value="1" />
      @endif
      <div class="row mb-3">
        <label for="example-text-input" class="col-4 form-label">
          Nome famiglia
        </label>
        <div class="col-8">
          <input
            class="form-control"
            type="text"
            name="nome_famiglia"
            value="{{ $famiglia->nome_famiglia }}"
          />
        </div>
      </div>
      <div class="row mb-3">
        <label for="tipo-famiglia-{{ $famiglia->id }}" class="col-4 form-label">
          Tipo famiglia
        </label>
        <div class="col-8">
          <select
            class="form-select"
            name="tipo"
            id="tipo-famiglia-{{ $famiglia->id }}"
          >
            <option value="">---</option>
            @foreach (App\Anagrafe\Famiglia\Models\TipoFamiglia::cases() as $tipo)
              <option
                value="{{ $tipo->value }}"
                @selected($famiglia->tipo === $tipo)
              >
                {{ $tipo->nome() }}
              </option>
            @endforeach
          </select>
        </div>
      </div>
      <div class="row">
        <label for="example-text-input" class="col-4 form-label">
          Data creazione famiglia:
        </label>
        <div class="col-8">
          <input
            class="form-control"
            type="date"
            name="data_creazione"
            value="{{ $famiglia->data_creazione }}"
          />
        </div>
      </div>
    </form>
  </x-slot:body>
  <x-slot:footer>
    <button
      class="btn btn-danger"
      form="formAggiornaFamiglia{{ $famiglia->id }}"
    >
      Salva
    </button>
  </x-slot:footer>
</x-modal>
