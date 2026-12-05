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
use Illuminate\Support\Facades\DB;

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

it('shows the photo of the studente only to who can see the persone, the initials to the others', function (string $permesso, bool $conFoto): void {
    $student = Studente::factory()->maschio()->conAvatar('persone/scheda.jpg')->create(['nome' => 'Elio', 'cognome' => 'Fotografato']);
    $user = User::query()->firstOrCreate(['username' => 'foto-'.$permesso], ['email' => 'foto-'.$permesso.'@email.it', 'password' => 'secret', 'persona_id' => 0]);
    $user->givePermissionTo($permesso);
    login($user);

    $risposta = $this->get(action([StudentClassesController::class, 'show'], $student->id))->assertOk();

    $conFoto
        ? $risposta->assertSee(route('nomadelfia.person.avatar', ['id' => $student->id]), false)
        : $risposta->assertDontSee(route('nomadelfia.person.avatar', ['id' => $student->id]), false)->assertSeeInOrder(['persona-avatar persona-avatar-lg persona-avatar-m', 'EF'], false);
})->with([
    'who can see the persone' => ['popolazione.persona.visualizza', true],
    'who can see only the scuola' => ['scuola.visualizza', false],
]);

it('does not find the scheda of a studente with an id that is not a number', function (): void {
    login();

    $this->get('/scuola/students/abc/classes')->assertNotFound();
    $this->get('/scuola/students/abc/works')->assertNotFound();
});

it('shows once a classe the studente was added to again, from their first day in it', function (): void {
    $student = Studente::factory()->minorenne()->maschio()->create();
    $classe = Anno::createAnno(2333)->aggiungiClasse(ClasseTipo::query()->where('nome', ClasseTipo::PRIMA_MEDIA)->firstOrFail());
    DB::connection('db_scuola')->table('alunni_classi')->insert([
        ['classe_id' => $classe->id, 'persona_id' => $student->id, 'data_inizio' => '2333-11-10'],
        ['classe_id' => $classe->id, 'persona_id' => $student->id, 'data_inizio' => '2333-09-20'],
    ]);

    login();

    $pagina = $this->get(action([StudentClassesController::class, 'show'], $student->id))
        ->assertOk()
        ->assertSee('1 classe')
        ->assertSee('20/09/2333')
        ->assertDontSee('10/11/2333')
        ->getContent();

    expect(mb_substr_count((string) $pagina, 'href="'.route('scuola.classi.show', $classe->id).'"'))->toBe(1);
});
