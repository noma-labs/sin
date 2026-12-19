<?php

declare(strict_types=1);

namespace App\Anagrafe\Famiglia\Controllers;

use App\Anagrafe\Exceptions\AnagrafeException;
use App\Anagrafe\Famiglia\Models\Famiglia;
use App\Anagrafe\Persona\Models\Persona;
use Exception;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Attributes\Controllers\Middleware;

#[Middleware('auth')]
final class FamilyMemberController
{
    /**
     * Adds a componente to the famiglia. With torna_indietro the response goes back to the page of the form (the profile
     * of a persona adding a parente), otherwise to the page of the famiglia.
     */
    #[Middleware('can:popolazione.persona.modifica')]
    public function store(Request $request, $id)
    {
        $request->validate([
            'persona_id' => ['required'],
            'posizione' => ['required'],
            'stato' => ['required', 'in:0,1'],
            'data_entrata' => ['nullable', 'date'],
        ], [
            'persona_id.required' => 'La persona è obbligatoria.',
            'stato.required' => 'Lo stato della persona è obbligatoria.',
            'posizione.required' => 'La posizione nella famiglia è obbligatoria.',
            'data_entrata.date' => 'La data di ingresso nella famiglia non è valida.',
        ]);
        $famiglia = Famiglia::findorfail($id);
        $persona = Persona::findorfail($request->persona_id);
        $stato = $request->string('stato')->toString();
        $posizione = $request->string('posizione')->toString();
        $dataEntrata = $request->date('data_entrata')?->toDateString();
        $ritorno = fn (): RedirectResponse => $request->boolean('torna_indietro') ? back() : to_route('anagrafe.families.show', ['id' => $id]);

        try {
            switch ($posizione) {
                case 'CAPO FAMIGLIA':
                    $famiglia->assegnaCapoFamiglia($persona, stato: $stato);
                    break;
                case 'MOGLIE':
                    $famiglia->assegnaMoglie($persona, $stato);
                    break;
                case 'FIGLIO NATO':
                    $famiglia->assegnaFiglioNato($persona, stato: $stato);
                    break;
                case 'FIGLIO ACCOLTO':
                    $famiglia->assegnaFiglioAccolto($persona, stato: $stato, dataEntrata: $dataEntrata);
                    break;
                case 'AGGREGATO':
                    $famiglia->assegnaAggregato($persona, stato: $stato, dataEntrata: $dataEntrata);
                    break;
                default:
                    return $ritorno()->withErrors("Posizione `{$posizione}` non riconosciuta");
            }
        } catch (AnagrafeException $e) {
            return $ritorno()->withErrors(['persona_id' => $e->getMessage()]);
        }

        return $ritorno()->with('success', "$persona->nominativo aggiunto alla famiglia $famiglia->nome_famiglia con successo");
    }

    /**
     * Corrects the place of a componente in the famiglia. With torna_indietro the response goes back to the page of the
     * form (the percorso of the profile of a persona), otherwise to the page of the famiglia.
     */
    #[Middleware('can:popolazione.persona.modifica')]
    public function update(Request $request, $id)
    {
        $request->validate([
            'persona_id' => ['required'],
            'posizione' => ['required'],
            'stato' => ['required'],
            'data_entrata' => ['nullable', 'date'],
        ], [
            'persona_id.required' => 'La persona è obbligatoria.',
            'stato.required' => 'Lo stato della persona è obbligatoria.',
            'posizione.required' => 'La posizione nella famiglia è obbligatoria.',
            'data_entrata.date' => 'La data di ingresso nella famiglia non è valida.',
        ]);
        $famiglia = Famiglia::findorfail($id);
        $ritorno = fn (): RedirectResponse => $request->boolean('torna_indietro') ? back() : to_route('anagrafe.families.show', ['id' => $id]);
        try {
            $famiglia->componenti()->updateExistingPivot($request->persona_id, [
                'stato' => $request->stato,
                'posizione_famiglia' => $request->string('posizione')->toString(),
                'note' => $request->note,
                'data_entrata' => $request->date('data_entrata')?->toDateString(),
            ]);

            return $ritorno()->withSuccess('Componente aggiornato con successo');
        } catch (Exception) {
            return $ritorno()->withError('Errore. Nessun componente aggiornato alla famiglia.');
        }
    }

    /**
     * Deletes a figlio from the famiglia, as if he had never been part of it: for a figlio added by mistake.
     * The capofamiglia and the moglie cannot be removed this way. With torna_indietro the response goes back to the page
     * of the form (the percorso of the profile of a persona), otherwise to the page of the famiglia.
     */
    #[Middleware('can:popolazione.persona.modifica')]
    public function destroy(Request $request, string $id, string $personaId): RedirectResponse
    {
        $famiglia = Famiglia::query()->findOrFail($id);
        $ritorno = fn (): RedirectResponse => $request->boolean('torna_indietro') ? back() : to_route('anagrafe.families.show', $famiglia->id);
        $figlio = $famiglia->figli()->where('persone.id', $personaId)->first();
        if ($figlio === null) {
            return $ritorno()->withErrors(['persona_id' => 'Si può rimuovere dalla famiglia solo un figlio.']);
        }

        $famiglia->figli()->detach($figlio->id);

        return $ritorno()
            ->with('success', "$figlio->nominativo rimosso dalla famiglia $famiglia->nome_famiglia");
    }
}
