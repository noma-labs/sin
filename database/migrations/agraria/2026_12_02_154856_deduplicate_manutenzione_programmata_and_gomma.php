<?php

declare(strict_types=1);

use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * The seed of the agraria tables ran twice in production and inserted again the scheduled maintenances and the tyres:
 * keeps the oldest row of each name, moves to it the maintenances and the vehicles of the copies and deletes the copies.
 * The deadlines of the maintenances are keyed by name, so a copy never used hid the maintenances done.
 */
final class DeduplicateManutenzioneProgrammataAndGomma extends Migration
{
    public $connection = 'db_agraria';

    public function up(): void
    {
        $db = DB::connection($this->connection);

        $db->transaction(function () use ($db): void {
            foreach ($this->copie($db, 'manutenzione_programmata') as $tieni => $copie) {
                $this->avvisaSeOreDiverse($db, $tieni, $copie);
                foreach ($copie as $copia) {
                    $manutenzioniConTieni = $db->table('manutenzione_tipo')->where('tipo', $tieni)->pluck('manutenzione');
                    $db->table('manutenzione_tipo')->where('tipo', $copia)->whereIn('manutenzione', $manutenzioniConTieni)->delete();
                    $db->table('manutenzione_tipo')->where('tipo', $copia)->update(['tipo' => $tieni]);
                }
                $db->table('manutenzione_programmata')->whereIn('id', $copie)->delete();
            }

            foreach ($this->copie($db, 'gomma') as $tieni => $copie) {
                $db->table('mezzo_agricolo')->whereIn('gomme_ant', $copie)->update(['gomme_ant' => $tieni]);
                $db->table('mezzo_agricolo')->whereIn('gomme_post', $copie)->update(['gomme_post' => $tieni]);
                $db->table('gomma')->whereIn('id', $copie)->delete();
            }
        });
    }

    public function down(): void {}

    /**
     * The copies of each name, keyed by the oldest row of that name.
     *
     * @return Collection<int, Collection<int, int>>
     */
    private function copie(ConnectionInterface $db, string $tabella): Collection
    {
        return $db->table($tabella)
            ->orderBy('id')
            ->get(['id', 'nome'])
            ->groupBy('nome')
            ->filter(fn (Collection $righe): bool => $righe->count() > 1)
            ->mapWithKeys(fn (Collection $righe): array => [
                (int) $righe->first()->id => $righe->skip(1)->pluck('id')->map(fn (mixed $id): int => (int) $id)->values(),
            ]);
    }

    /**
     * @param  Collection<int, int>  $copie
     */
    private function avvisaSeOreDiverse(ConnectionInterface $db, int $tieni, Collection $copie): void
    {
        $ore = $db->table('manutenzione_programmata')->whereIn('id', $copie->concat([$tieni])->all())->pluck('ore', 'id');
        if ($ore->unique()->count() > 1) {
            Log::warning('Manutenzione programmata '.$tieni.' tenuta con le sue ore, ma le copie ne avevano altre: '.$ore->toJson());
        }
    }
}
