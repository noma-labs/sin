<?php

declare(strict_types=1);

namespace Tests\Http\Scuola;

use App\Admin\Models\User;
use App\Anagrafe\Persona\Models\Persona;
use App\Biblioteca\Models\Libro;
use App\Scuola\Controllers\CoverImageController;
use App\Scuola\Controllers\ElaboratiController;
use App\Scuola\Controllers\ElaboratiMediaController;
use App\Scuola\Controllers\ElaboratiStudentsController;
use App\Scuola\Models\Elaborato;
use App\Scuola\Models\Studente;
use Faker\Factory as Faker;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

it('can show elaborati index ', function (): void {
    login();
    $this->get(action([ElaboratiController::class, 'index']))
        ->assertSuccessful();
});

it('lists the elaborati of the most recent anno scolastico first', function (): void {
    Elaborato::factory()->create(['titolo' => 'Erbario della Maremma', 'anno_scolastico' => '2015/2016']);
    Elaborato::factory()->create(['titolo' => 'Atlante delle stelle', 'anno_scolastico' => '2022/2023']);

    login();

    $this->get(action([ElaboratiController::class, 'index']))
        ->assertOk()
        ->assertSeeInOrder(['Atlante delle stelle', 'Erbario della Maremma']);
});

it('filters the elaborati by anno scolastico', function (): void {
    Elaborato::factory()->create(['titolo' => 'Erbario della Maremma', 'anno_scolastico' => '2015/2016']);
    Elaborato::factory()->create(['titolo' => 'Atlante delle stelle', 'anno_scolastico' => '2022/2023']);

    login();

    $this->get(action([ElaboratiController::class, 'index'], ['year' => '2015/2016']))
        ->assertOk()
        ->assertSee('Erbario della Maremma')
        ->assertDontSee('Atlante delle stelle');
});

it('sorts the elaborati by collocazione', function (): void {
    Elaborato::factory()->create(['titolo' => 'Atlante delle stelle', 'collocazione' => 'SPA002', 'anno_scolastico' => '2022/2023']);
    Elaborato::factory()->create(['titolo' => 'Erbario della Maremma', 'collocazione' => 'SPA001', 'anno_scolastico' => '2015/2016']);

    login();

    $this->get(action([ElaboratiController::class, 'index'], ['order' => 'collocazione']))
        ->assertOk()
        ->assertSeeInOrder(['Erbario della Maremma', 'Atlante delle stelle']);
});

it('searches the elaborati', function (string $search): void {
    Elaborato::factory()->create(['titolo' => 'Erbario della Maremma', 'collocazione' => 'SPA001']);
    Elaborato::factory()->create(['titolo' => 'Atlante delle stelle', 'collocazione' => 'SPB002']);

    login();

    $this->get(action([ElaboratiController::class, 'index'], ['q' => $search]))
        ->assertOk()
        ->assertSee('Erbario della Maremma')
        ->assertDontSee('Atlante delle stelle');
})->with([
    'by titolo' => ['erbario'],
    'by collocazione' => ['SPA001'],
]);

it('searches the elaborati by the colonna of their collocazione', function (string $search): void {
    Elaborato::factory()->create(['titolo' => 'Laboratorio di falegnameria', 'collocazione' => 'SPE001']);
    Elaborato::factory()->create(['titolo' => 'Il caseificio', 'collocazione' => 'SPE014']);
    Elaborato::factory()->create(['titolo' => 'Esperienze in Maremma', 'collocazione' => 'SPA003']);

    login();

    $this->get(action([ElaboratiController::class, 'index'], ['q' => $search]))
        ->assertOk()
        ->assertSee('Laboratorio di falegnameria')
        ->assertSee('Il caseificio')
        ->assertDontSee('Esperienze in Maremma');
})->with([
    'upper case' => ['SPE'],
    'lower case' => ['spe'],
]);

it('searches the elaborati by the nome and cognome of their studenti', function (string $search): void {
    $rossi = Studente::factory()->maschio()->create([
        'nome' => 'Mario',
        'cognome' => 'Rossi',
        'data_nascita' => fake()->unique()->dateTimeBetween('-17 years', '-6 years')->format('Y-m-d'),
    ]);
    $elaborato = Elaborato::factory()->create(['titolo' => 'Erbario della Maremma']);
    Elaborato::factory()->create(['titolo' => 'Atlante delle stelle']);
    DB::connection('db_scuola')->table('elaborati_studenti')->insert(['elaborato_id' => $elaborato->id, 'studente_id' => $rossi->id]);

    login();

    $this->get(action([ElaboratiController::class, 'index'], ['q' => $search]))
        ->assertOk()
        ->assertSee('Erbario della Maremma')
        ->assertDontSee('Atlante delle stelle');
})->with([
    'by cognome' => ['rossi'],
    'by nome and cognome' => ['Mario Rossi'],
    'by cognome and nome' => ['Rossi Mario'],
]);

