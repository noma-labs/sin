<?php

declare(strict_types=1);

namespace App\Photo\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class FaceController
{
    public function index(Request $request): View
    {
        $search = $request->string('search');
        $isSenzaAvatar = $request->boolean('senza_avatar');

        // the photos of each name are counted on photos_people alone (from its index), then the persona and the avatar are
        // joined to the counted names only, not to every row of photos_people
        $nomiContati = DB::connection('db_foto')
            ->table('photos_people')
            ->select('persona_id', 'persona_nome')
            ->selectRaw('count(*) as count')
            ->groupBy('persona_id', 'persona_nome');

        $query = DB::connection('db_foto')
            ->query()
            ->fromSub($nomiContati, 'nomi')
            ->select('p.id', 'p.nome', 'p.cognome', 'p.sesso', 'nomi.persona_nome as name', 'nomi.persona_nome as nominativo', 'nomi.count', 'pa.avatar_path', 'pa.updated_at as avatar_aggiornato_il')
            ->leftJoin('db_nomadelfia.persone as p', 'p.id', '=', 'nomi.persona_id')
            ->leftJoin('db_nomadelfia.persone_avatar as pa', 'pa.persona_id', '=', 'p.id')
            ->orderByDesc('nomi.count')
            ->orderBy('nomi.persona_nome');

        if (! $search->isEmpty()) {
            $query->where(function ($q) use ($search) {
                $pattern = '%'.addcslashes($search->trim()->toString(), '%_\\').'%';
                $q->where('nomi.persona_nome', 'like', $pattern)
                    ->orWhere('p.nome', 'like', $pattern)
                    ->orWhere('p.cognome', 'like', $pattern);
            });
        }
        // the persone still to give an avatar: the names not joined to a persona cannot have one
        if ($isSenzaAvatar) {
            $query->whereNotNull('p.id')->whereNull('pa.persona_id');
        }
        $faces = $query->paginate(100);

        return view('photo.face.index', ['faces' => $faces, 'isSenzaAvatar' => $isSenzaAvatar]);
    }
}
