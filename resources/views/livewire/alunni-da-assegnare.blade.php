<div
  class="alunni-da-assegnare"
  x-data="{ cerca: '', selezionati: 0 }"
  x-on:change="
    selezionati = $root.querySelectorAll('input[type=checkbox]:checked').length
  "
>
  @if ($totale === 0)
    <p class="text-body-secondary mb-0">Non ci sono persone da assegnare: tutte quelle dell'età della classe sono già in una classe dell'anno.</p>
  @else
    <div
      class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2"
    >
      <span class="small text-body-secondary">
        {{ trans_choice("{1} :count persona da assegnare|[2,*] :count persone da assegnare", $totale, ["count" => $totale]) }}
        <span x-show="selezionati > 0" x-cloak>
          · <strong class="text-body" x-text="selezionati"></strong>
          selezionate
        </span>
      </span>
      <label class="visually-hidden" for="cerca-alunni-{{ $classeId }}">
        Filtra per nome
      </label>
      <input
        id="cerca-alunni-{{ $classeId }}"
        type="search"
        class="form-control form-control-sm"
        style="max-width: 14rem"
        placeholder="Filtra per nome"
        x-model="cerca"
        x-on:keydown.enter.prevent
      />
    </div>

    <nav class="d-flex flex-wrap gap-1 mb-2" aria-label="Anni di nascita">
      @foreach ($perAnnoDiNascita as $anno => $righe)
        <a
          class="btn btn-sm btn-outline-secondary py-0"
          href="#da-assegnare-{{ $classeId }}-{{ Str::slug($anno) }}"
          wire:key="vai-{{ $anno }}"
        >
          {{ $anno }}
          <span class="text-body-secondary">{{ count($righe) }}</span>
        </a>
      @endforeach
    </nav>

    <div class="alunni-da-assegnare-elenco border rounded">
      @foreach ($perAnnoDiNascita as $anno => $righe)
        <section
          id="da-assegnare-{{ $classeId }}-{{ Str::slug($anno) }}"
          wire:key="anno-{{ $anno }}"
          x-show="
            cerca === '' ||
            [...$el.querySelectorAll('[data-nome]')].some((riga) =>
              riga.dataset.nome.includes(cerca.toLowerCase()),
            )
          "
        >
          <h3 class="alunni-da-assegnare-anno">
            {{ $anno }}
            <span class="fw-normal text-body-secondary">
              {{ count($righe) }}
            </span>
          </h3>
          <div class="alunni-da-assegnare-persone">
            @foreach ($righe as $riga)
              <label
                class="alunni-da-assegnare-persona"
                wire:key="persona-{{ $riga["persona"]->id }}"
                data-nome="{{ Str::lower($riga["nome"] . " " . $riga["famiglia"]) }}"
                x-show="
                  cerca === '' || $el.dataset.nome.includes(cerca.toLowerCase())
                "
              >
                <input
                  class="form-check-input mt-0"
                  type="checkbox"
                  name="alunno_id[]"
                  value="{{ $riga["persona"]->id }}"
                />
                <x-persona-avatar :persona="$riga['persona']" size="xs" />
                <span class="min-w-0">
                  {{ $riga["nome"] }}
                  @if ($riga["famiglia"])
                    <span class="d-block small text-body-secondary">
                      {{ $riga["famiglia"] }}
                    </span>
                  @endif
                </span>
              </label>
            @endforeach
          </div>
        </section>
      @endforeach
    </div>
  @endif
</div>