it('filters the elaborati by a studente, keeping the filter in the links of the page', function (): void {
    $studente = Studente::factory()->maschio()->create(['nome' => 'Mario', 'cognome' => 'Filtrato', 'nominativo' => 'Mario Filtrato']);
    $elaborato = Elaborato::factory()->create(['titolo' => 'Erbario della Maremma', 'anno_scolastico' => '2015/2016']);
    Elaborato::factory()->create(['titolo' => 'Atlante delle stelle']);
    DB::connection('db_scuola')->table('elaborati_studenti')->insert(['elaborato_id' => $elaborato->id, 'studente_id' => $studente->id]);

    login();

    $this->get(action([ElaboratiController::class, 'index'], ['studente' => $studente->id]))
        ->assertOk()
        ->assertSee('Elaborati di')
        ->assertSee('Mario Filtrato')
        ->assertSee('Erbario della Maremma')
        ->assertDontSee('Atlante delle stelle')
        ->assertSee(e(route('scuola.elaborati.index', ['year' => '2015/2016', 'order' => 'anno_scolastico', 'view' => 'cards', 'studente' => $studente->id])), false);
});

it('lists in the menu of the years only the years of the elaborati of the studente, with their count', function (): void {
    $studente = Studente::factory()->maschio()->create();
    $primo = Elaborato::factory()->create(['anno_scolastico' => '2115/2116']);
    $secondo = Elaborato::factory()->create(['anno_scolastico' => '2115/2116']);
    Elaborato::factory()->create(['anno_scolastico' => '2117/2118']);
    DB::connection('db_scuola')->table('elaborati_studenti')->insert([
        ['elaborato_id' => $primo->id, 'studente_id' => $studente->id],
        ['elaborato_id' => $secondo->id, 'studente_id' => $studente->id],
    ]);

    login();

    $this->get(action([ElaboratiController::class, 'index'], ['studente' => $studente->id]))
        ->assertOk()
        ->assertSeeInOrder(['Tutti', '2', '2115/2116', '2'])
        ->assertDontSee('2117/2118');
});

it('keeps in the menu the chosen year where the studente has no elaborati', function (): void {
    $studente = Studente::factory()->maschio()->create();
    $elaborato = Elaborato::factory()->create(['anno_scolastico' => '2115/2116']);
    Elaborato::factory()->create(['anno_scolastico' => '2117/2118']);
    DB::connection('db_scuola')->table('elaborati_studenti')->insert(['elaborato_id' => $elaborato->id, 'studente_id' => $studente->id]);

    login();

    $this->get(action([ElaboratiController::class, 'index'], ['studente' => $studente->id, 'year' => '2117/2118']))
        ->assertOk()
        ->assertSeeInOrder(['2117/2118', '0', '2115/2116', '1'])
        ->assertSee('Nessun elaborato trovato.');
});

it('shows the studenti of an elaborato as tiles with their face, or their initials without one', function (): void {
    $conFoto = Studente::factory()->maschio()->conAvatar('persone/elio.jpg')->create([
        'nome' => 'Elio',
        'cognome' => 'Fumagalli',
        'nominativo' => 'Elio Fumagalli',
        'data_nascita' => fake()->unique()->dateTimeBetween('-17 years', '-6 years')->format('Y-m-d'),
    ]);
    $senzaFoto = Studente::factory()->femmina()->create([
        'nome' => 'Gaia',
        'cognome' => 'Fumagalli',
        'nominativo' => 'Gaia Fumagalli',
        'data_nascita' => fake()->unique()->dateTimeBetween('-17 years', '-6 years')->format('Y-m-d'),
    ]);
    $elaborato = Elaborato::factory()->create();
    DB::connection('db_scuola')->table('elaborati_studenti')->insert([
        ['elaborato_id' => $elaborato->id, 'studente_id' => $conFoto->id],
        ['elaborato_id' => $elaborato->id, 'studente_id' => $senzaFoto->id],
    ]);

    login();

    $this->get(route('scuola.elaborati.show', $elaborato->id))
        ->assertOk()
        ->assertSeeInOrder([
            'Studenti (2)',
            'src="'.e(route('nomadelfia.person.avatar', ['id' => $conFoto->id, 'v' => $conFoto->avatar->updated_at->getTimestamp()])).'"', 'Elio Fumagalli',
            'persona-avatar persona-avatar-md persona-avatar-f', 'GF', 'Gaia Fumagalli',
        ], false);
});

