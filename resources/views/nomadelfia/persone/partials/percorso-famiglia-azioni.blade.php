{{--
  The corrections of an event of the percorso about the place of a componente in a famiglia, the ones of the page of the
  famiglia: the posizione (e.g. figlio nato or accolto), the stato in the nucleo and the data di ingresso of the
  componente, the removal of a figlio added by mistake and, on the nascita of the famiglia, its nome, tipo and data di
  creazione. Each one brings back to the profile.
--}}
<div class="d-flex flex-wrap gap-2 mt-2">
  @include("nomadelfia.templates.aggiornaComponente", ["componente" => $evento->componente, "famiglia" => $evento->famigliaComponente, "buttonTitle" => "Modifica componente", "buttonStyle" => "btn-outline-secondary btn-sm", "buttonIcon" => "", "tornaIndietro" => true])
  @if ($evento->nascitaFamiglia)
    @include("nomadelfia.templates.aggiornaFamiglia", ["famiglia" => $evento->famigliaComponente, "buttonTitle" => "Modifica famiglia", "buttonStyle" => "btn-outline-secondary btn-sm", "tornaIndietro" => true])
  @endif

  @if (in_array($evento->componente->pivot->posizione_famiglia, ["FIGLIO NATO", "FIGLIO ACCOLTO", "AGGREGATO"], true))
    @include("nomadelfia.templates.rimuoviFiglio", ["figlio" => $evento->componente, "famiglia" => $evento->famigliaComponente, "buttonTitle" => "Rimuovi dalla famiglia", "buttonIcon" => "", "tornaIndietro" => true])
  @endif
</div>
