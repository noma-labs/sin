<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Anagrafe\Persona\Models\Persona;
use App\Scuola\Models\Anno;
use App\Scuola\Models\Classe;
use App\Scuola\Models\Elaborato;
use App\Scuola\Models\Studente;
use App\Scuola\QueryBuilders\StudenteQueryBuilder;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * The list of the studenti of an elaborato, changed on the page before it is saved: the studenti of whole classes
 * are added in one go, a single persona is added from the search and each studente is removed by hand.
 * The list is saved by the form of the page, so it goes through the routes and their middleware.
 */
final class StudentiElaborato extends Component
{
    #[Locked]
    public int $elaboratoId;

    /**
     * The studenti saved on the elaborato, to show what is new and what is removed.
     *
     * @var list<int>
     */
    #[Locked]
    public array $salvati = [];

    /** @var list<int> */
    public array $studenti = [];

    public ?int $annoId = null;

    /** @var list<int> */
    public array $classiScelte = [];

    public string $cerca = '';

    public function mount(Elaborato $elaborato): void
    {
        $this->elaboratoId = $elaborato->id;
        $this->salvati = self::interi($elaborato->studenti()->pluck('persone.id')->all());
        $this->studenti = $this->salvati;
        $annoId = Anno::query()->where('scolastico', $elaborato->getAttribute('anno_scolastico'))->value('id')
            ?? Anno::query()->orderByDesc('scolastico')->value('id');
        $this->annoId = is_numeric($annoId) ? (int) $annoId : null;
    }

    public function updatedAnnoId(): void
    {
        $this->classiScelte = [];
    }

    /**
     * Adds the studenti of the chosen classes, keeping the ones already in the list.
     */
    public function aggiungiClassi(): void
    {
        if ($this->annoId === null || $this->classiScelte === []) {
            return;
        }

        $ids = self::interi($this->studentiInAnno($this->annoId)
            ->whereIn('db_scuola.classi.id', $this->classiScelte)
            ->pluck('persone.id')
            ->all());

        $this->studenti = array_values(array_unique([...$this->studenti, ...$ids]));
        $this->classiScelte = [];
    }

    public function aggiungi(int $id): void
    {
        if (! in_array($id, $this->studenti, true)) {
            $this->studenti[] = $id;
        }
        $this->cerca = '';
    }

    /**
     * Drops the changes not saved: the list goes back to the studenti of the elaborato.
     */
    public function annulla(): void
    {
        $this->studenti = $this->salvati;
        $this->classiScelte = [];
        $this->cerca = '';
    }

    /**
     * Empties the list: the saved studenti stay shown as removed until the list is saved.
     */
    public function rimuoviTutti(): void
    {
        $this->studenti = [];
    }

    public function rimuovi(int $id): void
    {
        $this->studenti = array_values(array_filter($this->studenti, fn (int $studente): bool => $studente !== $id));
    }

    public function render(): View
    {
        $rimossi = array_values(array_diff($this->salvati, $this->studenti));
        $persone = $this->persone([...$this->studenti, ...$rimossi]);
        $classeDi = $this->annoId === null ? collect() : $this->studentiInAnno($this->annoId)
            ->whereIn('persone.id', $persone->keys())
            ->pluck('db_scuola.tipo.nome', 'persone.id');

        return view('livewire.studenti-elaborato', [
            'anni' => Anno::query()->orderByDesc('scolastico')->get(['id', 'scolastico']),
            'classi' => $this->classi(),
            'righe' => $persone->only($this->studenti)->sortBy(fn (Persona $persona): string => $persona->cognome.' '.$persona->nome)->values(),
            'rimossi' => $persone->only($rimossi)->values(),
            'nuovi' => array_values(array_diff($this->studenti, $this->salvati)),
            'classeDi' => $classeDi,
            'risultati' => $this->risultati(),
        ]);
    }

    /**
     * @param  array<array-key, mixed>  $valori
     * @return list<int>
     */
    private static function interi(array $valori): array
    {
        return array_values(array_map(fn (mixed $valore): int => is_numeric($valore) ? (int) $valore : 0, $valori));
    }

    /**
     * @param  list<int>  $ids
     * @return Collection<int, Persona>
     */
    private function persone(array $ids): Collection
    {
        $query = $this->personeQuery();
        $query->whereIn('id', $ids);

        return $query->get()->keyBy(fn (Persona $persona): int => $persona->id);
    }

    /**
     * The classes of the chosen anno, in the order of the school, with how many studenti "Aggiungi" would add from each one.
     *
     * @return Collection<int, array{id: int, nome: string, studenti: int}>
     */
    private function classi(): Collection
    {
        if ($this->annoId === null) {
            return collect();
        }

        $studentiPerClasse = $this->studentiInAnno($this->annoId)
            ->reorder()
            ->groupBy('db_scuola.classi.id')
            ->selectRaw('db_scuola.classi.id as classe_id, count(distinct persone.id) as studenti')
            ->pluck('studenti', 'classe_id');

        return Classe::query()
            ->where('anno_id', $this->annoId)
            ->with('tipo')
            ->get()
            ->sortBy(fn (Classe $classe): int => $classe->tipo->ord)
            ->map(fn (Classe $classe): array => [
                'id' => $classe->id,
                'nome' => $classe->tipo->nome,
                'studenti' => is_numeric($studentiPerClasse[$classe->id] ?? null) ? (int) $studentiPerClasse[$classe->id] : 0,
            ])
            ->values();
    }

    /**
     * The persone matching the search that are not in the list yet.
     *
     * @return Collection<int, Persona>
     */
    private function risultati(): Collection
    {
        if (mb_strlen(mb_trim($this->cerca)) < 3) {
            return collect();
        }

        $query = $this->personeQuery();
        $query->where(Persona::cercaNomeCompleto($this->cerca));
        $query->whereNotIn('id', $this->studenti);
        $query->orderBy('nominativo');
        $query->limit(10);

        return $query->get();
    }

    /**
     * @return Builder<Persona>
     */
    private function personeQuery(): Builder
    {
        $query = Persona::query();
        // with the avatar: the persone are shown with their face, or their initials on the color of the sesso
        $query->select('id', 'nome', 'cognome', 'nominativo', 'data_nascita', 'sesso');
        $query->with('avatar');

        return $query;
    }

    private function studentiInAnno(int $annoId): StudenteQueryBuilder
    {
        /** @var StudenteQueryBuilder $studenti */
        $studenti = Studente::query();

        return $studenti->InAnnoScolastico($annoId);
    }
}
