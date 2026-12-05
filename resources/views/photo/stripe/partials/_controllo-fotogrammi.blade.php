{{-- The check of the fotogrammi of a striscia: its photos linked ($collegati) against its fotogrammi in the catalogue (nfo) --}}
@if (! is_null($striscia->nfo) && $collegati !== (int) $striscia->nfo)
  @if ($collegati === 0)
    <span class="badge text-bg-danger">Nessun fotogramma collegato</span>
  @elseif ($collegati < (int) $striscia->nfo)
    <span class="badge text-bg-warning">
      {{ (int) $striscia->nfo - $collegati }} fotogrammi mancanti
    </span>
  @else
    <span class="badge text-bg-danger">
      {{ $collegati - (int) $striscia->nfo }} fotogrammi in più
    </span>
  @endif
@endif
