<?php

declare(strict_types=1);

namespace Tests\Http\Scuola;

use App\Anagrafe\Persona\Models\Persona;
use App\Scuola\Models\Anno;
use App\Scuola\Models\ClasseTipo;
use App\Scuola\Models\Elaborato;
use App\Scuola\Models\Studente;
use Carbon\Carbon;

it('lists who was alunno in a classe or made an elaborato, each leading to their scheda studente', function (): void {
    $alunno = Studente::factory()->maschio()->create(['nome' => 'Zefiro', 'cognome' => 'Alunnotest', 'nominativo' => 'Zefiro Alunnotest', 'data_nascita' => '2390-02-03']);
    $autore = Studente::factory()->maschio()->create(['nome' => 'Zefiro', 'cognome' => 'Autoretest', 'nominativo' => 'Zefiro Autoretest']);
    Persona::factory()->maschio()->create(['nome' => 'Zefiro', 'cognome' => 'Nessunotest', 'nominativo' => 'Zefiro Nessunotest']);
    $tipo = fn (string $nome): ClasseTipo => ClasseTipo::query()->where('nome', $nome)->firstOrFail();
    Anno::createAnno(2401)->aggiungiClasse($tipo(ClasseTipo::QUINTA_ELEMENTARE))->aggiungiAlunno($alunno, Carbon::parse('2401-09-15'));
    Anno::createAnno(2402)->aggiungiClasse($tipo(ClasseTipo::PRIMA_MEDIA))->aggiungiAlunno($alunno, Carbon::parse('2402-09-15'));
    Elaborato::factory()->create()->studenti()->sync([$alunno->id, $autore->id]);

    login();

    $this->get(route('scuola.studenti.index', ['q' => 'zefiro']))
        ->assertOk()
        ->assertSee('2 studenti')
        ->assertSeeInOrder(['Zefiro Alunnotest', '2390', '2401/2402', '2402/2403', ClasseTipo::PRIMA_MEDIA, '1', 'Zefiro Autoretest', 'Nessuna classe', '1'])
        ->assertSee(route('scuola.student.classes.show', $alunno->id), false)
        ->assertSee(route('scuola.student.classes.show', $autore->id), false)
        ->assertDontSee('Zefiro Nessunotest');
});

it('filters the studenti by the ciclo and the anno scolastico of the same classe', function (): void {
    $elementari = Studente::factory()->create(['nome' => 'Gisberto', 'cognome' => 'Elementaritest', 'nominativo' => 'Gisberto Elementaritest']);
    $medie = Studente::factory()->create(['nome' => 'Gisberto', 'cognome' => 'Medietest', 'nominativo' => 'Gisberto Medietest']);
    $tipo = fn (string $nome): ClasseTipo => ClasseTipo::query()->where('nome', $nome)->firstOrFail();
    $anno = Anno::createAnno(2411);
    $anno->aggiungiClasse($tipo(ClasseTipo::PRIMA_ELEMENTARE))->aggiungiAlunno($elementari, Carbon::parse('2411-09-15'));
    $anno->aggiungiClasse($tipo(ClasseTipo::PRIMA_MEDIA))->aggiungiAlunno($medie, Carbon::parse('2411-09-15'));
    // in the medie, but in another anno
    Anno::createAnno(2412)->aggiungiClasse($tipo(ClasseTipo::SECONDA_MEDIA))->aggiungiAlunno($elementari, Carbon::parse('2412-09-15'));

    login();

    $this->get(route('scuola.studenti.index', ['q' => 'gisberto', 'ciclo' => 'medie', 'anno' => $anno->id]))
        ->assertOk()
        ->assertSee('Gisberto Medietest')
        ->assertDontSee('Gisberto Elementaritest');

    $this->get(route('scuola.studenti.index', ['q' => 'gisberto', 'ciclo' => 'medie']))
        ->assertOk()
        ->assertSee('Gisberto Medietest')
        ->assertSee('Gisberto Elementaritest');
});

it('filters the studenti in a classe of the last anno from the past ones, and the ones with elaborati', function (): void {
    $attuale = Studente::factory()->create(['nome' => 'Ildebrando', 'cognome' => 'Attualetest', 'nominativo' => 'Ildebrando Attualetest']);
    $passato = Studente::factory()->create(['nome' => 'Ildebrando', 'cognome' => 'Passatotest', 'nominativo' => 'Ildebrando Passatotest']);
    $tipo = ClasseTipo::query()->where('nome', ClasseTipo::TERZA_MEDIA)->firstOrFail();
    $ultimoAnno = Anno::query()->orderByDesc('scolastico')->first() ?? Anno::createAnno(2950);
    $ultimoAnno->findOrCreateClasseByTipo($tipo)->aggiungiAlunno($attuale, Carbon::now());
    // an old anno, so the last anno stays the one of the attuale
    Anno::createAnno(1421)->aggiungiClasse($tipo)->aggiungiAlunno($passato, Carbon::parse('1421-09-15'));
    Elaborato::factory()->create()->studenti()->sync([$passato->id]);

    login();

    $this->get(route('scuola.studenti.index', ['q' => 'ildebrando', 'stato' => 'attuali']))
        ->assertOk()
        ->assertSee('Ildebrando Attualetest')
        ->assertSee('In corso')
        ->assertDontSee('Ildebrando Passatotest');

    $this->get(route('scuola.studenti.index', ['q' => 'ildebrando', 'stato' => 'passati']))
        ->assertOk()
        ->assertSee('Ildebrando Passatotest')
        ->assertDontSee('Ildebrando Attualetest');

    $this->get(route('scuola.studenti.index', ['q' => 'ildebrando', 'elaborati' => 1]))
        ->assertOk()
        ->assertSee('Ildebrando Passatotest')
        ->assertDontSee('Ildebrando Attualetest');
});
