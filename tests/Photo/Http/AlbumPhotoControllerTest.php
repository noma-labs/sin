<?php

declare(strict_types=1);

namespace Tests\Photo\Http;

use App\Admin\Models\User;
use App\Photo\Models\Album;
use App\Photo\Models\Photo;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

use function Pest\Laravel\delete;
use function Pest\Laravel\from;
use function Pest\Laravel\get;
use function Pest\Laravel\post;

it('adds a photo to an album from the photo page, only once', function (): void {
    $photo = Photo::factory()->create();
    $album = Album::factory()->create(['title' => 'Estate']);

    login();

    from(route('photos.show', $photo->id))
        ->post(route('photos.albums.photos.store', $photo->id), ['album_ids' => [$album->id]])
        ->assertRedirect(route('photos.show', $photo->id))
        ->assertSessionHas('success', "Foto aggiunta all'album Estate.");
    post(route('photos.albums.photos.store', $photo->id), ['album_ids' => [$album->id]]);

    expect($album->photos()->pluck('photos.id')->all())->toBe([$photo->id]);
});

it('adds a photo to more albums at once', function (): void {
    $photo = Photo::factory()->create();
    $primo = Album::factory()->create(['title' => 'Primo']);
    $secondo = Album::factory()->create(['title' => 'Secondo']);

    login();

    post(route('photos.albums.photos.store', $photo->id), ['album_ids' => [$primo->id, $secondo->id]])
        ->assertSessionHas('success', 'Foto aggiunta agli album Primo e Secondo.');

    expect($photo->albums()->pluck('albums.id')->sort()->values()->all())->toBe([$primo->id, $secondo->id]);
});

it('adds a photo to a new album with the title written in the search', function (): void {
    $photo = Photo::factory()->create();
    $titolo = 'Album nuovo '.Str::random(8);

    login();

    post(route('photos.albums.photos.store', $photo->id), ['title' => "  {$titolo} "])
        ->assertSessionHas('success', "Foto aggiunta all'album {$titolo}.");

    $album = Album::query()->where('title', $titolo)->sole();
    expect($album->photos()->pluck('photos.id')->all())->toBe([$photo->id]);
});

it('does not create a new album for a user who can only change the photos', function (): void {
    $photo = Photo::factory()->create();
    $titolo = 'Album vietato '.Str::random(8);
    $user = User::create(['username' => 'album-'.Str::random(10), 'email' => 'archivio@nomadelfia.it', 'password' => 'nomadelfia', 'persona_id' => 0]);
    $user->givePermissionTo('photo.update');

    login($user);

    post(route('photos.albums.photos.store', $photo->id), ['title' => $titolo])->assertForbidden();

    $this->assertDatabaseMissing('albums', ['title' => $titolo], 'db_foto');
});

it('does not add a photo without an album or to an album that does not exist', function (array $dati, string $campo, string $messaggio): void {
    $photo = Photo::factory()->create();

    login();

    post(route('photos.albums.photos.store', $photo->id), $dati)->assertSessionHasErrors([$campo => $messaggio]);

    expect($photo->albums()->exists())->toBeFalse();
})->with([
    'no album' => [[], 'album_ids', "Scegli l'album in cui aggiungere la foto."],
    'album that does not exist' => [['album_ids' => [999_999_999]], 'album_ids.0', "L'album scelto non esiste."],
]);

it('takes a photo out of an album', function (): void {
    $photo = Photo::factory()->create();
    $album = Album::factory()->create();
    $album->photos()->attach($photo);

    login();

    delete(route('photos.albums.photos.destroy', [$album, $photo->id]))->assertRedirect();

    expect($album->photos()->exists())->toBeFalse();
    $this->assertModelExists($photo);
});

it('shows on the photo page its albums, and all the albums in the dialog with those of the photo disabled', function (): void {
    $photo = Photo::factory()->create();
    $dellaFoto = Album::factory()->create(['title' => 'Album della foto']);
    $altro = Album::factory()->create(['title' => 'Un altro album']);
    $dellaFoto->photos()->attach($photo);
    Storage::fake('photos')->put($photo->source_file, 'image');

    login();

    $response = get(route('photos.show', $photo->id));

    $response->assertSuccessful()
        ->assertSee(route('photos.albums.show', $dellaFoto))
        ->assertSee('Un altro album')
        ->assertSee(route('photos.preview', $photo->id));
    expect($response->getContent())
        ->toMatch('/data-album="'.$altro->id.'"\s+aria-pressed="false"\s*>/')
        ->toMatch('/data-album="'.$dellaFoto->id.'"\s+aria-pressed="false"\s+disabled/');
});

it('shows the outcome of adding a photo inside the viewer', function (): void {
    $photo = Photo::factory()->create();
    Storage::fake('photos')->put($photo->source_file, 'image');

    login();

    from(route('photos.show', $photo->id))
        ->followingRedirects()
        ->post(route('photos.albums.photos.store', $photo->id), [])
        ->assertSuccessful()
        ->assertSeeHtml('class="foto-visore-avviso foto-visore-avviso-errore"')
        ->assertSee("Scegli l'album in cui aggiungere la foto.");
});

it('goes from a photo opened from an album to the one before and after among the photos of the album, and back to the album', function (): void {
    $album = Album::factory()->create(['title' => 'Feste']);
    $prima = Photo::factory()->create(['taken_at' => '1990-01-03 10:00:00']);
    $photo = Photo::factory()->create(['taken_at' => '1990-01-02 10:00:00']);
    $dopo = Photo::factory()->create(['taken_at' => '1990-01-01 10:00:00']);
    $fuori = Photo::factory()->create(['taken_at' => '1990-01-02 11:00:00']);
    $album->photos()->attach([$prima->id, $photo->id, $dopo->id]);
    Storage::fake('photos')->put($photo->source_file, 'image');

    login();

    from(route('photos.albums.show', $album))
        ->get(route('photos.show', ['id' => $photo->id, 'album' => $album->id]))
        ->assertSuccessful()
        ->assertSeeHtmlInOrder(['foto-visore-indietro', 'href="'.e(route('photos.albums.show', $album)).'#foto-'.$photo->id.'"', 'title="Album Feste (Esc)"'])
        ->assertSeeHtml('href="'.e(route('photos.show', ['id' => $prima->id, 'album' => $album->id])).'"')
        ->assertSeeHtml('href="'.e(route('photos.show', ['id' => $dopo->id, 'album' => $album->id])).'"')
        ->assertSee('2 di 3')
        ->assertDontSeeHtml(e(route('photos.show', ['id' => $fuori->id, 'album' => $album->id])));
});