it('shows the age of the studenti in the year the anno scolastico of the elaborato starts and no link to their photos, unlike the coordinatori', function (): void {
    $studente = Studente::factory()->create(['nome' => 'Elio', 'cognome' => fake()->unique()->lastName(), 'nominativo' => 'Elio Studente', 'data_nascita' => '2000-11-20']);
    $coordinatore = Persona::factory()->create(['nome' => 'Irene', 'cognome' => fake()->unique()->lastName(), 'nominativo' => 'Irene Coordinati', 'data_nascita' => '1970-05-04']);
    $elaborato = Elaborato::factory()->create(['anno_scolastico' => '2011/2012']);
    DB::connection('db_scuola')->table('elaborati_studenti')->insert(['elaborato_id' => $elaborato->id, 'studente_id' => $studente->id]);
    $elaborato->coordinatori()->attach($coordinatore->id);

    login();

    $this->get(route('scuola.elaborati.show', $elaborato->id))
        ->assertOk()
        ->assertSeeInOrder(['Elio Studente', '11 anni', 'Irene Coordinati'])
        ->assertDontSee(route('photos.index', ['persona' => $studente->id]))
        ->assertSee(route('photos.index', ['persona' => $coordinatore->id]))
        ->assertDontSee('41 anni');
});

it('leads the tiles of the studenti to their scheda studente and the coordinatori to their profile, only for who can see the persone', function (): void {
    $studente = Studente::factory()->create();
    $coordinatore = Persona::factory()->create();
    $elaborato = Elaborato::factory()->create();
    DB::connection('db_scuola')->table('elaborati_studenti')->insert(['elaborato_id' => $elaborato->id, 'studente_id' => $studente->id]);
    $elaborato->coordinatori()->attach($coordinatore->id);

    login();
    $this->get(route('scuola.elaborati.show', $elaborato->id))
        ->assertOk()
        ->assertSee('href="'.route('scuola.student.classes.show', $studente->id).'"', false)
        ->assertDontSee(route('nomadelfia.person.profile', $studente->id), false)
        ->assertSee('href="'.route('nomadelfia.person.profile', $coordinatore->id).'"', false);

    $user = User::query()->firstOrCreate(['username' => 'elaborati-solo-scuola'], ['email' => 'elaborati-solo-scuola@email.it', 'password' => 'secret', 'persona_id' => 0]);
    $user->givePermissionTo('scuola.visualizza');
    login($user);
    $this->get(route('scuola.elaborati.show', $elaborato->id))
        ->assertOk()
        ->assertSee('href="'.route('scuola.student.classes.show', $studente->id).'"', false)
        ->assertDontSee(route('scuola.student.classes.show', $coordinatore->id), false)
        ->assertDontSee(route('nomadelfia.person.profile', $coordinatore->id), false);
});

it('shows the nome and cognome of the studenti of an elaborato on their tile, not the nominativo', function (): void {
    $studente = Studente::factory()->create(['nome' => 'ELIO', 'cognome' => 'SPAZIANI', 'nominativo' => 'Elio S.', 'data_nascita' => fake()->unique()->date()]);
    $elaborato = Elaborato::factory()->create();
    DB::connection('db_scuola')->table('elaborati_studenti')->insert(['elaborato_id' => $elaborato->id, 'studente_id' => $studente->id]);

    login();

    $this->get(route('scuola.elaborati.show', $elaborato->id))
        ->assertOk()
        ->assertSeeHtml('title="Elio Spaziani"')
        ->assertSeeHtml('<span class="profile-person-nome"> Elio Spaziani </span>')
        ->assertDontSeeHtml('<span class="profile-person-nome"> Elio S. </span>');
});

it('does not show the age of the studenti when the anno scolastico of the elaborato is not in the form 2011/2012', function (): void {
    $studente = Studente::factory()->create(['nome' => 'Elio', 'cognome' => fake()->unique()->lastName(), 'nominativo' => 'Elio Studente', 'data_nascita' => '2000-11-20']);
    $elaborato = Elaborato::factory()->create(['anno_scolastico' => '2011']);
    DB::connection('db_scuola')->table('elaborati_studenti')->insert(['elaborato_id' => $elaborato->id, 'studente_id' => $studente->id]);

    login();

    $this->get(route('scuola.elaborati.show', $elaborato->id))
        ->assertOk()
        ->assertSee('Elio Studente')
        ->assertDontSee('11 anni');
});

