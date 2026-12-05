<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Anagrafe\Persona\Models\Persona;
use App\View\Components\PersonaNome;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;

/**
 * Searches, with their avatar, the studenti that made at least one elaborato: choosing one opens the elaborati
 * filtered by them, keeping the other filters of the page.
 */
final class SearchStudenteElaborati extends Autocomplete
{
    /**
     * The other filters of the elaborati page, kept when a studente is chosen.
     *
     * @var array<string, string>
     */
    #[Locked]
    public array $filtri = [];

    public function searchBy(string $term): array
    {
        $query = $this->studenti();
        $query->where(Persona::cercaNomeCompleto($term))->limit(50);

        return $query->get()
            ->map(fn (Persona $persona): Option => $this->toOption($persona))
            ->all();
    }

    public function selected(array $ids): array
    {
        $query = $this->studenti();
        $query->whereIn('persone.id', $ids);

        return $query->get()
            ->map(fn (Persona $persona): Option => $this->toOption($persona))
            ->all();
    }

    #[On('studente-elaborati-selected')]
    public function filtra(int|string $id): void
    {
        $this->redirectRoute('scuola.elaborati.index', [...$this->filtri, 'studente' => $id]);
    }

    protected function selectedEvent(): string
    {
        return 'studente-elaborati-selected';
    }

    /**
     * @return Builder<Persona>
     */
    private function studenti(): Builder
    {
        $numeroElaborati = DB::table('db_scuola.elaborati_studenti')
            ->selectRaw('count(*)')
            ->whereColumn('db_scuola.elaborati_studenti.studente_id', 'persone.id');

        $query = Persona::query();
        $query->with('avatar')
            ->select('persone.id', 'persone.nominativo', 'persone.nome', 'persone.cognome', 'persone.data_nascita', 'persone.sesso')
            ->addSelect(['numero_elaborati' => $numeroElaborati])
            ->whereIn('persone.id', DB::table('db_scuola.elaborati_studenti')->select('studente_id'))
            ->orderBy('nominativo');

        return $query;
    }

    private function toOption(Persona $persona): Option
    {
        $anno = empty($persona->data_nascita) ? null : Date::parse($persona->data_nascita)->year;
        $numeroElaborati = $persona->getAttribute('numero_elaborati');
        $numero = is_numeric($numeroElaborati) ? (int) $numeroElaborati : 0;
        $label = ($anno ? "({$anno}) " : '').PersonaNome::testo($persona).' · '.$numero.($numero === 1 ? ' elaborato' : ' elaborati');

        return Option::perPersona($persona, $label);
    }
}
