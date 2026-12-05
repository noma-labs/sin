@extends("scuola.index")

@section("title", "Anni scolastici")

@section("content")
  <div class="scuola-anni">
    <header
      class="d-flex flex-wrap justify-content-between align-items-center gap-3 mt-3 mb-4"
    >
      <h1 class="h3 mb-0">Anni scolastici</h1>
      @include("scuola.templates.aggiungiAnnoScolastico", ["buttonTitle" => "Aggiungi anno", "buttonStyle" => "btn-primary"])
    </header>

    @if ($annoCorrente)
      @php($alunniCorrente = $alunniPerCiclo->get($annoCorrente->id, collect()))
      <section class="card mb-4">
        <div class="card-body">
          <div
            class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-3"
          >
            <div>
              <h2 class="h5 mb-1">
                <a
                  class="link-body-emphasis"
                  href="{{ route("scuola.anno.show", $annoCorrente->id) }}"
                >
                  A.S. {{ $annoCorrente->scolastico }}
                </a>
                <span class="badge text-bg-success fw-normal ms-1 align-middle">
                  Ultimo
                </span>
              </h2>
              <p
                class="small text-body-secondary mb-0 d-flex flex-wrap align-items-center column-gap-3"
              >
                @if ($annoCorrente->data_inizio)
                  <span>
                    Inizio {{ Carbon::parse($annoCorrente->data_inizio)->format("d/m/Y") }}
                  </span>
                @endif

                <span class="d-inline-flex align-items-center gap-1">
                  Responsabile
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
              </p>
            </div>
            <div class="d-flex gap-2">
              <div class="dropdown">
                <button
                  class="btn btn-outline-secondary dropdown-toggle"
                  type="button"
                  data-bs-toggle="dropdown"
                  aria-expanded="false"
                >
                  Azioni
                </button>
                <ul class="dropdown-menu dropdown-menu-end">
                  <li>
                    <a
                      class="dropdown-item"
                      href="{{ route("scuola.anno.stampa", $annoCorrente->id) }}"
                    >
                      Stampa elenco
                    </a>
                  </li>
                  <li>
                    <button
                      class="dropdown-item"
                      type="button"
                      data-bs-toggle="modal"
                      data-bs-target="#modalEsportaElenchi"
                    >
                      Esporta elenchi (.doc)
                    </button>
                  </li>
                  <li>
                    <button
                      class="dropdown-item"
                      type="button"
                      data-bs-toggle="modal"
                      data-bs-target="#modalClonaAnno"
                    >
                      Clona nel {{ $annoCorrente->nextAnnoScolasticoString() }}
                    </button>
                  </li>
                </ul>
              </div>
              <a
                class="btn btn-primary"
                href="{{ route("scuola.anno.show", $annoCorrente->id) }}"
              >
                Apri anno
              </a>
            </div>
          </div>

          @include("scuola.templates.esportaElenchi", ["buttonTitle" => "", "modalId" => "modalEsportaElenchi"])
          @include("scuola.templates.cloneAnnoDaPrecedente", ["anno" => $annoCorrente, "buttonTitle" => "", "modalId" => "modalClonaAnno"])

          <dl class="scuola-anni-cicli mb-0">
            <div>
              <dt>Alunni</dt>
              <dd>
                {{ $alunniCorrente->sum() }}
                <span>in {{ $annoCorrente->classi_count }} classi</span>
              </dd>
            </div>
            @foreach ($cicli as $chiaveCiclo => $nomeCiclo)
              <div>
                <dt>{{ $nomeCiclo }}</dt>
                <dd>{{ $alunniCorrente->get($chiaveCiclo, 0) }}</dd>
              </div>
            @endforeach
          </dl>
        </div>
      </section>
    @endif

    <section>
      <div
        class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2"
      >
        <h2 class="h5 mb-0">
          Storico
          <span class="fs-6 fw-normal text-body-secondary ms-1">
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
            <a class="btn btn-sm btn-link" href="{{ route("scuola.summary") }}">
              Tutti
            </a>
          @endif
        </form>
      </div>
      <div class="card">
        <div class="table-responsive">
          <table
            class="table table-hover align-middle mb-0 scuola-anni-storico"
          >
            <thead>
              <tr>
                <th scope="col" class="ps-3">Anno</th>
                <th scope="col">Inizio</th>
                @foreach ($cicli as $nomeCiclo)
                  <th scope="col" class="text-end">{{ $nomeCiclo }}</th>
                @endforeach

                <th scope="col" class="text-end">Totale</th>
                <th scope="col" class="text-end">Classi</th>
                <th scope="col" class="pe-3">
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
                    @php($alunniCiclo = $alunniAnno->get($chiaveCiclo, 0))
                    <td
                      class="text-end {{ $alunniCiclo === 0 ? "text-body-tertiary" : "" }}"
                    >
                      {{ $alunniCiclo === 0 ? "–" : $alunniCiclo }}
                    </td>
                  @endforeach

                  <td class="text-end fw-semibold">{{ $alunniAnno->sum() }}</td>
                  <td class="text-end text-body-secondary">
                    {{ $anno->classi_count }}
                  </td>
                  <td class="text-end pe-3">
                    <a
                      class="small"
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
      </div>
    </section>
  </div>
@endsection
