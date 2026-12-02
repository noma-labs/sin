@php
    $modalId = isset($modalId) && $modalId ? $modalId : "modal-" . \Illuminate\Support\Str::uuid();
@endphp

{{-- With button-icon (modifica, elimina) the button shows only the icon, and the title as its label and tooltip --}}
@if (! empty($buttonTitle))
  <button
    type="button"
    class="btn {{ $buttonStyle }} @if (! empty($buttonIcon)) btn-icona @endif"
    data-bs-toggle="modal"
    data-bs-target="#{{ $modalId }}"
    @if (! empty($buttonIcon))
      title="{{ $buttonTitle }}"
      aria-label="{{ $buttonTitle }}"
    @endif
  >
    @if (! empty($buttonIcon))
      <svg
        width="16"
        height="16"
        viewBox="0 0 24 24"
        fill="none"
        stroke="currentColor"
        stroke-width="2"
        stroke-linecap="round"
        stroke-linejoin="round"
        aria-hidden="true"
      >
        @if ($buttonIcon === "elimina")
          <path d="M3 6h18" />
          <path d="M8 6V4h8v2" />
          <path d="M6 6l1 14h10l1-14" />
          <path d="M10 11v5M14 11v5" />
        @else
          <path d="M4 20h4L19 9l-4-4L4 16v4z" />
          <path d="M13.5 6.5l4 4" />
        @endif
      </svg>
    @else
      {{ $buttonTitle }}
    @endif
  </button>
@endif

<div
  class="modal fade"
  id="{{ $modalId }}"
  tabindex="-1"
  role="dialog"
  aria-labelledby="{{ $modalId }}Title"
  aria-hidden="true"
>
  <div
    class="modal-dialog modal-dialog-centered @if(!empty($fullscreen) && $fullscreen) modal-fullscreen @endif @if(!empty($size)) modal-{{ $size }} @endif @if(!empty($scrollable)) modal-dialog-scrollable @endif"
    role="document"
  >
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="{{ $modalId }}Title">{{ $modalTitle }}</h5>
        <button
          type="button"
          class="btn-close"
          data-bs-dismiss="modal"
          aria-label="Close"
        ></button>
      </div>
      <div class="modal-body">{{ $body }}</div>
      @isset($footer)
        <div class="modal-footer">{{ $footer }}</div>
      @endisset
    </div>
  </div>
</div>
