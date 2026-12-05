<div class="mb-3">
  <label for="title" class="form-label">Titolo</label>
  <input
    class="form-control @error("title") is-invalid @enderror"
    type="text"
    id="title"
    name="title"
    maxlength="255"
    required
    value="{{ old("title", $album->title) }}"
  />
  @error("title")
    <div class="invalid-feedback">{{ $message }}</div>
  @enderror
</div>
<div class="mb-3">
  <label for="description" class="form-label">Descrizione</label>
  <textarea
    class="form-control @error("description") is-invalid @enderror"
    id="description"
    name="description"
    rows="5"
    >{{ old("description", $album->description) }}</textarea
  >
  @error("description")
    <div class="invalid-feedback">{{ $message }}</div>
  @enderror
</div>
