{{-- an alunno ($scheda) leads to their scheda studente, which links the profile for who can see the persone; the others (coordinatori) to the profile for who can see the persone, or no link --}}
@if ($scheda ?? false)
  <a href="{{ route("scuola.student.classes.show", $persona->id) }}">
    <x-persona-nome :persona="$persona" />
  </a>
@else
  @can("popolazione.persona.visualizza")
    <a href="{{ route("nomadelfia.person.profile", $persona->id) }}">
      <x-persona-nome :persona="$persona" />
    </a>
  @else
    <x-persona-nome :persona="$persona" />
  @endcan
@endif
