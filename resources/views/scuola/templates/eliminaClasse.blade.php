{{-- Deletes the classe, with its alunni and coordinatori, after a confirmation --}}
<x-modal
  modal-title="Elimina classe"
  :button-title="$buttonTitle ?? 'Elimina ' . $classe->tipo->nome"
  :button-style="$buttonStyle ?? 'btn-outline-danger'"
  :button-icon="$buttonIcon ?? null"
  :modal-id="$modalId ?? null"
>
  <x-slot:body>
    <form
      method="POST"
      id="formEliminaClasse{{ $classe->id }}"
      action="{{ route("scuola.classi.rimuovi", $classe->id) }}"
    >
      @csrf
      @method("delete")
      <p class="mb-0">Vuoi davvero eliminare la classe {{ $classe->tipo->nome }} con tutti gli alunni?</p>
    </form>
  </x-slot:body>
  <x-slot:footer>
    <button class="btn btn-danger" form="formEliminaClasse{{ $classe->id }}">
      Elimina
    </button>
  </x-slot:footer>
</x-modal>
