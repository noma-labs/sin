<?php

declare(strict_types=1);

use App\Anagrafe\Persona\Models\Persona;
use App\Nomadelfia\Persona\Actions\BuildPersonTimelineAction;
use App\Nomadelfia\Persona\DataTransferObjects\TimelineEvent;
use App\Nomadelfia\PopolazioneNomadelfia\Models\PopolazioneNomadelfia;
use App\Scuola\Models\Anno;
use App\Scuola\Models\ClasseTipo;
use App\Scuola\Models\Elaborato;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

it('tells one event for each ciclo of the scuola, from the first day in its first classe, only when asked', function (): void {
    $persona = Persona::factory()->maschio()->create(['data_nascita' => '2340-03-01']);
    $tipo = fn (string $nome): ClasseTipo => ClasseTipo::query()->where('nome', $nome)->firstOrFail();
    Anno::createAnno(2351, '2351-09-15')->aggiungiClasse($tipo(ClasseTipo::PRIMA_MEDIA))->aggiungiAlunno($persona, Carbon::parse('2351-09-20'));
    Anno::createAnno(2352, '2352-09-15')->aggiungiClasse($tipo(ClasseTipo::SECONDA_MEDIA))->aggiungiAlunno($persona, Carbon::parse('2352-09-15'));
    Anno::createAnno(2346, '2346-09-15')->aggiungiClasse($tipo(ClasseTipo::PRIMA_ELEMENTARE))->aggiungiAlunno($persona, Carbon::parse('2346-09-15'));
    $elaborato = Elaborato::factory()->create(['anno_scolastico' => '2352/2353']);
    DB::connection('db_scuola')->table('elaborati_studenti')->insert(['elaborato_id' => $elaborato->id, 'studente_id' => $persona->id]);

    $azione = resolve(BuildPersonTimelineAction::class);
    $scuola = $azione->execute($persona, conScuola: true)->where('categoria', TimelineEvent::CATEGORIA_SCUOLA)->values();

    expect($scuola)->toHaveCount(2)
        ->and($scuola[0]->titolo)->toBe('Frequenta le medie')
        ->and($scuola[0]->data->toDateString())->toBe('2351-09-20')
        ->and($scuola[0]->eta)->toBe(11)
        ->and($scuola[0]->dettaglio)->toBe('2351/2352 – 2352/2353 · 2 classi · 1 elaborato')
        ->and($scuola[0]->link)->toBe(route('scuola.student.classes.show', $persona->id).'#classi')
        ->and($scuola[1]->titolo)->toBe('Frequenta le elementari')
        ->and($scuola[1]->dettaglio)->toBe('2346/2347 · 1 classe')
        ->and($azione->execute($persona)->where('categoria', TimelineEvent::CATEGORIA_SCUOLA))->toBeEmpty();
});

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
