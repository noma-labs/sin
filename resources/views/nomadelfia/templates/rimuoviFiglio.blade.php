{{--
  The removal of a figlio added by mistake to a famiglia. On the page of the famiglia the button is an icon; elsewhere
  (the percorso of the profile) it can be a text button with buttonTitle and an empty buttonIcon, and tornaIndietro
  brings back to that page after the removal.
--}}
<x-modal
  modal-title="Rimuovi dalla famiglia"
  :button-title="$buttonTitle ?? 'Rimuovi'"
  button-style="btn-sm btn-outline-danger"
  :button-icon="$buttonIcon ?? 'elimina'"
>
  <x-slot:body>
    <form
      method="POST"
      id="formRimuoviFiglio{{ $famiglia->id }}-{{ $figlio->id }}"
      action="{{ route("anagrafe.family.member.destroy", ["id" => $famiglia->id, "personaId" => $figlio->id]) }}"
    >
      @csrf
      @method("DELETE")
      @if ($tornaIndietro ?? false)
        <input type="hidden" name="torna_indietro" value="1" />
      @endif
      <p class="mb-2">Rimuovere {{ \App\View\Components\PersonaNome::testo($figlio) }} dalla famiglia {{ $famiglia->nome_famiglia }}?</p>
      <p class="text-body-secondary small mb-0">La famiglia non lo elencherà più, neanche tra i figli non più nel nucleo. Per un figlio che ha lasciato la famiglia usa invece Modifica e toglilo dal nucleo.</p>
    </form>
  </x-slot:body>
  <x-slot:footer>
    <button
      class="btn btn-danger"
      form="formRimuoviFiglio{{ $famiglia->id }}-{{ $figlio->id }}"
    >
      Rimuovi
    </button>
  </x-slot:footer>
</x-modal>
