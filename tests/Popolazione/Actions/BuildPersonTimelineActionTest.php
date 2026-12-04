<?php

declare(strict_types=1);

use App\Anagrafe\Persona\Models\Persona;
use App\Nomadelfia\Persona\Actions\BuildPersonTimelineAction;
use App\Nomadelfia\Persona\DataTransferObjects\TimelineEvent;
use App\Nomadelfia\PopolazioneNomadelfia\Models\PopolazioneNomadelfia;

it('keeps the nascita without the data di nascita as the first event of the life, undated, and no age in the events', function (): void {
    $persona = Persona::factory()->maschio()->create(['provincia_nascita' => 'Grosseto']);
    PopolazioneNomadelfia::query()->insert(['persona_id' => $persona->id, 'data_entrata' => '1995-09-15', 'data_uscita' => null]);
    // the column is NOT NULL in the tests, but production has persone without the data di nascita
    $persona->data_nascita = null;

    $timeline = resolve(BuildPersonTimelineAction::class)->execute($persona);

    $nascita = $timeline->last();
    expect($nascita)->toBeInstanceOf(TimelineEvent::class)
        ->and($nascita->etichetta)->toBe('Nascita')
        ->and($nascita->dataRegistrata)->toBeFalse()
        ->and($nascita->dettaglio)->toBe('Data di nascita mancante')
        ->and($timeline->first()->data->toDateString())->toBe('1995-09-15')
        ->and($timeline->pluck('eta')->unique()->all())->toBe([null]);
});
