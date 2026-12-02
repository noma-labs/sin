<?php

declare(strict_types=1);

use App\Agraria\Models\Manutenzione;
use App\Agraria\Models\ManutenzioneProgrammata;
use App\Agraria\Models\MezzoAgricolo;
use App\Agraria\Models\StoricoOre;

it('records a reading from the hours window of the vehicle page, also lower than now', function (): void {
    $this->travelTo('2026-12-01 10:00:00');
    $mezzo = MezzoAgricolo::factory()->create(['tot_ore' => 1500]);
    login();

    $response = $this->put(route('agraria.vehicle.hour.update', ['id' => $mezzo->id]), ['ore' => 1200]);

    $response->assertRedirect(route('agraria.vehicle.show', ['id' => $mezzo->id]))
        ->assertSessionHasNoErrors();
    expect($mezzo->refresh()->tot_ore)->toBe(1200);
    expect(StoricoOre::where('mezzo_agricolo', $mezzo->id)->get(['data', 'tot_ore'])->toArray())
        ->toBe([['data' => '2026-12-01', 'tot_ore' => 1200]]);
});

it('edits the vehicle details keeping the chassis number, without touching the hours', function (): void {
    $mezzo = MezzoAgricolo::factory()->create(['tot_ore' => 1500]);
    login();

    $response = $this->put(route('agraria.vehicle.update'), [
        'id' => $mezzo->id,
        'nome' => 'nuovo nome',
        'telaio' => $mezzo->numero_telaio,
        'ore' => 99,
    ]);

    $response->assertRedirect(route('agraria.vehicle.show', ['id' => $mezzo->id]))
        ->assertSessionHasNoErrors();
    expect($mezzo->refresh()->nome)->toBe('NUOVO NOME');
    expect($mezzo->tot_ore)->toBe(1500);
    expect(StoricoOre::where('mezzo_agricolo', $mezzo->id)->exists())->toBeFalse();
});

it('shows the details card in edit mode with the same fields, without the hours', function (): void {
    $mezzo = MezzoAgricolo::factory()->create(['filtro_olio' => 'OLIO X1']);
    login();

    $response = $this->get(route('agraria.vehicle.edit', ['id' => $mezzo->id]));

    $response->assertOk()
        ->assertSee('in modifica')
        ->assertSeeInOrder(['name="nome"', 'name="telaio"', 'name="gomme_ant"', 'name="gomme_post"', 'name="olio"', 'name="gasolio"', 'name="servizi"', 'name="aria_int"', 'name="aria_ext"'], false)
        ->assertSee('value="OLIO X1"', false)
        ->assertDontSee('name="ore"', false);
});

it('shows the vehicle details as text with the hours window and the last update', function (): void {
    $mezzo = MezzoAgricolo::factory()->create(['filtro_olio' => 'OLIO X1']);
    StoricoOre::create(['mezzo_agricolo' => $mezzo->id, 'data' => '2026-11-20', 'tot_ore' => $mezzo->tot_ore]);
    login();

    $response = $this->get(route('agraria.vehicle.show', ['id' => $mezzo->id]));

    $response->assertOk()
        ->assertSee('OLIO X1')
        ->assertDontSee('name="olio"', false)
        ->assertSee(route('agraria.vehicle.hour.update', ['id' => $mezzo->id]), false)
        ->assertSee('Ultimo aggiornamento: 20/11/2026');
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

it('rejects hours lower than a recorded maintenance', function (): void {
    $mezzo = MezzoAgricolo::factory()->create(['tot_ore' => 1600]);
    Manutenzione::factory()->create(['mezzo_agricolo' => $mezzo->id, 'data' => '2025-03-12', 'ore' => 1500]);
    login();

    $response = $this->put(route('agraria.vehicle.hour.update', ['id' => $mezzo->id]), ['ore' => 1499]);

    $response->assertSessionHasErrors([
        'ore' => 'Le ore totali non possono essere minori di quelle delle manutenzioni già registrate: 12/03/2025 (1500 ore). Correggi prima le manutenzioni.',
    ]);
    expect($mezzo->refresh()->tot_ore)->toBe(1600);
    expect(StoricoOre::where('mezzo_agricolo', $mezzo->id)->exists())->toBeFalse();
});

it('accepts hours equal to the last recorded maintenance', function (): void {
    $mezzo = MezzoAgricolo::factory()->create(['tot_ore' => 1600]);
    Manutenzione::factory()->create(['mezzo_agricolo' => $mezzo->id, 'ore' => 1500]);
    login();

    $response = $this->put(route('agraria.vehicle.hour.update', ['id' => $mezzo->id]), ['ore' => 1500]);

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

it('shows the hours left of the recorded scheduled maintenances and the never recorded ones as never done, last', function (): void {
    $mezzo = MezzoAgricolo::factory()->create(['tot_ore' => 1200]);
    $eseguita = ManutenzioneProgrammata::query()->where('ore', 100)->orderBy('id')->firstOrFail();
    $maiEseguita = ManutenzioneProgrammata::query()->where('ore', 100)->where('id', '!=', $eseguita->id)->orderBy('id')->firstOrFail();
    Manutenzione::factory()->create(['mezzo_agricolo' => $mezzo->id, 'ore' => 1150])->programmate()->attach($eseguita->id);
    login();

    $response = $this->get(route('agraria.vehicle.show', ['id' => $mezzo->id]));

    $response->assertOk()
        ->assertSeeInOrder([$eseguita->nome, 'scade tra: 50', $maiEseguita->nome, 'mai eseguita'])
        ->assertDontSee('scaduto da: 1100');
});