it('shows the coordinatori of an elaborato as tiles with their face, as the studenti', function (): void {
    $coordinatore = Persona::factory()->maggiorenne()->femmina()->conAvatar('persone/irene.jpg')->create([
        'nome' => 'Irene',
        'cognome' => 'Coordinati',
        'nominativo' => 'Irene Coordinati',
    ]);
    $elaborato = Elaborato::factory()->create();
    $elaborato->coordinatori()->attach($coordinatore->id);

    login();

    $this->get(route('scuola.elaborati.show', $elaborato->id))
        ->assertOk()
        ->assertSeeInOrder([
            'Coordinatori (1)',
            'src="'.e(route('nomadelfia.person.avatar', ['id' => $coordinatore->id, 'v' => $coordinatore->avatar->updated_at->getTimestamp()])).'"', 'Irene Coordinati',
        ], false);
});

it('searches the elaborati in their note', function (): void {
    Elaborato::factory()->create(['titolo' => 'Erbario della Maremma', 'note' => 'Lavoro di gruppo con le piante del podere']);
    Elaborato::factory()->create(['titolo' => 'Atlante delle stelle', 'note' => null]);

    login();

    $this->get(action([ElaboratiController::class, 'index'], ['q' => 'podere']))
        ->assertOk()
        ->assertSee('Erbario della Maremma')
        ->assertDontSee('Atlante delle stelle');
});

it('searches the elaborati in the note of their libro', function (): void {
    $libro = Libro::factory()->create(['note' => 'Ricerca fatta con il gruppo di agraria']);
    Elaborato::factory()->create(['titolo' => 'Erbario della Maremma', 'libro_id' => $libro->id]);
    Elaborato::factory()->create(['titolo' => 'Atlante delle stelle']);

    login();

    $this->get(action([ElaboratiController::class, 'index'], ['q' => 'agraria']))
        ->assertOk()
        ->assertSee('Erbario della Maremma')
        ->assertDontSee('Atlante delle stelle');
});

it('lists the elaborati in the tabella with their classi and file', function (): void {
    Elaborato::factory()->create(['titolo' => 'Erbario della Maremma', 'classi' => '4 elementare,5 elementare']);
    Elaborato::factory()->create(['titolo' => 'Atlante delle stelle', 'file_path' => null]);

    login();

    $this->get(action([ElaboratiController::class, 'index'], ['view' => 'table']))
        ->assertOk()
        ->assertSee('4 elementare, 5 elementare')
        ->assertSee('Solo cartaceo');
});

it('can show an elaborato', function (): void {
    $elaborato = Elaborato::factory()->create();

    login();
    $this->get(action([ElaboratiController::class, 'show'], $elaborato->id))
        ->assertStatus(200);
});

it('returns not found when showing an elaborato that does not exist', function (): void {
    login();

    $this->get(action([ElaboratiController::class, 'show'], 0))
        ->assertNotFound();
});

it('shows the details of an elaborato', function (): void {
    $elaborato = Elaborato::factory()->create([
        'titolo' => 'La storia del villaggio',
        'collocazione' => 'SPA001',
        'anno_scolastico' => '2015/2016',
        'classi' => '1 media,2 media',
        'rilegatura' => 'Spirale',
    ]);

    login();

    $this->get(action([ElaboratiController::class, 'show'], $elaborato->id))
        ->assertOk()
        ->assertSee('La storia del villaggio')
        ->assertSee('SPA001')
        ->assertSee('2015/2016')
        ->assertSee('1 media, 2 media')
        ->assertSee('Spirale');
});

it('offers the preview and the download of an elaborato with a file', function (): void {
    $elaborato = Elaborato::factory()->create();

    login();

    $this->get(action([ElaboratiController::class, 'show'], $elaborato->id))
        ->assertOk()
        ->assertSee(route('scuola.elaborati.preview', $elaborato->id))
        ->assertSee(route('scuola.elaborati.download', $elaborato->id))
        ->assertSee(route('scuola.elaborati.media.destroy', $elaborato->id))
        ->assertDontSee(route('scuola.elaborati.media.store', $elaborato->id));
});

it('offers the upload instead of the download of an elaborato without a file', function (): void {
    $elaborato = Elaborato::factory()->create(['file_path' => null]);

    login();

    $this->get(action([ElaboratiController::class, 'show'], $elaborato->id))
        ->assertOk()
        ->assertSee(route('scuola.elaborati.media.store', $elaborato->id))
        ->assertDontSee(route('scuola.elaborati.download', $elaborato->id))
        ->assertDontSee(route('scuola.elaborati.preview', $elaborato->id));
});

it('tells when an elaborato has no studenti and no coordinatori', function (): void {
    $elaborato = Elaborato::factory()->create();

    login();

    $this->get(action([ElaboratiController::class, 'show'], $elaborato->id))
        ->assertOk()
        ->assertSee('Nessuno studente.')
        ->assertSee('Nessun coordinatore.');
});

