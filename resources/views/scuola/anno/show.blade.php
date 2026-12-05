@extends("scuola.index")

@section("title", "Anno scolastico " . $anno->scolastico)

@section("content")
  <div class="scuola-anni">
    <nav aria-label="breadcrumb">
      <ol class="breadcrumb small mb-2">
        <li class="breadcrumb-item">
          <a href="{{ route("scuola.summary") }}">Anni scolastici</a>
        </li>
        <li class="breadcrumb-item active" aria-current="page">
          {{ $anno->scolastico }}
        </li>
      </ol>
    </nav>

    <header
      class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4"
    >
      <div>
        <h1 class="h3 mb-1">Anno scolastico {{ $anno->scolastico }}</h1>
        <p
          class="text-body-secondary mb-0 d-flex flex-wrap align-items-center column-gap-3 row-gap-1"
        >
          <span>
            <strong class="text-body">{{ $totaleAlunni }}</strong>
            alunni in {{ $totaleClassi }} classi
            @if ($alunniARoma->isNotEmpty())
              · {{ $alunniARoma->count() }} a Roma
            @endif
          </span>
          @if ($anno->data_inizio)
            <span>
              Inizio {{ Carbon::parse($anno->data_inizio)->format("d/m/Y") }}
            </span>
          @endif

          <span class="d-inline-flex align-items-center gap-1">
            Responsabile
            @if ($anno->responsabile)
              <x-persona-avatar :persona="$anno->responsabile" size="xs" />
              @include("scuola.templates.student", ["persona" => $anno->responsabile])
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
              <button
                class="dropdown-item"
                type="button"
                data-bs-toggle="modal"
                data-bs-target="#modalNoteAnno"
              >
                Modifica note
              </button>
            </li>
            <li>
              <a
                class="dropdown-item"
                href="{{ route("scuola.anno.stampa", $anno->id) }}"
              >
                Stampa elenco
              </a>
            </li>
            <li>
              <button
                class="dropdown-item"
                type="button"
                data-bs-toggle="modal"
                data-bs-target="#modalClonaAnno"
              >
                Clona nel {{ $anno->nextAnnoScolasticoString() }}
              </button>
            </li>
          </ul>
        </div>
        @include("scuola.templates.aggiungiClasse", ["anno" => $anno, "tipi" => $tipiDisponibili, "buttonTitle" => "Aggiungi classe", "buttonStyle" => "btn-primary"])
      </div>
    </header>

    @include("scuola.templates.aggiungiNoteAnno", ["anno" => $anno, "buttonTitle" => "", "modalId" => "modalNoteAnno"])
    @include("scuola.templates.cloneAnnoDaPrecedente", ["anno" => $anno, "buttonTitle" => "", "modalId" => "modalClonaAnno"])

    @if ($anno->descrizione)
      <p class="scuola-anni-note mb-4">{{ $anno->descrizione }}</p>
    @endif

    @foreach ($cicli as $chiaveCiclo => $nomeCiclo)
      @php
        $classiDelCiclo = $classiPerCiclo->get($chiaveCiclo, collect());
        $alunniDelCiclo = $classiDelCiclo->sum(fn ($classe) => $classe->alunni->count());
      @endphp

      <section id="ciclo-{{ $chiaveCiclo }}" class="mb-4">
        <div
          class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2"
        >
          <h2 class="h5 mb-0">
            {{ $nomeCiclo }}
            <span class="fs-6 fw-normal text-body-secondary ms-1">
              {{ trans_choice("{1} :count classe|[0,*] :count classi", $classiDelCiclo->count(), ["count" => $classiDelCiclo->count()]) }} · {{ trans_choice("{1} :count alunno|[0,*] :count alunni", $alunniDelCiclo, ["count" => $alunniDelCiclo]) }}
            </span>
          </h2>
          @if ($tipiPerCiclo->has($chiaveCiclo))
            @include("scuola.templates.aggiungiClasse", ["anno" => $anno, "tipi" => $tipiPerCiclo->get($chiaveCiclo), "formId" => "addClasse-" . $chiaveCiclo, "buttonTitle" => "+ Classe", "buttonStyle" => "btn-sm btn-link text-decoration-none"])
          @endif
        </div>

        @if ($classiDelCiclo->isEmpty())
          <p class="text-body-secondary small mb-0">Nessuna classe in {{ Str::lower($nomeCiclo) }}.</p>
        @else
          <ul class="list-group scuola-anni-classi">
            @foreach ($classiDelCiclo as $classe)
              <li class="list-group-item scuola-anni-classe">
                <div class="scuola-anni-classe-nome">
                  <a
                    class="fw-semibold link-body-emphasis"
                    href="{{ route("scuola.classi.show", $classe->id) }}"
                  >
                    {{ $classe->tipo->nome }}
                  </a>
                  <div class="small text-body-secondary">
                    {{ trans_choice("{1} :count alunno|[0,*] :count alunni", $classe->alunni->count(), ["count" => $classe->alunni->count()]) }}
                  </div>
                </div>

                <div class="scuola-anni-coordinatori">
                  <h3 class="scuola-anni-etichetta">Coordinatori</h3>
                  @forelse ($classe->coordinatori as $coordinatore)
                    <div class="scuola-anni-persona">
                      <x-persona-avatar :persona="$coordinatore" size="sm" />
                      <div class="min-w-0">
                        @include("scuola.templates.student", ["persona" => $coordinatore])
                        @if ($coordinatore->pivot->tipo)
                          <div class="small text-body-secondary">
                            {{ ucfirst($coordinatore->pivot->tipo) }}
                          </div>
                        @endif
                      </div>
                    </div>
                  @empty
                    <p class="small text-warning-emphasis mb-0">Nessun coordinatore</p>
                  @endforelse
                </div>

                <div class="scuola-anni-alunni-blocco">
                  <h3 class="scuola-anni-etichetta">Alunni</h3>
                  @if ($classe->alunni->isEmpty())
                    <p class="small text-body-secondary mb-0">Nessun alunno</p>
                  @else
                    <ul class="list-unstyled mb-0 scuola-anni-alunni">
                      @foreach ($classe->alunni->take($alunniNellaCard) as $alunno)
                        <li class="scuola-anni-persona">
                          <x-persona-avatar :persona="$alunno" size="sm" />
                          <div class="min-w-0">
                            @include("scuola.templates.student", ["persona" => $alunno, "scheda" => true])
                            <div class="small text-body-secondary">
                              @if ($alunno->data_nascita)
                                {{ Carbon::parse($alunno->data_nascita)->year }}
                              @endif
                              @if ($alunniARoma->contains($alunno->id))
                                <span class="badge text-bg-warning">Roma</span>
                              @endif
                            </div>
                          </div>
                        </li>
                      @endforeach
                      @if ($classe->alunni->count() > $alunniNellaCard)
                        @php($altriAlunni = $classe->alunni->count() - $alunniNellaCard)
                        <li class="scuola-anni-persona">
                          <a
                            href="{{ route("scuola.classi.show", $classe->id) }}"
                          >
                            {{ trans_choice("{1} + :count altro alunno|[2,*] + :count altri alunni", $altriAlunni, ["count" => $altriAlunni]) }}
                          </a>
                        </li>
                      @endif
                    </ul>
                  @endif
                </div>

                <div class="dropdown">
                  <button
                    class="btn btn-sm btn-link link-secondary"
                    type="button"
                    data-bs-toggle="dropdown"
                    aria-expanded="false"
                    aria-label="Azioni per {{ $classe->tipo->nome }}"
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
                        href="{{ route("scuola.classi.show", $classe->id) }}"
                      >
                        Apri classe
                      </a>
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
                        data-bs-target="#modalEliminaClasse{{ $classe->id }}"
                      >
                        Elimina classe
                      </button>
                    </li>
                  </ul>
                </div>
                @include("scuola.templates.eliminaClasse", ["classe" => $classe, "buttonTitle" => "", "modalId" => "modalEliminaClasse" . $classe->id])
              </li>
            @endforeach
          </ul>
        @endif
      </section>
    @endforeach
  </div>
@endsection
