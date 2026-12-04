<?php

declare(strict_types=1);

namespace App\Photo\Actions;

/**
 * What exif:import did with the photos of the JSON: the new ones, the ones already imported that
 * a more tagged copy replaced, the copies of an image and the files without a hash it did not import.
 */
final class StoreExifIntoDBResult
{
    public int $inserted = 0;

    public int $updated = 0;

    /** @var list<array{skipped: string, kept: string}> */
    public array $duplicates = [];

    /** @var list<string> The files without the hash of the image (not a JPEG), not imported. */
    public array $withoutHash = [];

    public function addDuplicate(string $skipped, string $kept): void
    {
        $this->duplicates[] = ['skipped' => $skipped, 'kept' => $kept];
    }
}
