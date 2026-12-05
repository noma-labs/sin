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

    <div
      class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4"
    >
      <div>
        <h1 class="h3 mb-1">{{ $classe->tipo->nome }}</h1>
        <p class="text-body-secondary mb-0">
          {{ $ciclo }} ·
          <a href="{{ route("scuola.anno.show", $anno->id) }}">
            A.S. {{ $anno->scolastico }}
          </a>
        </p>
      </div>
      <div class="d-flex flex-wrap gap-2">
        @include("scuola.templates.modificaTipoClasse", ["classe" => $classe, "buttonTitle" => "Cambia classe", "buttonStyle" => "btn-outline-secondary"])
        <a
          class="btn btn-outline-secondary"
          href="{{ route("scuola.classi.elaborato.create", $classe->id) }}"
        >
          + Elaborato
        </a>
        @include("scuola.templates.eliminaClasse", ["classe" => $classe, "buttonStyle" => "btn-outline-danger"])
      </div>
    </div>

    <section class="card mb-4">
      <div class="card-body">
        <div class="d-flex justify-content-between align-items-center gap-2">
          <span class="small text-body-secondary">Note</span>
          @include("scuola.templates.aggiungiNoteClasse", ["classe" => $classe, "buttonTitle" => "Modifica", "buttonStyle" => "btn-sm btn-outline-secondary"])
        </div>
        <div class="mt-1">{{ $classe->note ?: "—" }}</div>
      </div>
    </section>

    <div class="row g-4 align-items-start">
      <div class="col-lg-8">
        <section class="card">
          <div
            class="card-header bg-body d-flex justify-content-between align-items-center gap-2"
          >
            <h2 class="h6 mb-0">
              Alunni
              <span class="fw-normal text-body-secondary ms-1">
                {{ $classe->alunni->count() }}
              </span>
            </h2>
            @include("scuola.templates.aggiungiAlunno", ["classe" => $classe, "buttonTitle" => "+ Aggiungi alunni", "buttonStyle" => "btn-sm btn-primary"])
          </div>
          @if ($classe->alunni->isEmpty())
            <p class="card-body text-body-secondary mb-0">Nessun alunno</p>
          @else
            <div class="table-responsive">
              <table class="table align-middle mb-0">
                <thead class="table-light">
                  <tr>
                    <th scope="col" class="ps-3">Nome</th>
                    <th scope="col">Nato</th>
                    <th scope="col">In classe dal</th>
                    <th scope="col" class="pe-3">
                      <span class="visually-hidden">Azioni</span>
                    </th>
                  </tr>
                </thead>
                <tbody>
                  @foreach ($classe->alunni as $alunno)
                    <tr>
                      <td class="ps-3">
                        <div class="d-flex align-items-center gap-2">
                          <x-persona-avatar :persona="$alunno" size="sm" />
                          <span class="fw-semibold">
                            @include("scuola.templates.student", ["persona" => $alunno])
                          </span>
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
                      <td class="text-end text-nowrap pe-3">
                        <a
                          class="btn btn-sm btn-link"
                          href="{{ route("scuola.student.classes.show", $alunno->id) }}"
                        >
                          Classi
                        </a>
                        @include("scuola.templates.rimuoviAlunno", ["classe" => $classe, "alunno" => $alunno, "buttonStyle" => "btn-sm btn-outline-danger border-0"])
                      </td>
                    </tr>
                  @endforeach
                </tbody>
              </table>
            </div>
          @endif
        </section>
      </div>

      <div class="col-lg-4">
        <section class="card">
          <div
            class="card-header bg-body d-flex justify-content-between align-items-center gap-2"
          >
            <h2 class="h6 mb-0">
              Coordinatori
              <span class="fw-normal text-body-secondary ms-1">
                {{ $classe->coordinatori->count() }}
              </span>
            </h2>
            @include("scuola.templates.aggiungiCoordinatore", ["classe" => $classe, "buttonTitle" => "+ Aggiungi", "buttonStyle" => "btn-sm btn-outline-secondary"])
          </div>
          <ul class="list-group list-group-flush">
            @forelse ($classe->coordinatori as $coord)
              <li class="list-group-item d-flex align-items-center gap-2">
                <x-persona-avatar :persona="$coord" size="sm" />
                <div class="flex-grow-1 min-w-0">
                  <div class="fw-semibold">
                    @include("scuola.templates.student", ["persona" => $coord])
                  </div>
                  <div class="small text-body-secondary">
                    {{ ucfirst($coord->pivot->tipo) }}
                    @if ($coord->pivot->data_inizio)
                      · dal
                      {{ Carbon::parse($coord->pivot->data_inizio)->format("d/m/Y") }}
                    @endif
                  </div>
                </div>
                @include("scuola.templates.rimuoviCoordinatore", ["classe" => $classe, "coord" => $coord, "buttonStyle" => "btn-sm btn-outline-danger border-0"])
              </li>
            @empty
              <li class="list-group-item text-body-secondary">
                Nessun coordinatore
              </li>
            @endforelse
          </ul>
        </section>
      </div>
    </div>
  </div>
@endsection
