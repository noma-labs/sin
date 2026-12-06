{{-- A persona as a tile with their face, as the people on the page of a photo: in the elaborato and in the classi of the anno scolastico. Under the name the age in the anno ($annoInizio) or the year of birth ($annoNascita, in the anno, where an age of an old year is misleading) with that age on hover, and $etichetta as a badge (Roma in the anno) --}}
@php
  // the age of a studente, as on the page of a photo: the years turned in the year the anno scolastico starts (as for their classe), none when a date is missing or it is before the birth
  $etaNellAnno = ($annoInizio ?? null) && $persona->data_nascita ? $annoInizio - Illuminate\Support\Facades\Date::parse($persona->data_nascita)->year : null;
  $annoDiNascita = ($annoNascita ?? false) && $persona->data_nascita ? Illuminate\Support\Facades\Date::parse($persona->data_nascita)->year : null;
  $nomeCognome = Illuminate\Support\Str::title($persona->nome) . " " . Illuminate\Support\Str::title($persona->cognome);
  $etaInParole = $etaNellAnno === 1 ? "1 anno" : $etaNellAnno . " anni";
  // with the year of birth written, the age in the anno scolastico only on hover
  $titolo = $annoDiNascita && $etaNellAnno > 0 ? $nomeCognome . " · " . $etaInParole . " nel " . ($annoScolastico ?? $annoInizio) : $nomeCognome;
@endphp

<div class="profile-persona">
  {{-- the tile of a studente ($scheda) leads to their scheda studente; the others to the profile for who can see the persone, else they are links without href: not clickable. The nome and cognome only on hover, to keep the tiles short --}}
  <a
    class="profile-person"
    title="{{ $titolo }}"
    @if ($scheda ?? false)
      href="{{ route("scuola.student.classes.show", $persona->id) }}"
    @elseif (Illuminate\Support\Facades\Gate::allows("popolazione.persona.visualizza"))
      href="{{ route("nomadelfia.person.profile", $persona->id) }}"
    @endif
  >
    <x-persona-avatar
      :persona="$persona"
      size="md"
      class="profile-person-foto"
    />
    <span class="profile-person-nome"> {{ $persona->nominativo }} </span>
    <span class="visually-hidden">{{ $nomeCognome }}</span>
    @if ($etaNellAnno > 0 || $annoDiNascita || ($etichetta ?? null))
      <span class="profile-person-dettagli">
        @if ($annoDiNascita)
          {{ $annoDiNascita }}
        @elseif ($etaNellAnno > 0)
          {{ $etaInParole }}
        @endif
        @if ($etichetta ?? null)
          <span class="badge text-bg-warning">{{ $etichetta }}</span>
        @endif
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
