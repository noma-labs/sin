<?php

declare(strict_types=1);

namespace Tests\Http\Nomadelfia;

use App\Admin\Models\User;
use App\Anagrafe\Persona\Models\Persona;
use App\Nomadelfia\PopolazioneNomadelfia\Models\PopolazioneNomadelfia;
use App\Photo\Controllers\PhotoController;
use App\Photo\Models\DbfAll;
use App\Photo\Models\Photo;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;

use function Pest\Laravel\from;
use function Pest\Laravel\get;

it('shows all the photos as a timeline grouped by the day they were taken, from the newest', function (): void {
    // the newest date of the database: the photos start from the newest, so this one is on the first page whatever the
    // other tests leave in the database shared by the suite
    $photo = Photo::factory()->create(['taken_at' => '9999-12-31 23:59:59']);

    login();

    get(action([PhotoController::class, 'index']))
        ->assertSuccessful()
        ->assertSeeHtmlInOrder(['Tutte le foto', 'id="anno-9999"', 'Ven 31 dic 9999', 'href="'.e(route('photos.show', $photo->id)).'"']);
});

it('a photo-ope roel can see only the photo card in the home page', function (): void {
    $photoOpe = User::create(['username' => 'i-am-an-user-for-photo', 'email' => 'archivio@nomadelfia.it', 'password' => 'nomadelfia', 'persona_id' => 0]);
    $photoOpe->assignRole(Role::findByName('photo-ope'));

    login($photoOpe);

    get('/home')
        ->assertSuccessful()
        ->assertSee('Foto')
        ->assertDontSee('Biblioteca')
        ->assertDontSee('Popolazione')
        ->assertDontSee('Anagrafe')
        ->assertDontSee('Officina')
        ->assertDontSee('Amministratore')
        ->assertDontSee('Agraria')
        ->assertDontSee('Gestione Scuola')
        ->assertDontSee('Patenti');
});

it('show photo system to logged user', function (): void {
    $notSuperAdmin = User::create(['username' => 'i-am-an-user', 'email' => 'archivio@nomadelfia.it', 'password' => 'nomadelfia', 'persona_id' => 0]);
    $notSuperAdmin->assignRole(Role::findByName('meccanica-amm'));

    login($notSuperAdmin);

    get(action([PhotoController::class, 'index']))
        ->assertForbidden();
});

it('shows folders page with directory nodes', function (): void {
    $inDir = Photo::factory()->inFolder('MyFolder')->create();
    $noDir = Photo::factory()->create(['directory' => null]);

    login();

    get(route('photos.folders.index'))
        ->assertSuccessful()
        ->assertSee('MyFolder');
});

it('shows only the photos linked to the persona when filtered by persona', function (): void {
    $persona = Persona::factory()->create(['nome' => 'Anna', 'cognome' => 'Verdi']);
    $conAnna = Photo::factory()->create();
    $conAnna->persone()->attach($persona->id, ['persona_nome' => 'ANNA V']);
    $conMarianna = Photo::factory()->create(['subjects' => 'MARIANNA']);
    $conMarianna->persone()->attach(Persona::factory()->create()->id, ['persona_nome' => 'MARIANNA']);
    login();

    $response = get(route('photos.index', ['persona' => $persona->id]));

    $response->assertSuccessful()->assertSee('Anna Verdi')->assertSeeHtml('href="'.e(route('photos.show', ['id' => $conAnna->id, 'persona' => $persona->id])).'"')
        ->assertDontSee(route('photos.show', $conMarianna->id))
        ->assertSee(route('nomadelfia.person.profile', $persona->id));
});

it('shows only the photos with a face of the name when filtered by name, all of the name and not among the keywords', function (): void {
    $nome = 'ANNA '.Str::random(8);
    $conVolto = Photo::factory()->create();
    $conNomePiuLungo = Photo::factory()->create();
    $soloParolaChiave = Photo::factory()->create(['subjects' => $nome]);
    DB::connection('db_foto')->table('photos_people')->insert([
        ['photo_id' => $conVolto->id, 'persona_nome' => $nome],
        ['photo_id' => $conNomePiuLungo->id, 'persona_nome' => 'MARI'.$nome],
    ]);
    login();

    get(route('photos.index', ['name' => $nome]))
        ->assertSuccessful()
        ->assertSee('1 foto')
        ->assertSeeHtml('href="'.e(route('photos.show', ['id' => $conVolto->id, 'name' => $nome])).'"')
        ->assertDontSeeHtml('id="foto-'.$conNomePiuLungo->id.'"')
        ->assertDontSeeHtml('id="foto-'.$soloParolaChiave->id.'"');
});

