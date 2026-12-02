<?php

declare(strict_types=1);

use App\Anagrafe\Persona\Actions\SalvaAvatarPersonaAction;
use App\Anagrafe\Persona\Actions\TrovaFotoAvatarAction;
use App\Anagrafe\Persona\Models\Avatar;
use App\Anagrafe\Persona\Models\Persona;
use App\Nomadelfia\Persona\Controllers\PersonAvatarVoltiController;
use App\Photo\Actions\VoltiPersonaAction;
use App\Photo\Models\Photo;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

beforeEach(function (): void {
    Storage::fake('photos');
    Storage::fake('media_previews');
});

/**
 * A white JPEG of 1000x1000 with a square face of 150 px of $colore centred at (250, 300).
 *
 * @param  array{0: int, 1: int, 2: int}  $colore
 */
function jpegConVolto(array $colore): string
{
    $immagine = imagecreatetruecolor(1000, 1000);
    imagefill($immagine, 0, 0, imagecolorallocate($immagine, 255, 255, 255));
    imagefilledrectangle($immagine, 175, 225, 325, 375, imagecolorallocate($immagine, ...$colore));
    imagefilledellipse($immagine, 250, 290, 60, 30, imagecolorallocate($immagine, 255, 255, 255));
    ob_start();
    imagejpeg($immagine, null, 100);

    return (string) ob_get_clean();
}

/**
 * A photo of the archive with the face of $colore tagged as $persona.
 *
 * @param  array{0: int, 1: int, 2: int}  $colore
 */
function fotoTaggata(Persona $persona, array $colore, ?string $scattataIl): Photo
{
    $percorso = 'archivio/'.fake()->unique()->numberBetween(100000, 999999).'.jpg';
    Storage::disk('photos')->put($percorso, jpegConVolto($colore));
    $foto = Photo::factory()->create([
        'source_file' => $percorso,
        'image_width' => 1000,
        'image_height' => 1000,
        'taken_at' => $scattataIl,
        'region_info' => [
            'AppliedToDimensions' => ['W' => 1000, 'H' => 1000, 'Unit' => 'pixel'],
            'RegionList' => [
                ['Area' => ['X' => 0.25, 'Y' => 0.3, 'W' => 0.15, 'H' => 0.15, 'Unit' => 'normalized'], 'Name' => 'ANNA RO', 'Rotation' => 0, 'Type' => 'Face'],
            ],
        ],
    ]);
    DB::connection('db_foto')->table('photos_people')->insert(['photo_id' => $foto->id, 'persona_id' => $persona->id, 'persona_nome' => 'ANNA RO']);

    return $foto;
}

/**
 * Keeps the faces of $persona in the photos as the page of the faces does when it shows them.
 */
function voltiMostrati(Persona $persona, Photo ...$fotos): void
{
    foreach ($fotos as $foto) {
        $volto = resolve(VoltiPersonaAction::class)->volto($persona, $foto->id, 0);
        $jpeg = resolve(SalvaAvatarPersonaAction::class)->jpeg(Storage::disk('photos')->path($foto->source_file), PersonAvatarVoltiController::LATO_ANTEPRIMA, $volto?->riquadro());
        Storage::disk('media_previews')->put((string) $volto?->anteprima(), $jpeg);
    }
}

/**
 * The avatar of $persona cut from their face in $foto, as the app saved it before it recorded the photo.
 */
function avatarSceltoDa(Persona $persona, Photo $foto): Avatar
{
    $volto = resolve(VoltiPersonaAction::class)->volto($persona, $foto->id, 0);
    resolve(SalvaAvatarPersonaAction::class)->execute($persona, Storage::disk('photos')->path($foto->source_file), $volto?->riquadro());

    return tap($persona->avatar)->update(['photo_id' => null, 'riquadro' => null, 'scattata_il' => null, 'updated_at' => '2026-11-27 10:00:00']);
}

it('records the photo the avatar was cut from, with the square cut and when it was taken, without changing the avatar', function (): void {
    $persona = Persona::factory()->create();
    $altra = fotoTaggata($persona, [200, 0, 0], '1972-05-06');
    $scelta = fotoTaggata($persona, [0, 0, 120], '1990-03-04');
    voltiMostrati($persona, $altra, $scelta);
    $avatar = avatarSceltoDa($persona, $scelta);
    $jpegAvatar = Storage::disk('media_previews')->get($avatar->avatar_path);

    $this->artisan('persone:avatar-trova-foto', ['--salva' => true])->assertSuccessful();

    $avatar->refresh();
    expect($avatar->photo_id)->toBe($scelta->id)
        ->and($avatar->scattata_il?->toDateString())->toBe('1990-03-04')
        ->and($avatar->riquadro)->toEqualWithDelta(['x' => 0.115, 'y' => 0.15, 'w' => 0.27, 'h' => 0.27], 0.001)
        ->and($avatar->updated_at?->toDateTimeString())->toBe('2026-11-27 10:00:00')
        ->and($avatar->avatar_path)->toBe("persone/{$persona->id}.jpg")
        ->and(Storage::disk('media_previews')->get($avatar->avatar_path))->toBe($jpegAvatar);
});

