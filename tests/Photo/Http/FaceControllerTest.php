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

it('shows the people of the photos as faces with their avatar, or the initials of the name without a persona', function (): void {
    $suffix = fake()->unique()->bothify('??????');
    $persona = Persona::factory()->femmina()->conAvatar('persone/anna.jpg')->create(['nome' => 'Anna', 'cognome' => 'Verdi'.$suffix]);
    Photo::factory()->create()->persone()->attach($persona->id, ['persona_nome' => 'ANNA V']);
    DB::connection('db_foto')->table('photos_people')->insert(['photo_id' => Photo::factory()->create()->id, 'persona_id' => null, 'persona_nome' => 'SCONOSCIUTO'.$suffix]);
    login();

    get(route('photos.face.index', ['search' => $suffix]))
        ->assertSuccessful()
        ->assertSee('(2)')
        ->assertSee('<img src="'.e($persona->avatarUrl()).'"', false)
        ->assertSeeInOrder(['foto-volto-senza-persona', 'persona-avatar-n foto-volto-immagine', 'S', 'SCONOSCIUTO'.$suffix], false);
});

it('counts the photos of each person, the most photographed first', function (): void {
    $suffix = fake()->unique()->bothify('??????');
    $persona = Persona::factory()->create(['nome' => 'Anna', 'cognome' => 'Verdi'.$suffix]);
    Photo::factory()->create()->persone()->attach($persona->id, ['persona_nome' => 'ANNA V']);
    Photo::factory()->create()->persone()->attach($persona->id, ['persona_nome' => 'ANNA V']);
    DB::connection('db_foto')->table('photos_people')->insert(['photo_id' => Photo::factory()->create()->id, 'persona_id' => null, 'persona_nome' => 'SCONOSCIUTO'.$suffix]);
    login();

    get(route('photos.face.index', ['search' => $suffix]))
        ->assertSuccessful()
        ->assertSeeInOrder(['Anna Verdi'.$suffix.' – 2 foto', 'SCONOSCIUTO'.$suffix.' – 1 foto']);
});