it('shows the photos of a persona grouped by the day they were taken from the newest, the year alone when only the year is known', function (): void {
    $persona = Persona::factory()->create();
    $giorno = Photo::factory()->create(['taken_at' => '1975-06-14 10:00:00']);
    $soloAnno = Photo::factory()->create(['taken_at' => '1962-01-01 00:00:00']);
    $senzaData = Photo::factory()->create(['taken_at' => null]);
    foreach ([$giorno, $soloAnno, $senzaData] as $photo) {
        $photo->persone()->attach($persona->id, ['persona_nome' => 'ANNA V']);
    }
    login();

    get(route('photos.index', ['persona' => $persona->id]))->assertSuccessful()->assertSeeHtmlInOrder([
        'id="anno-1975"', 'Sab 14 giu 1975', route('photos.show', $giorno->id),
        'id="anno-1962"', '>1962</h2>', route('photos.show', $soloAnno->id),
        'id="anno-senza-data"', 'Senza data', route('photos.show', $senzaData->id),
    ]);
});

it('links each year of the photos of a persona to the page of its first photo', function (): void {
    $persona = Persona::factory()->create();
    $primaPagina = collect(range(1, 200))->map(fn (int $numero): int => DB::connection('db_foto')->table('photos')->insertGetId([
        'sha' => fake()->unique()->sha1(), 'source_file' => "timeline/{$numero}.jpg", 'taken_at' => '1990-05-01 10:00:00',
    ]));
    $secondaPagina = Photo::factory()->create(['taken_at' => '1980-05-01 10:00:00']);
    DB::connection('db_foto')->table('photos_people')->insert(
        $primaPagina->push($secondaPagina->id)->map(fn (int $id): array => ['photo_id' => $id, 'persona_id' => $persona->id, 'persona_nome' => 'ANNA V'])->all(),
    );
    login();

    get(route('photos.index', ['persona' => $persona->id]))->assertSuccessful()->assertSeeHtml('href="#anno-1990"')->assertSeeHtml('href="'.e(route('photos.index', ['persona' => $persona->id, 'page' => 2])).'#anno-1980"')
        ->assertDontSee(route('photos.show', $secondaPagina->id));
});

it('shows the initials in place of the avatar on the photos of a persona to who cannot see the persone', function (): void {
    $persona = Persona::factory()->femmina()->conAvatar('persone/anna.jpg')->create(['nome' => 'Anna', 'cognome' => 'Verdi']);
    $photo = Photo::factory()->create();
    $photo->persone()->attach($persona->id, ['persona_nome' => 'ANNA V']);
    $photoOpe = User::query()->firstOrCreate(['username' => 'foto-senza-persone'], ['email' => 'foto-senza-persone@email.it', 'password' => 'secret', 'persona_id' => 0]);
    $photoOpe->assignRole(Role::findByName('photo-ope'));
    login($photoOpe);

    get(route('photos.index', ['persona' => $persona->id]))
        ->assertSuccessful()->assertSee('AV')->assertDontSeeHtml(e($persona->avatarUrl()))
        ->assertDontSee(route('nomadelfia.person.profile', $persona->id));
});

it('goes from a photo of a persona to the one before and after among their photos, from the newest, the undated last', function (): void {
    $persona = Persona::factory()->create(['nome' => 'Anna', 'cognome' => 'Verdi']);
    $primo = Photo::factory()->create(['taken_at' => '1970-03-01 10:00:00']);
    $altraPersona = Photo::factory()->create(['taken_at' => '1975-03-01 10:00:00']);
    $stessoGiorno = Photo::factory()->count(2)->create(['taken_at' => '1980-03-01 10:00:00']);
    $senzaData = Photo::factory()->create(['taken_at' => null]);
    $foto = Storage::fake('photos');
    foreach ([$primo, ...$stessoGiorno, $senzaData] as $photo) {
        $photo->persone()->attach($persona->id, ['persona_nome' => 'ANNA V']);
        $foto->put($photo->source_file, 'image');
    }
    $altraPersona->persone()->attach(Persona::factory()->create()->id, ['persona_nome' => 'ALTRA']);
    login();

    get(route('photos.show', ['id' => $stessoGiorno[0]->id, 'persona' => $persona->id]))->assertSuccessful()->assertSeeHtml('href="'.e(route('photos.index', ['persona' => $persona->id])).'#foto-'.$stessoGiorno[0]->id.'"')->assertSeeHtmlInOrder([
        'href="'.e(route('photos.show', ['id' => $stessoGiorno[1]->id, 'persona' => $persona->id])).'"',
        '2 di 4',
        'href="'.e(route('photos.show', ['id' => $primo->id, 'persona' => $persona->id])).'"',
    ]);

    get(route('photos.show', ['id' => $primo->id, 'persona' => $persona->id]))->assertSuccessful()->assertSeeHtmlInOrder([
        'href="'.e(route('photos.show', ['id' => $stessoGiorno[0]->id, 'persona' => $persona->id])).'"',
        '3 di 4',
        'href="'.e(route('photos.show', ['id' => $senzaData->id, 'persona' => $persona->id])).'"',
    ]);

    get(route('photos.show', ['id' => $senzaData->id, 'persona' => $persona->id]))->assertSuccessful()->assertSeeHtml('href="'.e(route('photos.show', ['id' => $primo->id, 'persona' => $persona->id])).'"')->assertSee('4 di 4')->assertDontSeeHtml('rel="next"');
});

