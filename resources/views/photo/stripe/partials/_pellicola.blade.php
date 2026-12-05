{{-- The film of a striscia, as wide as its fotogrammi: the first ones ($inPellicola) in their order, each with its year when it is not the year of the striscia, and how many more; without fotogrammi only a line that says it --}}
@php($altri = (int) $striscia->photos_count - $striscia->photos->count())
@if ($striscia->photos->isEmpty())
  <p class="foto-pellicola-vuota">Nessun fotogramma collegato</p>
@else
  <a
    class="foto-pellicola"
    href="{{ route("photos.stripes.show", $striscia->id) }}"
    aria-label="Apri la striscia {{ $striscia->numeroStriscia() }}"
  >
    @foreach ($striscia->photos as $fotogramma)
      @php($annoDiverso = $striscia->annoDiversoDi($fotogramma))
      <span class="foto-pellicola-fotogramma">
        <img
          src="{{ route("photos.preview", $fotogramma->id) }}"
          alt=""
          loading="lazy"
          decoding="async"
        />
        @if ($annoDiverso)
          <span
            class="foto-pellicola-anno"
            title="Fotogramma del {{ $annoDiverso }}"
            >{{ $annoDiverso }}</span
          >
        @endif
      </span>
    @endforeach

    @if ($altri > 0)
      <span class="foto-pellicola-altri">+{{ $altri }}</span>
    @endif
  </a>
@endif
