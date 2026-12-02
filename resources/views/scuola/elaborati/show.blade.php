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
          <a
            href="{{ route("scuola.elaborati.edit", $elaborato->id) }}"
            class="btn btn-sm btn-outline-secondary py-0"
          >
            Modifica
          </a>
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
                "Autore" => $elaborato->autore,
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

      @if (! empty($elaborato->file_path))
        <div class="card">
          <div class="card-header fw-semibold">Documento</div>
          <div class="card-body p-0">
            <dl class="row g-0 mb-0 px-3 py-2">
              <dt class="col-5 text-muted small py-1">Tipo</dt>
              <dd class="col-7 py-1 mb-0">
                <span class="text-break small">
                  {{ $elaborato->file_mime_type ?: "—" }}
                </span>
              </dd>
              <dt class="col-5 text-muted small py-1">Dimensione</dt>
              <dd class="col-7 py-1 mb-0">
                {{ $elaborato->file_size ? Illuminate\Support\Number::fileSize($elaborato->file_size) : "—" }}
              </dd>
            </dl>
          </div>
          <div class="card-footer d-flex flex-wrap gap-2">
            <a
              href="{{ route("scuola.elaborati.preview", $elaborato->id) }}"
              class="btn btn-outline-primary btn-sm"
              target="_blank"
              rel="noopener"
            >
              Apri
            </a>
            <a
              href="{{ route("scuola.elaborati.download", $elaborato->id) }}"
              class="btn btn-primary btn-sm"
            >
              Scarica
            </a>
            <x-modal
              modal-title="Elimina file"
              button-title="Elimina"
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
                  ? Il file verrà rimosso dal disco e non potrà essere recuperato.</p>
                </form>
              </x-slot:body>
              <x-slot:footer>
                <button
                  class="btn btn-danger btn-sm"
                  form="formEliminaFileElaborato{{ $elaborato->id }}"
                >
                  Elimina
                </button>
              </x-slot:footer>
            </x-modal>
          </div>
        </div>
      @endif

      <div class="card">
        <div
          class="card-header fw-semibold d-flex justify-content-between align-items-center"
        >
          Studenti ({{ $elaborato->studenti->count() }})
          <a
            class="btn btn-sm btn-outline-secondary py-0"
            href="{{ route("scuola.elaborati.students.create", $elaborato->id) }}"
          >
            Gestisci
          </a>
        </div>
        @if ($elaborato->studenti->isEmpty())
          <div class="card-body text-body-secondary">Nessuno studente.</div>
        @else
          {{-- The studenti as tiles with their face, as the people on the page of a photo --}}
          <div class="card-body person-profile foto-persone">
            <div class="profile-persone mb-0">
              @foreach ($elaborato->studenti as $studente)
                <div class="profile-persona">
                  {{-- without the permission to see the profile the tile is a link without href: not clickable --}}
                  <a
                    class="profile-person"
                    @can("popolazione.persona.visualizza")
                      href="{{ route("nomadelfia.person.profile", $studente->id) }}"
                      title="Profilo di {{ $studente->nominativo }}"
                    @endcan
                  >
                    <x-persona-avatar
                      :persona="$studente"
                      size="md"
                      class="profile-person-foto"
                    />
                    <span class="profile-person-nome">
                      {{ $studente->nominativo }}
                    </span>
                    <span class="profile-person-dettagli">
                      {{ Illuminate\Support\Str::title($studente->nome) }} {{ Illuminate\Support\Str::title($studente->cognome) }}
                    </span>
                  </a>
                  @can("photo.view")
                    <a
                      class="small"
                      href="{{ route("photos.index", ["persona" => $studente->id]) }}"
                    >
                      Foto
                    </a>
                  @endcan
                </div>
              @endforeach
            </div>
          </div>
        @endif
      </div>

      <div class="card">
        <div class="card-header fw-semibold">
          Coordinatori ({{ $elaborato->coordinatori->count() }})
        </div>
        <ul class="list-group list-group-flush">
          @forelse ($elaborato->coordinatori as $coordinatore)
            <li class="list-group-item">
              @include("nomadelfia.templates.persona", ["persona" => $coordinatore])
            </li>
          @empty
            <li class="list-group-item text-body-secondary">
              Nessun coordinatore.
            </li>
          @endforelse
        </ul>
      </div>
    </div>
  </div>
@endsection
