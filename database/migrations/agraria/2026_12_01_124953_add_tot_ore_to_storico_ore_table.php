<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

final class AddTotOreToStoricoOreTable extends Migration
{
    public $connection = 'db_agraria';

    public function up(): void
    {
        Schema::connection($this->connection)->table('storico_ore', function (Blueprint $table): void {
            $table->unsignedInteger('tot_ore')->nullable()->after('ore');
            // the new rows save only the reading: the increment is going to be dropped
            $table->integer('ore')->nullable()->change();
        });

        $this->ricostruisciLetture();
    }

    public function down(): void
    {
        DB::connection($this->connection)->table('storico_ore')->whereNull('ore')->update(['ore' => 0]);

        Schema::connection($this->connection)->table('storico_ore', function (Blueprint $table): void {
            $table->dropColumn('tot_ore');
            $table->integer('ore')->nullable(false)->change();
        });
    }

    /**
     * Fills the reading of the hour meter of the rows that have only the increment, going backwards from the
     * current total hours of the vehicle: the reading of a row is the total hours minus the increments of the later rows.
     * A vehicle whose readings would go below zero (its hours were corrected outside the history) keeps no reading,
     * and a vehicle that already has a reading is left as it is.
     */
    public function ricostruisciLetture(): void
    {
        $db = DB::connection($this->connection);
        $mezziIncoerenti = [];

        foreach ($db->table('mezzo_agricolo')->get(['id', 'nome', 'tot_ore']) as $mezzo) {
            $righe = $db->table('storico_ore')
                ->where('mezzo_agricolo', $mezzo->id)
                ->orderByDesc('data')
                ->orderByDesc('id')
                ->get(['id', 'ore', 'tot_ore']);
            if ($righe->contains(fn (stdClass $riga): bool => $riga->tot_ore !== null)) {
                continue;
            }

            $lettura = (int) $mezzo->tot_ore;
            $letture = [];
            foreach ($righe as $riga) {
                $letture[$riga->id] = $lettura;
                $lettura -= (int) $riga->ore;
            }

            if ($lettura < 0) {
                $mezziIncoerenti[] = $mezzo->nome.' (id '.$mezzo->id.')';

                continue;
            }

            foreach ($letture as $id => $totOre) {
                $db->table('storico_ore')->where('id', $id)->update(['tot_ore' => $totOre]);
            }
        }

        if ($mezziIncoerenti !== []) {
            Log::warning("Storico ore senza lettura: gli incrementi superano le ore totali di questi mezzi:\n".implode("\n", $mezziIncoerenti));
        }
    }
}
