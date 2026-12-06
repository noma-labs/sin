@extends("scuola.index")

@section("title", "Studenti")

@section("content")
  {{-- who was alunno in a classe or made an elaborato: only the data of the scuola, each leading to their scheda studente --}}
  <div class="scuola-anni">
    <header
      class="d-flex flex-wrap justify-content-between align-items-end gap-3 mt-3 mb-3"
    >
      <div>
        <h1 class="h3 mb-1">Studenti</h1>
        <p class="text-body-secondary mb-0">
          {{ trans_choice("{1} :count studente|[0,*] :count studenti", $studenti->total(), ["count" => $studenti->total()]) }}
          @if (array_filter($filtri))
            con i filtri scelti
          @endif
        </p>
      </div>
    </header>

    <form
      method="GET"
      action="{{ route("scuola.studenti.index") }}"
      class="d-flex flex-wrap align-items-center gap-2 pb-3 mb-3 border-bottom"
      role="search"
    >
      <label for="q" class="visually-hidden">Cerca studente</label>
      <input
        id="q"
        name="q"
        type="search"
        class="form-control w-auto flex-grow-1"
        style="min-width: 14rem"
        value="{{ $filtri["q"] }}"
        placeholder="Cerca per nome, cognome o nominativo"
      />

      <label for="ciclo" class="visually-hidden">Ciclo</label>
      <select
        id="ciclo"
        name="ciclo"
        class="form-select w-auto"
        onchange="this.form.submit()"
      >
        <option value="">Tutti i cicli</option>
        @foreach ($cicli as $chiaveCiclo => $nomeCiclo)
          <option
            value="{{ $chiaveCiclo }}"
            @selected($filtri["ciclo"] === $chiaveCiclo)
          >
            {{ $nomeCiclo }}
          </option>
        @endforeach
      </select>

      <label for="anno" class="visually-hidden">Anno scolastico</label>
      <select
        id="anno"
        name="anno"
        class="form-select w-auto"
        onchange="this.form.submit()"
      >
        <option value="">Tutti gli anni</option>
        @foreach ($anni as $anno)
          <option
            value="{{ $anno->id }}"
            @selected($filtri["anno"] === $anno->id)
          >
            {{ $anno->scolastico }}
          </option>
        @endforeach
      </select>

      <label for="stato" class="visually-hidden">Attuali o passati</label>
      <select
        id="stato"
        name="stato"
        class="form-select w-auto"
        onchange="this.form.submit()"
      >
        <option value="">Attuali e passati</option>
        <option value="attuali" @selected($filtri["stato"] === "attuali")>
          Attuali{{ $ultimoAnno ? " (" . $ultimoAnno->scolastico . ")" : "" }}
        </option>
        <option value="passati" @selected($filtri["stato"] === "passati")>
          Passati
        </option>
      </select>

      <div class="form-check mb-0">
        <input
          class="form-check-input"
          type="checkbox"
          id="elaborati"
          name="elaborati"
          value="1"
          onchange="this.form.submit()"
          @checked($filtri["elaborati"])
        />
        <label class="form-check-label" for="elaborati">Con elaborati</label>
      </div>

      <button type="submit" class="btn btn-outline-secondary">Cerca</button>
      @if (array_filter($filtri))
        <a class="btn btn-link" href="{{ route("scuola.studenti.index") }}">
          Azzera
        </a>
      @endif
    </form>

    @if ($studenti->isEmpty())
      <p class="text-body-secondary">Nessuno studente trovato.</p>
    @else
      <div class="card">
        <div class="table-responsive">
          <table class="table table-hover align-middle mb-0">
            <thead>
              <tr>
                <th scope="col" class="ps-3">Nome</th>
                <th scope="col">Nato</th>
                <th scope="col">Anni scolastici</th>
                <th scope="col">Ultima classe</th>
                <th scope="col" class="text-end pe-3">Elaborati</th>
              </tr>
            </thead>
            <tbody>
              @foreach ($studenti as $studente)
                <tr>
                  <td class="ps-3">
                    <div class="d-flex align-items-center gap-2">
                      <x-persona-avatar :persona="$studente" size="sm" />
                      <a
                        href="{{ route("scuola.student.classes.show", $studente->id) }}"
                        class="fw-semibold"
                      >
                        <x-persona-nome :persona="$studente" />
                      </a>
                    </div>
                  </td>
                  <td class="text-body-secondary text-nowrap">
                    @if ($studente->data_nascita)
                      {{ Illuminate\Support\Facades\Date::parse($studente->data_nascita)->year }}
                    @endif
                  </td>
                  <td class="text-nowrap">
                    @if ($studente->primo_anno)
                      {{ $studente->primo_anno }}
                      @if ($studente->ultimo_anno !== $studente->primo_anno)
                        – {{ $studente->ultimo_anno }}
                      @endif
                    @else
                      <span class="text-body-secondary">Nessuna classe</span>
                    @endif
                  </td>
                  <td>
                    {{ $studente->ultima_classe }}
                    @if ($ultimoAnno && $studente->ultimo_anno === $ultimoAnno->scolastico)
                      <span class="badge text-bg-success fw-normal ms-1">
                        In corso
                      </span>
                    @endif
                  </td>
                  <td
                    class="text-end pe-3 {{ $studente->numero_elaborati ? "" : "text-body-tertiary" }}"
                  >
                    {{ $studente->numero_elaborati ?: "–" }}
                  </td>
                </tr>
              @endforeach
            </tbody>
          </table>
        </div>
      </div>
      <div class="mt-3">{{ $studenti->links() }}</div>
    @endif
  </div>
@endsection
