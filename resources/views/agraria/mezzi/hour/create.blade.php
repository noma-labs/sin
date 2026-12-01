@extends("agraria.index")

@section("title", "Aggiorna Ore")

@section("content")
  @include("partials.header", ["title" => "Aggiorna Ore"])
  <div class="container">
    <p class="text-muted">Inserisci le nuove ore solo dei mezzi che hai controllato: i campi vuoti restano invariati. Se un mezzo non ha lavorato, inserisci le stesse ore per segnare il controllo.</p>
    <form action="{{ route("agraria.vehicle.hour.store") }}" method="post">
      @csrf
      <table class="table table-bordered align-middle">
        <thead>
          <tr>
            <th width="35%">Nome</th>
            <th width="15%">Ore Attuali</th>
            <th width="25%">Ultimo Aggiornamento</th>
            <th width="25%">Nuove Ore</th>
          </tr>
        </thead>
        <tbody>
          @foreach ($mezzi as $m)
            @php($ultimoAggiornamento = $m->ultimoAggiornamentoOre())
            <tr>
              <td>
                <a href="{{ route("agraria.vehicle.show", $m->id) }}">
                  {{ $m->nome }}
                </a>
              </td>
              <td>{{ $m->tot_ore }}</td>
              <td>
                @if ($ultimoAggiornamento === null)
                  <span class="badge bg-danger">Mai aggiornate</span>
                @else
                  {{ $ultimoAggiornamento->format("d/m/Y") }}
                  @if ($m->oreDaAggiornare())
                    <span class="badge bg-danger">
                      oltre {{ \App\Agraria\Models\MezzoAgricolo::GIORNI_AGGIORNAMENTO_ORE }} giorni
                    </span>
                  @endif
                @endif
              </td>
              <td>
                <input
                  class="form-control @error("id" . $m->id) is-invalid @enderror"
                  type="number"
                  min="{{ $m->tot_ore }}"
                  name="{{ "id" . $m->id }}"
                  value="{{ old("id" . $m->id) }}"
                  aria-label="Nuove ore {{ $m->nome }}"
                />
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
      <button class="btn btn-success" type="submit">Salva</button>
    </form>
  </div>
@endsection
