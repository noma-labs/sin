<?php

declare(strict_types=1);

use App\Anagrafe\Persona\Models\Persona;
use App\Photo\Models\Photo;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

use function Pest\Laravel\artisan;

/**
 * A photo with the faces of these names, the keywords as photos.subjects and these rows in photos_people.
 *
 * @param  array<int, string>  $volti
 * @param  array<int, array{persona_nome: string, persona_id?: int}>  $persone
 */
function fotoDaRicostruire(array $volti, ?string $subjects, array $persone): Photo
{
    $photo = Photo::factory()->withDetectedFaces(...$volti)->create(['subjects' => $subjects]);
    foreach ($persone as $persona) {
        DB::connection('db_foto')->table('photos_people')->insert(['photo_id' => $photo->id, 'persona_id' => null, ...$persona]);
    }

    return $photo;
}

/**
 * @return list<array{persona_nome: string, persona_id: int|null}>
 */
function personeDellaFoto(Photo $photo): array
{
    return DB::connection('db_foto')->table('photos_people')->where('photo_id', $photo->id)->orderBy('persona_nome')->get(['persona_nome', 'persona_id'])
        ->map(fn (object $riga): array => ['persona_nome' => $riga->persona_nome, 'persona_id' => $riga->persona_id === null ? null : (int) $riga->persona_id])
        ->all();
}

/**
 * @return list<string>
 */
function keywordsDellaFoto(Photo $photo): array
{
    return DB::connection('db_foto')->table('photos_keywords')->where('photo_id', $photo->id)->orderBy('keyword')->pluck('keyword')->all();
}

it('keeps as persone only the names of the faces, with their persona, adds the faces missing and writes the other keywords', function (): void {
    $persona = Persona::factory()->create();
    $conParoleChiave = fotoDaRicostruire(['ANNA V', ''], 'ANNA V,LAVORI,Lavori,MATRIMONIO', [
        ['persona_nome' => 'ANNA V', 'persona_id' => $persona->id],
        ['persona_nome' => 'LAVORI'],
        ['persona_nome' => 'MATRIMONIO'],
    ]);
    $conVoltoMancante = fotoDaRicostruire(['ZENO F'], null, []);
    DB::connection('db_foto')->table('photos_keywords')->insert(['photo_id' => $conVoltoMancante->id, 'keyword' => 'VECCHIA']);

    artisan('photos:rebuild-people-keywords')->assertSuccessful();

    expect(personeDellaFoto($conParoleChiave))->toBe([['persona_nome' => 'ANNA V', 'persona_id' => $persona->id]]);
    expect(keywordsDellaFoto($conParoleChiave))->toBe(['LAVORI', 'MATRIMONIO']);
    expect(personeDellaFoto($conVoltoMancante))->toBe([['persona_nome' => 'ZENO F', 'persona_id' => null]]);
    expect(keywordsDellaFoto($conVoltoMancante))->toBe([]);
});

it('writes nothing with --dry-run', function (): void {
    $photo = fotoDaRicostruire(['ANNA V'], 'ANNA V,LAVORI', [['persona_nome' => 'LAVORI']]);

    artisan('photos:rebuild-people-keywords', ['--dry-run' => true])
        ->expectsOutputToContain('Dry run, nothing written.')
        ->assertSuccessful();

    expect(personeDellaFoto($photo))->toBe([['persona_nome' => 'LAVORI', 'persona_id' => null]]);
    expect(keywordsDellaFoto($photo))->toBe([]);
});

it('lists the names removed, with how many were linked to a persona, the faces added and the keywords by their photos', function (): void {
    $persona = Persona::factory()->create();
    fotoDaRicostruire(['ELENCO VOLTO'], 'ELENCO VOLTO,ELENCO_LAVORI,ELENCO_MATRIMONIO', [['persona_nome' => 'ELENCO_LAVORI', 'persona_id' => $persona->id]]);
    fotoDaRicostruire(['ELENCO VOLTO'], 'ELENCO VOLTO,ELENCO_LAVORI', [['persona_nome' => 'ELENCO_LAVORI']]);

    Artisan::call('photos:rebuild-people-keywords', ['--dry-run' => true, '--top' => 0]);

    expect(Artisan::output())
        ->toContain('Persone removed (not the name of a face)')
        ->toMatch('/\| ELENCO_LAVORI +\| 2 +\| 1 +\|/')
        ->toContain('Persone added (faces without a row in photos_people)')
        ->toMatch('/\| ELENCO VOLTO +\| 2 +\|/')
        ->toMatch('/\| ELENCO_LAVORI +\| 2 +\|\n/')
        ->toMatch('/\| ELENCO_MATRIMONIO +\| 1 +\|/');
});

it('lists only the first --top names, the ones with more photos', function (): void {
    fotoDaRicostruire([], 'TOP_PRIMA', []);
    fotoDaRicostruire([], 'TOP_PRIMA,TOP_SECONDA', []);

    Artisan::call('photos:rebuild-people-keywords', ['--dry-run' => true, '--top' => 1]);

    expect(Artisan::output())
        ->toMatch('/Keywords: \d+, the first 1\n/')
        ->not->toContain('TOP_SECONDA');
});
