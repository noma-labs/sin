<?php

declare(strict_types=1);

use App\Agraria\Models\Manutenzione;
use App\Agraria\Models\ManutenzioneProgrammata;
use App\Agraria\Models\MezzoAgricolo;
use App\Agraria\Models\StoricoOre;

it('open the maintenance page', function (): void {
    login();

    $this->get(route('agraria.maintenanace.search.show'))
        ->assertSuccessful()
        ->assertSee('Manutenzione');
});

it('records the reading at the date of a new maintenance with more hours than the vehicle', function (): void {
    $m = new MezzoAgricolo();
    $m->nome = 'test';
    $m->numero_telaio = 'test';
    $m->tot_ore = 10;
    $m->save();

    login();

    $this->post(route('agraria.maintenanace.create'), [
        'mezzo' => $m->id,
        'data' => '2021-01-01',
        'ore' => 20,
        'persona' => 'test',
        'straordinarie' => 'test',
    ])->assertSessionHasNoErrors();

    expect(MezzoAgricolo::findOrFail($m->id)->tot_ore)->toBe(20);
    expect(StoricoOre::where('mezzo_agricolo', $m->id)->get(['data', 'tot_ore'])->toArray())
        ->toBe([['data' => '2021-01-01', 'tot_ore' => 20]]);
});

it('updates a manutenzione', function () {
    // Arrange
    $mezzo = MezzoAgricolo::factory()->create();
    $programmata = ManutenzioneProgrammata::first();
    $manutenzione = Manutenzione::factory()->create([
        'mezzo_agricolo' => $mezzo->id,
        'data' => '2024-01-01',
        'ore' => 100,
        'spesa' => 50,
        'persona' => 'Mario',
        'lavori_extra' => 'Cambio olio',
    ]);
    $manutenzione->programmate()->attach($programmata->id);

    login();

    // Act
    $response = $this->put(route('agraria.maintenanace.update', $manutenzione->id), [
        'mezzo' => $mezzo->id,
        'data' => '2024-02-02',
        'ore' => 200,
        'spesa' => 99.99,
        'persona' => 'Luigi',
        'straordinarie' => 'Filtro aria',
        'programmate' => [$programmata->id],
    ]);

    // Assert
    $response->assertRedirect(route('agraria.maintenanace.show', $manutenzione->id));
    $manutenzione->refresh();
    expect($manutenzione->data)->toBe('2024-02-02');
    expect($manutenzione->ore)->toBe(200);
    expect($manutenzione->spesa)->toBe(99.99);
    expect($manutenzione->persona)->toBe('Luigi');
    expect($manutenzione->lavori_extra)->toBe('Filtro aria');
    expect($manutenzione->programmate->contains($programmata->id))->toBeTrue();
});

it('links the maintenance detail to its vehicle', function (): void {
    $mezzo = MezzoAgricolo::factory()->create();
    $manutenzione = Manutenzione::factory()->create(['mezzo_agricolo' => $mezzo->id]);
    login();

    $response = $this->get(route('agraria.maintenanace.show', $manutenzione->id));

    $response->assertOk()
        ->assertSee(route('agraria.vehicle.show', ['id' => $mezzo->id]), false)
        ->assertSee($mezzo->nome);
});

it('saves a new maintenance with an empty expense and goes back to the vehicle', function (): void {
    $mezzo = MezzoAgricolo::factory()->create(['tot_ore' => 100]);
    login();

    $response = $this->post(route('agraria.maintenanace.store'), [
        'mezzo' => $mezzo->id,
        'data' => '2026-11-30',
        'ore' => 90,
        'spesa' => '',
        'persona' => 'Mario',
        'straordinarie' => 'Cambio olio',
    ]);

    $response->assertRedirect(route('agraria.vehicle.show', ['id' => $mezzo->id]))
        ->assertSessionHasNoErrors();
    expect(Manutenzione::where('mezzo_agricolo', $mezzo->id)->sole()->spesa)->toBe(0.0);
});

