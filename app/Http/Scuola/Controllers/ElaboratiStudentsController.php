<?php

declare(strict_types=1);

namespace App\Scuola\Controllers;

use App\Scuola\Models\Elaborato;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class ElaboratiStudentsController
{
    /**
     * The page that changes the studenti of an elaborato: whole classes, single persone and removals, saved together.
     */
    public function create(int $id): View
    {
        $elaborato = Elaborato::query()->findOrFail($id);

        return view('scuola.elaborati.students.create', ['elaborato' => $elaborato]);
    }

    /**
     * Saves the list of the studenti of the page: an empty list removes them all.
     */
    public function store(Request $request, int $id): RedirectResponse
    {
        $request->validate([
            'students' => ['nullable', 'array'],
            'students.*' => ['integer'],
        ]);

        $elaborato = Elaborato::query()->findOrFail($id);
        $modifiche = $elaborato->studenti()->sync($request->array('students'));

        return to_route('scuola.elaborati.show', $elaborato->id)
            ->with('success', 'Studenti aggiornati: '.count($modifiche['attached']).' aggiunti, '.count($modifiche['detached']).' tolti.');
    }
}
