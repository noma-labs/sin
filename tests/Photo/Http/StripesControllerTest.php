<?php

declare(strict_types=1);

namespace Tests\Photo\Http;

use App\Photo\Models\DbfAll;
use App\Photo\Models\Photo;
use Illuminate\Support\Str;

use function Pest\Laravel\get;
use function Pest\Laravel\getJson;

/**
 * A word only the strisce of one test have, to find them by the search among the strisce the other tests leave in the
 * database.
 */
function segnoDelTest(): string
{
    return 'segno'.Str::lower(Str::random(10));
}

/**
 * The start of the numbers of strisce only one test has.
 */
function serieDelTest(): string
{
    return 'S'.Str::upper(Str::random(5));
}

it('shows each striscia with its date, subject, place and description, under its year', function (): void {
    $segno = segnoDelTest();
    $numero = serieDelTest().'55';
    DbfAll::factory()->create(['source' => 'foto', 'datnum' => $numero, 'anum' => '', 'data' => '1974-06-12', 'argomento' => 'Festa di San Pietro', 'localita' => 'Grosseto', 'descrizione' => 'I bambini sul palco '.$segno]);
    DbfAll::factory()->create(['source' => 'slide', 'datnum' => $numero, 'anum' => '', 'data' => '1976-01-01', 'argomento' => 'Gita al mare', 'localita' => 'Follonica', 'descrizione' => $segno]);

    login();

    get(route('photos.stripes.index', ['q' => $segno]))
        ->assertSuccessful()
        ->assertSee('2 strisce')
        ->assertSeeInOrder([
            'id="gruppo-1974"', 'Striscia '.$numero, 'Foto analogiche', '12 giu 1974', 'Festa di San Pietro', 'Grosseto', 'I bambini sul palco',
            'id="gruppo-1976"', 'Striscia '.$numero, 'Slide', '1976', 'Gita al mare', 'Follonica',
        ], false);
});

it('shows only the strisce chosen by the filters', function (string $filtro): void {
    $segno = segnoDelTest();
    DbfAll::factory()->create(['source' => 'foto', 'data' => '1874-06-12', 'descrizione' => 'Festa di San Pietro '.$segno]);
    DbfAll::factory()->create(['source' => 'foto', 'data' => '1876-04-02', 'descrizione' => 'Scuola '.$segno]);

    login();

    get(route('photos.stripes.index', $filtro === 'year' ? ['year' => '1874', 'q' => $segno] : ['q' => 'San Pietro '.$segno]))
        ->assertSuccessful()
        ->assertSee('Festa di San Pietro '.$segno)
        ->assertDontSee('Scuola '.$segno);
})->with([
    'by year' => ['year'],
    'by search' => ['q'],
]);

it('shows only the strisce with all the keywords chosen in their argomento, as whole keywords', function (): void {
    $segno = segnoDelTest();
    DbfAll::factory()->create(['source' => 'foto', 'argomento' => 'PROPAGANDA SERATE AUTRELIG', 'descrizione' => 'Scelta '.$segno]);
    DbfAll::factory()->create(['source' => 'foto', 'argomento' => 'PROPAGANDA PROMESSE', 'descrizione' => 'Senza serate '.$segno]);
    DbfAll::factory()->create(['source' => 'foto', 'argomento' => 'SERATEMUSICALI PROPAGANDA', 'descrizione' => 'Parola diversa '.$segno]);

    login();

    get(route('photos.stripes.index', ['argomento' => ['propaganda', 'SERATE'], 'q' => $segno]))
        ->assertSuccessful()
        ->assertSee('Scelta '.$segno)
        ->assertDontSee('Senza serate '.$segno)
        ->assertDontSee('Parola diversa '.$segno)
        ->assertSeeInOrder(['Argomento: PROPAGANDA', 'Argomento: SERATE']);
});

it('shows only the strisce of the località chosen', function (): void {
    $segno = segnoDelTest();
    DbfAll::factory()->create(['source' => 'foto', 'localita' => ' Grosseto ', 'descrizione' => 'Scelta '.$segno]);
    DbfAll::factory()->create(['source' => 'foto', 'localita' => 'Grosseto porto', 'descrizione' => 'Altra località '.$segno]);

    login();

    get(route('photos.stripes.index', ['localita' => 'Grosseto', 'q' => $segno]))
        ->assertSuccessful()
        ->assertSee('Scelta '.$segno)
        ->assertDontSee('Altra località '.$segno)
        ->assertSee('Località: Grosseto');
});

