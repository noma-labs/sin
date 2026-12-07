<div class="row g-4">
  <div class="col-lg-4 d-flex flex-column gap-3">
    <div class="card">
      <div class="card-header fw-semibold">Aggiungi da una classe</div>
      <div class="card-body">
        <label for="anno" class="form-label">Anno scolastico</label>
        <select id="anno" class="form-select mb-3" wire:model.live="annoId">
          @foreach ($anni as $anno)
            <option value="{{ $anno->id }}" wire:key="anno-{{ $anno->id }}">
              {{ $anno->scolastico }}
            </option>
          @endforeach
        </select>

        @forelse ($classi as $classe)
          <div
            class="form-check"
            wire:key="studenti-classe-{{ $classe["id"] }}"
          >
            <input
              class="form-check-input"
              type="checkbox"
              id="studenti-classe-{{ $classe["id"] }}"
              value="{{ $classe["id"] }}"
              wire:model.live="classiScelte"
            />
            <label
              class="form-check-label"
              for="studenti-classe-{{ $classe["id"] }}"
            >
              {{ $classe["nome"] }}
              <span class="text-body-secondary small">
                ({{ $classe["studenti"] }})
              </span>
            </label>
          </div>
        @empty
          <p class="text-body-secondary mb-0">Nessuna classe in questo anno scolastico.</p>
        @endforelse

        @if ($classi->isNotEmpty())
          <button
            type="button"
            class="btn btn-outline-primary btn-sm mt-3"
            wire:click="aggiungiClassi"
            @disabled($classiScelte === [])
          >
            Aggiungi gli studenti delle classi scelte
          </button>
        @endif
      </div>
    </div>

    <div class="card">
      <div class="card-header fw-semibold">Aggiungi una persona</div>
      <div class="card-body">
        <label for="cerca" class="form-label visually-hidden">
          Cerca per nome
        </label>
        <input
          id="cerca"
          type="search"
          class="form-control"
          placeholder="Cerca per nome (almeno 3 lettere)"
          autocomplete="off"
          wire:model.live.debounce.300ms="cerca"
        />
        @if ($risultati->isNotEmpty())
          <div class="list-group mt-2">
            @foreach ($risultati as $persona)
              <button
                type="button"
                class="list-group-item list-group-item-action d-flex justify-content-between align-items-center"
                wire:key="risultato-{{ $persona->id }}"
                wire:click="aggiungi({{ $persona->id }})"
              >
                <span>
                  <x-persona-avatar
                    :persona="$persona"
                    size="xs"
                    class="me-1"
                  />
                  <x-persona-nome :persona="$persona" />
                  @if ($persona->data_nascita)
                    <span class="text-body-secondary small">
                      {{ Illuminate\Support\Facades\Date::parse($persona->data_nascita)->year }}
                    </span>
                  @endif
                </span>
                <span class="small text-primary">Aggiungi</span>
              </button>
            @endforeach
          </div>
        @elseif (mb_strlen(mb_trim($cerca)) >= 3)
          <p class="text-body-secondary small mt-2 mb-0">Nessuna persona.</p>
        @endif
      </div>
    </div>
  </div>

  <div class="col-lg-8">
    <form
      method="POST"
      action="{{ route("scuola.elaborati.students.store", $elaboratoId) }}"
      class="card"
    >
      @csrf
      <div
        class="card-header fw-semibold d-flex justify-content-between align-items-center"
      >
        Studenti ({{ $righe->count() }})
        <div class="d-flex align-items-center gap-2">
          @if ($nuovi !== [] || $rimossi->isNotEmpty())
            <span class="small fw-normal text-body-secondary">
              @if ($nuovi !== [])
                +{{ count($nuovi) }}
                {{ count($nuovi) === 1 ? "nuovo" : "nuovi" }}
              @endif

              @if ($nuovi !== [] && $rimossi->isNotEmpty())
                ·
              @endif

              @if ($rimossi->isNotEmpty())
                {{ $rimossi->count() }}
                {{ $rimossi->count() === 1 ? "rimosso" : "rimossi" }}
              @endif
            </span>
          @endif
          {{-- the studenti stay in the list as removed, with Rimetti, until Salva --}}
          <button
            type="button"
            class="btn btn-sm btn-outline-danger py-0"
            wire:click="rimuoviTutti"
            @disabled($righe->isEmpty())
          >
            Togli tutti
          </button>
        </div>
      </div>

      @if ($righe->isEmpty() && $rimossi->isEmpty())
        <div class="card-body text-body-secondary">
          Nessuno studente: aggiungili da una classe o cercali per nome.
        </div>
      @else
        <ul class="list-group list-group-flush">
          @foreach ($righe as $persona)
            <li
              class="list-group-item d-flex align-items-center gap-2"
              wire:key="studente-{{ $persona->id }}"
            >
              <input
                type="hidden"
                name="students[]"
                value="{{ $persona->id }}"
              />
              <x-persona-avatar :persona="$persona" size="sm" />
              <span class="flex-grow-1">
                <x-persona-nome :persona="$persona" />
                @if ($classeDi->has($persona->id))
                  <span class="text-body-secondary small">
                    {{ $classeDi[$persona->id] }}
                  </span>
                @endif
              </span>
              @if (in_array($persona->id, $nuovi, true))
                <span class="badge text-bg-success">nuovo</span>
              @endif

              <button
                type="button"
                class="btn btn-sm btn-outline-danger py-0"
                wire:click="rimuovi({{ $persona->id }})"
                title="Togli {{ App\View\Components\PersonaNome::nomeCognome($persona) }} dagli studenti"
              >
                Togli
              </button>
            </li>
          @endforeach

          @foreach ($rimossi as $persona)
            <li
              class="list-group-item d-flex align-items-center gap-2 text-body-secondary"
              wire:key="rimosso-{{ $persona->id }}"
            >
              <span class="flex-grow-1 text-decoration-line-through">
                <x-persona-avatar :persona="$persona" size="xs" class="me-1" />
                <x-persona-nome :persona="$persona" />
              </span>
              <span class="badge text-bg-secondary">rimosso</span>
              <button
                type="button"
                class="btn btn-sm btn-outline-secondary py-0"
                wire:click="aggiungi({{ $persona->id }})"
              >
                Rimetti
              </button>
            </li>
          @endforeach
        </ul>
      @endif

      <div
        class="card-footer sticky-bottom bg-body-tertiary d-flex justify-content-end gap-2"
      >
        {{-- in the window of the elaborato page it also closes it --}}
        <button
          type="button"
          class="btn btn-secondary"
          wire:click="annulla"
          data-bs-dismiss="modal"
        >
          Annulla
        </button>
        <button
          type="submit"
          class="btn btn-success"
          @disabled($nuovi === [] && $rimossi->isEmpty())
        >
          Salva
        </button>
      </div>
    </form>
  </div>
</div>
