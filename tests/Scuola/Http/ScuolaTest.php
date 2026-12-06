<?php

declare(strict_types=1);

namespace Tests\Http\Scuola;

use App\Admin\Models\User;
use App\Anagrafe\Persona\Models\Persona;
use App\Nomadelfia\GruppoFamiliare\Models\GruppoFamiliare;
use App\Scuola\Controllers\AnnoScolasticoController;
use App\Scuola\Controllers\ScuolaController;
use App\Scuola\Models\Anno;
use App\Scuola\Models\ClasseTipo;
use App\Scuola\Models\Studente;
use Carbon\Carbon;

it('forbids access to guests', function (): void {
    $this->get(action([ScuolaController::class, 'summary']))
        ->assertRedirect(route('login'));

});

it('can list anni scolastici', function (): void {
    login();
    $this->get(action([ScuolaController::class, 'summary']))
        ->assertSuccessful();

});

it('can create nuovo anno', function (): void {
    login();
    $this->withoutExceptionHandling();
    $this->post(action([AnnoScolasticoController::class, 'store'], [
        'anno inizio' => '2023',
        'data inizio' => '2023-12-12',
    ]))->assertRedirect();

    $this->assertDatabaseHas('db_scuola.anno', [
        'scolastico' => '2023/2024',
    ]);
});

it('can list classi in anno scolastico', function (): void {
    $a = Anno::createAnno(2017);
    $tipi = ClasseTipo::all();
    $c = $a->aggiungiClasse($tipi->random());
    $c->aggiungiAlunno(Studente::factory()->minorenne()->maschio()->create(), Carbon::now());
    $this->assertCount(1, $c->alunni()->get());

    login();
    $this->get(action([AnnoScolasticoController::class, 'show'], ['id' => $a->id]))
        ->assertSuccessful()
        ->assertSee($c->tipo->nome)
        ->assertSee($c->alunni()->first()->nominativo);

});

it('links the alunni of the elenchi to their scheda studente, also for who can see the persone', function (): void {
    $anno = Anno::createAnno(2171);
    $classe = $anno->aggiungiClasse(ClasseTipo::all()->random());
    $alunno = Studente::factory()->minorenne()->maschio()->create();
    $classe->aggiungiAlunno($alunno, Carbon::now());

    login();
    $this->get(action([AnnoScolasticoController::class, 'show'], ['id' => $anno->id]))
        ->assertSuccessful()
        ->assertSee('href="'.route('scuola.student.classes.show', $alunno->id).'"', false)
        ->assertDontSee(route('nomadelfia.person.profile', $alunno->id), false);
});

it('does not link the alunni to the profile for a user who cannot see the popolazione', function (): void {
    $anno = Anno::createAnno(2172);
    $classe = $anno->aggiungiClasse(ClasseTipo::all()->random());
    $alunno = Studente::factory()->minorenne()->maschio()->create();
    $classe->aggiungiAlunno($alunno, Carbon::now());
    $user = User::query()->create(['username' => 'solo-scuola', 'email' => 'solo-scuola@email.it', 'password' => 'secret', 'persona_id' => 0]);

    login($user);
    $this->get(action([AnnoScolasticoController::class, 'show'], ['id' => $anno->id]))
        ->assertSuccessful()
        ->assertSee($alunno->nome)
        ->assertDontSee(route('nomadelfia.person.profile', $alunno->id), false);
});

