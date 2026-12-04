{{-- A parente as a tile: the face in a large square, the name below and the ruolo with the years; inside a .profile-persone grid --}}
@php
  $nascitaComponente = $componente->data_nascita ? Carbon::parse($componente->data_nascita) : null;
@endphp

<a
  class="profile-person"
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
    {{ $ruolo }} &middot; {{ $nascitaComponente?->year ?? "?" }}
    @if ($componente->data_decesso)
      – {{ Carbon::parse($componente->data_decesso)->year }}
    @elseif ($nascitaComponente)
      &middot; {{ $nascitaComponente->age }} anni
    @endif
  </span>
</a>
