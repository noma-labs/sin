@extends("photo.main")

@php
    $issueLabels = [
        "not_yet_born" => "Persona non ancora nata",
        "already_deceased" => "Persona già deceduta",
        "year_mismatch_description" => "Anno non corrispondente alla descrizione",
        "year_like_number_in_description" => "Numero simile all'anno nella descrizione",
    ];

    $issueExplanations = [
        "not_yet_born" => "La data della foto è precedente alla nascita di una persona riconosciuta nella foto.",
        "already_deceased" => "La data della foto è successiva alla morte di una persona riconosciuta nella foto.",
        "year_mismatch_description" => "L'anno della foto è diverso dall'anno scritto nella descrizione della striscia.",
        "year_like_number_in_description" => "La descrizione della striscia contiene un numero che potrebbe essere un anno: controlla la data della foto.",
    ];

    /** The years (or the numbers that look like years) of the description that the issue is about */
    $yearPatterns = [
        "year_mismatch_description" => '/\d{1,2}\.\d{1,2}\.\d{2}|\b(?:19\d{2}|20[0-2]\d)\b/',
        "year_like_number_in_description" => '/\d{1,2}\.\d{1,2}\.\d{2}|\b\d{2}(?:\d{2})?\b/',
    ];

    $currentGroup = $datnumGroups->first();
    $suggestedDate = $currentGroup?->strip_date
        ? \Illuminate\Support\Carbon::parse($currentGroup->strip_date)->format("Y-m-d")
        : "";
    $editDateModalId = "edit-bulk-taken-at-modal";

    $descriptionHtml = $currentGroup?->dbf_descrizione ? e($currentGroup->dbf_descrizione) : "";
    if ($descriptionHtml !== "" && isset($yearPatterns[$currentGroup->issue_type])) {
        $descriptionHtml = preg_replace($yearPatterns[$currentGroup->issue_type], '<mark>$0</mark>', $descriptionHtml);
    }

    $formatDate = fn (?string $date): ?string => $date ? \Illuminate\Support\Carbon::parse($date)->format("Y-m-d") : null;
@endphp

@section("title", "Aggiornamento Foto Per Striscia")

