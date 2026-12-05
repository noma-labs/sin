{{-- the profile for who can see the persone; for the others the scheda studente of an alunno ($scheda), only the data of the scuola, or no link --}}
@can("popolazione.persona.visualizza")
  <a href="{{ route("nomadelfia.person.profile", $persona->id) }}">
    <x-persona-nome :persona="$persona" />
  </a>
@elseif ($scheda ?? false)
  <a href="{{ route("scuola.student.classes.show", $persona->id) }}">
    <x-persona-nome :persona="$persona" />
  </a>
@else
  <x-persona-nome :persona="$persona" />
@endcan
