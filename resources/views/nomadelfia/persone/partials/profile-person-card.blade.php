{{-- A parente as a tile: the face in a large square, the name below and the ruolo with the years; inside a .profile-persone grid --}}
@php
  $nascitaComponente = Carbon::parse($componente->data_nascita);
@endphp

<a
  class="profile-person @if ($fuoriNucleo ?? false) profile-person-fuori-nucleo @endif"
  href="{{ route("nomadelfia.person.profile", $componente->id) }}"
>
  <x-persona-avatar
    :persona="$componente"
    size="md"
    class="profile-person-foto"
  />
  <span class="profile-person-nome">
    <x-persona-nome :persona="$componente" />
  </span>
  <span class="profile-person-dettagli">
    {{ $ruolo }} &middot; {{ $nascitaComponente->year }}
    @if ($componente->data_decesso)
      – {{ Carbon::parse($componente->data_decesso)->year }}
    @else
      &middot; {{ $nascitaComponente->age }} anni
    @endif
  </span>
</a>