it('suggests the keywords of the argomento that contain the text, with their strisce, the ones that start with it first', function (): void {
    $parola = 'ZQ'.Str::upper(Str::random(8));
    DbfAll::factory()->create(['source' => 'foto', 'argomento' => $parola.' SERATE']);
    DbfAll::factory()->create(['source' => 'foto', 'argomento' => 'MESSE '.$parola]);
    DbfAll::factory()->create(['source' => 'foto', 'argomento' => 'X'.$parola]);

    login();

    getJson(route('photos.stripes.suggerimenti', ['campo' => 'argomento', 'q' => mb_strtolower($parola)]))
        ->assertOk()
        ->assertExactJson([
            ['valore' => $parola, 'conteggio' => 2],
            ['valore' => 'X'.$parola, 'conteggio' => 1],
        ]);
});

it('suggests the località that contain the text, with their strisce, without the spaces around them', function (): void {
    $segno = segnoDelTest();
    DbfAll::factory()->count(2)->create(['source' => 'foto', 'localita' => ' Grosseto '.$segno]);
    DbfAll::factory()->create(['source' => 'foto', 'localita' => $segno.' Follonica']);

    login();

    getJson(route('photos.stripes.suggerimenti', ['campo' => 'localita', 'q' => $segno]))
        ->assertOk()
        ->assertExactJson([
            ['valore' => $segno.' Follonica', 'conteggio' => 1],
            ['valore' => 'Grosseto '.$segno, 'conteggio' => 2],
        ]);
});

it('does not suggest the values of another field', function (): void {
    login();

    getJson(route('photos.stripes.suggerimenti', ['campo' => 'descrizione']))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('campo');
});

it('orders the strisce by date, or by number grouped by the hundreds of its digits', function (string $ordine): void {
    $segno = segnoDelTest();
    DbfAll::factory()->create(['source' => 'foto', 'datnum' => '00501', 'anum' => '00501', 'data' => '1970-02-03', 'argomento' => $segno]);
    DbfAll::factory()->create(['source' => 'foto', 'datnum' => '00455', 'anum' => '00455', 'data' => '1980-02-03', 'argomento' => $segno]);
    DbfAll::factory()->create(['source' => 'foto', 'datnum' => '00455A', 'anum' => '00455A', 'data' => '1985-02-03', 'argomento' => $segno]);

    login();

    get(route('photos.stripes.index', ['order' => $ordine, 'q' => $segno]))
        ->assertSuccessful()
        ->assertSeeInOrder($ordine === 'data'
            ? ['id="gruppo-1970"', 'Striscia 00501', 'id="gruppo-1980"', 'Striscia 00455', 'id="gruppo-1985"', 'Striscia 00455A']
            : ['id="gruppo-004"', 'Strisce 004xx', 'Striscia 00455', 'Striscia 00455A', 'id="gruppo-005"', 'Strisce 005xx', 'Striscia 00501'], false);
})->with([
    'by date' => ['data'],
    'by number' => ['datnum'],
]);

it('jumps from the years on the side to the page of their first striscia', function (): void {
    $segno = segnoDelTest();
    foreach (range(1, 25) as $numero) {
        DbfAll::factory()->create(['source' => 'foto', 'data' => '1870-01-01', 'argomento' => $segno]);
    }
    DbfAll::factory()->create(['source' => 'foto', 'data' => '1871-01-01', 'argomento' => $segno]);

    login();

    get(route('photos.stripes.index', ['q' => $segno]))
        ->assertSuccessful()
        ->assertSeeHtml('href="#gruppo-1870"')
        ->assertSeeHtml('href="'.e(route('photos.stripes.index', ['q' => $segno, 'page' => 2])).'#gruppo-1871"');
});

it('lists only the strisce without fotogrammi linked', function (): void {
    $segno = segnoDelTest();
    $completa = DbfAll::factory()->create(['source' => 'foto', 'nfo' => 1, 'descrizione' => 'Completa '.$segno]);
    Photo::factory()->create(['dbf_id' => $completa->id]);
    DbfAll::factory()->create(['source' => 'foto', 'nfo' => 2, 'descrizione' => 'Vuota '.$segno]);

    login();

    get(route('photos.stripes.index', ['no_photos' => 1, 'q' => $segno]))
        ->assertSuccessful()
        ->assertSeeInOrder(['Nessun fotogramma collegato', 'Vuota '.$segno])
        ->assertDontSee('Completa '.$segno);
});

