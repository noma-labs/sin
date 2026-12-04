<?php

declare(strict_types=1);

namespace App\Photo\Actions;

use App\Photo\Models\ExifData;
use Cerbero\JsonParser\JsonParser;
use Generator;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;

/**
 * Store the photos of the JSON written by exif:extract, one row for each image (photos.sha).
 *
 * Of the files with the same image (a copy made by Lightroom like IMG-2.JPG, or by hand like
 * "IMG - Copia.JPG"), only the more tagged one is stored (ExifData::tagWeight(), the first on a
 * tie). A photo already imported, from another folder, is replaced only by a more tagged copy.
 * The files without the hash of the image (not a JPEG) are not stored: photos.sha is unique.
 */
final class StoreExifIntoDBAction
{
    private const BATCH_SIZE = 1000;

    public function execute(string $jsonFile, ?string $prefixPathToRemove): StoreExifIntoDBResult
    {
        $result = new StoreExifIntoDBResult;
        $mostTagged = $this->mostTaggedFileOfEachImage($jsonFile, $prefixPathToRemove);

        $buffer = [];
        foreach ($this->exifsOf($jsonFile) as $position => $exif) {
            $chosen = $mostTagged[$exif->sha] ?? null;
            if ($exif->sha === '') {
                $result->withoutHash[] = $exif->relativeSourceFile($prefixPathToRemove);
            } elseif ($chosen !== null && $chosen['position'] !== $position) {
                $result->addDuplicate($exif->relativeSourceFile($prefixPathToRemove), $chosen['source_file']);
            } else {
                $buffer[] = $exif;
            }

            if (count($buffer) >= self::BATCH_SIZE) {
                $this->storeBatch($buffer, $prefixPathToRemove, $result);
                $buffer = [];
            }
        }
        if ($buffer !== []) {
            $this->storeBatch($buffer, $prefixPathToRemove, $result);
        }

        return $result;
    }

    /**
     * The position in the JSON and the path of the more tagged file of each image that more than
     * one file has.
     *
     * @return array<string, array{position: int, source_file: string}>
     */
    private function mostTaggedFileOfEachImage(string $jsonFile, ?string $prefixPathToRemove): array
    {
        $best = [];
        $files = [];
        foreach ($this->exifsOf($jsonFile) as $position => $exif) {
            if ($exif->sha !== '') {
                $files[$exif->sha] = ($files[$exif->sha] ?? 0) + 1;
                $weight = $exif->getTagWeight();
                if (! isset($best[$exif->sha]) || $weight > $best[$exif->sha]['weight']) {
                    $best[$exif->sha] = [
                        'position' => $position,
                        'source_file' => $exif->relativeSourceFile($prefixPathToRemove),
                        'weight' => $weight,
                    ];
                }
            }
        }

        $duplicated = array_filter($best, fn (string $sha): bool => $files[$sha] > 1, ARRAY_FILTER_USE_KEY);

        return array_map(fn (array $file): array => ['position' => $file['position'], 'source_file' => $file['source_file']], $duplicated);
    }

    /**
     * Insert the new photos with their people, and replace the ones already imported when the
     * file is more tagged.
     *
     * @param  array<int, ExifData>  $exifs
     */
    private function storeBatch(array $exifs, ?string $prefixPathToRemove, StoreExifIntoDBResult $result): void
    {
        $existing = DB::connection('db_foto')->table('photos')
            ->whereIn('sha', array_map(fn (ExifData $exif): string => $exif->sha, $exifs))
            ->get(['id', 'sha', 'source_file', 'subjects', 'region_info'])
            ->keyBy('sha');

        $newPhotos = [];
        foreach ($exifs as $exif) {
            $attrs = $exif->toModelAttrs($prefixPathToRemove);
            $photo = $existing->get($exif->sha);
            if ($photo === null) {
                $newPhotos[$exif->sha] = [$attrs, $exif->subjects];

                continue;
            }

            $existingWeight = ExifData::tagWeight($photo->region_info, explode(',', (string) $photo->subjects));
            if ($exif->getTagWeight() > $existingWeight) {
                $this->replacePhoto((int) $photo->id, $attrs, $exif->subjects);
                $result->updated++;
                $result->addDuplicate((string) $photo->source_file, $exif->relativeSourceFile($prefixPathToRemove));
            } else {
                $result->addDuplicate($exif->relativeSourceFile($prefixPathToRemove), (string) $photo->source_file);
            }
        }

        if ($newPhotos === []) {
            return;
        }

        DB::connection('db_foto')->table('photos')->insert(array_column($newPhotos, 0));
        $result->inserted += count($newPhotos);

        $ids = DB::connection('db_foto')->table('photos')->whereIn('sha', array_keys($newPhotos))->pluck('id', 'sha');
        $people = [];
        foreach ($newPhotos as $sha => [, $subjects]) {
            foreach ($subjects as $name) {
                $people[] = ['photo_id' => $ids[$sha], 'persona_nome' => $name];
            }
        }
        if ($people !== []) {
            DB::connection('db_foto')->table('photos_people')->insert($people);
        }
    }

    /**
     * Replace the exif columns and the people of a photo already imported, and keep what the
     * users set on it (favorite, description, location).
     *
     * @param  array<string, mixed>  $attrs
     * @param  array<int, string>  $subjects
     */
    private function replacePhoto(int $photoId, array $attrs, array $subjects): void
    {
        DB::connection('db_foto')->transaction(function () use ($photoId, $attrs, $subjects): void {
            DB::connection('db_foto')->table('photos')->where('id', $photoId)->update([
                ...array_diff_key($attrs, ['sha' => true]),
                'updated_at' => Date::now(),
            ]);

            DB::connection('db_foto')->table('photos_people')->where('photo_id', $photoId)->delete();
            DB::connection('db_foto')->table('photos_people')->insert(
                array_map(fn (string $name): array => ['photo_id' => $photoId, 'persona_nome' => $name], $subjects)
            );
        });
    }

    /**
     * The exif of each file of the JSON, by its position.
     *
     * @return Generator<int, ExifData>
     */
    private function exifsOf(string $jsonFile): Generator
    {
        foreach (new JsonParser($jsonFile) as $value) {
            yield ExifData::fromArray($value);
        }
    }
}
