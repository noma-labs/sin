<?php

declare(strict_types=1);

namespace Tests\Livewire;

use App\Anagrafe\Persona\Models\Persona;
use App\Livewire\SearchCoordinatoreClasse;
use App\Scuola\Models\Anno;
use App\Scuola\Models\ClasseTipo;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

it('finds with their avatar the adults present at the start of the anno that are not coordinatori of the classe yet', function (): void {
    $anno = Anno::createAnno(2152, '2152-09-15');
    $classe = $anno->aggiungiClasse(ClasseTipo::query()->where('nome', ClasseTipo::PRIMA_MEDIA)->firstOrFail());
    $presente = Persona::factory()->maschio()->create(['nome' => 'Zosimo', 'cognome' => 'Presente', 'nominativo' => 'Zosimo Presente', 'data_nascita' => '2100-01-01']);
    $giaCoordinatore = Persona::factory()->maschio()->create(['nome' => 'Zosimo', 'cognome' => 'Coordinatore', 'nominativo' => 'Zosimo Coordinatore', 'data_nascita' => '2100-01-01']);
    $uscito = Persona::factory()->maschio()->create(['nome' => 'Zosimo', 'cognome' => 'Uscito', 'nominativo' => 'Zosimo Uscito', 'data_nascita' => '2100-01-01']);
    DB::connection('db_nomadelfia')->table('popolazione')->insert([
        ['persona_id' => $presente->id, 'data_entrata' => '2120-01-01', 'data_uscita' => null],
        ['persona_id' => $giaCoordinatore->id, 'data_entrata' => '2120-01-01', 'data_uscita' => null],
        ['persona_id' => $uscito->id, 'data_entrata' => '2120-01-01', 'data_uscita' => '2140-01-01'],
    ]);
    $classe->aggiungiCoordinatore($giaCoordinatore, Carbon::parse('2152-09-15'));

    Livewire::test(SearchCoordinatoreClasse::class, ['classeId' => $classe->id])
        ->call('search', 'Zosimo')
        ->assertSee('Zosimo Presente')
        ->assertSee('persona-avatar-xs', false)
        ->assertDontSee('Zosimo Coordinatore')
        ->assertDontSee('Zosimo Uscito');
});
