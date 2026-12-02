<?php

declare(strict_types=1);

namespace App\Photo\DataTransferObjects;

use Illuminate\Support\Facades\Date;

/**
 * The years of a person to check a photo against without opening their profile: when they were born, died and lived
 * in Nomadelfia. A photo is checked by its year, since many photos are dated only by the year (on the 1st of January).
 */
final readonly class AnniPersona
{
    /**
     * @param  array<int, array{entrata: int, uscita: int|null}>|null  $periodi  the years in Nomadelfia from the first, null when not shown to who looks
     */
    public function __construct(
        public ?int $nascita,
        public ?int $decesso,
        public ?array $periodi,
    ) {}

    /**
     * @param  array<int, array{data_entrata: string, data_uscita: string|null}>|null  $periodi  the periods of the popolazione, null when not shown to who looks
     */
    public static function daDate(?string $nascita, ?string $decesso, ?array $periodi): self
    {
        return new self(
            $nascita ? Date::parse($nascita)->year : null,
            $decesso ? Date::parse($decesso)->year : null,
            $periodi === null ? null : collect($periodi)
                ->sortBy('data_entrata')
                ->map(fn (array $periodo): array => [
                    'entrata' => Date::parse($periodo['data_entrata'])->year,
                    'uscita' => $periodo['data_uscita'] ? Date::parse($periodo['data_uscita'])->year : null,
                ])
                ->values()
                ->all(),
        );
    }

    /**
     * The years of the life: 1958–2010, or n. 1958 while alive.
     */
    public function vita(): ?string
    {
        return match (true) {
            $this->nascita === null => $this->decesso === null ? null : '† '.$this->decesso,
            $this->decesso === null => 'n. '.$this->nascita,
            default => $this->nascita.'–'.$this->decesso,
        };
    }

    /**
     * The years in Nomadelfia, as 1962–1975, 1980–oggi: an open period of a dead person ends with the death.
     *
     * @return array<int, string>
     */
    public function inNomadelfia(): array
    {
        return collect($this->periodi ?? [])
            ->map(function (array $periodo): string {
                $fine = $periodo['uscita'] ?? $this->decesso;

                return match (true) {
                    $fine === null => $periodo['entrata'].'–oggi',
                    $fine === $periodo['entrata'] => (string) $periodo['entrata'],
                    default => $periodo['entrata'].'–'.$fine,
                };
            })
            ->all();
    }

    /**
     * Why the person cannot be in a photo of that year, or null when they can (or it cannot be told): before their birth,
     * after their death, or out of Nomadelfia that year (only when their periods are known).
     */
    public function avviso(?int $anno): ?string
    {
        return match (true) {
            $anno === null => null,
            $this->nascita !== null && $anno < $this->nascita => 'Foto prima della nascita',
            $this->decesso !== null && $anno > $this->decesso => 'Foto dopo il decesso',
            $this->periodi !== null && $this->periodi !== [] && ! $this->inNomadelfiaNel($anno) => 'Non in Nomadelfia nel '.$anno,
            default => null,
        };
    }

    private function inNomadelfiaNel(int $anno): bool
    {
        return collect($this->periodi ?? [])->contains(
            fn (array $periodo): bool => $periodo['entrata'] <= $anno && $anno <= ($periodo['uscita'] ?? $this->decesso ?? PHP_INT_MAX),
        );
    }
}