it('links an elaborato to its libro', function (): void {
    $libro = Libro::factory()->create();
    $elaborato = Elaborato::factory()->create(['libro_id' => $libro->id]);

    login();

    $this->get(action([ElaboratiController::class, 'show'], $elaborato->id))
        ->assertOk()
        ->assertSee(route('books.show', $libro->id));
});

it('rejects the upload of an elaborato without a file', function (): void {
    $elaborato = Elaborato::factory()->create(['file_path' => null]);

    login();

    $this->post(action([ElaboratiMediaController::class, 'store'], $elaborato->id))
        ->assertSessionHasErrors(['file' => 'Il file è obbligatorio.']);

    expect($elaborato->fresh()->file_path)->toBeNull();
});

it('can update an elaborato', function (): void {
    $elaborato = Elaborato::factory()->create();

    login();

    $this->put(action([ElaboratiController::class, 'update'], $elaborato->id), [
        'titolo' => 'Updated Title',
        'anno_scolastico' => '2015/2016',
    ])->assertRedirect();

    $this->assertDatabaseHas('elaborati', [
        'id' => $elaborato->id,
        'titolo' => 'Updated Title',
        'anno_scolastico' => '2015/2016',
    ], 'db_scuola');
});

it('can download a pdf file', function (): void {
    Storage::fake('media_originals');
    $faker = Faker::create();
    $documentName = $faker->unique()->word.'.pdf';

    $file = UploadedFile::fake()->create($documentName, 100, 'application/pdf');

    $filePath = $file->storeAs('elaborati', $documentName, 'media_originals');

    $elaborato = Elaborato::factory()->create([
        'file_path' => $filePath,
        'file_mime_type' => 'application/pdf',
    ]);

    login();
    $this->withoutExceptionHandling();
    $this->get(action([ElaboratiController::class, 'download'], $elaborato->id))
        ->assertSuccessful()
        ->assertHeader('Content-Type', 'application/pdf')
        ->assertHeader('Content-Disposition', 'attachment; filename='.$documentName);

    $this->assertTrue(Storage::disk('media_originals')->exists($filePath));
});

it('shows the pdf of an elaborato in the page with its name', function (): void {
    Storage::fake('media_originals');
    Storage::disk('media_originals')->put('elaborati/2016/SPA001_erbario.pdf', '%PDF-1.4 erbario della maremma');
    $elaborato = Elaborato::factory()->create([
        'file_path' => 'elaborati/2016/SPA001_erbario.pdf',
        'file_mime_type' => 'application/pdf',
    ]);

    login();

    $this->get(action([ElaboratiController::class, 'preview'], $elaborato->id))
        ->assertOk()
        ->assertHeader('Content-Type', 'application/pdf')
        ->assertHeader('Content-Disposition', 'inline; filename=SPA001_erbario.pdf')
        ->assertHeader('Accept-Ranges', 'bytes');
});

it('sends a part of the pdf of an elaborato when the viewer asks for a range', function (): void {
    Storage::fake('media_originals');
    Storage::disk('media_originals')->put('elaborati/2016/SPA001_erbario.pdf', '%PDF-1.4 erbario della maremma');
    $elaborato = Elaborato::factory()->create(['file_path' => 'elaborati/2016/SPA001_erbario.pdf']);

    login();

    $this->get(action([ElaboratiController::class, 'preview'], $elaborato->id), ['Range' => 'bytes=0-7'])
        ->assertStatus(206)
        ->assertHeader('Content-Range', 'bytes 0-7/30')
        ->assertHeader('Content-Length', '8');
});

it('does not send the pdf of an elaborato again when the browser has the same file', function (): void {
    Storage::fake('media_originals');
    Storage::disk('media_originals')->put('elaborati/2016/SPA001_erbario.pdf', '%PDF-1.4 erbario della maremma');
    $hash = hash('sha256', '%PDF-1.4 erbario della maremma');
    $elaborato = Elaborato::factory()->create([
        'file_path' => 'elaborati/2016/SPA001_erbario.pdf',
        'file_hash' => $hash,
    ]);

    login();

    $this->get(action([ElaboratiController::class, 'preview'], $elaborato->id), ['If-None-Match' => '"'.$hash.'"'])
        ->assertStatus(304);
    $this->get(action([ElaboratiController::class, 'preview'], $elaborato->id), ['If-None-Match' => '"'.hash('sha256', 'un altro file').'"'])
        ->assertOk()
        ->assertHeader('ETag', '"'.$hash.'"');
});

it('finds no file to show or download for an elaborato without a file', function (string $action): void {
    $elaborato = Elaborato::factory()->create(['file_path' => null]);

    login();

    $this->get(action([ElaboratiController::class, $action], $elaborato->id))
        ->assertNotFound();
})->with(['preview', 'download']);

