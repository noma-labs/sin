@extends("photo.main")

@section("title", "Strisce")

@section("content")
  {{-- The strisce of the analog photos as a diary: each striscia with its description and its film of fotogrammi, grouped by year (or by number), with the groups on the side --}}
  <div class="foto-timeline foto-strisce">
    <div class="foto-timeline-corpo">
      <header class="foto-timeline-intestazione">
        <div>
          <h1 class="foto-timeline-nome">Strisce</h1>
          <p class="foto-timeline-totale">
            {{ $pagina->total() . ($pagina->total() === 1 ? " striscia" : " strisce") }} &middot;
            il vecchio catalogo delle foto analogiche
          </p>
        </div>
      </header>

      {{-- The filters in one bar: a change of a select applies it at once --}}
      <search class="foto-strisce-filtri d-print-none">
        <form
          method="GET"
          action="{{ route("photos.stripes.index") }}"
          data-filtri-strisce
        >
          @foreach (array_filter(request()->only(["no_photos", "mismatch"])) as $chiave => $valore)
            <input type="hidden" name="{{ $chiave }}" value="{{ $valore }}" />
          @endforeach

          <input
            type="search"
            name="q"
            class="form-control form-control-sm foto-strisce-cerca"
            placeholder="Cerca numero, località, argomento, descrizione"
            aria-label="Cerca nelle strisce"
            value="{{ request("q") }}"
          />
          {{-- the keywords of the argomento (all of them) and the località chosen: the fields to write in only choose them --}}
          @foreach ($paroleChiaveScelte as $parolaChiave)
            <input
              type="hidden"
              name="argomento[]"
              value="{{ $parolaChiave }}"
            />
          @endforeach
          @if ($localitaScelta !== "")
            <input
              type="hidden"
              name="localita"
              value="{{ $localitaScelta }}"
            />
          @endif

          @include("photo.stripe.partials._scelta", ["campo" => "argomento", "etichetta" => "Argomento", "aiuto" => "Aggiungi una parola chiave dell'argomento"])
          @include("photo.stripe.partials._scelta", ["campo" => "localita", "etichetta" => "Località", "aiuto" => "Scegli una località"])
          <select
            name="source"
            class="form-select form-select-sm"
            aria-label="Formato"
          >
            <option value="">Tutti i formati</option>
            @foreach ($formati as $source => $etichetta)
              <option
                value="{{ $source }}"
                @selected(request("source") === $source)
              >
                {{ $etichetta }}
              </option>
            @endforeach
          </select>
          <select
            name="year"
            class="form-select form-select-sm"
            aria-label="Anno"
          >
            <option value="">Tutti gli anni</option>
            @foreach ($anni as $anno)
              <option
                value="{{ $anno }}"
                @selected((string) request("year") === (string) $anno)
              >
                {{ $anno }}
              </option>
            @endforeach
          </select>
          <select
            name="order"
            class="form-select form-select-sm"
            aria-label="Ordine"
          >
            <option value="data" @selected(! $perNumero)>Per data</option>
            <option value="datnum" @selected($perNumero)>Per numero</option>
          </select>
          <button class="btn btn-primary btn-sm" type="submit">Cerca</button>

          <div class="dropdown">
            <button
              class="btn btn-outline-secondary btn-sm dropdown-toggle"
              type="button"
              data-bs-toggle="dropdown"
              aria-expanded="false"
            >
              Controllo
            </button>
            <ul class="dropdown-menu dropdown-menu-end">
              <li>
                <a
                  @class(["dropdown-item", "active" => ! request()->boolean("no_photos") && ! request()->boolean("mismatch")])
                  href="{{ request()->fullUrlWithQuery(["no_photos" => null, "mismatch" => null, "page" => null]) }}"
                >
                  Tutte le strisce
                </a>
              </li>
              <li>
                <a
                  @class(["dropdown-item", "active" => request()->boolean("no_photos")])
                  href="{{ request()->fullUrlWithQuery(["no_photos" => 1, "mismatch" => null, "page" => null]) }}"
                >
                  Strisce senza fotogrammi
                </a>
              </li>
              <li>
                <a
                  @class(["dropdown-item", "active" => request()->boolean("mismatch")])
                  href="{{ request()->fullUrlWithQuery(["mismatch" => 1, "no_photos" => null, "page" => null]) }}"
                >
                  Strisce con fotogrammi mancanti o in più
                </a>
              </li>
            </ul>
          </div>
        </form>

        {{-- the active filters, each a chip that removes it --}}
        @if ($filtriAttivi !== [])
          <div class="foto-filtri">
            @foreach ($filtriAttivi as $filtro)
              <a
                class="foto-filtro-attivo"
                href="{{ $filtro["url"] }}"
                aria-label="Togli il filtro {{ $filtro["etichetta"] }}"
              >
                {{ $filtro["etichetta"] }}
                <span aria-hidden="true">&times;</span>
              </a>
            @endforeach
          </div>
        @endif
      </search>

      @forelse ($gruppi as $gruppo)
        <section
          class="foto-strisce-gruppo"
          id="gruppo-{{ $gruppo["chiave"] ?? "senza-data" }}"
          data-gruppo="{{ $gruppo["chiave"] ?? "senza-data" }}"
        >
          <h2 class="foto-strisce-gruppo-titolo">{{ $gruppo["titolo"] }}</h2>

          @foreach ($gruppo["strisce"] as $striscia)
            <article class="foto-striscia">
              <div class="foto-striscia-testo">
                <header class="foto-striscia-testa">
                  <a
                    class="foto-striscia-numero"
                    href="{{ route("photos.stripes.show", $striscia->id) }}"
                  >
                    {{ $striscia->titoloStriscia() }}
                  </a>
                  <span class="foto-striscia-riassunto">
                    {{ implode(" · ", [$formati[$striscia->source] ?? $striscia->source, $striscia->photos_count . ($striscia->photos_count === 1 ? " fotogramma" : " fotogrammi")]) }}
                  </span>
                  @include("photo.stripe.partials._controllo-fotogrammi", ["striscia" => $striscia, "collegati" => (int) $striscia->photos_count])
                </header>

                <a
                  class="foto-striscia-titolo"
                  href="{{ route("photos.stripes.show", $striscia->id) }}"
                >
                  <span class="foto-striscia-data">
                    {{ $striscia->dataLeggibile() ?? "Senza data" }}
                  </span>
                  <strong
                    >{{ $striscia->argomento ?: "Senza argomento" }}</strong
                  >
                </a>
                @if ($striscia->localita)
                  <span class="foto-striscia-luogo">
                    {{ $striscia->localita }}
                  </span>
                @endif

                @if ($striscia->descrizione)
                  <p
                    class="foto-striscia-descrizione"
                    title="{{ $striscia->descrizione }}"
                  >
                    {{ $striscia->descrizione }}
                  </p>
                @endif
              </div>

              @include("photo.stripe.partials._pellicola", ["striscia" => $striscia, "inPellicola" => $fotogrammiInPellicola])
            </article>
          @endforeach
        </section>
      @empty
        <p class="text-muted my-4">Nessuna striscia trovata.</p>
      @endforelse

      <div class="d-flex justify-content-center mt-4">
        {{ $pagina->links("vendor.pagination.bootstrap-5") }}
      </div>
    </div>

    @include("photo.stripe.partials._indice")
  </div>

  <script>
    // a change of a select of the filters applies it at once
    (() => {
      const form = document.querySelector("[data-filtri-strisce]");
      form
        ?.querySelectorAll("select")
        .forEach((select) =>
          select.addEventListener("change", () => form.requestSubmit()),
        );
    })();

    // the fields of the argomento and of the località: a combobox (ARIA) that, while writing, asks the server the
    // keywords or the località that contain the text, each with its strisce; choosing one applies it at once
    (() => {
      const conteggio = new Intl.NumberFormat("it-IT");
      document.querySelectorAll("[data-scelta]").forEach((scelta) => {
        const campo = scelta.querySelector('[role="combobox"]');
        const elenco = scelta.querySelector('[role="listbox"]');
        const form = scelta.closest("form");
        const nome = scelta.dataset.nome;
        let opzioni = [];
        let attiva = -1;
        let richiesta = null;
        let attesa = null;

        const giaScelti = () =>
          [
            ...form.querySelectorAll(`input[type="hidden"][name="${nome}"]`),
          ].map((scelto) => scelto.value);

        const evidenzia = (indice) => {
          attiva = indice;
          [...elenco.querySelectorAll('[role="option"]')].forEach(
            (opzione, i) =>
              opzione.setAttribute("aria-selected", String(i === indice)),
          );
          const opzione = elenco.querySelector(`#${elenco.id}-${indice}`);
          if (opzione) {
            campo.setAttribute("aria-activedescendant", opzione.id);
            opzione.scrollIntoView({ block: "nearest" });
          } else {
            campo.removeAttribute("aria-activedescendant");
          }
        };

        const chiudi = () => {
          richiesta?.abort();
          elenco.hidden = true;
          campo.setAttribute("aria-expanded", "false");
          evidenzia(-1);
        };

        const scegli = (valore) => {
          let scelto = form.querySelector(
            `input[type="hidden"][name="${nome}"]`,
          );
          if (!scelto || nome.endsWith("[]")) {
            scelto = document.createElement("input");
            scelto.type = "hidden";
            scelto.name = nome;
            form.append(scelto);
          }
          scelto.value = valore;
          form.querySelector('input[name="page"]')?.remove();
          form.requestSubmit();
        };

        const mostra = (valori) => {
          const scelti = giaScelti();
          opzioni = valori.filter((valore) => !scelti.includes(valore.valore));
          elenco.replaceChildren(
            ...opzioni.map((opzione, indice) => {
              const riga = document.createElement("li");
              riga.id = `${elenco.id}-${indice}`;
              riga.setAttribute("role", "option");
              riga.setAttribute("aria-selected", "false");
              const valore = document.createElement("span");
              valore.textContent = opzione.valore;
              const strisce = document.createElement("span");
              strisce.className = "foto-strisce-scelta-conteggio";
              strisce.textContent = conteggio.format(opzione.conteggio);
              riga.append(valore, strisce);
              // on pointerdown, before the field loses the focus and closes the list
              riga.addEventListener("pointerdown", (evento) => {
                evento.preventDefault();
                scegli(opzione.valore);
              });
              return riga;
            }),
          );
          if (opzioni.length === 0) {
            const vuoto = document.createElement("li");
            vuoto.className = "foto-strisce-scelta-vuota";
            vuoto.textContent = "Nessun risultato";
            elenco.append(vuoto);
          }
          elenco.hidden = false;
          campo.setAttribute("aria-expanded", "true");
          evidenzia(-1);
        };

        const cerca = async () => {
          richiesta?.abort();
          richiesta = new AbortController();
          const indirizzo = new URL(scelta.dataset.indirizzo);
          indirizzo.searchParams.set("q", campo.value.trim());
          try {
            const risposta = await fetch(indirizzo, {
              signal: richiesta.signal,
              headers: { Accept: "application/json" },
            });
            if (risposta.ok && document.activeElement === campo) {
              mostra(await risposta.json());
            }
          } catch (errore) {
            if (errore.name !== "AbortError") {
              throw errore;
            }
          }
        };

        campo.addEventListener("input", () => {
          clearTimeout(attesa);
          attesa = setTimeout(cerca, 150);
        });
        campo.addEventListener("focus", cerca);
        campo.addEventListener("blur", chiudi);
        campo.addEventListener("keydown", (evento) => {
          if (evento.key === "ArrowDown") {
            evento.preventDefault();
            if (elenco.hidden) {
              cerca();
            } else {
              evidenzia(Math.min(attiva + 1, opzioni.length - 1));
            }
          } else if (evento.key === "ArrowUp") {
            evento.preventDefault();
            evidenzia(Math.max(attiva - 1, 0));
          } else if (evento.key === "Enter") {
            // the text written is not a filter: Enter chooses the option marked, or the first one
            evento.preventDefault();
            const opzione = opzioni[attiva >= 0 ? attiva : 0];
            if (opzione && !elenco.hidden) {
              scegli(opzione.valore);
            }
          } else if (evento.key === "Escape" && !elenco.hidden) {
            evento.preventDefault();
            chiudi();
          }
        });
      });
    })();
  </script>
@endsection
