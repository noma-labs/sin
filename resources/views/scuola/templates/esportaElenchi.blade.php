{{-- The elenchi of the last anno scolastico as a Word file --}}
<x-modal
  modal-title="Esporta Elenchi"
  :button-title="$buttonTitle ?? 'Esporta elenchi (.doc)'"
  :button-style="$buttonStyle ?? 'btn-outline-secondary'"
  :modal-id="$modalId ?? null"
>
  <x-slot:body>
    <form
      class="form"
      method="POST"
      id="formStampa"
      action="{{ route("scuola.stampa") }}"
    >
      @csrf
      <p>Seleziona gli elenchi da stampare:</p>
      <div class="form-check">
        <input
          class="form-check-input"
          type="checkbox"
          value="studenti"
          id="elencoStudenti"
          name="elenchi[]"
          checked
        />
        <label class="form-check-label" for="elencoStudenti">
          Elenco Studenti
        </label>
      </div>
      <div class="form-check">
        <input
          class="form-check-input"
          type="checkbox"
          value="coordinatori"
          id="elencoCoordinatori"
          name="elenchi[]"
          checked
        />
        <label class="form-check-label" for="elencoCoordinatori">
          Elenco Coordinatori
        </label>
      </div>
    </form>
  </x-slot:body>
  <x-slot:footer>
    <button class="btn btn-success" form="formStampa">Esporta (.doc)</button>
  </x-slot:footer>
</x-modal>
