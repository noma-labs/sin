{{-- The persone as tiles with their face, as the people on the page of a photo --}}
<div class="card-body person-profile foto-persone">
  <div class="profile-persone mb-0">
    @foreach ($persone as $persona)
      @include("scuola.elaborati.partials.persona", ["persona" => $persona, "annoInizio" => $annoInizio ?? null, "conFoto" => $conFoto ?? true, "scheda" => $scheda ?? false])
    @endforeach
  </div>
</div>
