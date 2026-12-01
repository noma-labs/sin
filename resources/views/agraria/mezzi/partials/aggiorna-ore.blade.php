<x-modal
  modal-id="aggiorna-ore"
  modal-title="Aggiorna ore di {{ $mezzo->nome }}"
  button-title="Aggiorna ore"
  button-style="btn-outline-primary btn-sm"
>
  <x-slot:body>
    <form
      id="form-aggiorna-ore"
      method="POST"
      action="{{ route("agraria.vehicle.hour.update", ["id" => $mezzo->id]) }}"
    >
      @csrf
      @method("PUT")
      @php($ultimoAggiornamento = $mezzo->ultimoAggiornamentoOre())
      <p class="mb-2">
        Ore attuali:
        <strong>{{ number_format($mezzo->tot_ore, 0, ",", ".") }} ore</strong>
        <br />
        <small class="text-muted">
          @if ($ultimoAggiornamento)
            Ultimo aggiornamento: {{ $ultimoAggiornamento->format("d/m/Y") }}
          @else
            Ore mai aggiornate
          @endif
        </small>
      </p>
      <label class="form-label" for="ore">Nuove ore</label>
      <input
        type="number"
        class="form-control @error("ore") is-invalid @enderror"
        id="ore"
        name="ore"
        min="{{ $manutenzioneOreMax?->ore ?? 0 }}"
        value="{{ old("ore", $mezzo->tot_ore) }}"
        required
      />
      @error("ore")
        <div class="invalid-feedback">{{ $message }}</div>
      @enderror
      <div class="form-text">
        La lettura del contaore viene registrata con la data di oggi. Se il
        mezzo non ha lavorato, salva le stesse ore per segnare il controllo.
        @if ($manutenzioneOreMax)
          <br />
          Ultima manutenzione a {{ $manutenzioneOreMax->ore }} ore il
          {{ \Illuminate\Support\Facades\Date::parse($manutenzioneOreMax->data)->format("d/m/Y") }}:
          le ore non possono essere minori.
          <a
            href="{{ route("agraria.maintenanace.edit", $manutenzioneOreMax->id) }}"
          >
            Correggi la manutenzione
          </a>
        @endif
      </div>
    </form>
  </x-slot:body>
  <x-slot:footer>
    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
      Annulla
    </button>
    <button type="submit" form="form-aggiorna-ore" class="btn btn-primary">
      Salva
    </button>
  </x-slot:footer>
</x-modal>
