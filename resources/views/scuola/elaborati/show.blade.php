@extends("scuola.index")

@section("title", $elaborato->titolo)

@section("content")
  {{-- As the page of a photo: the document on the left, the details on the right --}}
  <div class="row mt-1 g-4">
    <div class="col-md-8">
      @if (empty($elaborato->file_path))
        <div class="card">
          <div class="card-header fw-semibold">Documento</div>
          <div class="card-body">
            <p class="text-body-secondary">Nessun file digitale caricato.</p>
            <form
              method="POST"
              action="{{ route("scuola.elaborati.media.store", ["id" => $elaborato->id]) }}"
              enctype="multipart/form-data"
            >
              @csrf
              <div class="mb-3">
                <label for="file" class="form-label">Scegli file</label>
                <input
                  type="file"
                  id="file"
                  name="file"
                  class="form-control"
                  required
                />
              </div>
              <button class="btn btn-success" type="submit">Carica</button>
            </form>
          </div>
        </div>
      @else
        <div
          class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2"
        >
          <span class="text-body-secondary small">
            {{ collect([$elaborato->file_mime_type, $elaborato->file_size ? Illuminate\Support\Number::fileSize($elaborato->file_size) : null])->filter()->implode(" · ") }}
          </span>
          <div class="d-flex flex-wrap gap-2">
            <a
              href="{{ route("scuola.elaborati.preview", $elaborato->id) }}"
              class="btn btn-outline-primary btn-sm"
              target="_blank"
              rel="noopener"
              title="Apre il file in una nuova scheda del browser, per leggerlo a schermo intero o stamparlo"
            >
              Apri in nuova scheda
            </a>
            <a
              href="{{ route("scuola.elaborati.download", $elaborato->id) }}"
              class="btn btn-primary btn-sm"
              title="Salva una copia del file sul computer"
            >
              Scarica file
            </a>
            <x-modal
              modal-title="Elimina file"
              button-title="Elimina file"
              button-style="btn-outline-danger btn-sm"
            >
              <x-slot:body>
                <form
                  method="POST"
                  id="formEliminaFileElaborato{{ $elaborato->id }}"
                  action="{{ route("scuola.elaborati.media.destroy", $elaborato->id) }}"
                >
                  @csrf
                  @method("DELETE")
                  <p>Vuoi davvero eliminare il file di
                  <strong>{{ $elaborato->titolo }}</strong>
                  ? Il file verrà rimosso dal disco e non potrà essere recuperato. L'elaborato, con i suoi dati e gli studenti, resta.</p>
                </form>
              </x-slot:body>
              <x-slot:footer>
                <button
                  class="btn btn-danger btn-sm"
                  form="formEliminaFileElaborato{{ $elaborato->id }}"
                >
                  Elimina file
                </button>
              </x-slot:footer>
            </x-modal>
          </div>
        </div>
        <iframe
          src="{{ route("scuola.elaborati.preview", $elaborato->id) }}"
          class="d-block w-100 border rounded"
          style="height: 85vh"
          title="Anteprima di {{ $elaborato->titolo }}"
        ></iframe>
      @endif
    </div>

    <div class="col-md-4 d-flex flex-column gap-3">
      <div class="card">
        <div
          class="card-header fw-semibold d-flex justify-content-between align-items-center"
        >
          Elaborato
          {{-- only the details of the elaborato: the studenti and the coordinatori have their own windows --}}
          <x-modal
            modal-id="modal-modifica-elaborato"
            button-title="Modifica"
            button-style="btn-sm btn-outline-secondary py-0"
            modal-title="Modifica {{ $elaborato->collocazione }}"
            size="lg"
          >
            <x-slot:body>
              @php
                $classiScelte = old("classi", array_filter(explode(",", (string) $elaborato->classi)));
              @endphp

              <form
                method="POST"
                id="form-modifica-elaborato"
                action="{{ route("scuola.elaborati.update", $elaborato->id) }}"
                class="text-start fw-normal"
              >
                @csrf
                @method("PUT")
                <div class="row g-3">
                  <div class="col-md-9">
                    <label for="titolo" class="form-label">Titolo</label>
                    <input
                      class="form-control @error("titolo") is-invalid @enderror"
                      type="text"
                      id="titolo"
                      name="titolo"
                      value="{{ old("titolo", $elaborato->titolo) }}"
                      required
                    />
                    @error("titolo")
                      <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                  </div>
                  <div class="col-md-3">
                    <label for="anno_scolastico" class="form-label">
                      Anno scolastico
                    </label>
                    <input
                      class="form-control @error("anno_scolastico") is-invalid @enderror"
                      type="text"
                      id="anno_scolastico"
                      name="anno_scolastico"
                      placeholder="2015/2016"
                      value="{{ old("anno_scolastico", $elaborato->anno_scolastico) }}"
                      required
                    />
                    @error("anno_scolastico")
                      <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                  </div>
                  <div class="col-md-6">
                    <label for="rilegatura" class="form-label"
                      >Rilegatura</label
                    >
                    <select
                      id="rilegatura"
                      name="rilegatura"
                      class="form-select"
                    >
                      @foreach ($rilegature as $rilegatura)
                        <option
                          value="{{ $rilegatura }}"
                          @selected(old("rilegatura", $elaborato->rilegatura) === $rilegatura)
                        >
                          {{ $rilegatura }}
                        </option>
                      @endforeach
                    </select>
                  </div>
                  <div class="col-md-6">
                    <label for="dimensione" class="form-label">
                      Dimensione
                    </label>
                    <input
                      class="form-control @error("dimensione") is-invalid @enderror"
                      type="text"
                      id="dimensione"
                      name="dimensione"
                      placeholder="A4 oppure 210x297mm"
                      value="{{ old("dimensione", $elaborato->dimensione) }}"
                    />
                    @error("dimensione")
                      <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                  </div>
                  <fieldset class="col-12">
                    <legend class="form-label fs-6">Classi</legend>
                    <div class="row row-cols-2 row-cols-md-3 g-1">
                      @foreach ($classi as $classe)
                        <div class="col form-check">
                          <input
                            class="form-check-input"
                            type="checkbox"
                            name="classi[]"
                            id="classe-{{ $loop->index }}"
                            value="{{ $classe }}"
                            @checked(in_array($classe, $classiScelte, true))
                          />
                          <label
                            class="form-check-label"
                            for="classe-{{ $loop->index }}"
                          >
                            {{ $classe }}
                          </label>
                        </div>
                      @endforeach
                    </div>
                  </fieldset>
                  <div class="col-12">
                    <label for="note" class="form-label">Note</label>
                    <textarea
                      class="form-control"
                      id="note"
                      name="note"
                      rows="4"
                      >{{ old("note", $elaborato->note) }}</textarea
                    >
                  </div>
                </div>
              </form>
            </x-slot:body>
            <x-slot:footer>
              <button
                type="button"
                class="btn btn-secondary"
                data-bs-dismiss="modal"
              >
                Annulla
              </button>
              <button class="btn btn-success" form="form-modifica-elaborato">
                Salva
              </button>
            </x-slot:footer>
          </x-modal>
        </div>
        <div class="card-body pb-0">
          <div class="d-flex gap-3 align-items-start">
            <div class="flex-shrink-0 text-center" style="width: 80px">
              <img
                src="{{ $elaborato->cover_image_path ? route("scuola.elaborati.cover.show", $elaborato->id) : asset("images/placeholder.svg") }}"
                class="img-fluid rounded mb-1"
                alt="Copertina di {{ $elaborato->titolo }}"
              />
              <x-modal
                modal-id="modal-copertina"
                button-style="btn-link btn-sm p-0"
                button-title="{{ $elaborato->cover_image_path ? 'Cambia copertina' : 'Carica copertina' }}"
                modal-title="Copertina di {{ $elaborato->titolo }}"
              >
                <x-slot:body>
                  <form
                    method="POST"
                    id="form-copertina"
                    action="{{ route("scuola.elaborati.cover.store", $elaborato->id) }}"
                    enctype="multipart/form-data"
                    class="text-start"
                  >
                    @csrf
                    <label class="form-label" for="copertina">
                      {{ $elaborato->cover_image_path ? "Sostituisci con una nuova copertina" : "Scegli la copertina" }}
                    </label>
                    <input
                      id="copertina"
                      type="file"
                      class="form-control"
                      name="file"
                      accept="image/jpeg,image/png"
                      required
                    />
                    <div class="form-text">
                      JPG o PNG fino a 10 MB, anche la scansione così com'è:
                      viene convertita in PNG automaticamente.
                    </div>
                  </form>
                </x-slot:body>
                <x-slot:footer>
                  <button
                    type="submit"
                    class="btn btn-primary"
                    form="form-copertina"
                  >
                    Salva
                  </button>
                </x-slot:footer>
              </x-modal>
            </div>
            <h1 class="h5 mb-0">{{ $elaborato->titolo }}</h1>
          </div>
        </div>
        <div class="card-body p-0">
          <dl class="row g-0 mb-0 px-3 py-2">
            @foreach ([
                "Collocazione" => $elaborato->collocazione,
                "Anno scolastico" => $elaborato->anno_scolastico,
                "Classi" => str_replace(",", ", ", (string) $elaborato->classi),
                "Dimensione" => $elaborato->dimensione,
                "Rilegatura" => $elaborato->rilegatura,
                "Note" => $elaborato->note,
              ]
              as $etichetta => $valore)
              <dt class="col-5 text-muted small py-1">{{ $etichetta }}</dt>
              <dd class="col-7 py-1 mb-0">
                {{ filled($valore) ? $valore : "—" }}
              </dd>
            @endforeach

            @if ($elaborato->libro_id)
              @can("biblioteca.libro.prenota")
                <dt class="col-5 text-muted small py-1">Libro</dt>
                <dd class="col-7 py-1 mb-0">
                  <a href="{{ route("books.show", $elaborato->libro_id) }}">
                    Vedi scheda
                  </a>
                </dd>
              @endcan
            @endif
          </dl>
        </div>
      </div>

      <div class="card">
        <div
          class="card-header fw-semibold d-flex justify-content-between align-items-center"
        >
          Studenti ({{ $elaborato->studenti->count() }})
          {{-- whole classes, single persone and removals, saved together by the form of the window --}}
          <x-modal
            modal-id="modal-studenti"
            button-title="Gestisci"
            button-style="btn-sm btn-outline-secondary py-0"
            modal-title="Studenti di {{ $elaborato->collocazione }}"
            size="xl"
            :scrollable="true"
          >
            <x-slot:body>
              <div class="text-start fw-normal">
                <livewire:studenti-elaborato :elaborato="$elaborato" />
              </div>
            </x-slot:body>
          </x-modal>
        </div>
        @if ($elaborato->studenti->isEmpty())
          <div class="card-body text-body-secondary">Nessuno studente.</div>
        @else
          @include("scuola.elaborati.partials.persone", ["persone" => $elaborato->studenti])
        @endif
      </div>

      <div class="card">
        <div
          class="card-header fw-semibold d-flex justify-content-between align-items-center"
        >
          Coordinatori ({{ $elaborato->coordinatori->count() }})
          <x-modal
            modal-id="modal-coordinatori"
            button-title="Gestisci"
            button-style="btn-sm btn-outline-secondary py-0"
            modal-title="Coordinatori di {{ $elaborato->collocazione }}"
          >
            <x-slot:body>
              <form
                method="POST"
                id="form-coordinatori"
                action="{{ route("scuola.elaborati.coordinators.update", $elaborato->id) }}"
                class="text-start fw-normal"
              >
                @csrf
                @method("PUT")
                <livewire:search-persona
                  :persone_id="$elaborato->coordinatori->pluck('id')->all()"
                  name_input="coordinatori_ids[]"
                  :multiple="true"
                />
              </form>
            </x-slot:body>
            <x-slot:footer>
              <button
                type="button"
                class="btn btn-secondary"
                data-bs-dismiss="modal"
              >
                Annulla
              </button>
              <button class="btn btn-success" form="form-coordinatori">
                Salva
              </button>
            </x-slot:footer>
          </x-modal>
        </div>
        @if ($elaborato->coordinatori->isEmpty())
          <div class="card-body text-body-secondary">Nessun coordinatore.</div>
        @else
          @include("scuola.elaborati.partials.persone", ["persone" => $elaborato->coordinatori])
        @endif
      </div>
    </div>
  </div>
  @if ($errors->hasAny(["titolo", "anno_scolastico", "dimensione"]))
    {{-- the details were not valid: open the edit window again, with what was typed --}}
    <script>
      document.addEventListener("DOMContentLoaded", () =>
        document
          .querySelector('[data-bs-target="#modal-modifica-elaborato"]')
          ?.click(),
      );
    </script>
  @endif
@endsection
