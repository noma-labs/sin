<?php

declare(strict_types=1);

use App\Photo\Models\Photo;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

use function Pest\Laravel\get;

it('shows in the slideshow only the photos with a face of the chosen name, not the ones with the name among the keywords', function (): void {
    $nome = 'ANNA '.Str::random(8);
    $conVolto = Photo::factory()->create(['subjects' => $nome]);
    DB::connection('db_foto')->table('photos_people')->insert(['photo_id' => $conVolto->id, 'persona_nome' => $nome]);
    $soloParolaChiave = Photo::factory()->create(['subjects' => $nome]);
    login();

    get(route('photos.slideshow', ['name' => $nome]))
        ->assertSuccessful()
        ->assertSee(route('photos.preview', $conVolto->id))
        ->assertDontSee(route('photos.preview', $soloParolaChiave->id));
});
