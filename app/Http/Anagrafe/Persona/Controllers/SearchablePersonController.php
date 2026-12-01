<?php

declare(strict_types=1);

namespace App\Anagrafe\Persona\Controllers;

use App\Anagrafe\Persona\Models\Persona;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Routing\Attributes\Controllers\Middleware;

#[Middleware('auth')]
final class SearchablePersonController
{
    #[Middleware('can:popolazione.persona.visualizza')]
    public function show(Request $request)
    {
        $msgSearch = ' ';
        $orderBy = 'nominativo';

        if (! $request->except(['_token'])) {
            return to_route('anagrafe.people.search')->withError('Nessun criterio di ricerca selezionato oppure invalido');
        }

        $queryLibri = Persona::sortable()->where(function ($q) use ($request, &$msgSearch, &$orderBy): void {
            if ($request->filled('q')) {
                $term = $request->string('q')->toString();
                $q->where(fn (Builder $sub): Builder => $sub
                    ->where(Persona::cercaNomeCompleto($term, anywhere: true))
                    ->orWhere('numero_elenco', 'like', addcslashes($term, '%_\\').'%'));
                $msgSearch = $msgSearch.'Testo='.$term;
                $orderBy = 'nominativo';
            }
            if ($request->nominativo) {
                $nominativo = $request->nominativo;
                $q->where('nominativo', 'like', "$nominativo%");
                $msgSearch = $msgSearch.'Nominativo='.$nominativo;
                $orderBy = 'nominativo';
            }
            if ($request->nome) {
                $nome = $request->nome;
                $q->where('nome', 'like', "$nome%");
                $msgSearch = $msgSearch.' Nome='.$nome;
                $orderBy = 'nominativo';
            }

            if ($request->filled('cognome')) {
                $cognome = $request->cognome;
                $q->where('cognome', 'like', "$cognome%");
                $msgSearch = $msgSearch.' Cognome='.$cognome;
                $orderBy = 'nome';
            }

            $criterio_nascita = $request->input('criterio_data_nascita', null);
            $nascita = $request->input('data_nascita', null);

            if ($criterio_nascita and $nascita) {
                $q->where('data_nascita', $criterio_nascita, $nascita);
                $msgSearch = $msgSearch.' Data Nascita'.$criterio_nascita.$nascita;
            }
        });
        $persone = $queryLibri
            ->with('famiglieAttuali', 'avatar')
            ->orderBy($orderBy)
            ->paginate(50);

        return view('anagrafe.persone.search_results', ['persone' => $persone, 'msgSearch' => $msgSearch, 'interni' => Persona::idsInterni()]);
    }
}