it('keeps what was typed when the new maintenance has no work', function (): void {
    $mezzo = MezzoAgricolo::factory()->create();
    login();

    $response = $this->followingRedirects()
        ->from(route('agraria.maintenanace.create'))
        ->post(route('agraria.maintenanace.store'), [
            'mezzo' => $mezzo->id,
            'data' => '2026-11-30',
            'ore' => 90,
            'spesa' => '12.50',
            'persona' => 'PERSONA BOZZA',
        ]);

    $response->assertOk()
        ->assertSee('Almeno una manutenzione programmata o straordinaria deve essere fornita')
        ->assertSee('value="12.50"', false)
        ->assertSee('value="PERSONA BOZZA"', false);
});

it('keeps the ticked scheduled maintenances when the new maintenance is not valid', function (): void {
    $programmata = ManutenzioneProgrammata::query()->firstOrFail();
    login();

    $response = $this->followingRedirects()
        ->from(route('agraria.maintenanace.create'))
        ->post(route('agraria.maintenanace.store'), [
            'programmate' => [$programmata->id],
            'straordinarie' => 'LAVORO BOZZA',
        ]);

    $response->assertOk()
        ->assertSee('La persona è richiesta')
        ->assertSee('LAVORO BOZZA')
        ->assertSeeInOrder(['id="programmata_'.$programmata->id.'"', 'checked'], false);
});

it('deletes a maintenance and goes back to the vehicle', function (): void {
    $mezzo = MezzoAgricolo::factory()->create();
    $manutenzione = Manutenzione::factory()->create(['mezzo_agricolo' => $mezzo->id]);
    login();

    $response = $this->delete(route('agraria.maintenanace.destroy', $manutenzione->id));

    $response->assertRedirect(route('agraria.vehicle.show', ['id' => $mezzo->id]));
    $this->assertModelMissing($manutenzione);
});

it('opens a new maintenance from the vehicle page with the vehicle selected', function (): void {
    $mezzo = MezzoAgricolo::factory()->create();
    login();
    $nuovaManutenzione = route('agraria.maintenanace.create', ['mezzo' => $mezzo->id]);

    $this->get(route('agraria.vehicle.show', ['id' => $mezzo->id]))
        ->assertOk()
        ->assertSee($nuovaManutenzione, false);
    $this->get($nuovaManutenzione)
        ->assertOk()
        ->assertSeeInOrder(['value="'.$mezzo->id.'"', 'selected'], false);
});

it('searches the maintenances page by page keeping the filters', function (): void {
    $mezzo = MezzoAgricolo::factory()->create();
    Manutenzione::factory()->count(21)->create(['mezzo_agricolo' => $mezzo->id, 'lavori_extra' => 'LAVORO PAGINATO']);
    login();

    $response = $this->get(route('agraria.maintenanace.search.show', ['vehicle' => $mezzo->id, 'term' => 'PAGINATO']));

    $response->assertOk()
        ->assertSee('vehicle='.$mezzo->id.'&amp;term=PAGINATO&amp;page=2', false)
        ->assertSeeInOrder(['value="'.$mezzo->id.'"', 'selected'], false)
        ->assertSee('value="PAGINATO"', false);
});

it('shows the person and the scheduled maintenances under their columns on the home', function (): void {
    $programmata = ManutenzioneProgrammata::query()->firstOrFail();
    $manutenzione = Manutenzione::factory()->create(['data' => '2099-12-31', 'persona' => 'PERSONA ULTIMA']);
    $manutenzione->programmate()->attach($programmata->id);
    login();

    $response = $this->get(route('agraria.index'));

    $response->assertOk()
        ->assertSeeInOrder(['Lavori Extra', 'Persona', 'Manut.', 'PERSONA ULTIMA', $programmata->nome]);
});
