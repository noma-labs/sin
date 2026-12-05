<?php

declare(strict_types=1);

namespace App\Scuola\Controllers;

use App\Anagrafe\Persona\Models\Persona;
use App\Scuola\Models\Classe;
use App\Scuola\Models\ClasseTipo;
use App\Scuola\Models\Elaborato;
use Illuminate\Contracts\View\View;

/**
 * The scheda studente: the classi and the elaborati of a persona. It shows only the data of the scuola: the profile,
 * with the rest of the persona, is linked only for who can see the persone.
 */
final class StudentClassesController
{
    public function show(int $id): View
    {
        $query = Persona::query();
        $query->with('avatar')->select('id', 'nominativo', 'nome', 'cognome', 'data_nascita', 'sesso');
        $student = $query->findOrFail($id);

        // by ciclo, in the order of the cicli, each with its classi from the most recent anno scolastico
        $classiPerCiclo = Classe::frequentateDa($student->id)
            ->reverse()
            ->groupBy('tipo_ciclo')
            ->sortBy(fn ($classi, string $ciclo): int => (int) array_search($ciclo, array_keys(ClasseTipo::CICLI), true));

        $elaborati = Elaborato::query()
            ->select('elaborati.id', 'elaborati.collocazione', 'elaborati.titolo', 'elaborati.anno_scolastico', 'elaborati.classi')
            ->join('elaborati_studenti', 'elaborati.id', '=', 'elaborati_studenti.elaborato_id')
            ->where('elaborati_studenti.studente_id', $student->id)
            ->orderByDesc('elaborati.anno_scolastico')
            ->orderBy('elaborati.collocazione')
            ->get();

        return view('scuola.student.class.show', [
            'student' => $student,
            'classiPerCiclo' => $classiPerCiclo,
            'cicli' => ClasseTipo::CICLI,
            'elaborati' => $elaborati,
        ]);
    }
}