it('shows an image elaborato as an image, not in the pdf viewer', function (): void {
    $elaborato = Elaborato::factory()->create([
        'file_path' => 'elaborati/2016/SPA001_erbario.png',
        'file_mime_type' => 'image/png',
    ]);

    login();

    $this->get(action([ElaboratiController::class, 'show'], $elaborato->id))
        ->assertOk()
        ->assertSee('src="'.route('scuola.elaborati.preview', $elaborato->id).'"', false)
        ->assertDontSee('<iframe', false);
});

it('deletes the file of an elaborato from the disk and from the db', function (): void {
    Storage::fake('media_originals');
    $filePath = UploadedFile::fake()->create('elaborato.pdf', 100, 'application/pdf')
        ->storeAs('elaborati/2016', 'SPA001_elaborato.pdf', 'media_originals');

    $elaborato = Elaborato::factory()->create([
        'file_path' => $filePath,
        'file_mime_type' => 'application/pdf',
        'file_size' => 102400,
        'file_hash' => hash('sha256', 'elaborato'),
    ]);

    login();

    $this->delete(action([ElaboratiMediaController::class, 'destroy'], $elaborato->id))
        ->assertRedirectToRoute('scuola.elaborati.show', $elaborato->id)
        ->assertSessionHas('success');

    Storage::disk('media_originals')->assertMissing($filePath);
    $elaborato->refresh();
    expect($elaborato->file_path)->toBeNull()
        ->and($elaborato->file_mime_type)->toBeNull()
        ->and($elaborato->file_size)->toBeNull()
        ->and($elaborato->file_hash)->toBeNull();
});

it('does not delete anything of an elaborato without a file', function (): void {
    $elaborato = Elaborato::factory()->create(['file_path' => null]);

    login();

    $this->delete(action([ElaboratiMediaController::class, 'destroy'], $elaborato->id))
        ->assertRedirect()
        ->assertSessionHas('error');
});

it('can upload a cover image', function (): void {
    login();

    Storage::fake('media_previews');

    $file = UploadedFile::fake()->image('cover.png');

    $elaborato = Elaborato::factory()->create();

    $this->post(action([CoverImageController::class, 'store'], $elaborato->id), [
        'file' => $file,
    ])->assertRedirectToRoute('scuola.elaborati.show', $elaborato->id);

    Storage::disk('media_previews')->assertExists($elaborato->cover_image_path);
});

it('stores a jpeg cover image as a png thumbnail', function (): void {
    login();

    Storage::fake('media_previews');

    $elaborato = Elaborato::factory()->create();

    $this->post(action([CoverImageController::class, 'store'], $elaborato->id), [
        'file' => UploadedFile::fake()->image('scansione.jpg', 600, 800),
    ])
        ->assertRedirectToRoute('scuola.elaborati.show', $elaborato->id)
        ->assertSessionHas('success', 'Copertina salvata.');

    $elaborato->refresh();
    expect($elaborato->cover_image_path)->toBe("elaborati/{$elaborato->collocazione}.png");

    $thumbnail = getimagesizefromstring(Storage::disk('media_previews')->get($elaborato->cover_image_path));
    expect($thumbnail['mime'])->toBe('image/png')
        ->and($thumbnail[0])->toBe(150)
        ->and($thumbnail[1])->toBe(200);
});

it('rejects a cover that is not an image', function (): void {
    login();

    Storage::fake('media_previews');

    $elaborato = Elaborato::factory()->create();

    $this->post(action([CoverImageController::class, 'store'], $elaborato->id), [
        'file' => UploadedFile::fake()->create('copertina.pdf', 10, 'application/pdf'),
    ])->assertSessionHasErrors(['file' => "La copertina deve essere un'immagine."]);

    expect($elaborato->refresh()->cover_image_path)->toBeNull();
});

it('offers the upload of the cover from the page of the elaborato', function (): void {
    $elaborato = Elaborato::factory()->create();

    login();

    $this->get(action([ElaboratiController::class, 'show'], $elaborato->id))
        ->assertOk()
        ->assertSee('Carica copertina')
        ->assertSee(route('scuola.elaborati.cover.store', $elaborato->id), false);
});

function freeElaboratoCollocazione(): string
{
    do {
        $collocazione = 'SP'.fake()->randomLetter().fake()->numerify('###');
        $collocazione = mb_strtoupper($collocazione);
    } while (Libro::withTrashed()->where('collocazione', $collocazione)->exists() || Elaborato::query()->where('collocazione', $collocazione)->exists());

    return $collocazione;
}

