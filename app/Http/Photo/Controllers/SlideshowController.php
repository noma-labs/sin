<?php

declare(strict_types=1);

namespace App\Photo\Controllers;

use App\Anagrafe\Persona\Models\Persona;
use App\Photo\Models\Photo;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

final class SlideshowController
{
    public function index(Request $request): View
    {
        $filterYear = $request->string('year');
        $filterPersonName = $request->string('name');
        $persona = $request->filled('persona') ? Persona::query()->findOrFail($request->integer('persona')) : null;
        $favorite = $request->boolean('favorite');
        $every = $request->input('every', 10000);

        $q = Photo::query()
            ->oldest('taken_at')
            ->oldest('taken_at');

        if (! $filterYear->isEmpty()) {
            $q->whereRaw('YEAR(taken_at)= ?', [$filterYear]);
        }
        if (! $filterPersonName->isEmpty()) {
            $q->whereIn('id', Photo::idsOfNomeDelVolto($filterPersonName->toString()));
        }
        if ($persona instanceof Persona) {
            $q->whereIn('id', Photo::idsOfPersona($persona->id, $persona->nomeNelleFoto()));
        }
        if ($favorite) {
            $q->where('favorite', true);
        }
        $photos = $q->paginate(50);

        return view('photo.slideshow.index', compact('photos', 'every'));
    }
}
