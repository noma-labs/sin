<?php

declare(strict_types=1);

namespace Tests\Livewire;

use App\Anagrafe\Persona\Models\Persona;
use App\Livewire\AlunniDaAssegnare;
use App\Scuola\Models\Anno;
use App\Scuola\Models\ClasseTipo;
use Carbon\Carbon;
use Livewire\Livewire;

it('lists with their avatar, by year of birth, the persone of the age of the classe that are in no classe of the anno', function (): void {
    $anno = Anno::createAnno(2150, '2150-09-15');
    $classe = $anno->aggiungiClasse(ClasseTipo::query()->where('nome', ClasseTipo::PRIMA_ELEMENTARE)->firstOrFail());
    $altraClasse = $anno->aggiungiClasse(ClasseTipo::query()->where('nome', ClasseTipo::SECONDA_ELEMENTARE)->firstOrFail());
    $libera = Persona::factory()->femmina()->create(['nome' => 'Zebedea', 'cognome' => 'Libera', 'nominativo' => 'Zebedea Libera', 'data_nascita' => '2143-03-01']);
    $giaAlunna = Persona::factory()->femmina()->create(['nome' => 'Zebedea', 'cognome' => 'Iscritta', 'nominativo' => 'Zebedea Iscritta', 'data_nascita' => '2143-05-01']);
    Persona::factory()->femmina()->create(['nome' => 'Zebedea', 'cognome' => 'Adulta', 'nominativo' => 'Zebedea Adulta', 'data_nascita' => '2100-01-01']);
    $altraClasse->aggiungiAlunno($giaAlunna, Carbon::parse('2150-09-15'));

    Livewire::test(AlunniDaAssegnare::class, ['classeId' => $classe->id])
        ->assertSeeInOrder(['2143', 'Zebedea Libera'])
        ->assertSeeHtml(['name="alunno_id[]"', 'value="'.$libera->id.'"'])
        ->assertSee('persona-avatar-xs', false)
        ->assertDontSee('Zebedea Iscritta')
        ->assertDontSee('Zebedea Adulta');
});

it('says that nobody is left to assign when all the persone of the age of the classe are in a classe', function (): void {
    $anno = Anno::createAnno(2700, '2700-09-15');
    $classe = $anno->aggiungiClasse(ClasseTipo::query()->where('nome', ClasseTipo::PRIMA_ELEMENTARE)->firstOrFail());

    Livewire::test(AlunniDaAssegnare::class, ['classeId' => $classe->id])
        ->assertSee('Non ci sono persone da assegnare');
});
