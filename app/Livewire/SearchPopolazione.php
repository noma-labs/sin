<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Anagrafe\Persona\Models\Persona;
use App\Nomadelfia\PopolazioneNomadelfia\Models\PopolazioneNomadelfia;
use App\View\Components\PersonaNome;

final class SearchPopolazione extends Autocomplete
{
    public function searchBy(string $term): array
    {

        $persone = PopolazioneNomadelfia::presenteByNomeCognomeNominativo($term)
            ->leftJoin('persone_avatar', 'persone_avatar.persona_id', '=', 'persone.id')
            ->addSelect('persone_avatar.avatar_path', 'persone_avatar.updated_at as avatar_aggiornato_il')
            ->orderBy('nominativo')
            ->get();

        $options = [];
        foreach ($persone as $persona) {
            $year = \Illuminate\Support\Facades\Date::createFromFormat('Y-m-d', $persona->data_nascita)->year;
            $options[] = Option::perPersona($persona, "($year) ".PersonaNome::testo($persona));
        }

        return $options;
    }

    public function selected(array|int $ids): array
    {
        $persone = Persona::query()
            ->with('avatar')
            ->whereIn('id', $ids)
            ->orderBy('nominativo')
            ->get();

        $selected = [];
        foreach ($persone as $persona) {
            $year = \Illuminate\Support\Facades\Date::createFromFormat('Y-m-d', $persona->data_nascita)->year;
            $selected[] = Option::perPersona($persona, "($year) ".PersonaNome::testo($persona));
        }

        return $selected;
    }
}
