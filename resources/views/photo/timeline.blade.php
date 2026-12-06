@extends("photo.main")

@section("title", $nome !== "" ? "Foto di " . $nome : "Foto")

@section("content")
  <div class="foto-timeline">
    <div class="foto-timeline-corpo">
      <header class="foto-timeline-intestazione">
        @if ($nome !== "")
          <x-persona-avatar
            :persona="$soggetto"
            size="lg"
            class="foto-timeline-avatar"
          />
        @endif
        <div class="foto-timeline-chi">
          <h1 class="foto-timeline-nome">
            @if ($persona)
              @can("popolazione.persona.visualizza")
                <a
                  href="{{ route("nomadelfia.person.profile", $persona->id) }}"
                  >{{ $nome }}</a
                >
              @else
                {{ $nome }}
              @endcan
            @else
              {{ $nome !== "" ? $nome : "Tutte le foto" }}
            @endif
          </h1>
          <p class="foto-timeline-totale">
            {{ $photos->total() }} foto
            @php($anniDatati = $anni->whereNotNull("anno"))
            @if ($anniDatati->isNotEmpty())
              &middot;
              {{ $anniDatati->last()["anno"] }}
              @if ($anniDatati->count() > 1) –{{ $anniDatati->first()["anno"] }}@endif
            @endif
          </p>
          {{-- the years of the persona in Nomadelfia, to tell if the photos fit them without opening their profile --}}
          @if ($anniPersona && $anniPersona->inNomadelfia() !== [])
            <p class="foto-timeline-totale">
              In Nomadelfia: {{ implode(", ", $anniPersona->inNomadelfia()) }}
            </p>
          @endif
        </div>
      </header>

      {{-- The filters by the camera, the lens and the keyword, as the search of Immich: chosen in a dialog or from the details of a photo with the day, each one active shown as a chip that removes it --}}
      <div class="foto-filtri d-print-none">
        <button
          type="button"
          class="btn btn-outline-secondary btn-sm"
          data-apri-filtri
          aria-haspopup="dialog"
        >
          Filtri
          @if ($filtri !== [])
            <span class="badge text-bg-secondary"> {{ count($filtri) }} </span>
          @endif
        </button>
        @foreach ($filtri as $colonna => $valore)
          <a
            class="foto-filtro-attivo"
            href="{{ request()->fullUrlWithoutQuery([$colonna, "page"]) }}"
            aria-label="Togli il filtro {{ $etichetteFiltri[$colonna] }} {{ $colonna === "giorno" ? \Illuminate\Support\Facades\Date::parse($valore)->translatedFormat("j M Y") : $valore }}"
          >
            <span class="text-body-secondary">
              {{ $etichetteFiltri[$colonna] }}:
            </span>
            {{ $colonna === "giorno" ? \Illuminate\Support\Facades\Date::parse($valore)->translatedFormat("j M Y") : $valore }}
            <span aria-hidden="true">&times;</span>
          </a>
        @endforeach
      </div>

      <dialog
        id="foto-filtri"
        class="foto-filtri-dialog"
        aria-labelledby="foto-filtri-titolo"
        closedby="any"
      >
        <search>
          <form method="GET" action="{{ route("photos.index") }}">
            <h1 id="foto-filtri-titolo" class="h5 mb-3">Filtri</h1>
            {{-- the person, the year and the day of the timeline stay when the filters of the camera change --}}
            @foreach (array_filter(request()->only(["persona", "name", "year", "giorno"]), fn ($valore) => is_string($valore) && $valore !== "") as $chiave => $valore)
              <input type="hidden" name="{{ $chiave }}" value="{{ $valore }}" />
            @endforeach

            <fieldset>
              <legend class="h6">Fotocamera</legend>
              <div class="mb-3">
                <label for="filtro-camera-make" class="form-label">
                  Produttore
                </label>
                <select
                  id="filtro-camera-make"
                  name="camera_make"
                  class="form-select"
                >
                  <option value="">Tutti</option>
                  @foreach ($opzioniFotocamera["produttori"] as $produttore)
                    <option
                      value="{{ $produttore["valore"] }}"
                      @selected(($filtri["camera_make"] ?? null) === $produttore["valore"])
                    >
                      {{ $produttore["valore"] }} ({{ $produttore["foto"] }})
                    </option>
                  @endforeach
                </select>
              </div>
              <div class="mb-3">
                <label for="filtro-camera-model" class="form-label">
                  Modello
                </label>
                <select
                  id="filtro-camera-model"
                  name="camera_model"
                  class="form-select"
                >
                  <option value="">Tutti</option>
                  @foreach ($opzioniFotocamera["modelli"] as $modello)
                    <option
                      value="{{ $modello["valore"] }}"
                      data-produttore="{{ $modello["produttore"] }}"
                      @selected(($filtri["camera_model"] ?? null) === $modello["valore"])
                    >
                      {{ $modello["valore"] }} ({{ $modello["foto"] }})
                    </option>
                  @endforeach
                </select>
              </div>
              <div class="mb-3">
                <label for="filtro-lens-model" class="form-label">
                  Obiettivo
                </label>
                <select
                  id="filtro-lens-model"
                  name="lens_model"
                  class="form-select"
                >
                  <option value="">Tutti</option>
                  @foreach ($opzioniFotocamera["obiettivi"] as $obiettivo)
                    <option
                      value="{{ $obiettivo["valore"] }}"
                      data-fotocamere="{{ json_encode($obiettivo["fotocamere"]) }}"
                      @selected(($filtri["lens_model"] ?? null) === $obiettivo["valore"])
                    >
                      {{ $obiettivo["valore"] }} ({{ $obiettivo["foto"] }})
                    </option>
                  @endforeach
                </select>
              </div>
            </fieldset>

            {{-- the keywords written in Lightroom that are not persone: the argomenti of the photos, the most used first --}}
            <fieldset>
              <legend class="h6">Argomento</legend>
              <div class="mb-3">
                <label for="filtro-keyword" class="form-label">
                  Parola chiave
                </label>
                <select id="filtro-keyword" name="keyword" class="form-select">
                  <option value="">Tutte</option>
                  @foreach ($paroleChiave as $parolaChiave)
                    <option
                      value="{{ $parolaChiave["valore"] }}"
                      @selected(($filtri["keyword"] ?? null) === $parolaChiave["valore"])
                    >
                      {{ $parolaChiave["valore"] }} ({{ $parolaChiave["foto"] }})
                    </option>
                  @endforeach
                </select>
              </div>
            </fieldset>

            <div class="d-flex justify-content-end align-items-center gap-2">
              <a
                class="btn btn-link me-auto"
                href="{{ request()->fullUrlWithoutQuery([...array_keys($etichetteFiltri), "page"]) }}"
              >
                Azzera
              </a>
              <button
                type="button"
                class="btn btn-outline-secondary"
                data-chiudi-filtri
              >
                Annulla
              </button>
              <button type="submit" class="btn btn-primary">Applica</button>
            </div>
          </form>
        </search>
      </dialog>

      @include("photo.partials.timeline-giorni", ["vuoto" => "Nessuna foto."])
    </div>

    @include("photo.partials.timeline-anni")
  </div>

  <script>
    // the dialog of the filters: the models only of the chosen maker and the lenses only of the chosen camera, as in
    // Immich, and the empty filters out of the address of the page
    (() => {
      const dialog = document.getElementById("foto-filtri");
      const apri = document.querySelector("[data-apri-filtri]");
      if (!dialog || !apri) {
        return;
      }
      apri.addEventListener("click", () => dialog.showModal());
      dialog
        .querySelector("[data-chiudi-filtri]")
        .addEventListener("click", () => dialog.close());

      const produttore = dialog.querySelector('[name="camera_make"]');
      const modello = dialog.querySelector('[name="camera_model"]');
      const obiettivo = dialog.querySelector('[name="lens_model"]');
      const mostraSolo = (select, visibile) => {
        for (const opzione of select.options) {
          if (opzione.value !== "") {
            opzione.hidden = !visibile(opzione);
            opzione.disabled = opzione.hidden;
          }
        }
        if (select.selectedOptions[0]?.disabled) {
          select.value = "";
        }
      };
      const aggiorna = () => {
        mostraSolo(
          modello,
          (opzione) =>
            produttore.value === "" ||
            opzione.dataset.produttore === produttore.value,
        );
        mostraSolo(obiettivo, (opzione) =>
          JSON.parse(opzione.dataset.fotocamere).some(
            ([make, model]) =>
              (produttore.value === "" || make === produttore.value) &&
              (modello.value === "" || model === modello.value),
          ),
        );
      };
      produttore.addEventListener("change", aggiorna);
      modello.addEventListener("change", aggiorna);
      aggiorna();

      dialog.querySelector("form").addEventListener("formdata", (event) => {
        for (const [nome, valore] of [...event.formData]) {
          if (valore === "") {
            event.formData.delete(nome);
          }
        }
      });
    })();
  </script>
@endsection
