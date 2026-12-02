{{-- The persone as tiles with their face, as the people on the page of a photo --}}
<div class="card-body person-profile foto-persone">
  <div class="profile-persone mb-0">
    @foreach ($persone as $persona)
      @php
        // the age of a studente in the elaborato, as on the page of a photo: the years turned in the year the anno scolastico starts (as for their classe), none when a date is missing or it is before the birth
        $etaNellElaborato = ($annoInizio ?? null) && $persona->data_nascita ? $annoInizio - Illuminate\Support\Facades\Date::parse($persona->data_nascita)->year : null;
      @endphp

      <div class="profile-persona">
        {{-- without the permission to see the profile the tile is a link without href: not clickable --}}
        <a
          class="profile-person"
          @can("popolazione.persona.visualizza")
            href="{{ route("nomadelfia.person.profile", $persona->id) }}"
            title="Profilo di {{ $persona->nominativo }}"
          @endcan
        >
          <x-persona-avatar
            :persona="$persona"
            size="md"
            class="profile-person-foto"
          />
          <span class="profile-person-nome"> {{ $persona->nominativo }} </span>
          <span class="profile-person-dettagli">
            {{ Illuminate\Support\Str::title($persona->nome) }} {{ Illuminate\Support\Str::title($persona->cognome) }}
          </span>
          @if ($etaNellElaborato > 0)
            <span class="profile-person-dettagli">
              {{ $etaNellElaborato === 1 ? "1 anno" : $etaNellElaborato . " anni" }}
            </span>
          @endif
        </a>
        @can("photo.view")
          <a
            class="small"
            href="{{ route("photos.index", ["persona" => $persona->id]) }}"
          >
            Foto
          </a>
        @endcan
      </div>
    @endforeach
  </div>
</div>