it('goes from a photo opened without a person to the one before and after among all the photos, from the newest', function (): void {
    // the newest dates of the database, apart from the other tests: the photos before and after are these ones
    $piuRecente = Photo::factory()->create(['taken_at' => '9998-12-31 23:59:59']);
    $photo = Photo::factory()->create(['taken_at' => '9998-12-31 23:59:58']);
    Storage::fake('photos')->put($photo->source_file, 'image');
    login();

    get(route('photos.show', $photo->id))
        ->assertSuccessful()
        ->assertSeeHtml('href="'.e(route('photos.index')).'#foto-'.$photo->id.'"')
        ->assertSee('Tutte le foto')
        ->assertSeeHtml('href="'.e(route('photos.show', $piuRecente->id)).'"');
});

it('goes back from a photo to the folder it was opened from', function (): void {
    $photo = Photo::factory()->inFolder('Feste/1975')->create();
    Storage::fake('photos')->put($photo->source_file, 'image');
    $cartella = route('photos.folders.show', ['path' => 'Feste/1975']);
    login();

    from($cartella)->get(route('photos.show', $photo->id))
        ->assertSuccessful()
        ->assertSeeHtmlInOrder(['foto-visore-indietro', 'href="'.e($cartella).'"', 'title="Indietro (Esc)"']);
});

it('goes back from a photo to the timeline at the photo, not to another site or to the photo before', function (string $precedente): void {
    $photo = Photo::factory()->create(['taken_at' => '9997-12-31 23:59:59']);
    Storage::fake('photos')->put($photo->source_file, 'image');
    login();

    from($precedente === 'altra foto' ? route('photos.show', Photo::factory()->create()->id) : $precedente)->get(route('photos.show', $photo->id))
        ->assertSuccessful()
        ->assertSeeHtmlInOrder(['foto-visore-indietro', 'href="'.e(route('photos.index')).'#foto-'.$photo->id.'"', 'title="Tutte le foto (Esc)"'])
        ->assertDontSee('Indietro');
})->with([
    'from another site' => ['https://example.com/photos/folders/Feste'],
    'from another photo' => ['altra foto'],
]);

it('shows the description and the place of the photo, and the folder and the striscia it is in linked to them', function (): void {
    $striscia = DbfAll::factory()->create(['datnum' => 'ZZ123', 'argomento' => 'Festa della mamma', 'localita' => 'Grosseto']);
    $photo = Photo::factory()->inFolder('Feste/1975')->create(['dbf_id' => $striscia->id, 'description' => 'La torta', 'location' => 'Sala da pranzo']);
    Storage::fake('photos')->put($photo->source_file, 'image');
    login();

    get(route('photos.show', $photo->id))
        ->assertSuccessful()
        ->assertSeeInOrder(['La torta', 'Dettagli', 'Sala da pranzo', 'Si trova in', '1975', 'Cartella · Feste/1975', 'Striscia ZZ123', 'Festa della mamma', 'Grosseto'])
        ->assertSeeHtml('href="'.e(route('photos.folders.show', ['path' => 'Feste/1975'])).'"')
        ->assertSeeHtml('href="'.e(route('photos.stripes.show', $striscia->id)).'"');
});

it('shows the place of the photo from the most precise to the country, each name once, and its coordinates', function (): void {
    $photo = Photo::factory()->create(['location' => 'Mvimwa', 'city' => 'Mvimwa', 'country' => 'Tanzania', 'latitude' => -7.1234567, 'longitude' => 31.5]);
    Storage::fake('photos')->put($photo->source_file, 'image');
    login();

    get(route('photos.show', $photo->id))
        ->assertSuccessful()
        ->assertSeeInOrder(['Luogo', 'Mvimwa, Tanzania', '-7.1234567, 31.5'])
        ->assertDontSee('Mvimwa, Mvimwa');
});

