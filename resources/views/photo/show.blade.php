@extends("photo.main")

@section("title", "Foto – " . $photo->file_name)

@section("content")
  <div class="row mt-1 g-4">
    <div class="col-md-8">
      <img
        src="{{ route("photos.preview", ["id" => $photo->id, "draw_faces" => true]) }}"
        alt="{{ $photo->file_name }}"
        class="img-fluid rounded"
      />
    </div>

    <div class="col-md-4 d-flex flex-column gap-3">
      <div class="card">
        <div class="card-header fw-semibold">Foto</div>
        <div class="card-body p-0">
          <dl class="row g-0 mb-0 px-3 py-2">
            <dt class="col-5 text-muted small py-1">Data</dt>
            <dd class="col-7 py-1 mb-0">
              {{ $photo->taken_at ? $photo->taken_at->format("d/m/Y") : "—" }}
            </dd>
            <dt class="col-5 text-muted small py-1">File</dt>
            <dd class="col-7 py-1 mb-0">
              <span class="text-break small"> {{ $photo->file_name }} </span>
            </dd>
            <dt class="col-5 text-muted small py-1">Percorso</dt>
            <dd class="col-7 py-1 mb-0">
              <span class="text-break small text-muted">
                {{ $photo->source_file }}
              </span>
            </dd>
          </dl>
        </div>
      </div>

      {{-- Stripe info --}}
      @if ($stripe)
        <div class="card">
          <div
            class="card-header fw-semibold d-flex justify-content-between align-items-center"
          >
            Striscia
            <a
              href="{{ route("photos.stripes.show", $stripe->id) }}"
              target="_blank"
              class="btn btn-sm btn-outline-secondary py-0"
            >
              {{ $stripe->datnum }} ↗
            </a>
          </div>
          <div class="card-body p-0">
            <dl class="row g-0 mb-0 px-3 py-2">
              <dt class="col-5 text-muted small py-1">Sorgente</dt>
              <dd class="col-7 py-1 mb-0">{{ $stripe->source }}</dd>
              @if ($stripe->data)
                <dt class="col-5 text-muted small py-1">Data</dt>
                <dd class="col-7 py-1 mb-0">
                  {{ \Illuminate\Support\Carbon::parse($stripe->data)->format("Y-m-d") }}
                </dd>
              @endif

              @if ($stripe->localita)
                <dt class="col-5 text-muted small py-1">Luogo</dt>
                <dd class="col-7 py-1 mb-0">{{ $stripe->localita }}</dd>
              @endif

              @if ($stripe->argomento)
                <dt class="col-5 text-muted small py-1">Argomento</dt>
                <dd class="col-7 py-1 mb-0">{{ $stripe->argomento }}</dd>
              @endif

              @if ($stripe->descrizione)
                <dt class="col-5 text-muted small py-1">Descrizione</dt>
                <dd class="col-7 py-1 mb-0">{{ $stripe->descrizione }}</dd>
              @endif
            </dl>
          </div>
        </div>
      @endif

      {{-- People --}}
      @if ($people->isNotEmpty())
        <div class="card">
          <div class="card-header fw-semibold">Persone</div>
          {{-- The people as tiles with their face, as in the parentele of the profile --}}
          <div class="card-body person-profile foto-persone">
            <div class="profile-persone mb-0">
              @foreach ($people as $person)
                @php
                  // the age of the persona when the photo was taken: in months in the first year, none when a date is missing or the photo is before the birth
                  $nascita = $person->data_nascita ? Carbon::parse($person->data_nascita) : null;
                  $mesiNellaFoto = $nascita && $photo->taken_at && $photo->taken_at >= $nascita ? (int) $nascita->diffInMonths($photo->taken_at) : null;
                  $etaNellaFoto = match (true) {
                      $mesiNellaFoto === null => null,
                      $mesiNellaFoto < 12 => $mesiNellaFoto === 1 ? "1 mese" : $mesiNellaFoto . " mesi",
                      intdiv($mesiNellaFoto, 12) === 1 => "1 anno",
                      default => intdiv($mesiNellaFoto, 12) . " anni",
                  };
                @endphp

                <div class="profile-persona">
                  <a
                    class="profile-person"
                    href="{{ route("photos.index", $person->id !== null ? ["persona" => $person->id] : ["name" => $person->persona_nome]) }}"
                    title="Foto di {{ $person->persona_nome }}"
                  >
                    <x-persona-avatar
                      :persona="$person"
                      size="md"
                      class="profile-person-foto"
                    />
                    <span class="profile-person-nome">
                      {{ $person->persona_nome }}
                    </span>
                    @if ($person->id !== null)
                      <span class="profile-person-dettagli">
                        {{ Illuminate\Support\Str::title($person->nome) }} {{ Illuminate\Support\Str::title($person->cognome) }}
                      </span>
                    @endif
                    @if ($etaNellaFoto)
                      <span class="profile-person-dettagli">
                        {{ $etaNellaFoto }}
                      </span>
                    @endif
                  </a>
                  @if ($person->id !== null)
                    @can("popolazione.persona.visualizza")
                      <a
                        class="small"
                        href="{{ route("nomadelfia.person.profile", $person->id) }}"
                      >
                        Profilo
                      </a>
                    @endcan
                  @endif
                </div>
              @endforeach
            </div>
          </div>
        </div>
      @endif

      {{-- Actions --}}
      @can("photo.download")
        <a
          href="{{ route("photos.download", $photo->id) }}"
          class="btn btn-outline-secondary"
        >
          Download
        </a>
      @endcan
    </div>
  </div>
@endsection
