<?php

declare(strict_types=1);

use App\Photo\Models\Photo;
use App\Photo\Models\RegionInfo;
use App\Photo\Models\RegionInfoRegion;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

it('reads the json and import into the db', function (): void {
    $this->artisan('exif:import', ['file' => 'tests/Photo/Command/testfile/photos.json'])
        ->expectsOutputToContain('Inserted 2 photos')
        ->assertSuccessful();

    $photo1 = Photo::query()->where('sha', 'c664dd273f4302db47d5cd12702bb242')->first();
    expect($photo1)->not->toBeNull();

    expect($photo1->source_file)->toBe('/var/www/html/storage/app/foto-sport/2017-04-17 XF Sport nom.fi Batignano/IMG_0107.JPG');
    expect($photo1->file_name)->toBe('IMG_0107.JPG');
    expect($photo1->directory)->toBe('/var/www/html/storage/app/foto-sport/2017-04-17 XF Sport nom.fi Batignano');
    expect($photo1->file_size)->toBe(2905070);
    expect($photo1->mime_type)->toBe('image/jpeg');
    expect($photo1->image_width)->toBe(3648);
    expect($photo1->image_height)->toBe(2736);
    expect($photo1->subjects)->toBe('DAVIDE DS,MARCO GL');
    expect($photo1->taken_at->format('Y-m-d H:i:s'))->toBe('2017-04-17 14:30:38');
    expect($photo1->region_info)->toEqual(new RegionInfo(
        [
            'H' => 2736,
            'Unit' => 'pixel',
            'W' => 3648,
        ],
        [
            new RegionInfoRegion(
                ['H' => 0.0595, 'W' => 0.04462, 'X' => 0.0714, 'Y' => 0.51507],
                'MARCO GL',
                0.01564,
                'Face'
            ),
            new RegionInfoRegion(
                ['H' => 0.05785, 'W' => 0.04339, 'X' => 0.66375, 'Y' => 0.53962],
                'DAVIDE DS',
                -0.07985,
                'Face'
            ),
        ]
    ));

    // Check second photo
    $photo2 = Photo::query()->where('sha', '4440e1d88fa019597e124a2b1ef32b5d')->first();
    expect($photo2)->not->toBeNull();
    expect($photo2->file_name)->toBe('IMG_0110.JPG');
    expect($photo2->image_width)->toBe(3648);
    expect($photo2->image_height)->toBe(2736);
    expect($photo2->region_info)->toEqual(new RegionInfo(
        [
            'H' => 2736,
            'Unit' => 'pixel',
            'W' => 3648,
        ],
        [
            new RegionInfoRegion(
                ['H' => 0.05785, 'W' => 0.04339, 'X' => 0.07561, 'Y' => 0.38307],
                'IMMIGRATI BATIGNANO',
                0.23,
                'Face'
            ),
            new RegionInfoRegion(
                ['H' => 0.05785, 'W' => 0.04339, 'X' => 0.35021, 'Y' => 0.51512],
                'PIERANGELO GA',
                0,
                'Face'
            ),
            new RegionInfoRegion(
                ['H' => 0.05785, 'W' => 0.04339, 'X' => 0.84018, 'Y' => 0.5527],
                'DAMIANO CM',
                0.23,
                'Face'
            ),
            new RegionInfoRegion(
                ['H' => 0.06069, 'W' => 0.03575, 'X' => 0.78819, 'Y' => 0.43642],
                'DANIELE LS',
                0,
                'Face'
            ),
            new RegionInfoRegion(
                ['H' => 0.05202, 'W' => 0.03467, 'X' => 0.46587, 'Y' => 0.44798],
                'CARLO SD',
                0,
                'Face'
            ),
            new RegionInfoRegion(
                ['H' => 0.06069, 'W' => 0.05417, 'X' => 0.59263, 'Y' => 0.55491],
                'MANUEL GL',
                0,
                'Face'
            ),
            new RegionInfoRegion(
                ['H' => 0.07225, 'W' => 0.05525, 'X' => 0.21506, 'Y' => 0.40751],
                'DAVIDE AC',
                0,
                'Face'
            ),
            new RegionInfoRegion(
                ['H' => 0.05636, 'W' => 0.03467, 'X' => 0.33369, 'Y' => 0.43569],
                'ANDREA MC',
                0,
                'Face'
            ),
        ]
    ));
});

/**
 * Import one photo with these exif tags and return it.
 *
 * @param  array<string, mixed>  $tags
 */
function importPhotoWithExif(string $sha, array $tags): Photo
{
    Storage::fake('local');
    Storage::disk('local')->put('exif/photo.json', json_encode([[
        'SourceFile' => "/photos/$sha.jpg",
        'System:FileName' => "$sha.jpg",
        'System:Directory' => '/photos',
        'File:ImageDataHash' => $sha,
        ...$tags,
    ]]));

    test()->artisan('exif:import', ['file' => Storage::disk('local')->path('exif/photo.json')])->assertSuccessful();

    return Photo::query()->where('sha', $sha)->sole();
}

