{{-- The photos of a timeline page (see App\Photo\DataTransferObjects\Timeline): $giorni, $photos, $contesto (the parameters that open a photo among the same photos), $vuoto --}}
@if ($giorni->isEmpty())
  <p class="text-muted my-4">{{ $vuoto }}</p>
@endif

{{-- The photos grouped by the day they were taken, in rows that fill the width keeping the shape of each photo: the first day of each year is where its year on the side jumps to --}}
@php($annoPrecedente = false)
@foreach ($giorni as $giorno)
  @php($primoDellAnno = $giorno["anno"] !== $annoPrecedente)
  @php($annoPrecedente = $giorno["anno"])
  <section
    class="foto-timeline-giorno"
    @if ($primoDellAnno)
      id="anno-{{ $giorno["anno"] ?? "senza-data" }}"
      data-anno="{{ $giorno["anno"] ?? "senza-data" }}"
    @endif
  >
    <h2 class="foto-timeline-data">{{ $giorno["titolo"] }}</h2>
    <div class="foto-timeline-righe">
      @foreach ($giorno["foto"] as $photo)
        @php($rapporto = $photo->image_width && $photo->image_height ? round($photo->image_width / $photo->image_height, 3) : 1.5)
        <a
          class="foto-timeline-foto"
          id="foto-{{ $photo->id }}"
          href="{{ route("photos.show", ["id" => $photo->id, ...$contesto]) }}"
          style="--rapporto: {{ $rapporto }}"
          title="{{ $photo->description ?: $photo->file_name }}"
        >
          <img
            src="{{ route("photos.preview", $photo->id) }}"
            alt="{{ $photo->description }}"
            loading="lazy"
            decoding="async"
          />
        </a>
      @endforeach
    </div>
  </section>
@endforeach

<div class="d-flex justify-content-center mt-4">
  {{ $photos->links("vendor.pagination.bootstrap-5") }}
</div>
