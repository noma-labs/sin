<?php

declare(strict_types=1);

namespace App\Photo\DataTransferObjects;

use App\Photo\Models\Photo;
use DateTimeInterface;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Str;

/**
 * The details of the shot of a photo as the photo apps show them, each one only when the photo has it: the day with
 * the weekday and the time, the camera with the exposure (1/200 s · ISO 250), the aperture with the focal length (ƒ/2.8 · 21 mm) and the lens, and the
 * size of the image (12 MP · 4272 × 2856 · 4.8 MB).
 */
final readonly class DettagliScatto
{
    /**
     * @param  list<string>  $esposizione
     * @param  list<string>  $apertura
     * @param  list<string>  $immagine
     */
    public function __construct(
        public ?string $giorno,
        public ?string $ora,
        public ?string $fotocamera,
        public array $esposizione,
        public array $apertura,
        public ?string $obiettivo,
        public array $immagine,
    ) {}

    public static function daFoto(Photo $photo): self
    {
        [$giorno, $ora] = self::quando($photo->taken_at);

        return new self(
            $giorno,
            $ora,
            self::fotocamera($photo->camera_make, $photo->camera_model),
            array_values(array_filter([
                self::tempo($photo->exposure_time),
                $photo->iso ? 'ISO '.$photo->iso : null,
            ])),
            array_values(array_filter([
                $photo->f_number ? 'ƒ/'.self::numero($photo->f_number, 1) : null,
                $photo->focal_length ? self::numero($photo->focal_length, $photo->focal_length < 10 ? 1 : 0).' mm' : null,
            ])),
            $photo->lens_model,
            array_values(array_filter([
                $photo->image_width && $photo->image_height ? self::megapixel($photo->image_width * $photo->image_height) : null,
                $photo->image_width && $photo->image_height ? $photo->image_width.' × '.$photo->image_height : null,
                $photo->file_size ? self::peso($photo->file_size) : null,
            ])),
        );
    }

    /**
     * The day (27 apr 2025) and the weekday with the time (Dom, 11:22:02); the year alone for the photos with only the
     * year known, dated on the 1st of January at midnight, and the weekday alone for the ones without the time.
     *
     * @return array{0: string|null, 1: string|null}
     */
    private static function quando(?DateTimeInterface $scattata): array
    {
        if (! $scattata instanceof DateTimeInterface) {
            return [null, null];
        }

        $data = Date::instance($scattata);
        $mezzanotte = $data->format('H:i:s') === '00:00:00';
        if ($mezzanotte && $data->format('m-d') === '01-01') {
            return [$data->format('Y'), null];
        }

        return [
            $data->translatedFormat('j M Y'),
            Str::ucfirst($data->translatedFormat($mezzanotte ? 'l' : 'D, H:i:s')),
        ];
    }

    /**
     * The maker and the model, the model alone when it already starts with the maker (Canon Canon EOS 5D Mark III,
     * NIKON CORPORATION NIKON D750).
     */
    private static function fotocamera(?string $produttore, ?string $modello): ?string
    {
        if ($produttore === null || $modello === null) {
            return $modello ?? $produttore;
        }

        $marca = explode(' ', $produttore)[0];

        return mb_stripos($modello, $marca) === 0 ? $modello : $produttore.' '.$modello;
    }

    /**
     * The exposure time as the cameras show it: a fraction of a second (1/200 s) when it is one, otherwise the seconds.
     */
    private static function tempo(?float $secondi): ?string
    {
        if ($secondi === null || $secondi <= 0) {
            return null;
        }

        $frazione = 1 / $secondi;
        if ($secondi < 1 && abs($frazione - round($frazione)) < 0.1) {
            return '1/'.(int) round($frazione).' s';
        }

        return self::numero($secondi, 1).' s';
    }

    private static function megapixel(int $pixel): string
    {
        $megapixel = $pixel / 1_000_000;

        return self::numero($megapixel, $megapixel < 10 ? 1 : 0).' MP';
    }

    private static function peso(int $byte): string
    {
        return $byte >= 1_000_000
            ? self::numero($byte / 1_000_000, 1).' MB'
            : self::numero($byte / 1_000, 0).' KB';
    }

    /**
     * The number with at most these decimals, without the zeros at the end (2.80 → 2.8, 5.0 → 5).
     */
    private static function numero(float $numero, int $decimali): string
    {
        $testo = number_format($numero, $decimali, '.', '');

        return str_contains($testo, '.') ? mb_rtrim(mb_rtrim($testo, '0'), '.') : $testo;
    }
}