it('can store an elaborato also as a libro', function (): void {
    login();

    $s = Studente::factory()->minorenne()->maschio()->create();
    $collocazione = freeElaboratoCollocazione();

    $response = $this->post(action([ElaboratiController::class, 'store']), [
        'collocazione' => $collocazione,
        'titolo' => 'Test Title',
        'anno_scolastico' => '2015/ 2016',
        'studenti_ids' => [$s->id],
        'coordinatori_ids' => [],
        'dimensione' => 'A4',
    ]);

    $elaborato = Elaborato::query()->where('collocazione', $collocazione)->firstOrFail();
    $response->assertRedirectToRoute('scuola.elaborati.show', $elaborato->id);

    $libro = Libro::query()->where('collocazione', $collocazione)->firstOrFail();
    expect($libro->titolo)->toBe('TEST TITLE')
        ->and($libro->classificazione_id)->toBeNull()
        ->and($libro->note)->toBe("Studenti: {$s->nome} {$s->cognome}")
        ->and($libro->autori()->pluck('autore')->all())->toBe(['SCUOLA NOMADELFIA'])
        ->and($libro->editori()->pluck('editore')->all())->toBe(['SCUOLA NOMADELFIA']);

    $this->assertDatabaseHas('elaborati', [
        'titolo' => 'Test Title',
        'anno_scolastico' => '2015/2016',
        'collocazione' => $collocazione,
        'libro_id' => $libro->id,
        'file_path' => null,
    ], 'db_scuola');
    expect($elaborato->studenti()->pluck('id')->all())->toBe([$s->id]);
});

it('writes the note and the nome and cognome of the studenti of an elaborato in the note of its libro', function (): void {
    login();

    $rossi = Studente::factory()->minorenne()->maschio()->create(['nome' => 'Mario', 'cognome' => 'Rossi']);
    $bianchi = Studente::factory()->minorenne()->femmina()->create(['nome' => 'Anna', 'cognome' => 'Bianchi']);
    $collocazione = freeElaboratoCollocazione();

    $this->post(action([ElaboratiController::class, 'store']), [
        'collocazione' => $collocazione,
        'titolo' => 'Test Title',
        'anno_scolastico' => '2015/2016',
        'note' => 'Lavoro di gruppo',
        'studenti_ids' => [$rossi->id, $bianchi->id],
    ])->assertRedirect();

    $libro = Libro::query()->where('collocazione', $collocazione)->firstOrFail();
    expect($libro->note)->toBe("Lavoro di gruppo\nStudenti: Anna Bianchi, Mario Rossi");
});

it('can store an elaborato without studenti', function (): void {
    login();

    $collocazione = freeElaboratoCollocazione();

    $response = $this->post(action([ElaboratiController::class, 'store']), [
        'collocazione' => $collocazione,
        'titolo' => 'Test Title',
        'anno_scolastico' => '2015/2016',
    ]);

    $elaborato = Elaborato::query()->where('collocazione', $collocazione)->firstOrFail();
    $response->assertRedirectToRoute('scuola.elaborati.show', $elaborato->id);
    expect($elaborato->studenti()->count())->toBe(0)
        ->and(Libro::query()->where('collocazione', $collocazione)->value('note'))->toBeNull();
});

it('rejects an elaborato with a collocazione already used by a libro', function (): void {
    login();

    $s = Studente::factory()->minorenne()->maschio()->create();
    $collocazione = freeElaboratoCollocazione();
    Libro::factory()->create(['collocazione' => $collocazione]);

    $this->post(action([ElaboratiController::class, 'store']), [
        'collocazione' => $collocazione,
        'titolo' => 'Test Title',
        'anno_scolastico' => '2015/2016',
        'studenti_ids' => [$s->id],
    ])->assertSessionHasErrors(['collocazione' => 'La collocazione inserita esiste già.']);

    expect(Elaborato::query()->where('collocazione', $collocazione)->exists())->toBeFalse();
});

it('rejects an elaborato with a missing or malformed collocazione', function (?string $collocazione, string $message): void {
    login();

    $s = Studente::factory()->minorenne()->maschio()->create();

    $this->post(action([ElaboratiController::class, 'store']), [
        'collocazione' => $collocazione,
        'titolo' => 'Test Title',
        'anno_scolastico' => '2015/2016',
        'studenti_ids' => [$s->id],
    ])->assertSessionHasErrors(['collocazione' => $message]);
})->with([
    'missing' => [null, 'La collocazione è obbligatoria.'],
    'wrong prefix' => ['ABC001', 'La collocazione deve essere nella forma SP + lettera + 3 numeri (es. SPA001).'],
]);

