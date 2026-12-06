<?php

declare(strict_types=1);

namespace Tests\Livewire;

use App\Anagrafe\Persona\Models\Persona;
use App\Livewire\SearchPopolazione;
use App\Nomadelfia\GruppoFamiliare\Models\GruppoFamiliare;
use App\Nomadelfia\PopolazioneNomadelfia\Actions\EntrataMaggiorenneSingleAction;
use Carbon\Carbon;
use Livewire\Livewire;

it('shows the avatar of the persone present, with the address that changes with the avatar', function (): void {
    login();
    // an avatar saved before the persona and their row of the popolazione, which have their own updated_at
    $persona = Persona::factory()->maggiorenne()->maschio()->conAvatar('persone/presente.jpg', ['updated_at' => '2020-01-01 10:00:00'])->create(['nominativo' => 'presentissimo']);
    app(EntrataMaggiorenneSingleAction::class)->execute($persona, Carbon::parse('2000-01-01'), GruppoFamiliare::all()->random());

    Livewire::test(SearchPopolazione::class)
        ->call('search', 'presentissimo')
        ->assertSee('<img src="'.e($persona->refresh()->avatarUrl()).'"', false);
});
