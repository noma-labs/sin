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
        @php
        $isImmagine = str_starts_with((string) $elaborato->file_mime_type, "image/");
        // the PDF open parameters: a whole page at a time, with the thumbnails of the pages where the viewer has them
        $anteprima = route("scuola.elaborati.preview", $elaborato->id) . ($isImmagine ? "" : "#view=Fit&pagemode=thumbs");
      @endphp

        <div
          class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2"
        >
          <span class="text-body-secondary small">
            {{ collect([$elaborato->file_mime_type, $elaborato->file_size ? Illuminate\Support\Number::fileSize($elaborato->file_size) : null])->filter()->implode(" · ") }}
          </span>
          <div class="d-flex flex-wrap gap-2">
            <a
              href="{{ $anteprima }}"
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
        @if ($isImmagine)
          <img
            src="{{ $anteprima }}"
            class="img-fluid border rounded"
            alt="{{ $elaborato->titolo }}"
          />
        @else
          <iframe
            id="anteprima-elaborato"
            src="{{ $anteprima }}"
            class="d-block w-100 border rounded"
            style="height: 85vh"
            title="Anteprima di {{ $elaborato->titolo }}"
          ></iframe>
          {{-- the browsers of the phones (Chrome on Android) have no PDF viewer to put in the page: shown by the script below --}}
          <div id="anteprima-elaborato-assente" class="card d-none">
            <div class="card-body d-flex flex-wrap align-items-center gap-3">
              @if ($elaborato->cover_image_path)
                <img
                  src="{{ route("scuola.elaborati.cover.show", $elaborato->id) }}"
                  class="border rounded"
                  style="width: 100px"
                  alt="Copertina di {{ $elaborato->titolo }}"
                />
              @endif

              <div>
                <p class="mb-2">Questo browser non mostra i PDF dentro la pagina.</p>
                <a
                  href="{{ route("scuola.elaborati.preview", $elaborato->id) }}"
                  class="btn btn-outline-primary btn-sm"
                  target="_blank"
                  rel="noopener"
                >
                  Apri il PDF
                </a>
                <a
                  href="{{ route("scuola.elaborati.download", $elaborato->id) }}"
                  class="btn btn-primary btn-sm"
                >
                  Scarica file
                </a>
              </div>
            </div>
          </div>
          <script>
            if (navigator.pdfViewerEnabled === false) {
              document
                .getElementById("anteprima-elaborato")
                .classList.add("d-none");
              document
                .getElementById("anteprima-elaborato-assente")
                .classList.remove("d-none");
            }
          </script>
        @endif
      @endif
    </div>

    <div class="col-md-4 d-flex flex-column gap-3">
      <div class="card">
        <div
          class="card-header fw-semibold d-flex justify-content-between align-items-center"
        >
          Elaborato
          <div class="d-flex align-items-center gap-2">
            @if ($elaborato->libro_id)
              @can("biblioteca.libro.prenota")
                <a
                  href="{{ route("books.show", $elaborato->libro_id) }}"
                  class="small fw-normal"
                  title="Scheda del libro in biblioteca"
                >
                  Libro
                </a>
              @endcan
            @endif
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
                              id="modifica-classe-{{ $loop->index }}"
                              value="{{ $classe }}"
                              @checked(in_array($classe, $classiScelte, true))
                            />
                            <label
                              class="form-check-label"
                              for="modifica-classe-{{ $loop->index }}"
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
        </div>
        {{-- compact: a small cover that opens its window, the title, the facts on two lines and the note only when there is one --}}
        @php
          $etichettaCopertina = $elaborato->cover_image_path ? "Cambia copertina" : "Carica copertina";
          $fisico = collect([$elaborato->dimensione, $elaborato->rilegatura])->filter()->implode(" · ");
        @endphp

        <div class="card-body d-flex gap-3 align-items-start">
          <button
            type="button"
            class="btn p-0 border-0 flex-shrink-0"
            data-bs-toggle="modal"
            data-bs-target="#modal-copertina"
            title="{{ $etichettaCopertina }}"
            aria-label="{{ $etichettaCopertina }}"
          >
            @if ($elaborato->cover_image_path)
              <img
                src="{{ route("scuola.elaborati.cover.show", $elaborato->id) }}"
                class="rounded border d-block"
                style="width: 48px; height: 64px; object-fit: cover"
                alt="Copertina di {{ $elaborato->titolo }}"
              />
            @else
              <span
                class="rounded border d-flex align-items-center justify-content-center text-body-secondary fs-4"
                style="
                  width: 48px;
                  height: 64px;
                  border-style: dashed !important;
                "
                aria-hidden="true"
              >
                +
              </span>
            @endif
          </button>
          <div class="flex-grow-1 text-break">
            <h1 class="h6 mb-1">{{ $elaborato->titolo }}</h1>
            <div class="small">
              <span class="badge text-bg-light border font-monospace">
                {{ $elaborato->collocazione }}
              </span>
              {{ $elaborato->anno_scolastico }}
              @if (filled($elaborato->classi))
                · {{ str_replace(",", ", ", (string) $elaborato->classi) }}
              @endif
            </div>
            @if ($fisico !== "")
              <div class="small text-body-secondary">{{ $fisico }}</div>
            @endif
          </div>
        </div>
        @if (filled($elaborato->note))
          <div
            class="card-body border-top py-2 small"
            style="
              display: -webkit-box;
              -webkit-line-clamp: 3;
              -webkit-box-orient: vertical;
              overflow: hidden;
            "
            title="{{ $elaborato->note }}"
          >
            {{ $elaborato->note }}
          </div>
        @endif
        <x-modal
          modal-id="modal-copertina"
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
                JPG o PNG fino a 10 MB, anche la scansione così com'è: viene
                convertita in PNG automaticamente.
              </div>
            </form>
          </x-slot:body>
          <x-slot:footer>
            <button type="submit" class="btn btn-primary" form="form-copertina">
              Salva
            </button>
          </x-slot:footer>
        </x-modal>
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
          @include("scuola.elaborati.partials.persone", ["persone" => $elaborato->studenti, "annoInizio" => $annoInizio, "conFoto" => false, "scheda" => true])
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
          @include("scuola.elaborati.partials.persone", ["persone" => $elaborato->coordinatori, "annoInizio" => null, "conFoto" => true])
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
