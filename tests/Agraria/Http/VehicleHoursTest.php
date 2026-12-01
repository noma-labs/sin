<?php

declare(strict_types=1);

use App\Agraria\Models\MezzoAgricolo;
use App\Agraria\Models\StoricoOre;

it('updates only the vehicles whose hours are filled in', function (): void {
    $this->travelTo('2026-12-01 10:00:00');
    $aggiornato = MezzoAgricolo::factory()->create(['tot_ore' => 100]);
    $invariato = MezzoAgricolo::factory()->create(['tot_ore' => 200]);
    login();

    $response = $this->post(route('agraria.vehicle.hour.store'), [
        'id'.$aggiornato->id => 150,
        'id'.$invariato->id => '',
    ]);

    $response->assertRedirect(route('agraria.index'))
        ->assertSessionHasNoErrors();
    expect($aggiornato->refresh()->tot_ore)->toBe(150);
    expect(StoricoOre::where('mezzo_agricolo', $aggiornato->id)->get(['data', 'ore'])->toArray())
        ->toBe([['data' => '2026-12-01', 'ore' => 50]]);
    expect($invariato->refresh()->tot_ore)->toBe(200);
    expect(StoricoOre::where('mezzo_agricolo', $invariato->id)->exists())->toBeFalse();
});

it('rejects hours lower than the current ones', function (): void {
    $mezzo = MezzoAgricolo::factory()->create(['nome' => 'TRATTORE ORE', 'tot_ore' => 100]);
    login();

    $response = $this->post(route('agraria.vehicle.hour.store'), [
        'id'.$mezzo->id => 99,
    ]);

    $response->assertSessionHasErrors([
        'id'.$mezzo->id => 'Le ore per il mezzo TRATTORE ORE devono essere maggiori o uguali a 100',
    ]);
    expect($mezzo->refresh()->tot_ore)->toBe(100);
    expect(StoricoOre::where('mezzo_agricolo', $mezzo->id)->exists())->toBeFalse();
});

it('asks for the hours of at least one vehicle', function (): void {
    login();

    $response = $this->post(route('agraria.vehicle.hour.store'), []);

    $response->assertRedirect(route('agraria.vehicle.hour.create'))
        ->assertSessionHasErrors(['ore' => 'Inserisci le nuove ore di almeno un mezzo']);
});

it('reports a vehicle as late when its hours were not updated in the last 30 days', function (?string $ultimoAggiornamento, bool $daAggiornare): void {
    $this->travelTo('2026-12-01 10:00:00');
    $mezzo = MezzoAgricolo::factory()->create();
    if ($ultimoAggiornamento !== null) {
        StoricoOre::create(['data' => $ultimoAggiornamento, 'ore' => 10, 'mezzo_agricolo' => $mezzo->id]);
    }

    $risultato = $mezzo->oreDaAggiornare();

    expect($risultato)->toBe($daAggiornare);
})->with([
    'never updated' => [null, true],
    'updated 31 days ago' => ['2026-10-31', true],
    'updated 30 days ago' => ['2026-11-01', false],
]);

it('names the late vehicles in the agraria home warning, escaping their names', function (): void {
    MezzoAgricolo::factory()->create(['nome' => 'TRATTORE <b>MAI</b>']);
    login();

    $response = $this->get(route('agraria.index'));

    $response->assertOk()
        ->assertSee('Le ore lavorative di questi mezzi non sono state aggiornate da più di 30 giorni')
        ->assertSee('TRATTORE &lt;b&gt;MAI&lt;/b&gt;', false)
        ->assertDontSee('TRATTORE <b>MAI</b>', false);
});

it('shows the last hours update of each vehicle on the hours page', function (): void {
    $this->travelTo('2026-12-01 10:00:00');
    $mezzo = MezzoAgricolo::factory()->create();
    StoricoOre::create(['data' => '2026-11-20', 'ore' => 10, 'mezzo_agricolo' => $mezzo->id]);
    login();

    $response = $this->get(route('agraria.vehicle.hour.create'));

    $response->assertOk()
        ->assertSeeInOrder([$mezzo->nome, '20/11/2026']);
});

it('links the hours page from the agraria menu', function (): void {
    login();

    $response = $this->get(route('agraria.vehichles.index'));

    $response->assertOk()
        ->assertSee(route('agraria.vehicle.hour.create'), false);
});

it('shows the hours history on the vehicle page', function (): void {
    $mezzo = MezzoAgricolo::factory()->create();
    StoricoOre::create(['data' => '2025-03-12', 'ore' => 40, 'mezzo_agricolo' => $mezzo->id]);
    login();

    $response = $this->get(route('agraria.vehicle.show', ['id' => $mezzo->id]));

    $response->assertOk()
        ->assertSee('Storico Ore')
        ->assertSeeInOrder(['12/03/2025', '+40']);
});
