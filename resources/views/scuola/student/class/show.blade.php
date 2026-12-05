@extends("scuola.index")

@section("title", "Studente " . App\View\Components\PersonaNome::testo($student))

@section("content")
  {{-- only the data of the scuola: the profile, with the rest of the persona, only for who can see the persone --}}
  <div class="scuola-anni">
    <nav aria-label="breadcrumb">
      <ol class="breadcrumb small mb-2">
        <li class="breadcrumb-item">
          <a href="{{ route("scuola.summary") }}">Anni scolastici</a>
        </li>
        <li class="breadcrumb-item active" aria-current="page">
          Scheda studente
        </li>
      </ol>
    </nav>

    <header
      class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4"
    >
      <div class="d-flex align-items-center gap-3">
        <x-persona-avatar :persona="$student" size="lg" />
        <div>
          <h1 class="h3 mb-1">
            {{ App\View\Components\PersonaNome::testo($student) }}
          </h1>
          <p class="text-body-secondary mb-0">
            @if ($student->data_nascita)
              {{ Illuminate\Support\Facades\Date::parse($student->data_nascita)->year }}
              ·
            @endif
            {{ trans_choice("{1} :count classe|[0,*] :count classi", $classiPerCiclo->flatten(1)->count(), ["count" => $classiPerCiclo->flatten(1)->count()]) }} · {{ trans_choice("{1} :count elaborato|[0,*] :count elaborati", $elaborati->count(), ["count" => $elaborati->count()]) }}
          </p>
        </div>
      </div>
      @can("popolazione.persona.visualizza")
        <a
          class="btn btn-outline-secondary"
          href="{{ route("nomadelfia.person.profile", $student->id) }}"
        >
          Profilo
        </a>
      @endcan
    </header>

    <div class="row g-4">
      <section class="col-lg-6" id="classi" aria-labelledby="titolo-classi">
        <h2 id="titolo-classi" class="h5 mb-3">Classi</h2>
        @if ($classiPerCiclo->isEmpty())
          <p class="text-body-secondary">Nessuna classe</p>
        @else
          @foreach ($classiPerCiclo as $ciclo => $classi)
            <div class="card mb-3">
              <div class="card-header fw-semibold">
                {{ $cicli[$ciclo] ?? $ciclo }}
              </div>
              <div class="table-responsive">
                <table class="table align-middle mb-0">
                  <thead>
                    <tr>
                      <th scope="col" class="ps-3">Anno scolastico</th>
                      <th scope="col">Classe</th>
                      <th scope="col" class="pe-3">In classe dal</th>
                    </tr>
                  </thead>
                  <tbody>
                    @foreach ($classi as $classe)
                      <tr>
                        <td class="ps-3 text-nowrap">
                          <a
                            href="{{ route("scuola.anno.show", $classe->anno_id) }}"
                          >
                            {{ $classe->anno_scolastico }}
                          </a>
                        </td>
                        <td>
                          <a
                            href="{{ route("scuola.classi.show", $classe->id) }}"
                            class="fw-semibold"
                          >
                            {{ $classe->tipo_nome }}
                          </a>
                        </td>
                        <td class="pe-3 text-body-secondary text-nowrap">
                          @if ($classe->data_inizio)
                            {{ Illuminate\Support\Facades\Date::parse($classe->data_inizio)->format("d/m/Y") }}
                          @endif
                        </td>
                      </tr>
                    @endforeach
                  </tbody>
                </table>
              </div>
            </div>
          @endforeach
        @endif
      </section>

      <section
        class="col-lg-6"
        id="elaborati"
        aria-labelledby="titolo-elaborati"
      >
        <div
          class="d-flex justify-content-between align-items-center gap-2 mb-3"
        >
          <h2 id="titolo-elaborati" class="h5 mb-0">Elaborati</h2>
          @if ($elaborati->isNotEmpty())
            <a
              class="small"
              href="{{ route("scuola.elaborati.index", ["studente" => $student->id]) }}"
            >
              Vedi nell'archivio
            </a>
          @endif
        </div>
        @if ($elaborati->isEmpty())
          <p class="text-body-secondary">Nessun elaborato</p>
        @else
          <div class="card">
            <ul class="list-group list-group-flush">
              @foreach ($elaborati as $elaborato)
                <li class="list-group-item d-flex gap-3 align-items-baseline">
                  <span
                    class="font-monospace small text-body-secondary text-nowrap"
                  >
                    {{ $elaborato->collocazione }}
                  </span>
                  <div class="min-w-0">
                    <a
                      href="{{ route("scuola.elaborati.show", $elaborato->id) }}"
                      class="fw-semibold"
                    >
                      {{ $elaborato->titolo }}
                    </a>
                    <div class="small text-body-secondary">
                      {{ collect([$elaborato->anno_scolastico, str_replace(",", ", ", (string) $elaborato->classi)])->filter()->implode(" · ") }}
                    </div>
                  </div>
                </li>
              @endforeach
            </ul>
          </div>
        @endif
      </section>
    </div>
  </div>
@endsection
