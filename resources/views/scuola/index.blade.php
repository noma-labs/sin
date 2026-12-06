@extends("layouts.app")

@section("title", "Gestione Scuola")

@section("navbar-link")
  <li class="nav-item">
    <a class="nav-link" href="{{ route("scuola.summary") }}">
      Anni scolastici
    </a>
  </li>
  <li class="nav-item">
    <a class="nav-link" href="{{ route("scuola.studenti.index") }}">
      Studenti
    </a>
  </li>
  <li class="nav-item">
    <a class="nav-link" href="{{ route("scuola.elaborati.index") }}">
      Elaborati
    </a>
  </li>
@endsection
