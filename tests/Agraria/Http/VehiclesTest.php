<?php

declare(strict_types=1);

use App\Agraria\Models\Manutenzione;
use App\Agraria\Models\MezzoAgricolo;
use App\Agraria\Models\StoricoOre;

it('lowers the total hours of a vehicle keeping its chassis number and records the reading', function (): void {
    $this->travelTo('2026-12-01 10:00:00');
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
    expect(StoricoOre::where('mezzo_agricolo', $mezzo->id)->get(['data', 'tot_ore'])->toArray())
        ->toBe([['data' => '2026-12-01', 'tot_ore' => 1200]]);
});

it('records no reading when the edit keeps the total hours', function (): void {
    $mezzo = MezzoAgricolo::factory()->create(['tot_ore' => 1500]);
    login();

    $response = $this->put(route('agraria.vehicle.update'), [
        'id' => $mezzo->id,
        'nome' => 'NUOVO NOME',
        'telaio' => $mezzo->numero_telaio,
        'ore' => 1500,
    ]);

    $response->assertSessionHasNoErrors();
    expect($mezzo->refresh()->nome)->toBe('NUOVO NOME');
    expect(StoricoOre::where('mezzo_agricolo', $mezzo->id)->exists())->toBeFalse();
});

it('records the first reading when a vehicle is created', function (): void {
    $this->travelTo('2026-12-01 10:00:00');
    login();

    $response = $this->post(route('agraria.vehicle.store'), [
        'nome' => 'trattore nuovo',
        'telaio' => 'NUOVO'.fake()->unique()->numerify('######'),
        'ore' => 800,
    ]);

    $mezzo = MezzoAgricolo::where('nome', 'TRATTORE NUOVO')->latest('id')->firstOrFail();
    $response->assertRedirect(route('agraria.vehicle.show', ['id' => $mezzo->id]));
    expect($mezzo->tot_ore)->toBe(800);
    expect(StoricoOre::where('mezzo_agricolo', $mezzo->id)->get(['data', 'tot_ore'])->toArray())
        ->toBe([['data' => '2026-12-01', 'tot_ore' => 800]]);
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

it('clears a filter emptied in the edit form', function (): void {
    $mezzo = MezzoAgricolo::factory()->create(['filtro_olio' => 'OLIO VECCHIO']);
    login();

    $response = $this->put(route('agraria.vehicle.update'), [
        'id' => $mezzo->id,
        'nome' => $mezzo->nome,
        'telaio' => $mezzo->numero_telaio,
        'ore' => $mezzo->tot_ore,
        'olio' => '',
    ]);

    $response->assertSessionHasNoErrors();
    expect($mezzo->refresh()->filtro_olio)->toBeNull();
});

it('keeps what was typed when the new vehicle is not valid', function (): void {
    login();

    $response = $this->followingRedirects()
        ->from(route('agraria.vehicle.create'))
        ->post(route('agraria.vehicle.store'), [
            'nome' => 'TRATTORE BOZZA',
            'ore' => 300,
        ]);

    $response->assertOk()
        ->assertSee('Il numero di telaio è richiesto')
        ->assertSee('value="TRATTORE BOZZA"', false)
        ->assertSee('value="300"', false);
});