it('goes from a fotogramma opened from a striscia to the one before and after among its fotogrammi in their order, and back to the striscia', function (): void {
    $striscia = DbfAll::factory()->create(['source' => 'foto', 'datnum' => '000777', 'anum' => '']);
    $altraStriscia = DbfAll::factory()->create(['source' => 'foto', 'datnum' => '000777', 'anum' => '']);
    $prima = Photo::factory()->create(['dbf_id' => $striscia->id, 'file_name' => '000777-1.jpg', 'taken_at' => '1990-01-01 10:00:00']);
    $photo = Photo::factory()->create(['dbf_id' => $striscia->id, 'file_name' => '000777-2.jpg', 'taken_at' => '1980-01-01 10:00:00']);
    $dopo = Photo::factory()->create(['dbf_id' => $striscia->id, 'file_name' => '000777-3.jpg', 'taken_at' => '1985-01-01 10:00:00']);
    $fuori = Photo::factory()->create(['dbf_id' => $altraStriscia->id, 'file_name' => '000777-0.jpg']);
    Storage::fake('photos')->put($photo->source_file, 'image');
    login();

    from(route('photos.stripes.show', $striscia->id))
        ->get(route('photos.show', ['id' => $photo->id, 'striscia' => $striscia->id]))
        ->assertSuccessful()
        ->assertSeeHtmlInOrder(['foto-visore-indietro', 'href="'.e(route('photos.stripes.show', $striscia->id)).'#foto-'.$photo->id.'"', 'title="Striscia 000777 (Esc)"'])
        ->assertSeeHtml('href="'.e(route('photos.show', ['id' => $prima->id, 'striscia' => $striscia->id])).'"')
        ->assertSeeHtml('href="'.e(route('photos.show', ['id' => $dopo->id, 'striscia' => $striscia->id])).'"')
        ->assertSee('2 di 3')
        ->assertDontSeeHtml(e(route('photos.show', ['id' => $fuori->id, 'striscia' => $striscia->id])));
});

it('does not go to the photos before and after when the photo is not one of the person it is opened from', function (): void {
    $persona = Persona::factory()->create();
    $photo = Photo::factory()->create();
    Storage::fake('photos')->put($photo->source_file, 'image');
    login();

    get(route('photos.show', ['id' => $photo->id, 'persona' => $persona->id]))
        ->assertSuccessful()
        ->assertDontSee('foto-navigazione');
});

it('links the people of a photo to their photos, by persona when they are linked to one, not to their profile', function (): void {
    $persona = Persona::factory()->create();
    $photo = Photo::factory()->create();
    $photo->persone()->attach($persona->id, ['persona_nome' => 'ANNA V']);
    DB::connection('db_foto')->table('photos_people')->insert(['photo_id' => $photo->id, 'persona_id' => null, 'persona_nome' => 'SCONOSCIUTO']);
    Storage::fake('photos')->put($photo->source_file, 'image');
    login();

    $response = get(route('photos.show', $photo->id));

    $response->assertSuccessful()
        ->assertSee(route('photos.index', ['persona' => $persona->id]))
        ->assertDontSee(route('nomadelfia.person.profile', $persona->id))
        ->assertSee(route('photos.index', ['name' => 'SCONOSCIUTO']));
});

it('shows the people of a photo with their avatar, or the initials of the name in the photo without a persona', function (): void {
    $persona = Persona::factory()->femmina()->conAvatar('persone/anna.jpg')->create();
    $photo = Photo::factory()->create();
    $photo->persone()->attach($persona->id, ['persona_nome' => 'ANNA V']);
    DB::connection('db_foto')->table('photos_people')->insert(['photo_id' => $photo->id, 'persona_id' => null, 'persona_nome' => 'SCONOSCIUTO']);
    Storage::fake('photos')->put($photo->source_file, 'image');
    login();

    get(route('photos.show', $photo->id))->assertSuccessful()->assertSeeHtmlInOrder(['profile-person-foto', 'ANNA V', 'persona-avatar-n profile-person-foto', 'S', 'SCONOSCIUTO'])->assertSeeHtml('<img src="'.e($persona->avatarUrl()).'"');
});

it('shows the age of the people when the photo was taken, in months in their first year', function (): void {
    $adulto = Persona::factory()->create(['data_nascita' => '2000-03-10']);
    $neonato = Persona::factory()->create(['data_nascita' => '2012-01-15']);
    $photo = Photo::factory()->create(['taken_at' => '2012-05-01 10:00:00']);
    $photo->persone()->attach($adulto->id, ['persona_nome' => 'A ADULTO']);
    $photo->persone()->attach($neonato->id, ['persona_nome' => 'B NEONATO']);
    Storage::fake('photos')->put($photo->source_file, 'image');
    login();

    get(route('photos.show', $photo->id))
        ->assertSuccessful()
        ->assertSeeInOrder(['A ADULTO', '12 anni', 'B NEONATO', '3 mesi']);
});