it('saves nothing without --salva', function (): void {
    $persona = Persona::factory()->create();
    $avatar = avatarSceltoDa($persona, fotoTaggata($persona, [0, 0, 120], '1990-03-04'));

    $this->artisan('persone:avatar-trova-foto')
        ->expectsOutputToContain('run again with --salva')
        ->assertSuccessful();

    expect($avatar->refresh()->photo_id)->toBeNull();
});

it('searches only the avatars chosen in the app whose photo is not recorded', function (): void {
    $daCercare = Persona::factory()->conAvatar('persone/a.jpg', ['updated_at' => '2026-11-27 10:00:00'])->create();
    $importata = Persona::factory()->conAvatar('persone/b.jpg', ['updated_at' => null])->create();
    $conFoto = Persona::factory()->conAvatar('persone/c.jpg', ['updated_at' => '2026-11-27 10:00:00', 'photo_id' => 7])->create();

    $ids = resolve(TrovaFotoAvatarAction::class)->daCercare()->pluck('persona_id')->all();

    expect($ids)->toContain($daCercare->id)
        ->not->toContain($importata->id)
        ->not->toContain($conFoto->id);
});

it('does not record an uploaded photo, nor a photo that is twice in the archive', function (bool $doppia): void {
    $persona = Persona::factory()->create();
    $foto = fotoTaggata($persona, [0, 0, 120], '1990-03-04');
    voltiMostrati($persona, $foto);
    if ($doppia) {
        voltiMostrati($persona, fotoTaggata($persona, [0, 0, 120], '1990-03-04'));
        avatarSceltoDa($persona, $foto);
    } else {
        $caricata = Storage::disk('photos')->path('caricata.jpg');
        Storage::disk('photos')->put('caricata.jpg', jpegConVolto([0, 150, 0]));
        resolve(SalvaAvatarPersonaAction::class)->execute($persona, $caricata);
    }
    $avatar = $persona->refresh()->avatar;

    $esito = resolve(TrovaFotoAvatarAction::class)->cerca($avatar);
    $this->artisan('persone:avatar-trova-foto', ['--salva' => true])->assertSuccessful();

    expect($esito['esito'])->toBe($doppia ? TrovaFotoAvatarAction::INCERTA : TrovaFotoAvatarAction::NON_TROVATA)
        ->and($avatar->refresh()->photo_id)->toBeNull();
})->with(['caricata' => false, 'doppia' => true]);

it('does not trust the face kept by the page of the faces when the original photo has changed', function (): void {
    $persona = Persona::factory()->create();
    $foto = fotoTaggata($persona, [0, 0, 120], '1990-03-04');
    $avatar = avatarSceltoDa($persona, $foto);
    $volto = resolve(VoltiPersonaAction::class)->volto($persona, $foto->id, 0);
    Storage::disk('media_previews')->put($volto->anteprima(), Storage::disk('media_previews')->get($avatar->avatar_path));
    Storage::disk('photos')->put($foto->source_file, jpegConVolto([200, 200, 0]));

    $esito = resolve(TrovaFotoAvatarAction::class)->cerca($avatar);

    expect($esito['esito'])->toBe(TrovaFotoAvatarAction::INCERTA)
        ->and($esito['nota'])->toContain('non corrisponde più');
});

it('cuts from the original photos the faces never shown by the page of the faces only when asked', function (): void {
    $persona = Persona::factory()->create();
    $foto = fotoTaggata($persona, [0, 0, 120], '1990-03-04');
    $avatar = avatarSceltoDa($persona, $foto);
    $trova = resolve(TrovaFotoAvatarAction::class);

    $soloCache = $trova->cerca($avatar);
    $originali = $trova->cerca($avatar, originali: true);

    expect($soloCache['esito'])->toBe(TrovaFotoAvatarAction::NON_TROVATA)
        ->and($soloCache['nota'])->toContain('1 volti non in cache')
        ->and($originali['esito'])->toBe(TrovaFotoAvatarAction::TROVATA)
        ->and($originali['volto']?->photoId)->toBe($foto->id);
});
