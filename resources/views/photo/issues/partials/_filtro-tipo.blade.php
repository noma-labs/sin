{{--
  The buttons that filter the issues by type, each with its count.
  $routeName: the page of the issues; $routeParameters: the other query parameters to keep (like the status).
--}}
<div class="d-flex flex-wrap gap-2 mb-3">
  <a
    class="btn btn-sm {{ $type === null ? "btn-dark" : "btn-outline-dark" }}"
    href="{{ route($routeName, $routeParameters) }}"
  >
    Tutti
    <span class="badge text-bg-light ms-1">
      {{ array_sum($countsByType) }}
    </span>
  </a>
  @foreach ($issueLabels as $issueType => $issueLabel)
    <a
      class="btn btn-sm {{ $type === $issueType ? "btn-dark" : "btn-outline-dark" }}"
      href="{{ route($routeName, [...$routeParameters, "type" => $issueType]) }}"
    >
      {{ $issueLabel }}
      <span class="badge text-bg-light ms-1">
        {{ $countsByType[$issueType] ?? 0 }}
      </span>
    </a>
  @endforeach
</div>