it('lists only the strisce with fotogrammi missing or more than the catalogue', function (): void {
    $segno = segnoDelTest();
    $completa = DbfAll::factory()->create(['source' => 'foto', 'nfo' => 1, 'descrizione' => 'Completa '.$segno]);
    Photo::factory()->create(['dbf_id' => $completa->id]);
    $mancanti = DbfAll::factory()->create(['source' => 'foto', 'nfo' => 3, 'descrizione' => 'Mancanti '.$segno]);
    Photo::factory()->create(['dbf_id' => $mancanti->id]);

    login();

    get(route('photos.stripes.index', ['mismatch' => 1, 'q' => $segno]))
        ->assertSuccessful()
        ->assertSeeInOrder(['2 fotogrammi mancanti', 'Mancanti '.$segno])
        ->assertDontSee('Completa '.$segno);
});

it('shows the film of a striscia with its first fotogrammi in their order, the year of the ones of another year and how many more', function (): void {
    $segno = segnoDelTest();
    $striscia = DbfAll::factory()->create(['source' => 'foto', 'data' => '1974-06-12', 'argomento' => $segno]);
    $terzo = Photo::factory()->create(['dbf_id' => $striscia->id, 'file_name' => $segno.'-03.jpg', 'taken_at' => '1974-06-12 10:00:00']);
    $primo = Photo::factory()->create(['dbf_id' => $striscia->id, 'file_name' => $segno.'-01.jpg', 'taken_at' => '1976-03-02 10:00:00']);
    $secondo = Photo::factory()->create(['dbf_id' => $striscia->id, 'file_name' => $segno.'-02.jpg', 'taken_at' => '1974-06-12 10:00:00']);
    foreach (range(4, 10) as $numero) {
        Photo::factory()->create(['dbf_id' => $striscia->id, 'file_name' => $segno.'-'.mb_str_pad((string) $numero, 2, '0', STR_PAD_LEFT).'.jpg']);
    }

    login();

    get(route('photos.stripes.index', ['q' => $segno]))
        ->assertSuccessful()
        ->assertSeeHtmlInOrder([
            route('photos.preview', $primo->id), 'title="Fotogramma del 1976"',
            route('photos.preview', $secondo->id),
            route('photos.preview', $terzo->id),
            '+2',
        ])
        ->assertDontSeeHtml('title="Fotogramma del 1974"');
});

it('shows a striscia with its description and its fotogrammi divided by their striscia, each opening among them, and the strisce before and after', function (): void {
    // numbers lower than the ones of the factory (from 01000), so no striscia of another test is between them
    $precedente = DbfAll::factory()->create(['source' => 'slide', 'datnum' => '00450', 'anum' => '00450']);
    $striscia = DbfAll::factory()->create(['source' => 'slide', 'datnum' => '00455', 'anum' => '00456', 'data' => '1974-06-12', 'argomento' => 'Festa di San Pietro', 'localita' => 'Grosseto', 'descrizione' => 'I bambini sul palco', 'nfo' => 12]);
    $successiva = DbfAll::factory()->create(['source' => 'slide', 'datnum' => '00460', 'anum' => '00460']);
    DbfAll::factory()->create(['source' => 'dia120', 'datnum' => '00452', 'anum' => '00452']);
    $secondaStriscia = Photo::factory()->create(['dbf_id' => $striscia->id, 'file_name' => '00456-1.jpg']);
    $primaStriscia = Photo::factory()->create(['dbf_id' => $striscia->id, 'file_name' => '00455-1.jpg']);

    login();

    get(route('photos.stripes.show', $striscia->id))
        ->assertSuccessful()
        ->assertSeeInOrder(['Strisce 00455–00456', '12 giu 1974', 'Slide', '2 fotogrammi', '10 fotogrammi mancanti', 'Festa di San Pietro', 'Grosseto', 'I bambini sul palco'])
        ->assertSeeHtmlInOrder([
            'Striscia 00455', 'href="'.e(route('photos.show', ['id' => $primaStriscia->id, 'striscia' => $striscia->id])).'"',
            'Striscia 00456', 'href="'.e(route('photos.show', ['id' => $secondaStriscia->id, 'striscia' => $striscia->id])).'"',
        ])
        ->assertSeeHtml('href="'.e(route('photos.stripes.show', $precedente->id)).'"')
        ->assertSeeHtml('href="'.e(route('photos.stripes.show', $successiva->id)).'"');
});

it('shows the fotogrammi of a single striscia in one grid, whatever the names of their files', function (): void {
    $striscia = DbfAll::factory()->create(['source' => 'foto', 'datnum' => '00777', 'anum' => '00777']);
    Photo::factory()->create(['dbf_id' => $striscia->id, 'file_name' => 'B70A0201.JPG']);
    Photo::factory()->create(['dbf_id' => $striscia->id, 'file_name' => 'IMG_2017.JPG']);

    login();

    $response = get(route('photos.stripes.show', $striscia->id))->assertSuccessful();

    expect(mb_substr_count((string) $response->getContent(), 'class="foto-timeline-righe"'))->toBe(1);
});
