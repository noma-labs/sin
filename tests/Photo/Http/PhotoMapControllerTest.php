<?php

declare(strict_types=1);

namespace Tests\Photo\Http;

use App\Admin\Models\User;
use App\Photo\Models\Photo;

use function Pest\Laravel\get;
use function Pest\Laravel\getJson;

it('shows the map linked from the menu of the photos', function (): void {
    Photo::factory()->create(['latitude' => -7.798184, 'longitude' => 31.1204009]);
    login();

    get(route('photos.map.index'))
        ->assertSuccessful()
        ->assertSeeHtml('href="'.route('photos.map.index').'"')
        ->assertSeeHtml('data-punti="'.route('photos.map.points').'"');
});

it('gives the photos with both the coordinates, from the newest', function (): void {
    $vecchia = Photo::factory()->create(['latitude' => 41.8, 'longitude' => -12.25, 'taken_at' => '2001-01-01 10:00:00']);
    $nuova = Photo::factory()->create(['latitude' => -7.798184, 'longitude' => 31.1204009, 'taken_at' => '2002-01-01 10:00:00']);
    $senza = Photo::factory()->create(['latitude' => null, 'longitude' => null]);
    $soloLatitudine = Photo::factory()->create(['latitude' => 41.8, 'longitude' => null]);
    login();

    $punti = getJson(route('photos.map.points'))->assertSuccessful()->json();

    // the database is shared by the suite: only the photos of this test
    $ids = [$vecchia->id, $nuova->id, $senza->id, $soloLatitudine->id];
    expect(array_values(array_filter($punti, fn (array $punto): bool => in_array($punto[0], $ids, true))))->toBe([
        [$nuova->id, -7.798184, 31.1204009],
        [$vecchia->id, 41.8, -12.25],
    ]);
});

it('returns 403 to a user who cannot see the photos', function (string $rotta): void {
    login(User::query()->firstOrCreate(['username' => 'mappa-senza-foto'], ['email' => 'mappa-senza-foto@email.it', 'password' => 'secret', 'persona_id' => 0]));

    get(route($rotta))->assertForbidden();
})->with(['photos.map.index', 'photos.map.points']);
