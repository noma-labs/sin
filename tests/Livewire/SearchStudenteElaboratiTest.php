<?php

declare(strict_types=1);

namespace Tests\Livewire;

use App\Livewire\SearchStudenteElaborati;
use App\Scuola\Models\Elaborato;
use App\Scuola\Models\Studente;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

it('finds with their avatar only the studenti with elaborati, and opens their elaborati when one is chosen', function (): void {
    $conElaborati = Studente::factory()->maschio()->create(['nome' => 'Zaccaria', 'cognome' => 'Autore', 'nominativo' => 'Zaccaria Autore']);
    Studente::factory()->maschio()->create(['nome' => 'Zaccaria', 'cognome' => 'Senza', 'nominativo' => 'Zaccaria Senza']);
    $elaborato = Elaborato::factory()->create();
    DB::connection('db_scuola')->table('elaborati_studenti')->insert(['elaborato_id' => $elaborato->id, 'studente_id' => $conElaborati->id]);

    Livewire::test(SearchStudenteElaborati::class, ['filtri' => ['year' => '2015/2016']])
        ->call('search', 'Zaccaria')
        ->assertSee('Zaccaria Autore · 1 elaborato')
        ->assertSee('persona-avatar-xs', false)
        ->assertDontSee('Zaccaria Senza')
        ->call('select', $conElaborati->id)
        ->assertDispatched('studente-elaborati-selected')
        ->call('filtra', $conElaborati->id)
        ->assertRedirect(route('scuola.elaborati.index', ['year' => '2015/2016', 'studente' => $conElaborati->id]));
});
