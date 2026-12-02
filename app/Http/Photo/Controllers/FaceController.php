<?php

declare(strict_types=1);

namespace App\Photo\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

final class FaceController
{
    public function index(Request $request): View
    {
        $search = $request->string('search');

        // the avatar of a persona is served only to who can see the persone: the others see the initials
        $query = DB::connection('db_foto')
            ->table('photos_people')
            ->selectRaw('p.id, p.nome, p.cognome, p.sesso, photos_people.persona_nome as name, photos_people.persona_nome as nominativo, count(*) as count')
            ->leftJoin('db_nomadelfia.persone as p', 'p.id', '=', 'photos_people.persona_id')
            ->groupBy('p.id', 'p.nome', 'p.cognome', 'p.sesso', 'photos_people.persona_nome')
            ->when(
                Gate::allows('popolazione.persona.visualizza'),
                fn (Builder $query): Builder => $query
                    ->leftJoin('db_nomadelfia.persone_avatar as pa', 'pa.persona_id', '=', 'p.id')
                    ->addSelect('pa.avatar_path', 'pa.updated_at as avatar_aggiornato_il')
                    ->groupBy('pa.avatar_path', 'pa.updated_at'),
            )
            ->orderByDesc('count');

        if (! $search->isEmpty()) {
            $query->where(function ($q) use ($search) {
                $pattern = '%'.addcslashes($search->trim()->toString(), '%_\\').'%';
                $q->where('photos_people.persona_nome', 'like', $pattern)
                    ->orWhere('p.nome', 'like', $pattern)
                    ->orWhere('p.cognome', 'like', $pattern);
            });
        }
        $faces = $query->paginate(200);

        return view('photo.face.index', compact('faces'));
    }
}
