{{-- The persone as tiles with their face, as the people on the page of a photo --}}
<div class="card-body person-profile foto-persone">
  <div class="profile-persone mb-0">
    @foreach ($persone as $persona)
      @php
        // the age of a studente in the elaborato, as on the page of a photo: the years turned in the year the anno scolastico starts (as for their classe), none when a date is missing or it is before the birth
        $etaNellElaborato = ($annoInizio ?? null) && $persona->data_nascita ? $annoInizio - Illuminate\Support\Facades\Date::parse($persona->data_nascita)->year : null;
      @endphp

      @php($nomeCognome = Illuminate\Support\Str::title($persona->nome) . " " . Illuminate\Support\Str::title($persona->cognome))
      <div class="profile-persona">
        {{-- without the permission to see the profile the tile of a studente ($scheda) leads to their scheda studente, the others are links without href: not clickable. The nome and cognome only on hover, to keep the tiles short --}}
        <a
          class="profile-person"
          title="{{ $nomeCognome }}"
          @can("popolazione.persona.visualizza")
            href="{{ route("nomadelfia.person.profile", $persona->id) }}"
          @elseif ($scheda ?? false)
            href="{{ route("scuola.student.classes.show", $persona->id) }}"
          @endcan
        >
          <x-persona-avatar
            :persona="$persona"
            size="md"
            class="profile-person-foto"
          />
          <span class="profile-person-nome"> {{ $persona->nominativo }} </span>
          <span class="visually-hidden">{{ $nomeCognome }}</span>
          @if ($etaNellElaborato > 0)
            <span class="profile-person-dettagli">
              {{ $etaNellElaborato === 1 ? "1 anno" : $etaNellElaborato . " anni" }}
            </span>
          @endif
        </a>
        {{-- the studenti have no link to their photos, to keep their tiles short --}}
        @if ($conFoto ?? true)
          @can("photo.view")
            <a
              class="small"
              href="{{ route("photos.index", ["persona" => $persona->id]) }}"
            >
              Foto
            </a>
          @endcan
        @endif
      </div>
    @endforeach
  </div>
</div>