it('shows the nome, cognome and age of the people of a photo, the nominativo on hover, in red with the reason only who was not born or dead', function (): void {
    $fuori = Persona::factory()->create(['nome' => 'MARIO', 'cognome' => fake()->unique()->lastName(), 'data_nascita' => '1950-04-02', 'data_decesso' => null]);
    PopolazioneNomadelfia::query()->insert(['persona_id' => $fuori->id, 'data_entrata' => '1960-01-15', 'data_uscita' => '1975-07-20']);
    $nonNato = Persona::factory()->create(['data_nascita' => '1990-05-10', 'data_decesso' => null]);
    $morto = Persona::factory()->create(['data_nascita' => '1900-05-10', 'data_decesso' => '1970-02-01']);
    $photo = Photo::factory()->create(['taken_at' => '1978-01-01 00:00:00']);
    $photo->persone()->attach($fuori->id, ['persona_nome' => 'A FUORI']);
    $photo->persone()->attach($nonNato->id, ['persona_nome' => 'B NON NATO']);
    $photo->persone()->attach($morto->id, ['persona_nome' => 'C MORTO']);
    Storage::fake('photos')->put($photo->source_file, 'image');
    login();

    $response = get(route('photos.show', $photo->id))->assertSuccessful()
        ->assertSeeHtml('title="Mario '.Str::title($fuori->cognome)."\n".'A FUORI'."\n".'27 anni"')
        ->assertSeeHtml('title="'.Str::title($nonNato->nome).' '.Str::title($nonNato->cognome)."\n".'B NON NATO'."\n".'Foto prima della nascita"')
        ->assertSeeInOrder(['Mario '.Str::title($fuori->cognome), '27 anni', 'Foto prima della nascita', 'Foto dopo il decesso'])
        ->assertDontSee('Nomadelfia:')
        ->assertDontSee('Non in Nomadelfia');

    $html = (string) $response->getContent();
    expect(mb_substr_count($html, 'profile-person-dettagli'))->toBe(1)
        ->and(mb_substr_count($html, 'profile-persona-incongruente'))->toBe(2)
        ->and(mb_substr_count($html, 'profile-person-avviso-segno'))->toBe(2);
});

it('shows the people first, before the details of the photo, as smaller tiles without the age beyond six people', function (int $persone, bool $compatte): void {
    $photo = Photo::factory()->create(['taken_at' => '2012-05-01 10:00:00']);
    $photo->persone()->attach(Persona::factory()->create(['data_nascita' => '2000-03-10'])->id, ['persona_nome' => 'PERSONA 0']);
    DB::connection('db_foto')->table('photos_people')->insert(
        collect(range(2, $persone))->map(fn (int $numero): array => ['photo_id' => $photo->id, 'persona_id' => null, 'persona_nome' => 'PERSONA '.$numero])->all(),
    );
    Storage::fake('photos')->put($photo->source_file, 'image');
    login();

    $response = get(route('photos.show', $photo->id))->assertSuccessful()->assertSeeInOrder(['Persone', '('.$persone.')', 'Dettagli', $photo->source_file])->assertSeeHtml("\n".'12 anni"');

    $html = (string) $response->getContent();
    expect(str_contains($html, 'foto-persone-compatte'))->toBe($compatte)
        ->and(str_contains($html, 'profile-person-dettagli'))->toBe(! $compatte);
})->with([
    'six people as tiles' => [6, false],
    'seven people as smaller tiles' => [7, true],
]);

it('does not show the periods in Nomadelfia of the people of a photo to who cannot see the persone', function (): void {
    $persona = Persona::factory()->create(['data_nascita' => '1950-04-02', 'data_decesso' => null]);
    PopolazioneNomadelfia::query()->insert(['persona_id' => $persona->id, 'data_entrata' => '1960-01-15', 'data_uscita' => '1975-07-20']);
    $photo = Photo::factory()->create(['taken_at' => '1978-06-01 10:00:00']);
    $photo->persone()->attach($persona->id, ['persona_nome' => 'ANNA V']);
    Storage::fake('photos')->put($photo->source_file, 'image');
    $photoOpe = User::query()->firstOrCreate(['username' => 'foto-senza-persone'], ['email' => 'foto-senza-persone@email.it', 'password' => 'secret', 'persona_id' => 0]);
    $photoOpe->assignRole(Role::findByName('photo-ope'));
    login($photoOpe);

    get(route('photos.show', $photo->id))
        ->assertSuccessful()
        ->assertSee('ANNA V')
        ->assertDontSee('1960–1975')
        ->assertDontSee('Non in Nomadelfia');
});

it('shows the years in Nomadelfia of a persona over their photos, in red the years of the photos they cannot be in', function (): void {
    $persona = Persona::factory()->create(['data_nascita' => '1950-04-02', 'data_decesso' => null]);
    PopolazioneNomadelfia::query()->insert(['persona_id' => $persona->id, 'data_entrata' => '1960-01-15', 'data_uscita' => '1975-07-20']);
    foreach (['1965-06-14 10:00:00', '1978-06-14 10:00:00'] as $scattata) {
        Photo::factory()->create(['taken_at' => $scattata])->persone()->attach($persona->id, ['persona_nome' => 'ANNA V']);
    }
    login();

    $response = get(route('photos.index', ['persona' => $persona->id]))
        ->assertSuccessful()
        ->assertSeeInOrder(['In Nomadelfia:', '1960–1975'])
        ->assertSeeHtmlInOrder(['aria-label="Anni delle foto"', 'foto-timeline-anno-avviso', 'href="#anno-1978"', '1978 · 1 foto · Non in Nomadelfia nel 1978', 'href="#anno-1965"']);

    expect(mb_substr_count((string) $response->getContent(), 'foto-timeline-anno-avviso'))->toBe(1);
});

