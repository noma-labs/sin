<?php

declare(strict_types=1);

use App\Photo\Models\Photo;
use App\Photo\Models\RegionInfo;
use App\Photo\Models\RegionInfoRegion;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\PendingCommand;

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

/**
 * The exif of one photo in the JSON written by exif:extract.
 *
 * @param  array<string, mixed>  $tags
 * @return array<string, mixed>
 */
function exifOfPhoto(string $fileName, ?string $sha, array $tags = []): array
{
    return [
        'SourceFile' => "/photos/$fileName",
        'System:FileName' => $fileName,
        'System:Directory' => '/photos',
        ...($sha !== null ? ['File:ImageDataHash' => $sha] : []),
        ...$tags,
    ];
}

/**
 * The tags of a photo with these people, each with the name on a face.
 *
 * @return array<string, mixed>
 */
function tagsOfPeople(string ...$names): array
{
    return [
        'XMP-dc:Subject' => [...$names, 'TANZANIA'],
        'XMP-mwg-rs:RegionInfo' => [
            'AppliedToDimensions' => ['H' => 2000, 'Unit' => 'pixel', 'W' => 3000],
            'RegionList' => array_map(fn (string $name): array => [
                'Area' => ['H' => 0.1, 'W' => 0.1, 'X' => 0.5, 'Y' => 0.5],
                'Name' => $name,
                'Type' => 'Face',
            ], $names),
        ],
    ];
}

/**
 * The command importing a JSON with these photos.
 *
 * @param  array<int, array<string, mixed>>  $photos
 */
function importExifOfPhotos(array $photos): PendingCommand
{
    Storage::fake('local');
    Storage::disk('local')->put('exif/photos.json', json_encode($photos));

    return test()->artisan('exif:import', ['file' => Storage::disk('local')->path('exif/photos.json')]);
}

/**
 * @return list<string>
 */
function peopleOfPhoto(Photo $photo): array
{
    return DB::connection('db_foto')->table('photos_people')->where('photo_id', $photo->id)->orderBy('persona_nome')->pluck('persona_nome')->all();
}

it('imports only the more tagged file of the copies of a photo', function (): void {
    $sha = md5('copy more tagged');

    importExifOfPhotos([
        exifOfPhoto('DSC00840.JPG', $sha),
        exifOfPhoto('DSC00840-2.JPG', $sha, tagsOfPeople('ANGELA M')),
    ])
        ->expectsOutputToContain('Inserted 1 photos')
        ->expectsOutputToContain('/photos/DSC00840.JPG (copy of /photos/DSC00840-2.JPG)')
        ->assertSuccessful()
        ->run();

    $photo = Photo::query()->where('sha', $sha)->sole();
    expect($photo->source_file)->toBe('/photos/DSC00840-2.JPG')
        ->and(peopleOfPhoto($photo))->toBe(['ANGELA M', 'TANZANIA']);
});

it('imports the first file of the copies of a photo tagged the same', function (): void {
    $sha = md5('copies tagged the same');

    importExifOfPhotos([
        exifOfPhoto('B70A2319.JPG', $sha),
        exifOfPhoto('B70A2319 - Copia.JPG', $sha),
    ])
        ->expectsOutputToContain('/photos/B70A2319 - Copia.JPG (copy of /photos/B70A2319.JPG)')
        ->assertSuccessful()
        ->run();

    expect(Photo::query()->where('sha', $sha)->sole()->source_file)->toBe('/photos/B70A2319.JPG');
});

it('replaces a photo already imported with a more tagged copy, keeping what the users set on it', function (): void {
    $sha = md5('already imported, copy more tagged');
    importExifOfPhotos([exifOfPhoto('2022/DSC00736.JPG', $sha)])->assertSuccessful()->run();
    $photo = Photo::query()->where('sha', $sha)->sole();
    DB::connection('db_foto')->table('photos')->where('id', $photo->id)->update(['favorite' => true, 'description' => 'Festa']);

    importExifOfPhotos([exifOfPhoto('2024/DSC00736.JPG', $sha, tagsOfPeople('ZENO F'))])
        ->expectsOutputToContain('Inserted 0 photos')
        ->expectsOutputToContain('Updated 1 photos with a more tagged copy')
        ->expectsOutputToContain('/photos/2022/DSC00736.JPG (copy of /photos/2024/DSC00736.JPG)')
        ->assertSuccessful()
        ->run();

    $updated = Photo::query()->where('sha', $sha)->sole();
    expect($updated)
        ->id->toBe($photo->id)
        ->source_file->toBe('/photos/2024/DSC00736.JPG')
        ->subjects->toBe('ZENO F,TANZANIA')
        ->favorite->toBeTruthy()
        ->description->toBe('Festa')
        ->and(peopleOfPhoto($updated))->toBe(['TANZANIA', 'ZENO F']);
});

it('keeps a photo already imported when the copy is not more tagged', function (): void {
    $sha = md5('already imported, copy less tagged');
    importExifOfPhotos([exifOfPhoto('2022/DSC00697.JPG', $sha, tagsOfPeople('DANIELE S'))])->assertSuccessful()->run();

    importExifOfPhotos([exifOfPhoto('2024/DSC00697.JPG', $sha)])
        ->expectsOutputToContain('Inserted 0 photos')
        ->expectsOutputToContain('/photos/2024/DSC00697.JPG (copy of /photos/2022/DSC00697.JPG)')
        ->assertSuccessful()
        ->run();

    $photo = Photo::query()->where('sha', $sha)->sole();
    expect($photo->source_file)->toBe('/photos/2022/DSC00697.JPG')
        ->and(peopleOfPhoto($photo))->toBe(['DANIELE S', 'TANZANIA']);
});

it('does not import the files without the hash of the image', function (): void {
    importExifOfPhotos([exifOfPhoto('video.mov', null)])
        ->expectsOutputToContain('Inserted 0 photos')
        ->expectsOutputToContain('1 files without the hash of the image (not a JPEG) not imported')
        ->assertSuccessful()
        ->run();

    expect(Photo::query()->where('source_file', '/photos/video.mov')->exists())->toBeFalse();
});
