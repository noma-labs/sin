<?php

declare(strict_types=1);

namespace App\Photo\Actions;

use App\Photo\Models\ExifData;
use Cerbero\JsonParser\JsonParser;
use Illuminate\Support\Facades\DB;

final class StoreExifIntoDBAction
{
    public function execute(string $jsonFile, ?string $prefixPathToRemove): int
    {
        $num = 0;
        $buffer = [];

        foreach (new JsonParser($jsonFile) as $value) {
            $data = ExifData::fromArray($value);
            $buffer[] = $data;
            if (count($buffer) >= 1000) {
                $this->insertBatch($buffer, $prefixPathToRemove);
                $buffer = [];
            }
            $num += 1;
        }
        if (count($buffer) > 0) {
            $this->insertBatch($buffer, $prefixPathToRemove);
        }

        return $num;
    }

    private function insertBatch(array $exifsData, ?string $prefixPathToRemove): void
    {
        $photoAttrs = collect();
        // the persone of each photo are the names of its faces and its keywords are the others, its argomenti
        // (BATTESIMO, MATRIMONIO): Lightroom writes the names of the faces also among the keywords, that are kept all
        // in photos.subjects as they are in the file
        $shaToNomiDeiVolti = [];
        $shaToKeywords = [];

        foreach ($exifsData as $b) {
            $attrs = $b->toModelAttrs($prefixPathToRemove);
            $photoAttrs->add($attrs);
            if ($b->nomiDeiVolti !== []) {
                $shaToNomiDeiVolti[$attrs['sha']] = $b->nomiDeiVolti;
            }
            $keywords = $b->keywords();
            if ($keywords !== []) {
                $shaToKeywords[$attrs['sha']] = $keywords;
            }
        }

        DB::connection('db_foto')->table('photos')->insert($photoAttrs->toArray());

        // Fetch the IDs for the inserted photos using their sha
        $shaList = array_values(array_unique([...array_keys($shaToNomiDeiVolti), ...array_keys($shaToKeywords)]));
        $photos = DB::connection('db_foto')->table('photos')
            ->whereIn('sha', $shaList)
            ->pluck('id', 'sha');

        $photoPeopleAttrs = [];
        foreach ($shaToNomiDeiVolti as $sha => $nomiDeiVolti) {
            $photoId = $photos[$sha] ?? null;
            if ($photoId) {
                foreach ($nomiDeiVolti as $name) {
                    $photoPeopleAttrs[] = ['photo_id' => $photoId, 'persona_nome' => $name];
                }
            }
        }

        if ($photoPeopleAttrs !== []) {
            DB::connection('db_foto')->table('photos_people')->insert($photoPeopleAttrs);
        }

        $photoKeywordsAttrs = [];
        foreach ($shaToKeywords as $sha => $keywords) {
            $photoId = $photos[$sha] ?? null;
            if ($photoId) {
                foreach ($keywords as $keyword) {
                    $photoKeywordsAttrs[] = ['photo_id' => $photoId, 'keyword' => $keyword];
                }
            }
        }

        if ($photoKeywordsAttrs !== []) {
            DB::connection('db_foto')->table('photos_keywords')->insert($photoKeywordsAttrs);
        }
    }
}