it('prints the alunni of an anno scolastico by ciclo and classe, sorted by nome', function (): void {
    $anno = Anno::createAnno(2031);
    $elementare = $anno->aggiungiClasse(ClasseTipo::query()->where('nome', ClasseTipo::PRIMA_ELEMENTARE)->firstOrFail());
    $media = $anno->aggiungiClasse(ClasseTipo::query()->where('nome', ClasseTipo::PRIMA_MEDIA)->firstOrFail());
    $beatrice = Studente::factory()->minorenne()->femmina()->create(['nome' => 'Beatrice', 'cognome' => fake()->unique()->lastName()]);
    $andrea = Studente::factory()->minorenne()->maschio()->create(['nome' => 'Andrea', 'cognome' => fake()->unique()->lastName()]);
    $carlo = Studente::factory()->minorenne()->maschio()->create(['nome' => 'Carlo', 'cognome' => fake()->unique()->lastName()]);
    $elementare->aggiungiAlunno($beatrice, Carbon::now());
    $elementare->aggiungiAlunno($andrea, Carbon::now());
    $media->aggiungiAlunno($carlo, Carbon::now());

    login();

    $this->get(route('scuola.anno.stampa', $anno->id))
        ->assertOk()
        ->assertSee('Anno scolastico 2031/2032')
        ->assertSeeInOrder([
            'elementari',
            ClasseTipo::PRIMA_ELEMENTARE,
            "Andrea {$andrea->cognome}",
            "Beatrice {$beatrice->cognome}",
            'medie',
            ClasseTipo::PRIMA_MEDIA,
            "Carlo {$carlo->cognome}",
            'Totale alunni',
            '3',
        ]);
});

it('returns not found when printing an anno scolastico that does not exist', function (): void {
    login();

    $this->get(route('scuola.anno.stampa', 0))
        ->assertNotFound();
});

it('lists the anni scolastici with the alunni of each ciclo', function (): void {
    $anno = Anno::createAnno(2161);
    $elementare = $anno->aggiungiClasse(ClasseTipo::query()->where('nome', ClasseTipo::PRIMA_ELEMENTARE)->firstOrFail());
    $media = $anno->aggiungiClasse(ClasseTipo::query()->where('nome', ClasseTipo::PRIMA_MEDIA)->firstOrFail());
    $elementare->aggiungiAlunno(Studente::factory()->minorenne()->maschio()->create(), Carbon::now());
    $elementare->aggiungiAlunno(Studente::factory()->minorenne()->femmina()->create(), Carbon::now());
    $media->aggiungiAlunno(Studente::factory()->minorenne()->maschio()->create(), Carbon::now());

    login();
    $response = $this->get(route('scuola.summary'));

    $response->assertOk()->assertSee('2161/2162');
    $response->assertViewHas('alunniPerCiclo', fn ($alunniPerCiclo): bool => $alunniPerCiclo->get($anno->id)->all() === ['elementari' => 2, 'medie' => 1]);
});

it('shows a classe without alunni in the anno, with the link to its page and its delete', function (): void {
    $anno = Anno::createAnno(2162);
    $classe = $anno->aggiungiClasse(ClasseTipo::query()->where('nome', ClasseTipo::TERZA_MEDIA)->firstOrFail());

    login();
    $response = $this->get(route('scuola.anno.show', $anno->id));

    $response->assertOk()
        ->assertSee(route('scuola.classi.show', $classe->id), false)
        ->assertSee(route('scuola.classi.rimuovi', $classe->id), false)
        ->assertSee('Nessun alunno');
});

it('offers to add only the tipi of classe the anno does not have yet', function (): void {
    $anno = Anno::createAnno(2163);
    $tipo = ClasseTipo::query()->where('nome', ClasseTipo::PRIMA_ELEMENTARE)->firstOrFail();
    $anno->aggiungiClasse($tipo);

    login();
    $response = $this->get(route('scuola.anno.show', $anno->id));

    $response->assertOk();
    $response->assertViewHas('tipiDisponibili', fn ($tipi): bool => ! $tipi->contains('id', $tipo->id) && $tipi->count() === ClasseTipo::query()->count() - 1);
});

