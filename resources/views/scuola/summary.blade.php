@extends("scuola.index")

@section("title", "Anni scolastici")

@section("content")
  <div class="scuola-anni">
    <div
      class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4"
    >
      <div>
        <h1 class="h3 mb-1">Anni scolastici</h1>
        <p class="text-body-secondary mb-0">Ogni anno raccoglie le classi di prescuola, elementari, medie, superiori e università.</p>
      </div>
      @include("scuola.templates.aggiungiAnnoScolastico")
    </div>

    @if ($annoCorrente)
      @php($alunniCorrente = $alunniPerCiclo->get($annoCorrente->id, collect()))
      <section class="card mb-4">
        <div class="card-body d-flex flex-column gap-3">
          <div
            class="d-flex flex-wrap justify-content-between align-items-center gap-2"
          >
            <div class="d-flex align-items-center gap-2">
              <span class="badge text-bg-success text-uppercase">Ultimo</span>
              <h2 class="h5 mb-0">A.S. {{ $annoCorrente->scolastico }}</h2>
            </div>
            <div class="d-flex flex-wrap gap-2">
              <a
                class="btn btn-outline-secondary"
                href="{{ route("scuola.anno.stampa", $annoCorrente->id) }}"
              >
                Stampa elenco
              </a>
              @include("scuola.templates.esportaElenchi")
              @include("scuola.templates.cloneAnnoDaPrecedente", ["anno" => $annoCorrente, "buttonTitle" => "Clona nel " . $annoCorrente->nextAnnoScolasticoString(), "buttonStyle" => "btn-outline-secondary"])
              <a
                class="btn btn-primary"
                href="{{ route("scuola.anno.show", $annoCorrente->id) }}"
              >
                Apri anno
              </a>
            </div>
          </div>

          <div class="scuola-anni-cicli">
            <div class="scuola-anni-ciclo bg-body-tertiary">
              <div class="small text-body-secondary">Studenti</div>
              <div class="fs-3 fw-semibold">{{ $alunniCorrente->sum() }}</div>
              <div class="small text-body-secondary">
                in {{ $annoCorrente->classi_count }} classi
              </div>
            </div>
            @foreach ($cicli as $chiaveCiclo => $nomeCiclo)
              <div class="scuola-anni-ciclo">
                <div class="small text-body-secondary">{{ $nomeCiclo }}</div>
                <div class="fs-3 fw-semibold">
                  {{ $alunniCorrente->get($chiaveCiclo, 0) }}
                </div>
              </div>
            @endforeach
          </div>

          <div
            class="d-flex flex-wrap align-items-center gap-4 small text-body-secondary"
          >
            <span class="d-inline-flex align-items-center gap-2">
              Responsabile:
              @if ($annoCorrente->responsabile)
                <x-persona-avatar
                  :persona="$annoCorrente->responsabile"
                  size="xs"
                />
                @include("scuola.templates.student", ["persona" => $annoCorrente->responsabile])
              @else
                non assegnato
              @endif
            </span>
            @if ($annoCorrente->data_inizio)
              <span>
                Inizio: {{ Carbon::parse($annoCorrente->data_inizio)->format("d/m/Y") }}
              </span>
            @endif
          </div>
        </div>
      </section>
    @endif

    <section class="card">
      <div class="card-header bg-body">
        <div
          class="d-flex flex-wrap justify-content-between align-items-center gap-2"
        >
          <h2 class="h6 mb-0">
            Storico
            <span class="fw-normal text-body-secondary ms-1">
              {{ $anni->count() }}
            </span>
          </h2>
          <form
            method="GET"
            action="{{ route("scuola.summary") }}"
            class="d-flex align-items-center gap-2"
            role="search"
          >
            <label for="cerca" class="visually-hidden">
              Cerca anno scolastico
            </label>
            <input
              id="cerca"
              name="cerca"
              type="search"
              class="form-control form-control-sm"
              style="width: 12rem"
              value="{{ $cerca }}"
              placeholder="Cerca anno, es. 1998"
              inputmode="numeric"
            />
            <button type="submit" class="btn btn-sm btn-outline-secondary">
              Cerca
            </button>
            @if ($cerca !== "")
              <a
                class="btn btn-sm btn-link"
                href="{{ route("scuola.summary") }}"
              >
                Tutti
              </a>
            @endif
          </form>
        </div>
      </div>
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
          <thead class="table-light">
            <tr>
              <th scope="col" class="ps-3">Anno</th>
              <th scope="col">Inizio</th>
              @foreach ($cicli as $nomeCiclo)
                <th scope="col" class="text-end">{{ $nomeCiclo }}</th>
              @endforeach

              <th scope="col" class="text-end">Totale</th>
              <th scope="col" class="text-end">Classi</th>
              <th scope="col" class="text-end pe-3">
                <span class="visually-hidden">Azioni</span>
              </th>
            </tr>
          </thead>
          <tbody>
            @forelse ($anni as $anno)
              @php($alunniAnno = $alunniPerCiclo->get($anno->id, collect()))
              <tr>
                <th scope="row" class="ps-3">
                  <a href="{{ route("scuola.anno.show", $anno->id) }}">
                    {{ $anno->scolastico }}
                  </a>
                </th>
                <td class="text-body-secondary">
                  @if ($anno->data_inizio)
                    {{ Carbon::parse($anno->data_inizio)->format("d/m/Y") }}
                  @endif
                </td>
                @foreach ($cicli as $chiaveCiclo => $nomeCiclo)
                  <td class="text-end">
                    {{ $alunniAnno->get($chiaveCiclo, 0) }}
                  </td>
                @endforeach

                <td class="text-end fw-semibold">{{ $alunniAnno->sum() }}</td>
                <td class="text-end text-body-secondary">
                  {{ $anno->classi_count }}
                </td>
                <td class="text-end pe-3">
                  <a
                    class="btn btn-sm btn-link"
                    href="{{ route("scuola.anno.stampa", $anno->id) }}"
                  >
                    Stampa
                  </a>
                </td>
              </tr>
            @empty
              <tr>
                <td colspan="10" class="text-center text-body-secondary py-4">
                  @if ($cerca !== "")
                    Nessun anno scolastico con «{{ $cerca }}»
                  @else
                    Nessun anno scolastico
                  @endif
                </td>
              </tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </section>
  </div>
@endsection
