<?php

declare(strict_types=1);

use App\Agraria\Models\Gomma;
use App\Agraria\Models\Manutenzione;
use App\Agraria\Models\ManutenzioneProgrammata;
use App\Agraria\Models\MezzoAgricolo;
use Illuminate\Support\Facades\DB;

/**
 * The migration already ran on the test database: these tests add the copies and run it again.
 */
function migrazioneDeduplicaProgrammate(): DeduplicateManutenzioneProgrammataAndGomma
{
    if (! class_exists(DeduplicateManutenzioneProgrammataAndGomma::class)) {
        require_once database_path('migrations/agraria/2026_12_02_154856_deduplicate_manutenzione_programmata_and_gomma.php');
    }

    return new DeduplicateManutenzioneProgrammataAndGomma;
}

it('moves the maintenances of a copied scheduled maintenance to the oldest one and deletes the copy', function (): void {
    $originale = ManutenzioneProgrammata::query()->where('nome', 'INGRASSATURA GENERALE')->orderBy('id')->firstOrFail();
    $copia = ManutenzioneProgrammata::query()->create(['nome' => $originale->nome, 'ore' => $originale->ore]);
    $mezzo = MezzoAgricolo::factory()->create(['tot_ore' => 12575]);
    $soloCopia = Manutenzione::factory()->create(['mezzo_agricolo' => $mezzo->id, 'data' => '2026-10-09', 'ore' => 12547]);
    $soloCopia->programmate()->attach($copia->id);
    $entrambe = Manutenzione::factory()->create(['mezzo_agricolo' => $mezzo->id, 'data' => '2026-07-08', 'ore' => 12460]);
    $entrambe->programmate()->attach([$originale->id, $copia->id]);

    migrazioneDeduplicaProgrammate()->up();

    expect(ManutenzioneProgrammata::query()->where('nome', $originale->nome)->pluck('id')->all())->toBe([$originale->id]);
    expect(DB::connection('db_agraria')->table('manutenzione_tipo')->whereIn('manutenzione', [$soloCopia->id, $entrambe->id])->orderBy('manutenzione')->get(['manutenzione', 'tipo'])->map(fn (stdClass $riga): array => (array) $riga)->all())
        ->toBe([
            ['manutenzione' => $soloCopia->id, 'tipo' => $originale->id],
            ['manutenzione' => $entrambe->id, 'tipo' => $originale->id],
        ]);
    expect($mezzo->scadenzaManutenzioni()->get($originale->nome))->toBe(72);
});

it('moves the vehicles of a copied tyre to the oldest one and deletes the copy', function (): void {
    $originale = Gomma::query()->create(['nome' => '999/99 R99']);
    $copia = Gomma::query()->create(['nome' => '999/99 R99']);
    $mezzo = MezzoAgricolo::factory()->create(['gomme_ant' => $copia->id, 'gomme_post' => $copia->id]);

    migrazioneDeduplicaProgrammate()->up();

    expect(Gomma::query()->where('nome', '999/99 R99')->pluck('id')->all())->toBe([$originale->id]);
    expect($mezzo->refresh()->only(['gomme_ant', 'gomme_post']))->toBe(['gomme_ant' => $originale->id, 'gomme_post' => $originale->id]);
});
