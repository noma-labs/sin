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

it('shows the studenti of the list with their face, or their initials without one', function (): void {
    login();
    $conFoto = Studente::factory()->minorenne()->maschio()->conAvatar('persone/aldo.jpg')->create(['nome' => 'Aldo', 'cognome' => 'Fotografato']);
    $senzaFoto = Studente::factory()->minorenne()->femmina()->create(['nome' => 'Bice', 'cognome' => 'Senzafoto']);
    $elaborato = Elaborato::factory()->create();
    $elaborato->studenti()->attach([$conFoto->id, $senzaFoto->id]);

    Livewire::test(StudentiElaborato::class, ['elaborato' => $elaborato])
        ->assertSeeHtml('src="'.e(route('nomadelfia.person.avatar', ['id' => $conFoto->id])))
        ->assertSeeHtml('persona-avatar persona-avatar-sm persona-avatar-f')
        ->assertSee('BS');
});

it('takes all the studenti out of the list, to be saved as an empty list', function (): void {
    $elaborato = Elaborato::factory()->create();
    $elaborato->studenti()->attach([
        Studente::factory()->minorenne()->maschio()->create()->id,
        Studente::factory()->minorenne()->femmina()->create()->id,
    ]);

    $component = Livewire::test(StudentiElaborato::class, ['elaborato' => $elaborato])
        ->call('rimuoviTutti');

    expect($component->get('studenti'))->toBe([]);
    expect(mb_substr_count($component->html(), '<span class="badge text-bg-secondary">rimosso</span>'))->toBe(2);
    expect($component->html())->not->toContain('name="students[]"');
});

it('gives the class checkboxes of the studenti ids that no other element of the elaborato page uses', function (): void {
    $anno = Anno::createAnno(2097);
    $anno->aggiungiClasse(ClasseTipo::query()->firstOrFail());
    $elaborato = Elaborato::factory()->create(['anno_scolastico' => '2097/2098']);
    login();

    $html = $this->get(route('scuola.elaborati.show', $elaborato->id))->assertOk()->getContent();

    preg_match_all('/\sid="([^"]+)"/', (string) $html, $ids);
    expect(array_keys(array_filter(array_count_values($ids[1]), fn (int $volte): bool => $volte > 1)))->toBe([]);
});