it('draws the faces of the photo over it, joined to their person of the list to spotlight them on hover', function (): void {
    $persona = Persona::factory()->create();
    $photo = Photo::factory()->withDetectedFaces('ANNA V', 'NON IN ELENCO')->create();
    $photo->persone()->attach($persona->id, ['persona_nome' => 'Anna V']);
    Storage::fake('photos')->put($photo->source_file, 'image');
    login();

    get(route('photos.show', $photo->id))->assertSuccessful()->assertSeeHtml('src="'.route('photos.preview', ['id' => $photo->id]).'"')->assertSeeHtml('.foto-dettaglio:has([data-volto="0"]:is(:hover, :focus-within)) .foto-volto[data-volto="0"]')->assertSeeHtmlInOrder(['class="foto-volto"', 'data-volto="0"', 'data-nome="ANNA V"', 'left: 5%; top: 10%; width: 10%; height: 20%'])->assertSeeHtmlInOrder(['class="foto-volto"', 'data-nome="NON IN ELENCO"', 'left: 25%'])->assertSeeHtmlInOrder(['class="profile-persona"', 'data-volto="0"']);
});

it('draws the faces without a name as an empty box with a question mark', function (): void {
    $photo = Photo::factory()->withDetectedFaces('ANNA V', '')->create();
    Storage::fake('photos')->put($photo->source_file, 'image');
    login();

    get(route('photos.show', $photo->id))
        ->assertSuccessful()
        ->assertSeeHtmlInOrder(['class="foto-volto"', 'data-nome="ANNA V"', 'left: 5%'])
        ->assertSeeHtmlInOrder(['class="foto-volto foto-volto-senza-nome"', 'data-nome="Senza nome"', 'title="Volto senza nome"', 'left: 25%', 'class="foto-volto-segno"', '?']);
});

it('shows the initials in place of the avatar to who cannot see the persone', function (): void {
    $persona = Persona::factory()->femmina()->conAvatar('persone/anna.jpg')->create(['nome' => 'Anna', 'cognome' => 'Verdi']);
    $photo = Photo::factory()->create();
    $photo->persone()->attach($persona->id, ['persona_nome' => 'ANNA V']);
    Storage::fake('photos')->put($photo->source_file, 'image');
    $photoOpe = User::query()->firstOrCreate(['username' => 'foto-senza-persone'], ['email' => 'foto-senza-persone@email.it', 'password' => 'secret', 'persona_id' => 0]);
    $photoOpe->assignRole(Role::findByName('photo-ope'));
    login($photoOpe);

    get(route('photos.show', $photo->id))->assertSuccessful()->assertSeeHtml('persona-avatar-f profile-person-foto')->assertSee('AV')->assertDontSeeHtml($persona->avatarUrl());
});

it('shows also the photos with the name of the persona in the file ALFA not yet linked to a persona', function (): void {
    $idAlfa = fake()->unique()->numberBetween(100000, 999999);
    $nomeNelleFoto = 'PERSONA '.$idAlfa;
    DB::connection('db_nomadelfia')->table('alfa_enrico_15_feb_23')->insert(['id' => $idAlfa, 'FOTO' => $nomeNelleFoto]);
    $persona = Persona::factory()->withIdEnrico($idAlfa)->create();
    $nonCollegata = Photo::factory()->create();
    $diUnAltro = Photo::factory()->create();
    $nomeSimile = Photo::factory()->create();
    DB::connection('db_foto')->table('photos_people')->insert([
        ['photo_id' => $nonCollegata->id, 'persona_id' => null, 'persona_nome' => $nomeNelleFoto],
        ['photo_id' => $diUnAltro->id, 'persona_id' => Persona::factory()->create()->id, 'persona_nome' => $nomeNelleFoto],
        ['photo_id' => $nomeSimile->id, 'persona_id' => null, 'persona_nome' => $nomeNelleFoto.'0'],
    ]);
    login();

    $response = get(route('photos.index', ['persona' => $persona->id]));

    $response->assertSuccessful()->assertSeeHtml('href="'.e(route('photos.show', ['id' => $nonCollegata->id, 'persona' => $persona->id])).'"')
        ->assertDontSee(route('photos.show', $diUnAltro->id))
        ->assertDontSee(route('photos.show', $nomeSimile->id));
});

it('shows only the photos of the chosen maker, model and lens, each filter as a chip that removes it', function (): void {
    $produttore = 'Produttore '.Str::random(8);
    $scelta = Photo::factory()->create(['camera_make' => $produttore, 'camera_model' => 'ZV-1', 'lens_model' => '9.4-25.7 mm f/1.8-2.8']);
    $altroModello = Photo::factory()->create(['camera_make' => $produttore, 'camera_model' => 'RX100']);
    login();

    get(route('photos.index', ['camera_make' => $produttore, 'camera_model' => 'ZV-1', 'lens_model' => '9.4-25.7 mm f/1.8-2.8']))
        ->assertSuccessful()
        ->assertSee('1 foto')
        ->assertSeeHtml('href="'.e(route('photos.show', ['id' => $scelta->id, 'camera_make' => $produttore, 'camera_model' => 'ZV-1', 'lens_model' => '9.4-25.7 mm f/1.8-2.8'])).'"')
        ->assertDontSeeHtml('id="foto-'.$altroModello->id.'"')
        ->assertSeeHtml('aria-label="Togli il filtro Modello ZV-1"');
});