/**
 * Import one photo with these exif dates and return its taken_at.
 *
 * @param  array<string, string>  $dates
 */
function importPhotoWithDates(string $sha, array $dates): ?string
{
    return importPhotoWithExif($sha, $dates)->taken_at?->format('Y-m-d H:i:s');
}

it('reads the date the photo was taken without the fractions of a second and the time zone', function (string $createDate, string $takenAt): void {
    $sha = md5($createDate);

    expect(importPhotoWithDates($sha, ['XMP-xmp:CreateDate' => $createDate]))->toBe($takenAt);
})->with([
    'milliseconds' => ['2019:11:21 07:13:00.690', '2019-11-21 07:13:00'],
    'hundredths' => ['2023:01:08 14:07:47.76', '2023-01-08 14:07:47'],
    'microseconds' => ['2023:08:22 14:41:11.199739', '2023-08-22 14:41:11'],
    'time zone' => ['2023:04:16 16:05:12.761+03:00', '2023-04-16 16:05:12'],
]);

it('falls back to the date of the camera when the xmp date is missing or invalid', function (array $xmpDate): void {
    $sha = md5('fallback'.json_encode($xmpDate));

    expect(importPhotoWithDates($sha, [...$xmpDate, 'ExifIFD:DateTimeOriginal' => '2019:11:20 06:37:26']))->toBe('2019-11-20 06:37:26');
})->with([
    'missing' => [[]],
    'zero date' => [['XMP-xmp:CreateDate' => '0000:00:00 00:00:00']],
    'empty' => [['XMP-xmp:CreateDate' => '']],
]);

it('prefers the xmp date to the date of the camera', function (): void {
    expect(importPhotoWithDates(md5('both dates'), [
        'XMP-xmp:CreateDate' => '2023:04:16 16:05:12.761+03:00',
        'ExifIFD:DateTimeOriginal' => '2023:04:16 13:05:12',
    ]))->toBe('2023-04-16 16:05:12');
});

it('leaves the date empty when the photo has no date', function (): void {
    expect(importPhotoWithDates(md5('no date'), []))->toBeNull();
});

it('reads the camera, the lens and the exposure of the photo', function (): void {
    $photo = importPhotoWithExif(md5('camera'), [
        'IFD0:Make' => 'SONY',
        'IFD0:Model' => 'ZV-1',
        'ExifIFD:LensModel' => '9.4-25.7 mm f/1.8-2.8',
        'ExifIFD:FocalLength' => 9.4,
        'ExifIFD:FNumber' => 2.8,
        'ExifIFD:ExposureTime' => 0.0001129943503,
        'ExifIFD:ISO' => 125,
    ]);

    expect($photo)
        ->camera_make->toBe('SONY')
        ->camera_model->toBe('ZV-1')
        ->lens_model->toBe('9.4-25.7 mm f/1.8-2.8')
        ->focal_length->toBe(9.4)
        ->f_number->toBe(2.8)
        ->exposure_time->toEqualWithDelta(1 / 8850, 1e-9)
        ->iso->toBe(125);
});

it('leaves the camera, the lens and the exposure empty when the photo has no exif', function (): void {
    $photo = importPhotoWithExif(md5('no camera'), []);

    expect($photo)
        ->camera_make->toBeNull()
        ->camera_model->toBeNull()
        ->lens_model->toBeNull()
        ->focal_length->toBeNull()
        ->f_number->toBeNull()
        ->exposure_time->toBeNull()
        ->iso->toBeNull();
});

it('imports the photo without the values that do not fit their column', function (): void {
    $photo = importPhotoWithExif(md5('wrong values'), [
        'IFD0:Make' => '   ',
        'IFD0:Model' => str_repeat('X', 256),
        'ExifIFD:FocalLength' => 0,
        'ExifIFD:FNumber' => 128,
        'ExifIFD:ExposureTime' => -1,
        'ExifIFD:ISO' => 'unknown',
    ]);

    expect($photo)
        ->camera_make->toBeNull()
        ->camera_model->toBeNull()
        ->focal_length->toBeNull()
        ->f_number->toBeNull()
        ->exposure_time->toBeNull()
        ->iso->toBeNull();
});

