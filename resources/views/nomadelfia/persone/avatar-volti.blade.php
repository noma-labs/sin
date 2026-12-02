@extends("nomadelfia.index")

@section("title", "Scegli la foto di " . $persona->nome . " " . $persona->cognome)

@section("content")
  @php
    $parametriCoda = $inCoda ? ["coda" => 1] : [];
  @endphp

  <div class="person-profile">
    <div class="d-flex flex-wrap align-items-center gap-3 mb-4">
      <x-persona-avatar :persona="$persona" size="lg" />
      <div class="flex-grow-1" style="min-width: 0">
        @if ($inCoda)
          <a class="small" href="{{ route("nomadelfia.person.senza-avatar") }}">
            &larr; Torna alla coda
          </a>
        @else
          <a
            class="small"
            href="{{ route("nomadelfia.person.profile", $persona->id) }}"
          >
            &larr; Torna al profilo
          </a>
        @endif
        <h1 class="profile-name mb-1">
          Scegli la foto di
          <a
            class="link-underline link-underline-opacity-0 link-underline-opacity-75-hover"
            href="{{ route("nomadelfia.person.profile", $persona->id) }}"
          >
            {{ $persona->nome }} {{ $persona->cognome }}
          </a>
        </h1>
        {{-- the years of the persona in Nomadelfia, to tell if a photo is of them without opening their profile --}}
        @if ($anni->inNomadelfia() !== [])
          <p class="small text-body-secondary mb-1">
            In Nomadelfia: {{ implode(", ", $anni->inNomadelfia()) }}
          </p>
        @endif

        <p class="text-body-secondary mb-0">Clicca un volto per usarlo come foto, disegna il riquadro intorno a {{ $persona->nome }} su una delle sue foto, oppure carica una foto dal computer.</p>
        @if ($persona->avatar?->photo_id)
          <a
            class="small"
            href="{{ route("nomadelfia.person.avatar.riquadro", ["id" => $persona->id, "photo" => $persona->avatar->photo_id] + $parametriCoda) }}"
          >
            Cambia il ritaglio della foto attuale
          </a>
        @endif
      </div>
      @if ($inCoda)
        @if ($prossima !== null)
          <a
            @class(["btn", "btn-primary" => $persona->avatar, "btn-outline-secondary" => ! $persona->avatar])
            href="{{ route("nomadelfia.person.avatar.volti", ["id" => $prossima, "coda" => 1]) }}"
          >
            {{ $persona->avatar ? "Prossima persona" : "Salta" }} &rarr;
          </a>
        @else
          <a
            class="btn btn-outline-secondary"
            href="{{ route("nomadelfia.person.senza-avatar") }}"
          >
            Fine della coda
          </a>
        @endif
      @endif
    </div>

    <form
      class="avatar-carica mb-4"
      method="POST"
      action="{{ route("nomadelfia.person.avatar.store", $persona->id) }}"
      enctype="multipart/form-data"
    >
      @csrf
      @if ($inCoda)
        <input type="hidden" name="coda" value="1" />
      @endif

      <div>
        <h2 class="h5 mb-1">Carica una foto</h2>
        <p class="text-body-secondary small mb-0">JPG, PNG o WEBP fino a 10 MB, ritagliata in un quadrato sul viso: se è una foto di gruppo, ritagliala prima.</p>
      </div>
      <label class="btn btn-outline-primary mb-0" for="avatar">
        Scegli dal computer&hellip;
      </label>
      <input
        id="avatar"
        type="file"
        class="visually-hidden"
        name="avatar"
        accept="image/jpeg,image/png,image/webp"
        required
        onchange="this.form.requestSubmit()"
      />
    </form>

    <h2 class="h5 mb-1" id="volti">Volti taggati ({{ $volti->total() }})</h2>
    @if ($volti->isNotEmpty())
      <p class="text-body-secondary small mb-3">Prima i volti abbastanza grandi per una foto nitida, poi i più piccoli, ognuno dalla foto più recente.</p>
    @endif

    @if ($volti->isEmpty())
      <div class="alert alert-light border">
        Nessun volto taggato con il nome FOTO di questa persona.
        @if ($fotoSenzaVolto->isNotEmpty())
          Disegna il riquadro su una delle foto qui sotto.
        @endif
      </div>
    @else
      <div class="avatar-volti mb-4">
        @foreach ($volti as $volto)
          @php
            $dataVolto = $volto->data?->format("d/m/Y");
            $etaVolto = $anni->eta($volto->data);
            $avvisoVolto = $anni->avviso($volto->data ? (int) $volto->data->format("Y") : null);
          @endphp

          <div class="avatar-volto-scheda">
            <form
              method="POST"
              action="{{ route("nomadelfia.person.avatar.volti.store", $persona->id) }}"
            >
              @csrf
              <input
                type="hidden"
                name="photo_id"
                value="{{ $volto->photoId }}"
              />
              <input type="hidden" name="indice" value="{{ $volto->indice }}" />
              @if ($inCoda)
                <input type="hidden" name="coda" value="1" />
              @endif

              <button
                type="submit"
                @class(["avatar-volto", "avatar-volto-consigliato" => $volto->consigliato, "avatar-volto-incongruente" => $avvisoVolto])
              >
                <img
                  src="{{ route("nomadelfia.person.avatar.volto", ["id" => $persona->id, "photo" => $volto->photoId, "indice" => $volto->indice]) }}"
                  alt="Usa il volto della foto {{ $dataVolto ? "del " . $dataVolto : "senza data" }}"
                  width="160"
                  height="160"
                  loading="lazy"
                />
                <span class="avatar-volto-info">
                  <span>
                    {{ $dataVolto ?? "senza data" }}
                    @if ($etaVolto)
                      &middot; {{ $etaVolto }}
                    @endif
                  </span>
                  @if ($avvisoVolto)
                    <span class="badge text-bg-danger text-wrap">
                      {{ $avvisoVolto }}
                    </span>
                  @endif

                  @if ($volto->consigliato)
                    <span class="badge text-bg-primary">Consigliata</span>
                  @endif

                  @if ($volto->latoPx < 96)
                    <span class="badge text-bg-warning">Piccola</span>
                  @endif
                </span>
              </button>
            </form>
            <div class="d-flex gap-3 small">
              <a
                href="{{ route("nomadelfia.person.avatar.riquadro", ["id" => $persona->id, "photo" => $volto->photoId, "indice" => $volto->indice] + $parametriCoda) }}"
              >
                Aggiusta
              </a>
              <a href="{{ route("photos.show", $volto->photoId) }}">
                Vedi la foto
              </a>
            </div>
          </div>
        @endforeach
      </div>
      {{ $volti->fragment("volti")->links() }}
    @endif

    @if ($fotoSenzaVolto->isNotEmpty())
      <h2 class="h5 mb-1 mt-4" id="altre">
        Altre foto ({{ $fotoSenzaVolto->total() }})
      </h2>
      <p class="text-body-secondary small mb-3">Foto di {{ $persona->nome }} senza il volto taggato: clicca una foto per disegnare il riquadro.</p>
      <div class="avatar-volti">
        @foreach ($fotoSenzaVolto as $foto)
          @php($avvisoFoto = $anni->avviso($foto->taken_at?->year))
          <a
            @class(["avatar-volto", "avatar-volto-incongruente" => $avvisoFoto])
            href="{{ route("nomadelfia.person.avatar.riquadro", ["id" => $persona->id, "photo" => $foto->id] + $parametriCoda) }}"
          >
            <img
              src="{{ route("nomadelfia.person.avatar.anteprima-foto", ["id" => $persona->id, "photo" => $foto->id]) }}"
              width="160"
              height="160"
              alt="Disegna il riquadro sulla foto {{ $foto->taken_at ? "del " . $foto->taken_at->format("d/m/Y") : "senza data" }}"
              loading="lazy"
            />
            <span class="avatar-volto-info">
              <span>
                {{ $foto->taken_at?->format("d/m/Y") ?? "senza data" }}
                @if ($etaFoto = $anni->eta($foto->taken_at))
                  &middot; {{ $etaFoto }}
                @endif
              </span>
              @if ($avvisoFoto)
                <span class="badge text-bg-danger text-wrap">
                  {{ $avvisoFoto }}
                </span>
              @endif
            </span>
          </a>
        @endforeach
      </div>
      {{ $fotoSenzaVolto->fragment("altre")->links() }}
    @endif
  </div>
@endsection
