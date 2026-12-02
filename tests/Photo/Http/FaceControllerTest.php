<?php

declare(strict_types=1);

namespace Tests\Photo\Http;

use App\Anagrafe\Persona\Models\Persona;
use App\Photo\Models\Photo;
use Illuminate\Support\Facades\DB;

use function Pest\Laravel\get;

it('finds the people of the photos by a part in the middle of the name', function (): void {
    $suffix = fake()->unique()->bothify('??????');
    $persona = Persona::factory()->create(['nome' => 'Giovanna', 'cognome' => 'Rossi'.$suffix]);
    Photo::factory()->create()->persone()->attach($persona->id, ['persona_nome' => 'GIOVANNA R']);
    DB::connection('db_foto')->table('photos_people')->insert(['photo_id' => Photo::factory()->create()->id, 'persona_id' => null, 'persona_nome' => 'BEPPE'.$suffix.'NERI']);
    DB::connection('db_foto')->table('photos_people')->insert(['photo_id' => Photo::factory()->create()->id, 'persona_id' => null, 'persona_nome' => 'MARCO BIANCHI']);
    login();

    get(route('photos.face.index', ['search' => mb_strtoupper(mb_substr('Rossi'.$suffix, 2))]))
        ->assertSuccessful()
        ->assertSee('Rossi'.$suffix);

    get(route('photos.face.index', ['search' => $suffix]))
        ->assertSuccessful()
        ->assertSee('BEPPE'.$suffix.'NERI')
        ->assertDontSee('MARCO BIANCHI');
});
