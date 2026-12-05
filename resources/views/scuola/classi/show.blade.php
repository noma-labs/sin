@extends("scuola.index")

@section("title", "Classe " . $classe->tipo->nome)

@section("content")
  <div class="scuola-anni">
    <nav aria-label="breadcrumb">
      <ol class="breadcrumb small mb-2">
        <li class="breadcrumb-item">
          <a href="{{ route("scuola.summary") }}">Anni scolastici</a>
        </li>
        <li class="breadcrumb-item">
          <a href="{{ route("scuola.anno.show", $anno->id) }}">
            {{ $anno->scolastico }}
          </a>
        </li>
        <li class="breadcrumb-item active" aria-current="page">
          {{ $classe->tipo->nome }}
        </li>
      </ol>
    </nav>

    <header
      class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4"
    >
      <div>
        <h1 class="h3 mb-1">{{ $classe->tipo->nome }}</h1>
        <p class="text-body-secondary mb-0">
          {{ $ciclo }} ·
          <a href="{{ route("scuola.anno.show", $anno->id) }}">
            A.S. {{ $anno->scolastico }}
          </a>
          · {{ trans_choice("{1} :count alunno|[0,*] :count alunni", $classe->alunni->count(), ["count" => $classe->alunni->count()]) }}
          @if ($alunniARoma->isNotEmpty())
            · {{ $alunniARoma->count() }} a Roma
          @endif
        </p>
      </div>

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
            <button
              class="dropdown-item"
              type="button"
              data-bs-toggle="modal"
              data-bs-target="#modalNoteClasse"
            >
              Modifica note
            </button>
          </li>
          <li>
            <button
              class="dropdown-item"
              type="button"
              data-bs-toggle="modal"
              data-bs-target="#modalTipoClasse"
            >
              Cambia classe
            </button>
          </li>
          <li>
            <a
              class="dropdown-item"
              href="{{ route("scuola.classi.elaborato.create", $classe->id) }}"
            >
              Aggiungi elaborato
            </a>
          </li>
          <li><hr class="dropdown-divider" /></li>
          <li>
            <button
              class="dropdown-item text-danger"
              type="button"
              data-bs-toggle="modal"
              data-bs-target="#modalEliminaClasse"
            >
              Elimina classe
            </button>
          </li>
        </ul>
      </div>
    </header>

    @include("scuola.templates.aggiungiNoteClasse", ["classe" => $classe, "buttonTitle" => "", "modalId" => "modalNoteClasse"])
    @include("scuola.templates.modificaTipoClasse", ["classe" => $classe, "buttonTitle" => "", "modalId" => "modalTipoClasse"])
    @include("scuola.templates.eliminaClasse", ["classe" => $classe, "buttonTitle" => "", "modalId" => "modalEliminaClasse"])

    @if ($classe->note)
      <p class="scuola-anni-note mb-4">{{ $classe->note }}</p>
    @endif

    <div class="row g-4 align-items-start">
      <div class="col-lg-8">
        <section>
          <div
            class="d-flex justify-content-between align-items-center gap-2 mb-2"
          >
            <h2 class="h5 mb-0">
              Alunni
              <span class="fs-6 fw-normal text-body-secondary ms-1">
                {{ $classe->alunni->count() }}
              </span>
            </h2>
            @include("scuola.templates.aggiungiAlunno", ["classe" => $classe, "buttonTitle" => "+ Aggiungi alunni", "buttonStyle" => "btn-sm btn-primary"])
          </div>
          @if ($classe->alunni->isEmpty())
            <p class="text-body-secondary">Nessun alunno</p>
          @else
            <div class="card">
              <div class="table-responsive">
                <table class="table align-middle mb-0">
                  <thead>
                    <tr>
                      <th
                        scope="col"
                        class="ps-3 fw-normal text-body-secondary small"
                      >
                        Nome
                      </th>
                      <th
                        scope="col"
                        class="fw-normal text-body-secondary small"
                      >
                        Nato
                      </th>
                      <th
                        scope="col"
                        class="fw-normal text-body-secondary small"
                      >
                        In classe dal
                      </th>
                      <th scope="col" class="pe-3">
                        <span class="visually-hidden">Azioni</span>
                      </th>
                    </tr>
                  </thead>
                  <tbody>
                    @foreach ($classe->alunni as $alunno)
                      <tr>
                        <td class="ps-3">
                          <div class="d-flex align-items-center gap-3">
                            <x-persona-avatar :persona="$alunno" size="md" />
                            @include("scuola.templates.student", ["persona" => $alunno, "scheda" => true])
                            @if ($alunniARoma->contains($alunno->id))
                              <span class="badge text-bg-warning">Roma</span>
                            @endif
                          </div>
                        </td>
                        <td class="text-body-secondary text-nowrap">
                          @if ($alunno->data_nascita)
                            {{ Carbon::parse($alunno->data_nascita)->year }}
                            ·
                            @diffHumans($alunno->data_nascita)
                          @endif
                        </td>
                        <td class="text-body-secondary">
                          @if ($alunno->pivot->data_inizio)
                            {{ Carbon::parse($alunno->pivot->data_inizio)->format("d/m/Y") }}
                          @endif
                        </td>
                        <td class="text-end pe-2">
                          <div class="dropdown">
                            <button
                              class="btn btn-sm btn-link link-secondary"
                              type="button"
                              data-bs-toggle="dropdown"
                              aria-expanded="false"
                              aria-label="Azioni per {{ $alunno->nominativo }}"
                            >
                              <svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                <circle cx="5" cy="12" r="2" />
                                <circle cx="12" cy="12" r="2" />
                                <circle cx="19" cy="12" r="2" />
                              </svg>
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end">
                              <li>
                                <a
                                  class="dropdown-item"
                                  href="{{ route("scuola.student.classes.show", $alunno->id) }}"
                                >
                                  Scheda studente
                                </a>
                              </li>
                              <li>
                                <button
                                  class="dropdown-item text-danger"
                                  type="button"
                                  data-bs-toggle="modal"
                                  data-bs-target="#modalRimuoviAlunno{{ $alunno->id }}"
                                >
                                  Rimuovi dalla classe
                                </button>
                              </li>
                            </ul>
                          </div>
                          @include("scuola.templates.rimuoviAlunno", ["classe" => $classe, "alunno" => $alunno, "buttonTitle" => "", "modalId" => "modalRimuoviAlunno" . $alunno->id])
                        </td>
                      </tr>
                    @endforeach
                  </tbody>
                </table>
              </div>
            </div>
          @endif
        </section>
      </div>

      <div class="col-lg-4">
        <section>
          <div
            class="d-flex justify-content-between align-items-center gap-2 mb-2"
          >
            <h2 class="h5 mb-0">
              Coordinatori
              <span class="fs-6 fw-normal text-body-secondary ms-1">
                {{ $classe->coordinatori->count() }}
              </span>
            </h2>
            @include("scuola.templates.aggiungiCoordinatore", ["classe" => $classe, "buttonTitle" => "+ Aggiungi", "buttonStyle" => "btn-sm btn-link text-decoration-none"])
          </div>
          @if ($classe->coordinatori->isEmpty())
            <p class="text-warning-emphasis">Nessun coordinatore</p>
          @else
            <ul class="list-group">
              @foreach ($classe->coordinatori as $coord)
                <li class="list-group-item d-flex align-items-center gap-3">
                  <x-persona-avatar :persona="$coord" size="md" />
                  <div class="flex-grow-1 min-w-0">
                    @include("scuola.templates.student", ["persona" => $coord])
                    <div class="small text-body-secondary">
                      {{ ucfirst($coord->pivot->tipo) }}
                      @if ($coord->pivot->data_inizio)
                        · dal
                        {{ Carbon::parse($coord->pivot->data_inizio)->format("d/m/Y") }}
                      @endif
                    </div>
                  </div>
                  @include("scuola.templates.rimuoviCoordinatore", ["classe" => $classe, "coord" => $coord, "buttonTitle" => "Rimuovi " . $coord->nominativo, "buttonIcon" => "elimina", "buttonStyle" => "btn-sm btn-link link-secondary"])
                </li>
              @endforeach
            </ul>
          @endif
        </section>
      </div>
    </div>
  </div>
@endsection
