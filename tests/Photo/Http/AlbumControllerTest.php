<?php

declare(strict_types=1);

namespace Tests\Photo\Http;

use App\Admin\Models\User;
use App\Photo\Models\Album;
use App\Photo\Models\Photo;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;

use function Pest\Laravel\delete;
use function Pest\Laravel\get;
use function Pest\Laravel\post;
use function Pest\Laravel\put;

function utenteConRuolo(string $ruolo): User
{
    $user = User::create(['username' => 'album-'.Str::random(10), 'email' => 'archivio@nomadelfia.it', 'password' => 'nomadelfia', 'persona_id' => 0]);
    $user->assignRole(Role::findByName($ruolo));

    return $user;
}

it('lists the albums with their photo count and their cover', function (): void {
    $album = Album::factory()->hasAttached(Photo::factory()->count(3), [], 'photos')->create(['title' => 'Festa di San Giuseppe']);
    $cover = Photo::factory()->create(['taken_at' => '1900-01-01 00:00:00']);
    $album->photos()->attach($cover);

    login();

    get(route('photos.albums.index'))
        ->assertSuccessful()
        ->assertSeeInOrder(['Festa di San Giuseppe', '4', 'foto'])
        ->assertSee(route('photos.preview', $cover->id));
});

it('creates an album with a title and a description', function (): void {
    login();

    $response = post(route('photos.albums.store'), ['title' => 'Viaggio in Russia', 'description' => 'Le foto del viaggio del 1988']);

    $album = Album::query()->where('title', 'Viaggio in Russia')->sole();
    $response->assertRedirect(route('photos.albums.show', $album))->assertSessionHas('success');
    expect($album->description)->toBe('Le foto del viaggio del 1988');
});

it('does not create an album without a title', function (): void {
    login();

    post(route('photos.albums.store'), ['title' => '', 'description' => 'Senza titolo'])
        ->assertSessionHasErrors(['title' => "Il titolo dell'album non può essere vuoto."]);

    $this->assertDatabaseMissing('albums', ['description' => 'Senza titolo'], 'db_foto');
});

it('shows the photos of the album as the timeline, by day from the newest, each opening among the photos of the album', function (): void {
    $album = Album::factory()->create(['description' => 'Una descrizione da mostrare']);
    $vecchia = Photo::factory()->create(['taken_at' => '1975-06-14 10:00:00']);
    $recente = Photo::factory()->create(['taken_at' => '1988-03-02 10:00:00']);
    $fuori = Photo::factory()->create(['taken_at' => '1988-03-02 11:00:00']);
    $album->photos()->attach([$vecchia->id, $recente->id]);

    login();

    get(route('photos.albums.show', $album))
        ->assertSuccessful()
        ->assertSee('Una descrizione da mostrare')
        ->assertSee('2 foto')
        ->assertSeeHtmlInOrder([
            'id="anno-1988"', 'Mer 2 mar 1988', 'href="'.e(route('photos.show', ['id' => $recente->id, 'album' => $album->id])).'"',
            'id="anno-1975"', 'Sab 14 giu 1975', 'href="'.e(route('photos.show', ['id' => $vecchia->id, 'album' => $album->id])).'"',
        ])
        ->assertDontSeeHtml('id="foto-'.$fuori->id.'"');
});

it('updates the title and the description of an album', function (): void {
    $album = Album::factory()->create();

    login();

    put(route('photos.albums.update', $album), ['title' => 'Nuovo titolo', 'description' => null])
        ->assertRedirect(route('photos.albums.show', $album));

    expect($album->fresh())
        ->title->toBe('Nuovo titolo')
        ->description->toBeNull();
});

it('deletes an album but keeps its photos', function (): void {
    $photo = Photo::factory()->create();
    $album = Album::factory()->create();
    $album->photos()->attach($photo);

    login();

    delete(route('photos.albums.destroy', $album))->assertRedirect(route('photos.albums.index'));

    $this->assertModelMissing($album);
    $this->assertModelExists($photo);
    $this->assertDatabaseMissing('albums_photos', ['album_id' => $album->id], 'db_foto');
});

it('lets a photo-ope user see the albums but not change them', function (): void {
    $album = Album::factory()->create(['title' => 'Titolo originale']);

    login(utenteConRuolo('photo-ope'));

    get(route('photos.albums.show', $album))->assertSuccessful();
    post(route('photos.albums.store'), ['title' => 'Non creato'])->assertForbidden();
    put(route('photos.albums.update', $album), ['title' => 'Cambiato'])->assertForbidden();
    delete(route('photos.albums.destroy', $album))->assertForbidden();

    $this->assertModelExists($album);
    expect($album->fresh()->title)->toBe('Titolo originale');
    $this->assertDatabaseMissing('albums', ['title' => 'Non creato'], 'db_foto');
});

it('forbids the albums to a user without photo permissions', function (): void {
    login(utenteConRuolo('meccanica-amm'));

    get(route('photos.albums.index'))->assertForbidden();
});
