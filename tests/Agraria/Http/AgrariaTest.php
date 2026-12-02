<?php

declare(strict_types=1);

use App\Agraria\Models\Manutenzione;
use App\Agraria\Models\ManutenzioneProgrammata;
use App\Agraria\Models\MezzoAgricolo;

it('allow view the agraria home page only to logged user', function (): void {
    $this->get(route('agraria.index'))
        ->assertRedirect(route('login'));

    login();

    $this->get(route('agraria.index'))
        ->assertSuccessful()
        ->assertSee('Agraria');
});

it('show ths vechicles pages', function (): void {
    login();

    $this->get(route('agraria.vehichles.index'))
        ->assertSuccessful()
        ->assertSee('Mezzi');
});

it('leaves out of the next maintenances on the home the ones never recorded on the vehicle', function (): void {
    $mezzoSenzaManutenzioni = MezzoAgricolo::factory()->create(['tot_ore' => 7777]);
    $programmata = ManutenzioneProgrammata::query()->where('ore', 100)->firstOrFail();
    $mezzoManutenuto = MezzoAgricolo::factory()->create(['tot_ore' => 1050]);
    Manutenzione::factory()->create(['mezzo_agricolo' => $mezzoManutenuto->id, 'ore' => 1000])->programmate()->attach($programmata->id);
    login();

    $response = $this->get(route('agraria.index'));

    $response->assertOk()
        ->assertSee('scade tra: 50 ore')
        ->assertDontSee(route('agraria.vehicle.show', $mezzoSenzaManutenzioni->id))
        ->assertDontSee('scaduta da: 7677 ore');
});
