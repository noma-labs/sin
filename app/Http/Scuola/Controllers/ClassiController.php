<?php

declare(strict_types=1);

namespace App\Scuola\Controllers;

use App\Anagrafe\Persona\Models\Persona;
use App\Nomadelfia\GruppoFamiliare\Models\GruppoFamiliare;
use App\Scuola\Models\AddStudentAction;
use App\Scuola\Models\Classe;
use App\Scuola\Models\ClasseTipo;
use App\View\Components\PersonaNome;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class ClassiController
{
    /**
     * The classe with its alunni and coordinatori, and the persone that can be added to it.
     */
    public function show(int $id): View
    {
        $classe = Classe::query()->with(['tipo', 'anno', 'alunni.avatar', 'coordinatori.avatar'])->findOrFail($id);

        return view('scuola.classi.show', [
            'classe' => $classe,
            'anno' => $classe->anno,
            'ciclo' => ClasseTipo::CICLI[$classe->tipo->ciclo] ?? $classe->tipo->ciclo,
            'alunniARoma' => GruppoFamiliare::personeNelCentroDiSpirito($classe->alunni->pluck('id')),
            'alunniPossibili' => $classe->alunniPossibili(),
            'coordPossibili' => $classe->coordinatoriPossibili(),
        ]);
    }

    public function aggiungiAlunno(Request $request, $id, AddStudentAction $addStudentAction)
    {
        $request->validate([
            'alunno_id' => ['required'],
        ], [
            'alunno_id.required' => 'Alunno è obbligatorio.',
        ]);
        /** @var Classe $classe */
        $classe = Classe::with('anno')->findOrFail($id);
        $alunni = $request->input('alunno_id');
        $dataInizio = $request->input('data_inizio', $classe->anno->data_inizio);
        foreach ($alunni as $id) {
            $alunno = Persona::findOrFail($id);
            $addStudentAction->execute($classe, $alunno, $dataInizio);
        }

        return back()->withSuccess("Alunno/i aggiunto a {$classe->tipo->nome} con successo.");
    }

    public function delete(int $id): RedirectResponse
    {
        $classe = Classe::query()->with('tipo')->findOrFail($id);
        $classe->delete();

        return to_route('scuola.anno.show', $classe->anno_id)->withSuccess("Classe {$classe->tipo->nome} eliminata con successo.");
    }

    public function rimuoviAlunno(Request $request, $id, $alunno_id)
    {
        $classe = Classe::findOrFail($id);
        $alunno = Persona::findOrFail($alunno_id);
        $classe->rimuoviAlunno($alunno);

        return back()->withSuccess('Alunno '.PersonaNome::testo($alunno)." eliminato da {$classe->tipo->nome} con successo.");
    }
}
