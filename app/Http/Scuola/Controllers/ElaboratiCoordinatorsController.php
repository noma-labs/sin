<?php

declare(strict_types=1);

namespace App\Scuola\Controllers;

use App\Scuola\Models\Elaborato;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class ElaboratiCoordinatorsController
{
    /**
     * Replaces the coordinatori of an elaborato, from the "Gestisci" window of the elaborato page: an empty list removes them all.
     */
    public function update(Request $request, int $id): RedirectResponse
    {
        $request->validate([
            'coordinatori_ids' => ['nullable', 'array'],
            'coordinatori_ids.*' => ['integer'],
        ]);

        $elaborato = Elaborato::query()->findOrFail($id);
        $elaborato->coordinatori()->sync($request->array('coordinatori_ids'));

        return to_route('scuola.elaborati.show', $elaborato->id)->with('success', 'Coordinatori aggiornati.');
    }
}
