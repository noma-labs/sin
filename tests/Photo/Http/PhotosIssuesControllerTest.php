<?php

declare(strict_types=1);

namespace Tests\Photo\Http;

use App\Photo\Controllers\PhotosIssuesController;
use App\Photo\Models\Photo;
use App\Photo\Models\PhotoIssue;

use function Pest\Laravel\get;

beforeEach(function (): void {
    PhotoIssue::query()->update(['resolved_at' => now()]);
});

it('shows only the issues of the chosen type, and keeps the type on the next page', function (): void {
    $deceasedPhotos = Photo::factory()->count(2)->create();
    $yearPhoto = Photo::factory()->create();
    foreach ($deceasedPhotos as $photo) {
        PhotoIssue::factory()->create(['photo_id' => $photo->id, 'issue_type' => 'already_deceased']);
    }
    PhotoIssue::factory()->create(['photo_id' => $yearPhoto->id, 'issue_type' => 'year_like_number_in_description']);

    login();

    get(action([PhotosIssuesController::class, 'index'], ['type' => 'already_deceased']))
        ->assertSuccessful()
        ->assertSee('Problema 1 di 2')
        ->assertDontSee($yearPhoto->file_name)
        ->assertSee(action([PhotosIssuesController::class, 'index'], ['type' => 'already_deceased', 'page' => 2]));
});

it('shows the issues of every type when the type is unknown', function (): void {
    $photo = Photo::factory()->create();
    PhotoIssue::factory()->create(['photo_id' => $photo->id, 'issue_type' => 'not_yet_born']);

    login();

    get(action([PhotosIssuesController::class, 'index'], ['type' => 'unknown']))
        ->assertSuccessful()
        ->assertSee($photo->file_name);
});