@section("content")
  <div class="foto-problemi my-3">
    <div class="d-flex flex-wrap align-items-baseline gap-2 mb-2">
      <h5 class="mb-0">Aggiornamento Foto Per Striscia</h5>
      <small class="text-muted">
        <span
          class="text-danger fw-semibold"
          >{{ $photosWithIssuesCount }}</span
        >
        foto e
        <span
          class="text-danger fw-semibold"
          >{{ $stripesWithIssuesCount }}</span
        >
        strisce con problemi aperti
      </small>
    </div>

    @if ($datnumGroups->total() > 0 && $currentGroup)
      <form
        method="POST"
        action="{{ route("photos.issues.bulk.update") }}"
        id="bulk-update-form"
        class="row g-3"
      >
        @csrf
        @method("PUT")

        {{-- The striscia and its problem, with the navigation, kept on the side while scrolling the photos --}}
        <aside class="col-lg-4 col-xxl-3">
          <div class="foto-problemi-pannello card border-danger">
            <div
              class="card-header bg-danger-subtle d-flex justify-content-between align-items-center gap-2 py-2"
            >
              @if ($datnumGroups->onFirstPage())
                <button type="button" class="btn btn-sm btn-secondary" disabled>
                  ← Indietro
                </button>
              @else
                <a
                  href="{{ $datnumGroups->previousPageUrl() }}"
                  class="btn btn-sm btn-outline-primary"
                >
                  ← Indietro
                </a>
              @endif

              <small class="text-nowrap">
                striscia {{ $datnumGroups->currentPage() }} di {{ $datnumGroups->lastPage() }}
              </small>

              @if ($datnumGroups->hasMorePages())
                <a
                  href="{{ $datnumGroups->nextPageUrl() }}"
                  class="btn btn-sm btn-primary"
                >
                  Avanti →
                </a>
              @else
                <button type="button" class="btn btn-sm btn-secondary" disabled>
                  Avanti →
                </button>
              @endif
            </div>

            <div class="card-body py-2">
              <div class="foto-problemi-tipo mb-2">
                <span class="badge text-bg-danger">
                  {{ $issueLabels[$currentGroup->issue_type] ?? $currentGroup->issue_type }}
                </span>
                @isset($issueExplanations[$currentGroup->issue_type])
                  <p class="small mb-0 mt-1">
                    {{ $issueExplanations[$currentGroup->issue_type] }}
                  </p>
                @endisset
              </div>

              <a
                href="{{ route("photos.stripes.show", $currentGroup->dbf_id) }}"
                class="foto-problemi-striscia text-decoration-none fw-semibold"
                target="_blank"
                rel="noopener noreferrer"
              >
                Striscia {{ $currentGroup->datnum }} – {{ $currentGroup->anum }} ↗
              </a>

              @if ($descriptionHtml !== "")
                <p class="foto-problemi-descrizione small mb-2 mt-1">
                  {!! $descriptionHtml !!}
                </p>
              @endif

              <dl class="foto-problemi-campi small mb-0">
                @if ($currentGroup->localita)
                  <dt>Località</dt>
                  <dd>{{ $currentGroup->localita }}</dd>
                @endif

                @if ($currentGroup->argomento)
                  <dt>Argomento</dt>
                  <dd>{{ $currentGroup->argomento }}</dd>
                @endif

                @if ($currentGroup->strip_date)
                  <dt>Data striscia</dt>
                  <dd>
                    <span class="badge text-bg-info">
                      {{ $formatDate($currentGroup->strip_date) }}
                    </span>
                  </dd>
                @endif
              </dl>
            </div>

            {{-- Bulk controls --}}
            <div class="card-body border-top bg-body-tertiary py-2">
              <div
                class="d-flex justify-content-between align-items-center mb-2"
              >
                <div class="form-check mb-0">
                  <input
                    type="checkbox"
                    id="selectAll"
                    class="form-check-input"
                    onchange="toggleAll(this)"
                  />
                  <label for="selectAll" class="form-check-label fw-semibold">
                    Seleziona tutte
                  </label>
                </div>
                <small>
                  Selezionate
                  <span id="selected-count" class="badge text-bg-primary ms-1"
                    >0</span
                  >
                  / {{ $issues->count() }}
                </small>
              </div>

              <div class="d-flex align-items-center gap-2">
                <span class="small text-nowrap">Data foto:</span>
                <span id="taken_at_bulk_display" class="fw-semibold">
                  {{ old("taken_at", $suggestedDate) !== "" ? old("taken_at", $suggestedDate) : "N/A" }}
                </span>
                <input
                  type="hidden"
                  id="taken_at_bulk"
                  name="taken_at"
                  value="{{ old("taken_at", $suggestedDate) }}"
                />
                <input
                  type="hidden"
                  id="description_bulk"
                  name="description"
                  value="{{ old("description", "") }}"
                />
                <button
                  type="button"
                  class="btn btn-sm btn-outline-primary ms-auto"
                  data-bs-toggle="modal"
                  data-bs-target="#{{ $editDateModalId }}"
                  onclick="
                    event.preventDefault();
                    event.stopPropagation();
                    syncTakenAtModalInput();
                  "
                >
                  ✏️ Modifica
                </button>
              </div>
              @error("taken_at")
                <div class="invalid-feedback d-block">{{ $message }}</div>
              @enderror
              @error("issue_ids")
                <div class="invalid-feedback d-block">{{ $message }}</div>
              @enderror
            </div>
          </div>
        </aside>

        {{-- Photo grid with checkboxes --}}
        <div class="col-lg-8 col-xxl-9">
          <div class="row row-cols-2 row-cols-md-3 row-cols-xxl-4 g-2">
            @foreach ($issues as $issue)
              @php
                  $takenAt = $formatDate($issue->taken_at);
                  $birthDate = $formatDate($issue->data_nascita);
                  $deathDate = $formatDate($issue->data_decesso);
              @endphp

              <div class="col">
                <label
                  class="foto-problemi-foto card h-100"
                  for="issue-{{ $issue->id }}"
                >
                  <div class="position-relative">
                    <a
                      href="{{ route("photos.show", ["id" => $issue->photo_id, "striscia" => $issue->dbf_id]) }}"
                    >
                      <img
                        src="{{ route("photos.preview", [$issue->photo_id]) }}"
                        alt="{{ $issue->file_name }}"
                        class="card-img-top"
                        loading="lazy"
                      />
                    </a>
                    <input
                      type="checkbox"
                      class="form-check-input photo-checkbox"
                      id="issue-{{ $issue->id }}"
                      name="issue_ids[]"
                      value="{{ $issue->id }}"
                      onchange="updateCounts()"
                      @if (is_array(old("issue_ids")) && in_array((string) $issue->id, old("issue_ids"))) checked @endif
                    />
                  </div>

                  <div class="card-body p-2 small">
                    <div
                      class="text-truncate text-muted"
                      title="{{ $issue->file_name }}"
                    >
                      {{ $issue->file_name }}
                    </div>
                    <div class="fw-semibold text-danger">
                      📅 {{ $takenAt ?? "N/A" }}
                    </div>

                    @if ($issue->photo_persona_name)
                      <div class="text-truncate">
                        👤 {{ $issue->photo_persona_name }}
                        @if ($issue->nome)
                          <span class="text-muted">
                            ({{ $issue->nome }} {{ $issue->cognome }})
                          </span>
                        @endif
                      </div>
                    @endif

                    @if ($issue->issue_type === "not_yet_born")
                      <div>nascita: {{ $birthDate ?? "N/A" }}</div>
                    @elseif ($issue->issue_type === "already_deceased")
                      <div>decesso: {{ $deathDate ?? "N/A" }}</div>
                    @endif
                  </div>
                </label>
              </div>
            @endforeach
          </div>
        </div>
      </form>

      <x-modal modal-title="Modifica Data Foto" :modal-id="$editDateModalId">
        <x-slot:body>
          <div class="mb-0">
            <label for="taken_at_modal_input" class="form-label"
              >Data Foto</label
            >
            <input
              type="text"
              id="taken_at_modal_input"
              class="form-control"
              value="{{ old("taken_at", $suggestedDate) }}"
              placeholder="yyyy-mm-dd"
              pattern="\d{4}-\d{2}-\d{2}"
            />
          </div>
          <div class="mt-3 mb-0">
            <label for="note_modal_input" class="form-label">
              Nota aggiornamento (opzionale)
            </label>
            <textarea
              id="note_modal_input"
              class="form-control"
              rows="3"
              maxlength="1000"
              placeholder="Inserisci una nota"
              >{{ old("description", "") }}</textarea
            >
          </div>
        </x-slot:body>
        <x-slot:footer>
          <button
            type="button"
            class="btn btn-secondary"
            data-bs-dismiss="modal"
          >
            Annulla
          </button>
          <button
            type="submit"
            id="confirm-bulk-update-btn"
            class="btn btn-primary"
            form="bulk-update-form"
            disabled
            data-bs-dismiss="modal"
            onclick="applyTakenAtFromModal()"
          >
            Conferma
          </button>
        </x-slot:footer>
      </x-modal>
    @else
      <div class="alert alert-success">
        <strong>Nessun problema rilevato!</strong>
        Non ci sono strisce con problemi aperti da aggiornare in blocco.
      </div>
    @endif
  </div>