it('saves as persone of the photo the names of its faces and as keywords the others, each once, keeping all of them in the subjects', function (): void {
    $face = fn (string $name, string $type = 'Face'): array => ['Area' => ['H' => 0.2, 'W' => 0.1, 'X' => 0.5, 'Y' => 0.5], 'Name' => $name, 'Rotation' => 0, 'Type' => $type];

    $photo = importPhotoWithExif(md5('faces'), [
        'XMP-dc:Subject' => ['ALICE P', 'BATTESIMO', 'BERNARDO', 'MESSA', 'NATALE', 'Natale'],
        'XMP-mwg-rs:RegionInfo' => [
            'AppliedToDimensions' => ['H' => 2160, 'Unit' => 'pixel', 'W' => 3840],
            'RegionList' => [$face('BERNARDO'), $face('ALICE P'), $face(''), $face('Bernardo'), $face('MESSA', 'Focus')],
        ],
    ]);

    expect(DB::connection('db_foto')->table('photos_people')->where('photo_id', $photo->id)->pluck('persona_nome')->all())->toBe(['BERNARDO', 'ALICE P']);
    expect(DB::connection('db_foto')->table('photos_keywords')->where('photo_id', $photo->id)->orderBy('keyword')->pluck('keyword')->all())->toBe(['BATTESIMO', 'MESSA', 'NATALE']);
    expect($photo->subjects)->toBe('ALICE P,BATTESIMO,BERNARDO,MESSA,NATALE,Natale');
});

it('saves the keywords and no persone for a photo without faces', function (): void {
    $photo = importPhotoWithExif(md5('keywords only'), ['XMP-dc:Subject' => ['BATTESIMO', 'MATRIMONIO']]);

    expect(DB::connection('db_foto')->table('photos_people')->where('photo_id', $photo->id)->count())->toBe(0);
    expect(DB::connection('db_foto')->table('photos_keywords')->where('photo_id', $photo->id)->orderBy('keyword')->pluck('keyword')->all())->toBe(['BATTESIMO', 'MATRIMONIO']);
});

it('saves the description written in Lightroom', function (): void {
    $description = "Visita alle famiglie che vivono sull'altopiano. ".str_repeat('Però è lontano. ', 20).'Fine';

    $photo = importPhotoWithExif(md5('description'), ['XMP-dc:Description' => " $description\n"]);

    expect($photo->description)->toBe($description);
});

it('leaves the description empty when nobody wrote it', function (array $tags): void {
    $photo = importPhotoWithExif(md5('no description'.json_encode($tags)), $tags);

    expect($photo->description)->toBeNull();
})->with([
    'missing' => [[]],
    'blank' => [['XMP-dc:Description' => '  ']],
    'written by the camera' => [['XMP-dc:Description' => 'default']],
    'longer than the column' => [['XMP-dc:Description' => str_repeat('è', 16384)]],
]);

it('saves the place written in Lightroom', function (): void {
    $photo = importPhotoWithExif(md5('place'), [
        'XMP-iptcCore:Location' => 'Nomadelfia Mvimwa',
        'XMP-photoshop:City' => 'Mvimwa',
        'XMP-photoshop:State' => 'Rukwa',
        'XMP-photoshop:Country' => 'Tanzania',
    ]);

    expect($photo)
        ->location->toBe('Nomadelfia Mvimwa')
        ->city->toBe('Mvimwa')
        ->state->toBe('Rukwa')
        ->country->toBe('Tanzania');
});

it('saves the coordinates with the sign of their hemisphere', function (string $latitudeRef, string $longitudeRef, float $latitude, float $longitude): void {
    $photo = importPhotoWithExif(md5($latitudeRef.$longitudeRef), [
        'GPS:GPSLatitude' => 7.1234567,
        'GPS:GPSLatitudeRef' => $latitudeRef,
        'GPS:GPSLongitude' => 131.7654321,
        'GPS:GPSLongitudeRef' => $longitudeRef,
    ]);

    expect($photo)
        ->latitude->toBe($latitude)
        ->longitude->toBe($longitude);
})->with([
    'south east' => ['S', 'E', -7.1234567, 131.7654321],
    'north west' => ['N', 'W', 7.1234567, -131.7654321],
]);

it('leaves the coordinates empty when the camera did not know where it was', function (array $tags): void {
    $photo = importPhotoWithExif(md5('no gps'.json_encode($tags)), $tags);

    expect($photo)
        ->latitude->toBeNull()
        ->longitude->toBeNull();
})->with([
    'missing' => [[]],
    'only the latitude' => [['GPS:GPSLatitude' => 7.1, 'GPS:GPSLatitudeRef' => 'S']],
    'no signal' => [['GPS:GPSLatitude' => 0, 'GPS:GPSLatitudeRef' => 'S', 'GPS:GPSLongitude' => 0, 'GPS:GPSLongitudeRef' => 'E']],
    'not a number' => [['GPS:GPSLatitude' => 'undef', 'GPS:GPSLongitude' => 'undef']],
    'out of range' => [['GPS:GPSLatitude' => 91, 'GPS:GPSLongitude' => 31]],
]);
