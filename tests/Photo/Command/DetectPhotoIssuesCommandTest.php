<?php

declare(strict_types=1);

use App\Anagrafe\Persona\Models\Persona;
use App\Photo\Models\Photo;
use App\Photo\Models\PhotoIssue;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

it('finds a person tagged before being born on a photo that already has another issue', function (): void {
    $persona = Persona::factory()->nato(Carbon::parse('1960-03-01'))->create();
    $photo = Photo::factory()->takenAt(Carbon::parse('1950-06-15'))->create();
    DB::connection('db_foto')->table('photos_people')->insert(['photo_id' => $photo->id, 'persona_id' => $persona->id, 'persona_nome' => 'ANNA RO']);
    PhotoIssue::factory()->create(['photo_id' => $photo->id, 'issue_type' => 'year_like_number_in_description']);

    $this->artisan('photos:detect-issues')->assertSuccessful();

    expect(PhotoIssue::query()->where(['photo_id' => $photo->id, 'persona_id' => $persona->id, 'issue_type' => 'not_yet_born'])->exists())->toBeTrue();
});

it('finds a person tagged after the death on a photo that already has another issue', function (): void {
    $persona = Persona::factory()->nato(Carbon::parse('1920-03-01'))->deceduta(Carbon::parse('1970-01-10'))->create();
    $photo = Photo::factory()->takenAt(Carbon::parse('1980-06-15'))->create();
    DB::connection('db_foto')->table('photos_people')->insert(['photo_id' => $photo->id, 'persona_id' => $persona->id, 'persona_nome' => 'ANNA RO']);
    PhotoIssue::factory()->create(['photo_id' => $photo->id, 'issue_type' => 'year_like_number_in_description']);

    $this->artisan('photos:detect-issues')->assertSuccessful();

    expect(PhotoIssue::query()->where(['photo_id' => $photo->id, 'persona_id' => $persona->id, 'issue_type' => 'already_deceased'])->exists())->toBeTrue();
});
