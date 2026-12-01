<?php

declare(strict_types=1);

use App\Agraria\Models\Manutenzione;
use App\Agraria\Models\MezzoAgricolo;
use App\Agraria\Models\StoricoOre;

it('lowers the total hours of a vehicle keeping its chassis number', function (): void {
    $mezzo = MezzoAgricolo::factory()->create(['tot_ore' => 1500]);
    login();

    $response = $this->put(route('agraria.vehicle.update'), [
        'id' => $mezzo->id,
        'nome' => $mezzo->nome,
        'telaio' => $mezzo->numero_telaio,
        'ore' => 1200,
    ]);

    $response->assertRedirect(route('agraria.vehicle.show', ['id' => $mezzo->id]))
        ->assertSessionHasNoErrors();
    expect($mezzo->refresh()->tot_ore)->toBe(1200);
    expect(StoricoOre::where('mezzo_agricolo', $mezzo->id)->exists())->toBeFalse();
});

it('rejects total hours lower than a recorded maintenance', function (): void {
    $mezzo = MezzoAgricolo::factory()->create(['tot_ore' => 1600]);
    Manutenzione::factory()->create(['mezzo_agricolo' => $mezzo->id, 'data' => '2025-03-12', 'ore' => 1500]);
    login();

    $response = $this->put(route('agraria.vehicle.update'), [
        'id' => $mezzo->id,
        'nome' => $mezzo->nome,
        'telaio' => $mezzo->numero_telaio,
        'ore' => 1499,
    ]);

    $response->assertSessionHasErrors([
        'ore' => 'Le ore totali non possono essere minori di quelle delle manutenzioni già registrate: 12/03/2025 (1500 ore). Correggi prima le manutenzioni.',
    ]);
    expect($mezzo->refresh()->tot_ore)->toBe(1600);
});

it('accepts total hours equal to the last recorded maintenance', function (): void {
    $mezzo = MezzoAgricolo::factory()->create(['tot_ore' => 1600]);
    Manutenzione::factory()->create(['mezzo_agricolo' => $mezzo->id, 'ore' => 1500]);
    login();

    $response = $this->put(route('agraria.vehicle.update'), [
        'id' => $mezzo->id,
        'nome' => $mezzo->nome,
        'telaio' => $mezzo->numero_telaio,
        'ore' => 1500,
    ]);

    $response->assertSessionHasNoErrors();
    expect($mezzo->refresh()->tot_ore)->toBe(1500);
});

it('rejects a chassis number used by another vehicle', function (): void {
    $altro = MezzoAgricolo::factory()->create();
    $mezzo = MezzoAgricolo::factory()->create();
    $telaio = $mezzo->numero_telaio;
    login();

    $response = $this->put(route('agraria.vehicle.update'), [
        'id' => $mezzo->id,
        'nome' => $mezzo->nome,
        'telaio' => $altro->numero_telaio,
        'ore' => $mezzo->tot_ore,
    ]);

    $response->assertSessionHasErrors(['telaio' => 'Il numero di telaio inserito è già presente su un altro mezzo']);
    expect($mezzo->refresh()->numero_telaio)->toBe($telaio);
});
