<x-modal
  modal-title="Note Anno Scolastico"
  :button-title="$buttonTitle ?? 'Aggiorna Note'"
  :button-style="$buttonStyle ?? 'btn-warning'"
  :modal-id="$modalId ?? null"
>
  <x-slot:body>
    <form
      class="form"
      method="POST"
      id="addNote"
      action="{{ route("scuola.anno.note.update", ["id" => $anno->id]) }}"
    >
      @method("PUT")
      @csrf
      <label class="form-label">Note</label>
      <textarea class="form-control" name="note" aria-label="With textarea"
        >{{ $anno->descrizione }} </textarea
      >
    </form>
  </x-slot:body>
  <x-slot:footer>
    <button class="btn btn-danger btn-sm" form="addNote">Salva</button>
  </x-slot:footer>
</x-modal>
