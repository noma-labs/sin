<x-modal
  modal-title="Rimuovi Alunno"
  :button-title="$buttonTitle ?? 'Rimuovi'"
  :button-style="$buttonStyle ?? 'btn-danger my-1'"
  :modal-id="$modalId ?? null"
>
  <x-slot:body>
    <form
      class="form"
      method="POST"
      id="formRimuoviAlunno{{ $alunno->id }}"
      action="{{ route("scuola.classi.alunno.rimuovi", ["id" => $classe->id, "alunno_id" => $alunno->id]) }}"
    >
      @csrf
      <div class="row">
        <p>Voi davvero eliminare l'alunno <x-persona-nome :persona="$alunno" /> dalla {{ $classe->tipo->nome }} ?</p>
      </div>
    </form>
  </x-slot:body>
  <x-slot:footer>
    <button
      class="btn btn-danger btn-sm"
      form="formRimuoviAlunno{{ $alunno->id }}"
    >
      Elimina
    </button>
  </x-slot:footer>
</x-modal>
