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
 * At the end the names removed, the faces added and the keywords are listed by the number of their photos, to check
 * them before writing with --dry-run.
 */
final class PhotosRebuildPeopleKeywordsCommand extends Command
{
    private const FOTO_PER_BLOCCO = 1000;

    protected $signature = 'photos:rebuild-people-keywords
                                    {--dry-run : Count what would change, without writing}
                                    {--top=20 : How many names and keywords to list, the ones with more photos first (0 for all)}';

    protected $description = 'Rebuild photos_people from the names of the faces and photos_keywords from the other keywords of the photos';

    /**
     * The photos of each name removed, and how many of them were linked to a persona.
     *
     * @var array<string, array{foto: int, con_persona: int}>
     */
    private array $nomiTolti = [];

    /**
     * The photos of each face added.
     *
     * @var array<string, int>
     */
    private array $nomiAggiunti = [];

    /**
     * The photos of each keyword written.
     *
     * @var array<string, int>
     */
    private array $paroleChiave = [];

    public function handle(): int
    {
        $prova = (bool) $this->option('dry-run');
        $quanti = max(0, (int) $this->option('top'));
        $totali = ['foto' => 0, 'persone_tolte' => 0, 'persone_aggiunte' => 0, 'keywords' => 0];

        Photo::query()->chunkById(self::FOTO_PER_BLOCCO, function (Collection $foto) use ($prova, &$totali): void {
            $esito = $this->ricostruisci($foto, $prova);
            foreach ($esito as $chiave => $numero) {
                $totali[$chiave] += $numero;
            }
        });

        $this->elencaNomiTolti($quanti);
        $this->elenca('Persone added (faces without a row in photos_people)', 'Name', $this->nomiAggiunti, $quanti);
        $this->elenca('Keywords', 'Keyword', $this->paroleChiave, $quanti);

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
            ->get(['photo_id', 'persona_nome', 'persona_id'])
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
                    $this->nomiTolti[$nome] ??= ['foto' => 0, 'con_persona' => 0];
                    $this->nomiTolti[$nome]['foto']++;
                    if ($riga->persona_id !== null) {
                        $this->nomiTolti[$nome]['con_persona']++;
                    }
                }
            }
            foreach ($nomiDeiVolti as $nome) {
                if (! in_array(mb_strtolower($nome), $salvati, true)) {
                    $daAggiungere[] = ['photo_id' => $photo->id, 'persona_nome' => $nome];
                    $this->nomiAggiunti[$nome] = ($this->nomiAggiunti[$nome] ?? 0) + 1;
                }
            }

            $subjects = $photo->subjects === null || $photo->subjects === '' ? [] : explode(',', $photo->subjects);
            foreach (ExifData::keywordsSenzaNomiDeiVolti($subjects, $nomiDeiVolti) as $keyword) {
                $keywords[] = ['photo_id' => $photo->id, 'keyword' => $keyword];
                $this->paroleChiave[$keyword] = ($this->paroleChiave[$keyword] ?? 0) + 1;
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

    /**
     * The names removed with their photos, and how many of those were linked to a persona: a link is lost with the row.
     */
    private function elencaNomiTolti(int $quanti): void
    {
        if ($this->nomiTolti === []) {
            return;
        }

        uasort($this->nomiTolti, fn (array $a, array $b): int => $b['foto'] <=> $a['foto']);
        $righe = [];
        foreach ($this->primi($this->nomiTolti, $quanti) as $nome => $numeri) {
            $righe[] = [$nome, $numeri['foto'], $numeri['con_persona']];
        }

        $this->newLine();
        $this->line($this->titolo('Persone removed (not the name of a face)', count($this->nomiTolti), $quanti));
        $this->table(['Name', 'Photos', 'Linked to a persona'], $righe);
    }

    /**
     * @param  array<string, int>  $fotoPerNome
     */
    private function elenca(string $titolo, string $colonna, array $fotoPerNome, int $quanti): void
    {
        if ($fotoPerNome === []) {
            return;
        }

        arsort($fotoPerNome);
        $righe = [];
        foreach ($this->primi($fotoPerNome, $quanti) as $nome => $foto) {
            $righe[] = [$nome, $foto];
        }

        $this->newLine();
        $this->line($this->titolo($titolo, count($fotoPerNome), $quanti));
        $this->table([$colonna, 'Photos'], $righe);
    }

    /**
     * @template T
     *
     * @param  array<string, T>  $elenco
     * @return array<string, T>
     */
    private function primi(array $elenco, int $quanti): array
    {
        return $quanti === 0 ? $elenco : array_slice($elenco, 0, $quanti, true);
    }

    private function titolo(string $titolo, int $totale, int $quanti): string
    {
        $mostrati = $quanti === 0 ? $totale : min($quanti, $totale);

        return "<comment>{$titolo}: {$totale}".($mostrati < $totale ? ", the first {$mostrati}" : '').'</comment>';
    }
}
