<?php

declare(strict_types=1);

namespace Tests\Livewire;

use App\Anagrafe\Persona\Models\Persona;
use App\Livewire\StudentiElaborato;
use App\Scuola\Models\Anno;
use App\Scuola\Models\ClasseTipo;
use App\Scuola\Models\Elaborato;
use App\Scuola\Models\Studente;
use Carbon\Carbon;
use Livewire\Livewire;

it('adds the studenti of a chosen class to the ones already in the list, once each', function (): void {
    $anno = Anno::createAnno(2094);
    $classe = $anno->aggiungiClasse(ClasseTipo::query()->firstOrFail());
    $giaPresente = Studente::factory()->minorenne()->maschio()->create();
    $nuovo = Studente::factory()->minorenne()->femmina()->create();
    $classe->aggiungiAlunno($giaPresente, Carbon::now());
    $classe->aggiungiAlunno($nuovo, Carbon::now());
    $aMano = Persona::factory()->maggiorenne()->maschio()->create();
    $elaborato = Elaborato::factory()->create(['anno_scolastico' => '2094/2095']);
    $elaborato->studenti()->attach([$giaPresente->id, $aMano->id]);

    $component = Livewire::test(StudentiElaborato::class, ['elaborato' => $elaborato])
        ->set('classiScelte', [$classe->id])
        ->call('aggiungiClassi');

    expect($component->get('studenti'))->toEqualCanonicalizing([$giaPresente->id, $aMano->id, $nuovo->id]);
    expect($component->get('classiScelte'))->toBe([]);
});

it('adds a persona found by name and takes a studente out of the list', function (): void {
    $restaNome = Studente::factory()->minorenne()->maschio()->create(['nome' => 'Ottavio', 'cognome' => 'Restante']);
    $tolto = Studente::factory()->minorenne()->maschio()->create();
    $trovato = Persona::factory()->maggiorenne()->femmina()->create(['nome' => 'Zelinda', 'cognome' => 'Trovatelli']);
    $elaborato = Elaborato::factory()->create();
    $elaborato->studenti()->attach([$restaNome->id, $tolto->id]);

    $component = Livewire::test(StudentiElaborato::class, ['elaborato' => $elaborato])
        ->set('cerca', 'Trovatelli')
        ->assertSee('Zelinda')
        ->call('aggiungi', $trovato->id)
        ->call('rimuovi', $tolto->id);

    expect($component->get('studenti'))->toEqualCanonicalizing([$restaNome->id, $trovato->id]);
    $component->assertSee('rimosso')->assertSee('nuovo');
    expect($component->html())
        ->toMatch('/name="students\[\]"\s+value="'.$trovato->id.'"/')
        ->not->toMatch('/name="students\[\]"\s+value="'.$tolto->id.'"/');
});

it('drops the changes not saved when the window is closed with Annulla', function (): void {
    $salvato = Studente::factory()->minorenne()->maschio()->create();
    $aggiunto = Persona::factory()->maggiorenne()->femmina()->create();
    $elaborato = Elaborato::factory()->create();
    $elaborato->studenti()->attach($salvato->id);

    $component = Livewire::test(StudentiElaborato::class, ['elaborato' => $elaborato])
        ->call('rimuovi', $salvato->id)
        ->call('aggiungi', $aggiunto->id)
        ->call('annulla');

    expect($component->get('studenti'))->toBe([$salvato->id]);
});

it('manages the studenti in a window of the elaborato page', function (): void {
    $elaborato = Elaborato::factory()->create();
    login();

    $response = $this->get(route('scuola.elaborati.show', $elaborato->id));

    $response->assertOk()
        ->assertSeeHtml('id="modal-studenti"')
        ->assertSeeLivewire(StudentiElaborato::class);
});
