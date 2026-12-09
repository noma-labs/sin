<?php

declare(strict_types=1);

namespace Tests\Photo\Http;

use App\Admin\Models\User;
use App\Photo\Controllers\StripeIssuesController;
use App\Photo\Models\DbfAll;
use App\Photo\Models\Photo;
use App\Photo\Models\PhotoIssue;
use Illuminate\Support\Str;

use function Pest\Laravel\get;
use function Pest\Laravel\post;

beforeEach(function (): void {
    PhotoIssue::query()->update(['resolved_at' => now()]);
});

it('adds every photo of the striscia to the issues once, and opens the striscia in the bulk update', function (): void {
    $before = DbfAll::factory()->create(['datnum' => '00001']);
    PhotoIssue::factory()->create(['photo_id' => Photo::factory()->create(['dbf_id' => $before->id])->id, 'issue_type' => StripeIssuesController::ISSUE_TYPE]);
    $stripe = DbfAll::factory()->create(['datnum' => '00002']);
    [$alreadyAdded, $notAdded] = Photo::factory()->count(2)->create(['dbf_id' => $stripe->id]);
    PhotoIssue::factory()->create(['photo_id' => $alreadyAdded->id, 'persona_id' => null, 'issue_type' => StripeIssuesController::ISSUE_TYPE]);
    $otherStripePhoto = Photo::factory()->create(['dbf_id' => DbfAll::factory()->create(['datnum' => '00003'])->id]);

    login();

    post(route('photos.stripes.issues.store', $stripe))
        ->assertRedirect(route('photos.issues.bulk.index', ['type' => StripeIssuesController::ISSUE_TYPE, 'page' => 2]))
        ->assertSessionHas('success');

    $openIssues = fn (Photo $photo): int => PhotoIssue::query()
        ->where(['photo_id' => $photo->id, 'issue_type' => StripeIssuesController::ISSUE_TYPE])
        ->whereNull('resolved_at')
        ->count();
    expect($openIssues($alreadyAdded))->toBe(1)
        ->and($openIssues($notAdded))->toBe(1)
        ->and($openIssues($otherStripePhoto))->toBe(0);

    get(route('photos.issues.bulk.index', ['type' => StripeIssuesController::ISSUE_TYPE, 'page' => 2]))
        ->assertSuccessful()
        ->assertSee('Striscia 00002')
        ->assertSee($alreadyAdded->file_name)
        ->assertSee($notAdded->file_name);
});

it('lets a user who only sees the photos open the striscia but not add its photos to the issues', function (): void {
    $stripe = DbfAll::factory()->create();
    $photo = Photo::factory()->create(['dbf_id' => $stripe->id]);
    $user = User::create(['username' => 'striscia-'.Str::random(10), 'email' => 'archivio@nomadelfia.it', 'password' => 'nomadelfia', 'persona_id' => 0]);
    $user->givePermissionTo('photo.view');

    login($user);

    get(route('photos.stripes.show', $stripe))
        ->assertSuccessful()
        ->assertDontSee('Correggi la data delle foto nei problemi');
    post(route('photos.stripes.issues.store', $stripe))->assertForbidden();

    expect(PhotoIssue::query()->where('photo_id', $photo->id)->exists())->toBeFalse();
});

it('shows the button that adds the photos of the striscia to the issues to who can change the photos', function (): void {
    $stripe = DbfAll::factory()->create();
    Photo::factory()->create(['dbf_id' => $stripe->id]);

    login();

    get(route('photos.stripes.show', $stripe))
        ->assertSuccessful()
        ->assertSee('Correggi la data delle foto nei problemi')
        ->assertSee(route('photos.stripes.issues.store', $stripe));
});
