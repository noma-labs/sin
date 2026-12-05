<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Scuola\Models\Classe;
use App\View\Components\PersonaNome;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Date;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * All the persone that can still become alunni of a classe (of its age and in no classe of its anno),
 * grouped by year of birth with a checkbox each, to see who is missing and pick them.
 * Loaded lazily, when the modal that holds it is opened.
 */
final class AlunniDaAssegnare extends Component
{
    #[Locked]
    public int $classeId = 0;

    public function placeholder(): string
    {
        return '<div class="text-body-secondary small py-4 text-center">Caricamento delle persone da assegnare…</div>';
    }

    public function render(): View
    {
        $persone = Classe::query()->findOrFail($this->classeId)->alunniPossibili();

        $perAnnoDiNascita = $persone
            ->map(fn (object $persona): array => [
                'persona' => $persona,
                'nome' => PersonaNome::testo($persona),
                'famiglia' => is_string($persona->famigliaEnrico ?? null) ? $persona->famigliaEnrico : null,
            ])
            ->groupBy(function (array $riga): string {
                $nascita = $riga['persona']->data_nascita ?? null;

                return is_string($nascita) && $nascita !== '' ? (string) Date::parse($nascita)->year : 'Senza data di nascita';
            });

        return view('livewire.alunni-da-assegnare', [
            'totale' => $persone->count(),
            'perAnnoDiNascita' => $perAnnoDiNascita,
        ]);
    }
}