it('marks the alunni of the anno that live now in the centro di spirito', function (): void {
    $anno = Anno::createAnno(2164);
    $classe = $anno->aggiungiClasse(ClasseTipo::query()->where('nome', ClasseTipo::PRIMA_MEDIA)->firstOrFail());
    $centroDiSpirito = GruppoFamiliare::query()->firstOrCreate(['nome' => 'GIOVANNI PAOLO II']);
    $aRoma = Studente::factory()->minorenne()->maschio()->create();
    $uscitoDaRoma = Studente::factory()->minorenne()->femmina()->create();
    $aRoma->gruppifamiliari()->attach($centroDiSpirito->id, ['stato' => '1', 'data_entrata_gruppo' => '2024-09-01']);
    $uscitoDaRoma->gruppifamiliari()->attach($centroDiSpirito->id, ['stato' => '0', 'data_entrata_gruppo' => '2020-09-01', 'data_uscita_gruppo' => '2023-06-30']);
    $classe->aggiungiAlunno($aRoma, Carbon::now());
    $classe->aggiungiAlunno($uscitoDaRoma, Carbon::now());

    login();
    $response = $this->get(route('scuola.anno.show', $anno->id));

    $response->assertOk()->assertSee('1 a Roma');
    $response->assertViewHas('alunniARoma', fn ($ids): bool => $ids->all() === [$aRoma->id]);
});

it('shows in the storico only the anni scolastici that contain the year searched', function (): void {
    $cercato = Anno::createAnno(2181);
    $altro = Anno::createAnno(2185);

    login();
    $response = $this->get(route('scuola.summary', ['cerca' => '2182']));

    $response->assertOk();
    $response->assertViewHas('anni', fn ($anni): bool => $anni->contains('id', $cercato->id) && ! $anni->contains('id', $altro->id));
});

it('lists on the card of a classe only the first alunni, and links the others to the page of the classe', function (): void {
    $anno = Anno::createAnno(2191);
    $classe = $anno->aggiungiClasse(ClasseTipo::query()->where('nome', ClasseTipo::PRIMA_MEDIA)->firstOrFail());
    $alunni = Studente::factory()->count(AnnoScolasticoController::ALUNNI_NELLA_CARD + 2)->minorenne()->maschio()->create();
    $alunni->each(fn (Persona $alunno) => $classe->aggiungiAlunno($alunno, Carbon::now()));

    login();
    $response = $this->get(route('scuola.anno.show', $anno->id));

    $response->assertOk()->assertSee('+ 2 altri alunni');
    expect(mb_substr_count($response->getContent(), 'persona-avatar-md'))->toBe(AnnoScolasticoController::ALUNNI_NELLA_CARD);
});

it('lists all the alunni on the card of a classe that has no more than the limit', function (): void {
    $anno = Anno::createAnno(2192);
    $classe = $anno->aggiungiClasse(ClasseTipo::query()->where('nome', ClasseTipo::PRIMA_MEDIA)->firstOrFail());
    $alunni = Studente::factory()->count(AnnoScolasticoController::ALUNNI_NELLA_CARD)->minorenne()->maschio()->create();
    $alunni->each(fn (Persona $alunno) => $classe->aggiungiAlunno($alunno, Carbon::now()));

    login();
    $response = $this->get(route('scuola.anno.show', $anno->id));

    $response->assertOk()->assertDontSee('altri alunni')->assertDontSee('altro alunno');
});

it('shows on the card of a classe the year of birth of each alunno, and their age in the anno only on hover', function (): void {
    $anno = Anno::createAnno(2193);
    $classe = $anno->aggiungiClasse(ClasseTipo::query()->where('nome', ClasseTipo::PRIMA_MEDIA)->firstOrFail());
    $alunno = Studente::factory()->minorenne()->maschio()->create(['data_nascita' => '2182-03-10']);
    $classe->aggiungiAlunno($alunno, Carbon::now());

    login();
    $response = $this->get(route('scuola.anno.show', $anno->id));

    $response->assertOk()
        ->assertSee('2182')
        ->assertSee('· 11 anni nel 2193/2194', false)
        ->assertDontSeeText('11 anni');
});
