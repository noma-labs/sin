<?php

declare(strict_types=1);

namespace App\Anagrafe\Persona\Actions;

use App\Anagrafe\Persona\Models\Persona;
use App\Photo\DataTransferObjects\RiquadroVolto;
use Carbon\CarbonInterface;
use Carbon\Exceptions\InvalidFormatException;
use GdImage;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * Saves a photo as the avatar of a persona: a square JPEG of the face on the media_previews disk, at persone/{id}.jpg,
 * with the photo of the archive it was cut from, the square cut from it and when the photo was taken (Avatar, one per
 * persona).
 */
final class SalvaAvatarPersonaAction
{
    /**
     * The side of the avatar in pixels; a smaller photo is not upscaled and keeps its short side.
     */
    public const LATO = 256;

    public const QUALITA_JPEG = 85;

    /**
     * @param  string  $percorsoFoto  the local path of the original photo
     * @param  RiquadroVolto|null  $riquadro  the square to cut (around a face or drawn on the photo), null to cut the largest square
     * @param  int|null  $photoId  the photo of the archive the avatar is cut from, null for a photo out of the archive
     * @param  CarbonInterface|null  $scattataIl  when the photo was taken; null to read it from the EXIF of the photo
     * @return string the path of the avatar on the media_previews disk
     *
     * @throws RuntimeException when the photo can not be read as an image
     */
    public function execute(Persona $persona, string $percorsoFoto, ?RiquadroVolto $riquadro = null, ?int $photoId = null, ?CarbonInterface $scattataIl = null): string
    {
        $exif = $this->exif($percorsoFoto);
        [$jpeg, $quadrato] = $this->ritagliaJpeg($percorsoFoto, $exif, self::LATO, $riquadro);

        $percorsoAvatar = "persone/{$persona->id}.jpg";
        Storage::disk('media_previews')->put($percorsoAvatar, $jpeg);

        $avatar = $persona->avatar()->firstOrNew();
        $avatar->fill([
            'avatar_path' => $percorsoAvatar,
            'photo_id' => $photoId,
            // the square as it was cut, to cut it again from the photo or to start from it when it is changed
            'riquadro' => $riquadro instanceof RiquadroVolto ? $quadrato : null,
            'scattata_il' => $scattataIl ?? $this->scattataIl($exif),
        ]);
        // saved again with the same photo nothing changes, but the time of the save must: it orders the avatars done
        $avatar->updated_at = Date::now();
        $avatar->save();
        $persona->setRelation('avatar', $avatar);

        return $percorsoAvatar;
    }

    /**
     * The photo rotated by its EXIF orientation and cut in a square, as a JPEG at most $latoMassimo wide: the square of
     * $riquadro, or the largest square of the photo.
     *
     * @throws RuntimeException when the photo can not be read as an image
     */
    public function jpeg(string $percorsoFoto, int $latoMassimo, ?RiquadroVolto $riquadro = null): string
    {
        return $this->ritaglio($percorsoFoto, $latoMassimo, $riquadro)[0];
    }

    /**
     * As jpeg(), with the square cut normalized to the rotated photo, as execute() saves it in the avatar.
     *
     * @return array{0: string, 1: array{x: float, y: float, w: float, h: float}}
     *
     * @throws RuntimeException when the photo can not be read as an image
     */
    public function ritaglio(string $percorsoFoto, int $latoMassimo, ?RiquadroVolto $riquadro = null): array
    {
        return $this->ritagliaJpeg($percorsoFoto, $this->exif($percorsoFoto), $latoMassimo, $riquadro);
    }

