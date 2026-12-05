{{-- A field to choose a keyword of the argomento or a località ($campo) among the ones of the catalogue, with how many strisce have it: a combobox filled while writing, see the script of the list of the strisce --}}
<div
  class="foto-strisce-scelta"
  data-scelta
  data-nome="{{ $campo === "argomento" ? "argomento[]" : "localita" }}"
  data-indirizzo="{{ route("photos.stripes.suggerimenti", ["campo" => $campo]) }}"
>
  <input
    type="text"
    role="combobox"
    class="form-control form-control-sm"
    placeholder="{{ $etichetta }}"
    aria-label="{{ $aiuto }}"
    aria-autocomplete="list"
    aria-expanded="false"
    aria-controls="scelta-{{ $campo }}-elenco"
    autocomplete="off"
    spellcheck="false"
  />
  <ul
    id="scelta-{{ $campo }}-elenco"
    class="foto-strisce-scelta-elenco"
    role="listbox"
    aria-label="{{ $etichetta }}"
    hidden
  ></ul>
</div>
