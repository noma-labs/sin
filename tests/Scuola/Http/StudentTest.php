<?php

declare(strict_types=1);

namespace Tests\Http\Scuola;

use App\Admin\Models\User;
use App\Scuola\Controllers\StudentClassesController;
use App\Scuola\Controllers\StudentWorksController;
use App\Scuola\Models\Anno;
use App\Scuola\Models\ClasseTipo;
use App\Scuola\Models\Elaborato;
use App\Scuola\Models\Studente;
use Carbon\Carbon;

it('shows in the scheda studente the classi and the elaborati of the studente', function (): void {
    $student = Studente::factory()->minorenne()->maschio()->create();
    $anno = Anno::createAnno(2329);
    $classe = $anno->aggiungiClasse(ClasseTipo::query()->where('nome', ClasseTipo::PRIMA_MEDIA)->firstOrFail());
    $classe->aggiungiAlunno($student, Carbon::parse('2329-09-20'));
    $elaborato = Elaborato::factory()->create(['titolo' => 'Erbario della Maremma']);
    $elaborato->studenti()->sync($student);

    login();

    $this->get(action([StudentClassesController::class, 'show'], $student->id))
        ->assertOk()
        ->assertSee($student->nome)
        ->assertSeeInOrder(['Medie', $anno->scolastico, ClasseTipo::PRIMA_MEDIA, '20/09/2329'])
        ->assertSee(route('scuola.classi.show', $classe->id), false)
        ->assertSee('Erbario della Maremma')
        ->assertSee(route('scuola.elaborati.index', ['studente' => $student->id]), false);
});

it('leads the old page of the elaborati of a studente to their scheda', function (): void {
    $student = Studente::factory()->create();

    login();

    $this->get(action([StudentWorksController::class, 'show'], $student->id))
        ->assertRedirect(route('scuola.student.classes.show', $student->id).'#elaborati');
});

it('links the scheda studente to the profile only for who can see the persone, and shows nothing else of the persona', function (string $permesso, bool $conProfilo): void {
    $student = Studente::factory()->minorenne()->maschio()->create(['cf' => 'RSSMRA15A01E202X']);
    $user = User::query()->firstOrCreate(['username' => 'scheda-'.$permesso], ['email' => 'scheda-'.$permesso.'@email.it', 'password' => 'secret', 'persona_id' => 0]);
    $user->givePermissionTo($permesso);
    login($user);

    $risposta = $this->get(action([StudentClassesController::class, 'show'], $student->id))
        ->assertOk()
        ->assertDontSee('RSSMRA15A01E202X');

    $conProfilo
        ? $risposta->assertSee(route('nomadelfia.person.profile', $student->id), false)
        : $risposta->assertDontSee(route('nomadelfia.person.profile', $student->id), false);
})->with([
    'who can see the persone' => ['popolazione.persona.visualizza', true],
    'who can see only the scuola' => ['scuola.visualizza', false],
]);

it('links the alunni of a classe to their scheda studente for who cannot see the persone', function (): void {
    $student = Studente::factory()->minorenne()->maschio()->create();
    $anno = Anno::createAnno(2331);
    $classe = $anno->aggiungiClasse(ClasseTipo::query()->where('nome', ClasseTipo::PRIMA_MEDIA)->firstOrFail());
    $classe->aggiungiAlunno($student, Carbon::parse('2331-09-20'));
    $user = User::query()->firstOrCreate(['username' => 'solo-scuola'], ['email' => 'solo-scuola@email.it', 'password' => 'secret', 'persona_id' => 0]);
    $user->givePermissionTo('scuola.visualizza');
    login($user);

    $this->get(route('scuola.classi.show', $classe->id))
        ->assertOk()
        ->assertSee('<a href="'.route('scuola.student.classes.show', $student->id).'">', false)
        ->assertDontSee(route('nomadelfia.person.profile', $student->id), false);
});