it('lists in the filters the makers, models and lenses with their photos, each model with its maker and each lens with its cameras', function (): void {
    $produttore = 'Produttore '.Str::random(8);
    $obiettivo = 'Obiettivo '.Str::random(8);
    Photo::factory()->count(2)->create(['camera_make' => $produttore, 'camera_model' => 'Z 6_2', 'lens_model' => $obiettivo]);
    login();

    get(route('photos.index'))
        ->assertSuccessful()
        ->assertSeeHtml('value="'.e($produttore).'"')
        ->assertSee($produttore.' (2)')
        ->assertSeeHtml('data-produttore="'.e($produttore).'"')
        ->assertSeeHtml('data-fotocamere="'.e(json_encode([[$produttore, 'Z 6_2']])).'"')
        ->assertSee($obiettivo.' (2)');
});

it('shows only the photos with the chosen keyword, the filter as a chip that removes it', function (): void {
    $parolaChiave = 'BATTESIMO '.Str::random(8);
    $conParola = Photo::factory()->create();
    $conAltraParola = Photo::factory()->create();
    DB::connection('db_foto')->table('photos_keywords')->insert([
        ['photo_id' => $conParola->id, 'keyword' => $parolaChiave],
        ['photo_id' => $conAltraParola->id, 'keyword' => 'MATRIMONIO '.Str::random(8)],
    ]);
    login();

    get(route('photos.index', ['keyword' => $parolaChiave]))
        ->assertSuccessful()
        ->assertSee('1 foto')
        ->assertSeeHtml('href="'.e(route('photos.show', ['id' => $conParola->id, 'keyword' => $parolaChiave])).'"')
        ->assertDontSeeHtml('id="foto-'.$conAltraParola->id.'"')
        ->assertSeeHtml('aria-label="Togli il filtro Parola chiave '.e($parolaChiave).'"');
});

it('lists in the filters the keywords with their photos', function (): void {
    $parolaChiave = 'CATECHISMO '.Str::random(8);
    foreach (Photo::factory()->count(2)->create() as $photo) {
        DB::connection('db_foto')->table('photos_keywords')->insert(['photo_id' => $photo->id, 'keyword' => $parolaChiave]);
    }
    login();

    get(route('photos.index'))
        ->assertSuccessful()
        ->assertSeeHtml('value="'.e($parolaChiave).'"')
        ->assertSee($parolaChiave.' (2)');
});

it('ignores the empty filters of the camera', function (): void {
    // the newest date of the database: on the first page of all the photos whatever the other tests leave
    $photo = Photo::factory()->create(['taken_at' => '9997-12-31 23:59:59']);
    login();

    get(route('photos.index', ['camera_make' => '', 'camera_model' => ' ', 'lens_model' => '']))
        ->assertSuccessful()
        ->assertSeeHtml('id="foto-'.$photo->id.'"')
        ->assertDontSee('Togli il filtro');
});

it('goes from a photo to the one before and after among the photos of the chosen camera', function (): void {
    $modello = 'Modello '.Str::random(8);
    // the newest dates of the database, apart from the other tests
    Photo::factory()->create(['taken_at' => '9996-12-31 23:59:59', 'camera_model' => 'Altro modello']);
    $prima = Photo::factory()->create(['taken_at' => '9996-12-31 23:59:58', 'camera_model' => $modello]);
    $photo = Photo::factory()->create(['taken_at' => '9996-12-31 23:59:57', 'camera_model' => $modello]);
    Storage::fake('photos')->put($photo->source_file, 'image');
    login();

    get(route('photos.show', ['id' => $photo->id, 'camera_model' => $modello]))
        ->assertSuccessful()
        ->assertSeeHtml('href="'.e(route('photos.show', ['id' => $prima->id, 'camera_model' => $modello])).'"')
        ->assertSeeHtml('href="'.e(route('photos.index', ['camera_model' => $modello])).'#foto-'.$photo->id.'"')
        ->assertSee('2 di 2');
});

