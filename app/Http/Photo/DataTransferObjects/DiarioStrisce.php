<?php

declare(strict_types=1);

namespace App\Photo\DataTransferObjects;

use App\Photo\Models\DbfAll;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use stdClass;

/**
 * A page of the strisce as a diary: the strisce grouped by their year, or by the hundreds of their number, with the
 * groups on the side to jump to. Each group knows the page of its first striscia, so it can be reached also when it is
 * on another page.
 */
final readonly class DiarioStrisce
{
    /**
     * @param  Collection<int, array{chiave: string|null, titolo: string, strisce: Collection<int, DbfAll>}>  $gruppi
     * @param  Collection<int, array{chiave: string|null, etichetta: string, count: int, pagina: int}>  $indice
     */
    public function __construct(
        public Collection $gruppi,
        public Collection $indice,
    ) {}

    /**
     * @param  LengthAwarePaginator<int, DbfAll>  $pagina  the strisce of the page in the order of the diary, each with its group in `gruppo`
     * @param  Collection<int, stdClass>  $gruppi  each group (gruppo) with its count of strisce, in the order of the diary
     */
    public static function daPagina(LengthAwarePaginator $pagina, Collection $gruppi, bool $perNumero): self
    {
        $titolo = fn (?string $chiave): string => match (true) {
            $chiave === null => $perNumero ? 'Altri numeri' : 'Senza data',
            $perNumero => 'Strisce '.$chiave.'xx',
            default => $chiave,
        };

        $diario = $pagina->getCollection()
            ->groupBy(fn (DbfAll $striscia): string => self::gruppo($striscia->getAttribute('gruppo')) ?? '')
            ->map(function (Collection $strisce) use ($titolo): array {
                /** @var DbfAll $prima */
                $prima = $strisce->first();
                $chiave = self::gruppo($prima->getAttribute('gruppo'));

                return ['chiave' => $chiave, 'titolo' => $titolo($chiave), 'strisce' => $strisce->values()];
            })
            ->values();

        $prima = 0;
        $indice = $gruppi
            ->map(function (stdClass $gruppo) use (&$prima, $pagina, $perNumero): array {
                $chiave = self::gruppo($gruppo->gruppo);
                $voce = [
                    'chiave' => $chiave,
                    'etichetta' => match (true) {
                        $chiave === null => $perNumero ? 'altri' : 's.d.',
                        $perNumero => $chiave.'xx',
                        default => $chiave,
                    },
                    'count' => (int) $gruppo->count,
                    'pagina' => intdiv($prima, $pagina->perPage()) + 1,
                ];
                $prima += (int) $gruppo->count;

                return $voce;
            })
            ->values();

        return new self($diario, $indice);
    }

    private static function gruppo(mixed $gruppo): ?string
    {
        return is_scalar($gruppo) ? (string) $gruppo : null;
    }
}