@endsection

<script>
  function updateCounts() {
    const selectedCount = document.getElementById("selected-count");
    const confirmBulkUpdateButton = document.getElementById(
      "confirm-bulk-update-btn",
    );
    const selectAll = document.getElementById("selectAll");
    if (!selectedCount || !confirmBulkUpdateButton || !selectAll) {
      return;
    }

    const checkboxes = document.querySelectorAll(".photo-checkbox");
    const checked = Array.from(checkboxes).filter((cb) => cb.checked);
    const count = checked.length;

    selectedCount.textContent = count;
    confirmBulkUpdateButton.disabled = count === 0;

    if (count === 0) {
      selectAll.indeterminate = false;
      selectAll.checked = false;
    } else if (count === checkboxes.length) {
      selectAll.indeterminate = false;
      selectAll.checked = true;
    } else {
      selectAll.indeterminate = true;
    }
  }

  function toggleAll(selectAllCheckbox) {
    if (!selectAllCheckbox) {
      return;
    }

    document
      .querySelectorAll(".photo-checkbox")
      .forEach((cb) => (cb.checked = selectAllCheckbox.checked));
    updateCounts();
  }

  function syncTakenAtModalInput() {
    const hiddenTakenAt = document.getElementById("taken_at_bulk");
    const hiddenDescription = document.getElementById("description_bulk");
    const modalInput = document.getElementById("taken_at_modal_input");
    const noteModalInput = document.getElementById("note_modal_input");
    if (
      !hiddenTakenAt ||
      !hiddenDescription ||
      !modalInput ||
      !noteModalInput
    ) {
      return;
    }

    modalInput.value = hiddenTakenAt.value;
    noteModalInput.value = hiddenDescription.value;
  }

  function applyTakenAtFromModal() {
    const hiddenTakenAt = document.getElementById("taken_at_bulk");
    const hiddenDescription = document.getElementById("description_bulk");
    const displayTakenAt = document.getElementById("taken_at_bulk_display");
    const modalInput = document.getElementById("taken_at_modal_input");
    const noteModalInput = document.getElementById("note_modal_input");
    if (
      !hiddenTakenAt ||
      !hiddenDescription ||
      !displayTakenAt ||
      !modalInput ||
      !noteModalInput
    ) {
      return;
    }

    const selectedDate = modalInput.value.trim();
    const selectedNote = noteModalInput.value.trim();
    hiddenTakenAt.value = selectedDate;
    hiddenDescription.value = selectedNote;
    displayTakenAt.textContent = selectedDate !== "" ? selectedDate : "N/A";
  }

  /**
   * The photos selected in the striscia are kept in the session of the browser, so that they are still selected when
   * coming back from the photo opened in the viewer.
   */
  const selectedIssuesKey = "photos-issues-bulk-selected";

  function saveSelectedIssues() {
    const selectedIds = Array.from(
      document.querySelectorAll(".photo-checkbox:checked"),
    ).map((cb) => cb.value);
    sessionStorage.setItem(selectedIssuesKey, JSON.stringify(selectedIds));
  }

  function restoreSelectedIssues() {
    const checkboxes = document.querySelectorAll(".photo-checkbox");
    if (Array.from(checkboxes).some((cb) => cb.checked)) {
      return;
    }

    const selectedIds = JSON.parse(
      sessionStorage.getItem(selectedIssuesKey) ?? "[]",
    );
    checkboxes.forEach((cb) => (cb.checked = selectedIds.includes(cb.value)));
  }

  // Restore the selection and the count on page load (after validation error redirect or the photo viewer)
  document.addEventListener("DOMContentLoaded", () => {
    restoreSelectedIssues();
    updateCounts();
    syncTakenAtModalInput();
    document.addEventListener("change", (event) => {
      if (event.target.matches(".photo-checkbox, #selectAll")) {
        saveSelectedIssues();
      }
    });
  });
</script>