it('shows the details of the shot as the photo apps: the day and time, the size of the image, the camera with the exposure and the aperture with the lens', function (): void {
    $photo = Photo::factory()->create([
        'taken_at' => '2025-04-27 11:22:02',
        'image_width' => 4132,
        'image_height' => 6198,
        'file_size' => 4_300_000,
        'camera_make' => 'NIKON CORPORATION',
        'camera_model' => 'NIKON Z 6_2',
        'lens_model' => 'NIKKOR Z 24-70mm f/4 S',
        'exposure_time' => 0.0008,
        'iso' => 320,
        'f_number' => 5.0,
        'focal_length' => 56.0,
    ]);
    Storage::fake('photos')->put($photo->source_file, 'image');
    login();

    get(route('photos.show', $photo->id))
        ->assertSuccessful()
        ->assertSeeInOrder([
            '27 apr 2025', 'Dom, 11:22:02',
            $photo->file_name, '26 MP · 4132 × 6198 · 4.3 MB',
            'NIKON Z 6_2', '1/1250 s · ISO 320',
            'ƒ/5 · 56 mm', 'NIKKOR Z 24-70mm f/4 S',
        ])
        ->assertDontSee('NIKON CORPORATION NIKON Z 6_2');
});

it('shows the exposure longer than a fraction of a second in seconds, and the maker before the model that does not start with it', function (): void {
    $photo = Photo::factory()->create(['camera_make' => 'SONY', 'camera_model' => 'ZV-1', 'exposure_time' => 2.5, 'f_number' => 2.8, 'focal_length' => 9.4]);
    Storage::fake('photos')->put($photo->source_file, 'image');
    login();

    get(route('photos.show', $photo->id))
        ->assertSuccessful()
        ->assertSee('SONY ZV-1')
        ->assertSee('2.5 s')
        ->assertSee('ƒ/2.8 · 9.4 mm');
});

it('shows only the year of the photos dated by the year, and not the camera and the lens of the photos without them', function (): void {
    $photo = Photo::factory()->create(['taken_at' => '1985-01-01 00:00:00']);
    Storage::fake('photos')->put($photo->source_file, 'image');
    login();

    get(route('photos.show', $photo->id))
        ->assertSuccessful()
        ->assertSee('1985')
        ->assertDontSee('1 gen 1985')
        ->assertDontSeeHtml('<span class="visually-hidden">Fotocamera</span>')
        ->assertDontSeeHtml('<span class="visually-hidden">Obiettivo</span>');
});

it('shows only the photos of the chosen day, the day as a chip, and ignores the day that is not a date', function (): void {
    $delGiorno = Photo::factory()->create(['taken_at' => '9995-06-15 10:00:00']);
    $altroGiorno = Photo::factory()->create(['taken_at' => '9995-06-16 10:00:00']);
    login();

    get(route('photos.index', ['giorno' => '9995-06-15']))
        ->assertSuccessful()
        ->assertSeeHtml('id="foto-'.$delGiorno->id.'"')
        ->assertDontSeeHtml('id="foto-'.$altroGiorno->id.'"')
        ->assertSeeHtml('aria-label="Togli il filtro Giorno 15 giu 9995"');

    get(route('photos.index', ['giorno' => '9995-02-30']))
        ->assertSuccessful()
        ->assertSeeHtml('id="foto-'.$altroGiorno->id.'"')
        ->assertDontSee('Togli il filtro');
});

it('links the day, the camera and the lens of a photo to the photos with them, among the photos of the person it is opened from', function (): void {
    $persona = Persona::factory()->create();
    $photo = Photo::factory()->create(['taken_at' => '2025-04-27 11:22:02', 'camera_make' => 'SONY', 'camera_model' => 'ZV-1', 'lens_model' => 'Obiettivo ZV', 'f_number' => 2.8]);
    $photo->persone()->attach($persona->id, ['persona_nome' => 'PERSONA']);
    Storage::fake('photos')->put($photo->source_file, 'image');
    login();

    get(route('photos.show', ['id' => $photo->id, 'persona' => $persona->id]))
        ->assertSuccessful()
        ->assertSeeHtml('href="'.e(route('photos.index', ['persona' => $persona->id, 'giorno' => '2025-04-27'])).'#foto-'.$photo->id.'"')
        ->assertSeeHtml('href="'.e(route('photos.index', ['persona' => $persona->id, 'camera_make' => 'SONY', 'camera_model' => 'ZV-1'])).'#foto-'.$photo->id.'"')
        ->assertSeeHtml('href="'.e(route('photos.index', ['persona' => $persona->id, 'lens_model' => 'Obiettivo ZV'])).'#foto-'.$photo->id.'"');
});

it('links the photo dated only by the year to the photos of that year, and not the photo without a date', function (): void {
    $diUnAnno = Photo::factory()->create(['taken_at' => '1985-01-01 00:00:00']);
    $senzaData = Photo::factory()->create(['taken_at' => null]);
    Storage::fake('photos')->put($diUnAnno->source_file, 'image');
    Storage::disk('photos')->put($senzaData->source_file, 'image');
    login();

    get(route('photos.show', $diUnAnno->id))
        ->assertSuccessful()
        ->assertSeeHtml('href="'.e(route('photos.index', ['year' => '1985'])).'#foto-'.$diUnAnno->id.'"');

    get(route('photos.show', $senzaData->id))
        ->assertSuccessful()
        ->assertSee('Senza data')
        ->assertDontSeeHtml('title="Le foto di questo giorno"');
});
