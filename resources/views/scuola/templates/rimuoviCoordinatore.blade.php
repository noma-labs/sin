<x-modal
  modal-title="Rimuovi Coordinatore"
  :button-title="$buttonTitle ?? 'Rimuovi'"
  :button-style="$buttonStyle ?? 'btn-danger my-1'"
  :modal-id="$modalId ?? null"
  :button-icon="$buttonIcon ?? null"
>
  <x-slot:body>
    <form
      class="form"
      method="POST"
      id="formRimuoviCoordinatore{{ $coord->id }}"
      action="{{ route("scuola.classi.coordinatore.rimuovi", ["id" => $classe->id, "coord_id" => $coord->id]) }}"
    >
      @csrf
      <div class="row">
        <p>Voi davvero eliminare <x-persona-nome :persona="$coord" /> dalla {{ $classe->tipo->nome }} ?</p>
      </div>
    </form>
  </x-slot:body>
  <x-slot:footer>
    <button
      class="btn btn-danger btn-sm"
      form="formRimuoviCoordinatore{{ $coord->id }}"
    >
      Elimina
    </button>
  </x-slot:footer>
</x-modal>
