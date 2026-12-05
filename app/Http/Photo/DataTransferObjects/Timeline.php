<?php

declare(strict_types=1);

namespace App\Photo\DataTransferObjects;

use App\Photo\Models\Photo;
use Carbon\CarbonInterface;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Str;
use stdClass;

/**
 * A page of photos as a timeline, of all the photos, of a person or of an album: grouped by the day they were taken,
 * from the newest, with the years on the side to jump to. Each year knows the page of its first photo, so it can be
 * reached also when it is on another page.
 */
final readonly class Timeline
{
    public const FOTO_PER_PAGINA = 200;

    /**
     * @param  Collection<int, array{anno: string|null, titolo: string, foto: Collection<int, Photo>}>  $giorni
     * @param  Collection<int, array{anno: string|null, count: int, pagina: int}>  $anni
     */
    public function __construct(
        public Collection $giorni,
        public Collection $anni,
    ) {}

    /**
     * @param  LengthAwarePaginator<int, Photo>  $photos  the page of the photos, from the newest and the undated last
     * @param  Collection<int, stdClass>  $years  the count of the photos of each year (`year` null for the undated ones)
     */
    public static function daFoto(LengthAwarePaginator $photos, Collection $years): self
    {
        $giorni = $photos->getCollection()
            ->groupBy(fn (Photo $photo): string => $photo->taken_at?->format('Y-m-d') ?? 'senza-data')
            ->map(function (Collection $foto, string $giorno): array {
                $data = $giorno === 'senza-data' ? null : Date::parse($giorno);

                return [
                    'anno' => $data?->format('Y'),
                    // the photos with only the year known are dated on the 1st of January of that year
                    'titolo' => match (true) {
                        ! $data instanceof CarbonInterface => 'Senza data',
                        $data->format('m-d') === '01-01' => $data->format('Y'),
                        default => Str::ucfirst($data->translatedFormat('D j M Y')),
                    },
                    'foto' => $foto,
                ];
            })
            ->values();

        // the undated photos are the last ones of the timeline (ISNULL(taken_at) in the order of the photos)
        $prima = 0;
        $anni = $years
            ->sortByDesc(fn (stdClass $year): int => $year->year === null ? PHP_INT_MIN : (int) $year->year)
            ->map(function (stdClass $year) use (&$prima, $photos): array {
                $anno = [
                    'anno' => $year->year === null ? null : (string) $year->year,
                    'count' => (int) $year->count,
                    'pagina' => intdiv($prima, $photos->perPage()) + 1,
                ];
                $prima += (int) $year->count;

                return $anno;
            })
            ->values();

        return new self($giorni, $anni);
    }
}
