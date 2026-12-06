<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Photo\Models\ExifData;
use App\Photo\Models\Photo;
use App\Photo\Models\RegionInfo;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Rebuilds the persone and the keywords of the photos already imported from what the database keeps of their files,
 * with the rule of exif:import: the persone are the names of the faces (photos.region_info) and the keywords are the
 * other words of photos.subjects. The persone already linked to a persona keep their persona_id: only the names that
 * are not a face are removed, and the faces missing are added without a persona (photos:sync-people links them).
 */
final class PhotosRebuildPeopleKeywordsCommand extends Command
{
    private const FOTO_PER_BLOCCO = 1000;

    protected $signature = 'photos:rebuild-people-keywords
                                    {--dry-run : Count what would change, without writing}';

    protected $description = 'Rebuild photos_people from the names of the faces and photos_keywords from the other keywords of the photos';

    public function handle(): int
    {
        $prova = (bool) $this->option('dry-run');
        $totali = ['foto' => 0, 'persone_tolte' => 0, 'persone_aggiunte' => 0, 'keywords' => 0];

        Photo::query()->chunkById(self::FOTO_PER_BLOCCO, function (Collection $foto) use ($prova, &$totali): void {
            $esito = $this->ricostruisci($foto, $prova);
            foreach ($esito as $chiave => $numero) {
                $totali[$chiave] += $numero;
            }
        });

        $this->info(($prova ? 'Dry run, nothing written. ' : '')."Photos: {$totali['foto']}, persone removed: {$totali['persone_tolte']}, persone added: {$totali['persone_aggiunte']}, keywords: {$totali['keywords']}");
        if (! $prova && $totali['persone_aggiunte'] > 0) {
            $this->line('Run photos:sync-people to link the persone added to their persona.');
        }

        return self::SUCCESS;
    }

    /**
     * @param  Collection<int, Photo>  $foto
     * @return array{foto: int, persone_tolte: int, persone_aggiunte: int, keywords: int}
     */
    private function ricostruisci(Collection $foto, bool $prova): array
    {
        $db = DB::connection('db_foto');
        $ids = $foto->map(fn (Photo $photo): int => $photo->id)->all();
        $nomiSalvati = $db->table('photos_people')
            ->whereIn('photo_id', $ids)
            ->get(['photo_id', 'persona_nome'])
            ->groupBy('photo_id');

        $daTogliere = [];
        $daAggiungere = [];
        $keywords = [];
        foreach ($foto as $photo) {
            $nomiDeiVolti = $photo->region_info instanceof RegionInfo ? $photo->region_info->nomiDeiVolti() : [];
            $volti = array_map(mb_strtolower(...), $nomiDeiVolti);

            $salvati = [];
            foreach ($nomiSalvati->get($photo->id, collect()) as $riga) {
                $nome = (string) $riga->persona_nome;
                if (in_array(mb_strtolower($nome), $volti, true)) {
                    $salvati[] = mb_strtolower($nome);
                } else {
                    $daTogliere[$photo->id][] = $nome;
                }
            }
            foreach ($nomiDeiVolti as $nome) {
                if (! in_array(mb_strtolower($nome), $salvati, true)) {
                    $daAggiungere[] = ['photo_id' => $photo->id, 'persona_nome' => $nome];
                }
            }

            $subjects = $photo->subjects === null || $photo->subjects === '' ? [] : explode(',', $photo->subjects);
            foreach (ExifData::keywordsSenzaNomiDeiVolti($subjects, $nomiDeiVolti) as $keyword) {
                $keywords[] = ['photo_id' => $photo->id, 'keyword' => $keyword];
            }
        }

        if (! $prova) {
            $db->transaction(function () use ($db, $ids, $daTogliere, $daAggiungere, $keywords): void {
                foreach ($daTogliere as $photoId => $nomi) {
                    $db->table('photos_people')->where('photo_id', $photoId)->whereIn('persona_nome', $nomi)->delete();
                }
                if ($daAggiungere !== []) {
                    $db->table('photos_people')->insert($daAggiungere);
                }
                $db->table('photos_keywords')->whereIn('photo_id', $ids)->delete();
                if ($keywords !== []) {
                    $db->table('photos_keywords')->insert($keywords);
                }
            });
        }

        return [
            'foto' => $foto->count(),
            'persone_tolte' => array_sum(array_map(count(...), $daTogliere)),
            'persone_aggiunte' => count($daAggiungere),
            'keywords' => count($keywords),
        ];
    }
}
