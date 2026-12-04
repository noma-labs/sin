<?php

declare(strict_types=1);

use App\Anagrafe\Persona\Models\Persona;
use App\Photo\Models\Photo;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

beforeEach(function (): void {
    Storage::fake('photos');
    Storage::fake('media_previews');
});

/**
 * A white photo of 1000x1000 on the photos disk with a red face centred at (500, 500), $latoPx wide, tagged as $persona.
 */
function fotoConVoltoDi(Persona $persona, int $latoPx, ?string $scattataIl): Photo
{
    $immagine = imagecreatetruecolor(1000, 1000);
    imagefill($immagine, 0, 0, imagecolorallocate($immagine, 255, 255, 255));
    imagefilledrectangle($immagine, 500 - intdiv($latoPx, 2), 500 - intdiv($latoPx, 2), 500 + intdiv($latoPx, 2), 500 + intdiv($latoPx, 2), imagecolorallocate($immagine, 255, 0, 0));
    ob_start();
    imagejpeg($immagine, null, 100);
    $percorso = 'archivio/'.fake()->unique()->numberBetween(100000, 999999).'.jpg';
    Storage::disk('photos')->put($percorso, (string) ob_get_clean());

    $foto = Photo::factory()->create([
        'source_file' => $percorso,
        'image_width' => 1000,
        'image_height' => 1000,
        'taken_at' => $scattataIl,
        'region_info' => [
            'AppliedToDimensions' => ['W' => 1000, 'H' => 1000, 'Unit' => 'pixel'],
            'RegionList' => [
                ['Area' => ['X' => 0.5, 'Y' => 0.5, 'W' => $latoPx / 1000, 'H' => $latoPx / 1000, 'Unit' => 'normalized'], 'Name' => 'ANNA RO', 'Rotation' => 0, 'Type' => 'Face'],
            ],
        ],
    ]);
    DB::connection('db_foto')->table('photos_people')->insert(['photo_id' => $foto->id, 'persona_id' => $persona->id, 'persona_nome' => 'ANNA RO']);

    return $foto;
}

it('saves as avatar the most recent face large enough, with its photo and when it was taken', function (): void {
    $persona = Persona::factory()->create(['data_nascita' => '1960-04-02']);
    fotoConVoltoDi($persona, 300, '1995-01-01');
    $scelta = fotoConVoltoDi($persona, 200, '2010-06-07');
    fotoConVoltoDi($persona, 60, '2020-01-01');

    $this->artisan('persone:avatar-da-volti', ['--salva' => true])
        ->expectsOutputToContain("foto {$scelta->id} volto 0")
        ->assertSuccessful();

    $this->assertDatabaseHas('persone_avatar', ['persona_id' => $persona->id, 'avatar_path' => "persone/{$persona->id}.jpg", 'photo_id' => $scelta->id, 'scattata_il' => '2010-06-07 00:00:00'], 'db_nomadelfia');
    expect(getimagesizefromstring(Storage::disk('media_previews')->get("persone/{$persona->id}.jpg")))->toMatchArray([0 => 256, 1 => 256]);
});

it('gives an avatar only to the persone born before the year given', function (?string $anno, array $conAvatar): void {
    $persone = [
        '1989' => Persona::factory()->create(['data_nascita' => '1989-12-31']),
        '1990' => Persona::factory()->create(['data_nascita' => '1990-01-01']),
        '1999' => Persona::factory()->create(['data_nascita' => '1999-05-05']),
    ];
    foreach ($persone as $persona) {
        fotoConVoltoDi($persona, 200, '2010-06-07');
    }

    $this->artisan('persone:avatar-da-volti', array_filter(['--salva' => true, '--nati-prima-del' => $anno]))->assertSuccessful();

    $salvate = Persona::query()->whereKey(array_map(fn (Persona $persona): int => $persona->id, $persone))->has('avatar')->pluck('data_nascita')->map(fn (string $data): string => mb_substr($data, 0, 4))->sort()->values()->all();
    expect($salvate)->toBe($conAvatar);
})->with([
    'before 1990 by default' => [null, ['1989']],
    'before 2000' => ['2000', ['1989', '1990', '1999']],
]);

it('never replaces an avatar already chosen', function (): void {
    $persona = Persona::factory()->conAvatar('persone/scelto.jpg', ['photo_id' => 7])->create(['data_nascita' => '1960-04-02']);
    fotoConVoltoDi($persona, 200, '2010-06-07');

    $this->artisan('persone:avatar-da-volti', ['--salva' => true])->assertSuccessful();

    $this->assertDatabaseHas('persone_avatar', ['persona_id' => $persona->id, 'avatar_path' => 'persone/scelto.jpg', 'photo_id' => 7], 'db_nomadelfia');
    Storage::disk('media_previews')->assertMissing("persone/{$persona->id}.jpg");
});

it('saves nothing without --salva', function (): void {
    $persona = Persona::factory()->create(['data_nascita' => '1960-04-02']);
    fotoConVoltoDi($persona, 200, '2010-06-07');

    $this->artisan('persone:avatar-da-volti')
        ->expectsOutputToContain('da salvare')
        ->expectsOutputToContain('run again with --salva')
        ->assertSuccessful();

    $this->assertDatabaseMissing('persone_avatar', ['persona_id' => $persona->id], 'db_nomadelfia');
});

it('skips a persona whose best face is narrower than --lato-minimo', function (): void {
    $persona = Persona::factory()->create(['data_nascita' => '1960-04-02']);
    fotoConVoltoDi($persona, 90, '2010-06-07');

    $this->artisan('persone:avatar-da-volti', ['--salva' => true, '--lato-minimo' => 100])
        ->expectsOutputToContain('volto troppo piccolo')
        ->assertSuccessful();

    $this->assertDatabaseMissing('persone_avatar', ['persona_id' => $persona->id], 'db_nomadelfia');
});

it('rejects a year that is not a year', function (): void {
    $this->artisan('persone:avatar-da-volti', ['--nati-prima-del' => 'novanta'])->assertFailed();
});
