<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Anagrafe\Persona\Models\Persona;
use App\Scuola\Models\Classe;
use App\View\Components\PersonaNome;
use Illuminate\Support\Facades\Date;
use Livewire\Attributes\Locked;

/**
 * Searches the adults present in Nomadelfia that can be added as coordinatori of a classe.
 */
final class SearchCoordinatoreClasse extends Autocomplete
{
    #[Locked]
    public int $classeId = 0;

    public function searchBy(string $term): array
    {
        return Classe::query()->findOrFail($this->classeId)
            ->coordinatoriPossibili($term)
            ->take(50)
            ->map(fn (object $persona): Option => $this->toOption($persona))
            ->values()
            ->all();
    }

    public function selected(array $ids): array
    {
        return Persona::query()
            ->with('avatar')
            ->whereIn('id', $ids)
            ->orderBy('nominativo')
            ->get()
            ->map(fn (object $persona): Option => $this->toOption($persona))
            ->all();
    }

    protected function selectedEvent(): string
    {
        return 'coordinatore-classe-selected';
    }

    private function toOption(object $persona): Option
    {
        $nascita = $persona->data_nascita ?? null;
        $anno = is_string($nascita) && $nascita !== '' ? Date::parse($nascita)->year : null;

        return Option::perPersona($persona, ($anno ? "({$anno}) " : '').PersonaNome::testo($persona));
    }
}
