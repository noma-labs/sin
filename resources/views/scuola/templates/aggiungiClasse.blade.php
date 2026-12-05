@php
  $formId ??= "addClasse";
  $tipi ??= App\Scuola\Models\ClasseTipo::orderBy("ord")->orderBy("nome")->get();
@endphp

<x-modal
  modal-title="Aggiungi Classe"
  :button-title="$buttonTitle ?? 'Aggiungi Classe'"
  :button-style="$buttonStyle ?? 'btn-primary my-2'"
>
  <x-slot:body>
    <form
      class="form"
      method="POST"
      id="{{ $formId }}"
      action="{{ route("scuola.anno.classe.aggiungi", ["id" => $anno->id]) }}"
    >
      @csrf
      <label for="{{ $formId }}Tipo" class="form-label">Tipo di classe</label>
      @if ($tipi->isEmpty())
        <p class="text-body-secondary mb-0">L'anno ha già tutte le classi di questo tipo.</p>
      @else
        <select class="form-select" name="tipo" id="{{ $formId }}Tipo">
          <option value="" selected>---scegli--</option>
          @foreach ($tipi as $t)
            <option value="{{ $t->id }}">
              {{ $t->nome }} ({{ $t->ciclo }})
            </option>
          @endforeach
        </select>
      @endif
    </form>
  </x-slot:body>
  <x-slot:footer>
    <button class="btn btn-primary" form="{{ $formId }}">Aggiungi</button>
  </x-slot:footer>
</x-modal>
