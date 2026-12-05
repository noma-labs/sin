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

    <div
      class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4"
    >
      <h1 class="h3 mb-0">Anno scolastico {{ $anno->scolastico }}</h1>
      <div class="d-flex flex-wrap gap-2">
        @include("scuola.templates.aggiungiNoteAnno", ["anno" => $anno, "buttonTitle" => "Modifica note", "buttonStyle" => "btn-outline-secondary"])
        <a
          class="btn btn-outline-secondary"
          href="{{ route("scuola.anno.stampa", $anno->id) }}"
        >
          Stampa elenco
        </a>
        @include("scuola.templates.cloneAnnoDaPrecedente", ["anno" => $anno, "buttonTitle" => "Clona nel " . $anno->nextAnnoScolasticoString(), "buttonStyle" => "btn-outline-secondary"])
        @include("scuola.templates.aggiungiClasse", ["anno" => $anno, "tipi" => $tipiDisponibili, "buttonStyle" => "btn-primary"])
      </div>
    </div>

    <section class="card mb-4">
      <div class="card-body scuola-anni-info">
        <div>
          <div class="small text-body-secondary">Responsabile</div>
          <div class="d-flex align-items-center gap-2 mt-1">
            @if ($anno->responsabile)
              <x-persona-avatar :persona="$anno->responsabile" size="sm" />
              @include("scuola.templates.student", ["persona" => $anno->responsabile])
            @else
              <span class="text-body-secondary">Non assegnato</span>
            @endif
          </div>
        </div>
        <div>
          <div class="small text-body-secondary">Data inizio</div>
          <div class="mt-1">
            @if ($anno->data_inizio)
              {{ Carbon::parse($anno->data_inizio)->format("d/m/Y") }}
            @endif
          </div>
        </div>
        <div>
          <div class="small text-body-secondary">Studenti</div>
          <div class="mt-1">
            <strong>{{ $totaleAlunni }}</strong>
            in {{ $totaleClassi }} classi
            @if ($alunniARoma->isNotEmpty())
              · {{ $alunniARoma->count() }} a Roma
            @endif
          </div>
        </div>
        <div>
          <div class="small text-body-secondary">Note</div>
          <div class="mt-1">{{ $anno->descrizione ?: "—" }}</div>
        </div>
      </div>
    </section>

    <nav class="mb-4" aria-label="Cicli">
      <ul class="nav nav-pills gap-2">
        @foreach ($cicli as $chiaveCiclo => $nomeCiclo)
          <li class="nav-item">
            <a class="nav-link border bg-body" href="#ciclo-{{ $chiaveCiclo }}">
              {{ $nomeCiclo }}
              <span class="text-body-secondary ms-1">
                {{ $classiPerCiclo->get($chiaveCiclo, collect())->sum(fn ($classe) => $classe->alunni->count()) }}
              </span>
            </a>
          </li>
        @endforeach
      </ul>
    </nav>

    @foreach ($cicli as $chiaveCiclo => $nomeCiclo)
      @php
        $classiDelCiclo = $classiPerCiclo->get($chiaveCiclo, collect());
        $alunniDelCiclo = $classiDelCiclo->sum(fn ($classe) => $classe->alunni->count());
      @endphp

      <section id="ciclo-{{ $chiaveCiclo }}" class="scuola-anni-sezione mb-4">
        <div
          class="d-flex flex-wrap justify-content-between align-items-baseline gap-2 border-bottom pb-2 mb-3"
        >
          <h2 class="h5 mb-0">
            {{ $nomeCiclo }}
            <span class="fs-6 fw-normal text-body-secondary ms-1">
              {{ trans_choice("{1} :count classe|[0,*] :count classi", $classiDelCiclo->count(), ["count" => $classiDelCiclo->count()]) }} · {{ trans_choice("{1} :count alunno|[0,*] :count alunni", $alunniDelCiclo, ["count" => $alunniDelCiclo]) }}
            </span>
          </h2>
          @if ($tipiPerCiclo->has($chiaveCiclo))
            @include("scuola.templates.aggiungiClasse", ["anno" => $anno, "tipi" => $tipiPerCiclo->get($chiaveCiclo), "formId" => "addClasse-" . $chiaveCiclo, "buttonTitle" => "+ Classe di " . Str::lower($nomeCiclo), "buttonStyle" => "btn-sm btn-outline-secondary"])
          @endif
        </div>

        @if ($classiDelCiclo->isEmpty())
          <p class="text-body-secondary">Nessuna classe in {{ Str::lower($nomeCiclo) }}.</p>
        @else
          <div class="scuola-anni-classi">
            @foreach ($classiDelCiclo as $classe)
              <article class="card">
                <div
                  class="px-3 pt-2 pb-1 d-flex justify-content-between align-items-baseline gap-2"
                >
                  <h3 class="h6 mb-0">
                    <a
                      class="link-body-emphasis"
                      href="{{ route("scuola.classi.show", $classe->id) }}"
                    >
                      {{ $classe->tipo->nome }}
                    </a>
                  </h3>
                  <span class="small text-body-secondary text-nowrap">
                    {{ trans_choice("{1} :count alunno|[0,*] :count alunni", $classe->alunni->count(), ["count" => $classe->alunni->count()]) }}
                  </span>
                </div>
                <div class="px-3 pb-2 small text-body-secondary">
                  @forelse ($classe->coordinatori as $coordinatore)
                    <div class="d-flex align-items-center gap-2">
                      <x-persona-avatar :persona="$coordinatore" size="xs" />
                      @include("scuola.templates.student", ["persona" => $coordinatore])
                    </div>
                  @empty
                    <span class="badge text-bg-warning fw-normal">
                      Nessun coordinatore
                    </span>
                  @endforelse
                </div>
                <ul
                  class="list-unstyled border-top mb-0 px-3 py-2 d-flex flex-column gap-1 small"
                >
                  @forelse ($classe->alunni->take($alunniNellaCard) as $alunno)
                    <li class="d-flex align-items-center gap-2">
                      <x-persona-avatar :persona="$alunno" size="xs" />
                      @include("scuola.templates.student", ["persona" => $alunno])
                      @if ($alunno->data_nascita)
                        <span class="text-body-secondary">
                          {{ Carbon::parse($alunno->data_nascita)->year }}
                        </span>
                      @endif
                      @if ($alunniARoma->contains($alunno->id))
                        <span class="badge text-bg-warning">Roma</span>
                      @endif
                    </li>
                  @empty
                    <li class="text-danger">Nessun alunno</li>
                  @endforelse
                  @if ($classe->alunni->count() > $alunniNellaCard)
                    @php($altriAlunni = $classe->alunni->count() - $alunniNellaCard)
                    <li>
                      <a href="{{ route("scuola.classi.show", $classe->id) }}">
                        {{ trans_choice("{1} + :count altro alunno|[2,*] + :count altri alunni", $altriAlunni, ["count" => $altriAlunni]) }}
                      </a>
                    </li>
                  @endif
                </ul>
                <div
                  class="card-footer bg-body px-2 py-1 d-flex align-items-center gap-1"
                >
                  <a
                    class="btn btn-sm btn-outline-secondary"
                    href="{{ route("scuola.classi.show", $classe->id) }}"
                  >
                    Apri
                  </a>
                  <a
                    class="btn btn-sm btn-outline-secondary"
                    href="{{ route("scuola.classi.elaborato.create", $classe->id) }}"
                  >
                    + Elaborato
                  </a>
                  <div class="ms-auto">
                    @include("scuola.templates.eliminaClasse", ["classe" => $classe, "buttonIcon" => "elimina", "buttonStyle" => "btn-sm btn-outline-danger border-0"])
                  </div>
                </div>
              </article>
            @endforeach
          </div>
        @endif
      </section>
    @endforeach
  </div>
@endsection
