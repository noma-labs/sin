<?php

declare(strict_types=1);

use App\Agraria\Models\MezzoAgricolo;
use App\Agraria\Models\StoricoOre;
use Illuminate\Support\Facades\Log;

/**
 * The migration already ran on the test database: these tests add rows with only the increment and rebuild the readings again.
 */
function migrazioneLettureOre(): AddTotOreToStoricoOreTable
{
    if (! class_exists(AddTotOreToStoricoOreTable::class)) {
        require_once database_path('migrations/agraria/2026_12_01_124953_add_tot_ore_to_storico_ore_table.php');
    }

    return new AddTotOreToStoricoOreTable;
}

it('rebuilds the readings backwards from the current total hours', function (): void {
    $mezzo = MezzoAgricolo::factory()->create(['tot_ore' => 1000]);
    $gennaio = StoricoOre::create(['mezzo_agricolo' => $mezzo->id, 'data' => '2026-01-10', 'ore' => 100]);
    $febbraio = StoricoOre::create(['mezzo_agricolo' => $mezzo->id, 'data' => '2026-02-10', 'ore' => 50]);
    $febbraioDopo = StoricoOre::create(['mezzo_agricolo' => $mezzo->id, 'data' => '2026-02-10', 'ore' => 30]);

    migrazioneLettureOre()->ricostruisciLetture();

    expect($febbraioDopo->refresh()->tot_ore)->toBe(1000);
    expect($febbraio->refresh()->tot_ore)->toBe(970);
    expect($gennaio->refresh()->tot_ore)->toBe(920);
});

it('leaves without readings and logs a vehicle whose increments exceed its total hours', function (): void {
    Log::spy();
    $mezzo = MezzoAgricolo::factory()->create(['nome' => 'TRATTORE CORRETTO', 'tot_ore' => 50]);
    $riga = StoricoOre::create(['mezzo_agricolo' => $mezzo->id, 'data' => '2026-01-10', 'ore' => 100]);

    migrazioneLettureOre()->ricostruisciLetture();

    expect($riga->refresh()->tot_ore)->toBeNull();
    Log::shouldHaveReceived('warning')->once()
        ->withArgs(fn (string $messaggio): bool => str_contains($messaggio, "TRATTORE CORRETTO (id {$mezzo->id})"));
});

it('leaves a vehicle that already has a reading as it is', function (): void {
    $mezzo = MezzoAgricolo::factory()->create(['tot_ore' => 1000]);
    $vecchia = StoricoOre::create(['mezzo_agricolo' => $mezzo->id, 'data' => '2026-01-10', 'ore' => 100]);
    StoricoOre::create(['mezzo_agricolo' => $mezzo->id, 'data' => '2026-02-10', 'ore' => 50, 'tot_ore' => 1000]);

    migrazioneLettureOre()->ricostruisciLetture();

    expect($vecchia->refresh()->tot_ore)->toBeNull();
});