it('return a flash error id dimension is wrong', function (): void {
    login();

    $s = Studente::factory()->minorenne()->maschio()->create();

    $this->post(action([ElaboratiController::class, 'store']), [
        'collocazione' => freeElaboratoCollocazione(),
        'titolo' => 'Test Title',
        'anno_scolastico' => '2015/ 2016',
        'studenti_ids' => [$s->id],
        'coordinatori_ids' => [],
        'dimensione' => '2323',
    ])->assertSessionHasErrors(['dimensione' => 'La dimesione `2323` non è valida. La dimensione deve essere nella forma LxH in millimetri. Per esempio: 210x297']);

});

it('updates only the details of an elaborato, keeping its studenti and coordinatori', function (): void {
    $elaborato = Elaborato::factory()->create();
    $studente = Studente::factory()->minorenne()->maschio()->create();
    $coordinatore = Persona::factory()->maggiorenne()->maschio()->create();
    $elaborato->studenti()->attach($studente->id);
    $elaborato->coordinatori()->attach($coordinatore->id);
    login();

    $response = $this->put(route('scuola.elaborati.update', $elaborato->id), [
        'titolo' => 'Erbario',
        'anno_scolastico' => '2015/2016',
        'classi' => ['1 media', '2 media'],
        'dimensione' => 'A4',
    ]);

    $response->assertRedirectToRoute('scuola.elaborati.show', $elaborato->id);
    expect($elaborato->refresh()->only(['titolo', 'anno_scolastico', 'classi', 'dimensione']))
        ->toBe(['titolo' => 'Erbario', 'anno_scolastico' => '2015/2016', 'classi' => '1 media,2 media', 'dimensione' => '210x297']);
    expect($elaborato->studenti()->pluck('id')->all())->toBe([$studente->id]);
    expect($elaborato->coordinatori()->pluck('id')->all())->toBe([$coordinatore->id]);
});

it('opens the edit window again with what was typed when the details are not valid', function (): void {
    $elaborato = Elaborato::factory()->create(['titolo' => 'Erbario']);
    login();

    $response = $this->from(route('scuola.elaborati.show', $elaborato->id))
        ->followingRedirects()
        ->put(route('scuola.elaborati.update', $elaborato->id), [
            'titolo' => 'Erbario della Maremma',
            'anno_scolastico' => '2015/2016',
            'dimensione' => 'non una misura',
        ]);

    $response->assertOk()
        ->assertSee('value="Erbario della Maremma"', false)
        ->assertSee('[data-bs-target="#modal-modifica-elaborato"]', false);
    expect($elaborato->refresh()->titolo)->toBe('Erbario');
});

it('replaces the coordinatori of an elaborato', function (): void {
    $elaborato = Elaborato::factory()->create();
    $vecchio = Persona::factory()->maggiorenne()->maschio()->create();
    $nuovo = Persona::factory()->maggiorenne()->femmina()->create();
    $elaborato->coordinatori()->attach($vecchio->id);
    login();

    $response = $this->put(route('scuola.elaborati.coordinators.update', $elaborato->id), ['coordinatori_ids' => [$nuovo->id]]);

    $response->assertRedirectToRoute('scuola.elaborati.show', $elaborato->id);
    expect($elaborato->coordinatori()->pluck('id')->all())->toBe([$nuovo->id]);
});

it('removes all the coordinatori of an elaborato when none is chosen', function (): void {
    $elaborato = Elaborato::factory()->create();
    $elaborato->coordinatori()->attach(Persona::factory()->maggiorenne()->maschio()->create()->id);
    login();

    $response = $this->put(route('scuola.elaborati.coordinators.update', $elaborato->id));

    $response->assertRedirectToRoute('scuola.elaborati.show', $elaborato->id);
    expect($elaborato->coordinatori()->count())->toBe(0);
});

it('sets the submitted students on an elaborato', function (): void {
    $studente = Studente::factory()->minorenne()->maschio()->create();
    $elaborato = Elaborato::factory()->create();

    login();

    $this->post(action([ElaboratiStudentsController::class, 'store'], $elaborato->id), [
        'students' => [$studente->id],
    ])->assertRedirectToRoute('scuola.elaborati.show', $elaborato->id);

    expect($elaborato->studenti()->pluck('id')->all())->toBe([$studente->id]);
});

it('removes all the students of an elaborato when none is submitted', function (): void {
    $studente = Studente::factory()->minorenne()->maschio()->create();
    $elaborato = Elaborato::factory()->create();
    $elaborato->studenti()->attach($studente->id);

    login();

    $this->post(action([ElaboratiStudentsController::class, 'store'], $elaborato->id))
        ->assertRedirectToRoute('scuola.elaborati.show', $elaborato->id);

    expect($elaborato->studenti()->count())->toBe(0);
});
