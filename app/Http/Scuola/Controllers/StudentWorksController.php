<?php

declare(strict_types=1);

namespace App\Scuola\Controllers;

use Illuminate\Http\RedirectResponse;

/**
 * The elaborati of a studente are in their scheda studente: the old page of the elaborati leads there.
 */
final class StudentWorksController
{
    public function show(int $id): RedirectResponse
    {
        return redirect()->to(route('scuola.student.classes.show', $id).'#elaborati');
    }
}