    /**
     * @param  array<string, mixed>  $exif  the EXIF of the photo
     * @return array{0: string, 1: array{x: float, y: float, w: float, h: float}} the JPEG and the square cut, normalized to the rotated photo
     *
     * @throws RuntimeException when the photo can not be read as an image
     */
    private function ritagliaJpeg(string $percorsoFoto, array $exif, int $latoMassimo, ?RiquadroVolto $riquadro): array
    {
        // a photo of a camera or a phone (12 MP and more) takes more than 100 MB once decoded, twice when rotated
        ini_set('memory_limit', '1024M');

        $contenuto = @file_get_contents($percorsoFoto);
        $foto = $contenuto === false ? false : @imagecreatefromstring($contenuto);
        if (! $foto instanceof GdImage) {
            throw new RuntimeException("La foto {$percorsoFoto} non è un'immagine valida");
        }

        [$avatar, $quadrato] = $this->ritaglia($this->raddrizza($foto, $exif), $latoMassimo, $riquadro);

        ob_start();
        imagejpeg($avatar, null, self::QUALITA_JPEG);

        return [(string) ob_get_clean(), $quadrato];
    }

    /**
     * The EXIF of the photo, empty without the exif extension or when the photo has none.
     *
     * @return array<string, mixed>
     */
    private function exif(string $percorsoFoto): array
    {
        if (! function_exists('exif_read_data')) {
            return [];
        }

        $exif = @exif_read_data($percorsoFoto);

        return is_array($exif) ? $exif : [];
    }

    /**
     * When the photo was taken, as the camera recorded it (DateTimeOriginal, or DateTimeDigitized for a scan): null
     * when missing or not a date, as the "0000:00:00 00:00:00" of some cameras.
     *
     * @param  array<string, mixed>  $exif
     */
    private function scattataIl(array $exif): ?CarbonInterface
    {
        foreach (['DateTimeOriginal', 'DateTimeDigitized'] as $campo) {
            $valore = $exif[$campo] ?? null;
            if (! is_string($valore)) {
                continue;
            }
            try {
                $data = Date::createFromFormat('Y:m:d H:i:s', mb_trim($valore));
            } catch (InvalidFormatException) {
                continue;
            }
            if ($data instanceof CarbonInterface && $data->year > 1800) {
                return $data;
            }
        }

        return null;
    }

    /**
     * Rotates the photo as the camera recorded it in the EXIF Orientation.
     *
     * @param  array<string, mixed>  $exif
     */
    private function raddrizza(GdImage $foto, array $exif): GdImage
    {
        $angolo = match ($exif['Orientation'] ?? 1) {
            3 => 180,
            6 => -90,
            8 => 90,
            default => 0,
        };
        if ($angolo === 0) {
            return $foto;
        }

        $ruotata = imagerotate($foto, $angolo, 0);

        return $ruotata instanceof GdImage ? $ruotata : $foto;
    }

    /**
     * Crops a square and scales it to $latoMassimo: the square of $riquadro, otherwise the largest square. On a portrait
     * the largest square sits at a quarter of the extra height from the top instead of the centre, so the head is not
     * cut; on a landscape it is centred.
     *
     * @return array{0: GdImage, 1: array{x: float, y: float, w: float, h: float}} the square scaled, and where it was in the photo normalized to its size
     */
    private function ritaglia(GdImage $foto, int $latoMassimo, ?RiquadroVolto $riquadro): array
    {
        $larghezza = imagesx($foto);
        $altezza = imagesy($foto);
        if (! $riquadro instanceof RiquadroVolto) {
            $lato = min($larghezza, $altezza);
            $x = intdiv($larghezza - $lato, 2);
            $y = intdiv($altezza - $lato, 4);
        } else {
            ['x' => $x, 'y' => $y, 'lato' => $lato] = $riquadro->inPixel($larghezza, $altezza);
        }
        $latoAvatar = max(1, min($latoMassimo, $lato));

        $avatar = imagecreatetruecolor($latoAvatar, $latoAvatar);
        imagecopyresampled($avatar, $foto, 0, 0, $x, $y, $latoAvatar, $latoAvatar, $lato, $lato);

        return [$avatar, ['x' => $x / $larghezza, 'y' => $y / $altezza, 'w' => $lato / $larghezza, 'h' => $lato / $altezza]];
    }
}
