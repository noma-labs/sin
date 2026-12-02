<?php

declare(strict_types=1);

namespace App\Scuola\Controllers;

use App\Scuola\Models\Elaborato;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class ElaboratiStudentsController
{
    /**
     * Saves the list of the studenti of the window of the elaborato page: an empty list removes them all.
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
