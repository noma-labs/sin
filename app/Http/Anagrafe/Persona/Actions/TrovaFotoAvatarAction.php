<?php

declare(strict_types=1);

namespace App\Anagrafe\Persona\Actions;

use App\Anagrafe\Persona\Models\Avatar;
use App\Photo\Actions\VoltiPersonaAction;
use App\Photo\DataTransferObjects\Volto;
use GdImage;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * Finds the photo of the archive an avatar was cut from, for the avatars chosen among the tagged faces before the photo
 * was recorded. It compares the avatar with each face of the persona as the page of the faces cut it and kept it on the
 * media_previews disk (Volto::anteprima): a face chosen there was shown there, so it is kept. Only the face found is cut
 * again from the original, to be sure the face kept still is that one: decoding an original from the disk takes seconds,
 * so cutting every face of a persona tagged in hundreds of photos is only done when asked ($originali). A box drawn by
 * hand or an uploaded photo is not found.
 *
 * @phpstan-type Esito array{esito: string, volto: Volto|null, differenza: float|null, riquadro: array{x: float, y: float, w: float, h: float}|null, nota: string}
 */
final readonly class TrovaFotoAvatarAction
{
    /**
     * The mean difference of grey (out of 255) of the miniatures under which two faces are the same cut: the same cut
     * saved twice differs by less than 1, two photos of the same persona by tens.
     */
    public const SOGLIA = 1.5;

    public const TROVATA = 'trovata';

    /**
     * Found in more photos (the same photo twice in the archive), or the face kept does not match the original any more.
     */
    public const INCERTA = 'incerta';

    public const NON_TROVATA = 'non trovata';

    public const SENZA_FILE = 'file mancante';

    /**
     * The side of the grey miniatures compared: small enough to hide the different sizes and the JPEG compression.
     */
    private const LATO_IMPRONTA = 32;

    public function __construct(private VoltiPersonaAction $voltiPersona, private SalvaAvatarPersonaAction $salvaAvatar) {}

    /**
     * The avatars chosen in the app (they have the time of the save) whose photo is not recorded.
     *
     * @return Builder<Avatar>
     */
    public function daCercare(): Builder
    {
        $avatar = Avatar::query()->with('persona');
        $avatar->whereNotNull('updated_at')->whereNull('photo_id')->orderBy('persona_id');

        return $avatar;
    }

    /**
     * @param  bool  $originali  whether to cut again from the original the faces not kept by the page of the faces (slow)
     * @return Esito
     */
    public function cerca(Avatar $avatar, float $soglia = self::SOGLIA, bool $originali = false): array
    {
        $anteprime = Storage::disk('media_previews');
        $improntaAvatar = $anteprime->exists($avatar->avatar_path) ? $this->impronta((string) $anteprime->get($avatar->avatar_path)) : null;
        if ($improntaAvatar === null) {
            return $this->esito(self::SENZA_FILE, nota: "{$avatar->avatar_path} non si legge");
        }

        /** @var list<array{volto: Volto, differenza: float, riquadro: array{x: float, y: float, w: float, h: float}|null}> $candidati */
        $candidati = [];
        $nonInCache = 0;
        foreach ($this->voltiPersona->execute($avatar->persona) as $volto) {
            $riquadro = null;
            if ($anteprime->exists($volto->anteprima())) {
                $jpeg = (string) $anteprime->get($volto->anteprima());
            } elseif (! $originali) {
                $nonInCache++;

                continue;
            } else {
                $ritaglio = $this->ritaglia($volto);
                if ($ritaglio === null) {
                    continue;
                }
                [$jpeg, $riquadro] = $ritaglio;
            }
            $improntaVolto = $this->impronta($jpeg);
            if ($improntaVolto !== null) {
                $candidati[] = ['volto' => $volto, 'differenza' => $this->differenza($improntaAvatar, $improntaVolto), 'riquadro' => $riquadro];
            }
        }
        usort($candidati, fn (array $a, array $b): int => $a['differenza'] <=> $b['differenza']);

        $altriVolti = $nonInCache > 0 ? " ({$nonInCache} volti non in cache: --originali per tagliarli dalle foto)" : '';
        $migliore = $candidati[0] ?? null;
        if ($migliore === null) {
            return $this->esito(self::NON_TROVATA, nota: 'nessun volto da confrontare'.$altriVolti);
        }
        if ($migliore['differenza'] > $soglia) {
            return $this->esito(self::NON_TROVATA, $migliore['volto'], $migliore['differenza'], nota: 'disegnata a mano o caricata?'.$altriVolti);
        }
        foreach ($candidati as $candidato) {
            if ($candidato['volto']->photoId !== $migliore['volto']->photoId && $candidato['differenza'] <= $soglia) {
                return $this->esito(self::INCERTA, $migliore['volto'], $migliore['differenza'], nota: "uguale anche alla foto {$candidato['volto']->photoId}");
            }
        }

        $riquadro = $migliore['riquadro'];
        if ($riquadro === null) {
            $ritaglio = $this->ritaglia($migliore['volto']);
            $improntaOriginale = $ritaglio === null ? null : $this->impronta($ritaglio[0]);
            if ($ritaglio === null || $improntaOriginale === null) {
                return $this->esito(self::INCERTA, $migliore['volto'], $migliore['differenza'], nota: 'la foto originale non si legge');
            }
            if ($this->differenza($improntaAvatar, $improntaOriginale) > $soglia) {
                return $this->esito(self::INCERTA, $migliore['volto'], $migliore['differenza'], nota: 'il volto in cache non corrisponde più alla foto originale');
            }
            $riquadro = $ritaglio[1];
        }

        return $this->esito(self::TROVATA, $migliore['volto'], $migliore['differenza'], $riquadro);
    }

    /**
     * Records the photo found in the avatar, with the square cut and when the photo was taken, keeping the time of the
     * save that orders the avatars done. The avatar itself is not touched.
     *
     * @param  Esito  $esito
     * @return bool false when the photo was not found for sure
     */
    public function salva(Avatar $avatar, array $esito): bool
    {
        if ($esito['esito'] !== self::TROVATA || ! $esito['volto'] instanceof Volto || $esito['riquadro'] === null) {
            return false;
        }

        $avatar->fill([
            'photo_id' => $esito['volto']->photoId,
            'riquadro' => $esito['riquadro'],
            'scattata_il' => $esito['volto']->data === null ? null : Date::instance($esito['volto']->data),
        ]);
        Avatar::withoutTimestamps(fn (): bool => $avatar->save());

        return true;
    }

    /**
     * @param  array{x: float, y: float, w: float, h: float}|null  $riquadro
     * @return Esito
     */
    private function esito(string $esito, ?Volto $volto = null, ?float $differenza = null, ?array $riquadro = null, string $nota = ''): array
    {
        return ['esito' => $esito, 'volto' => $volto, 'differenza' => $differenza, 'riquadro' => $riquadro, 'nota' => $nota];
    }

    /**
     * The face cut again from the original photo as the avatar was, with the square cut; null when the original is
     * missing or can not be read.
     *
     * @return array{0: string, 1: array{x: float, y: float, w: float, h: float}}|null
     */
    private function ritaglia(Volto $volto): ?array
    {
        $originali = Storage::disk('photos');
        if (! $originali->exists($volto->sourceFile)) {
            return null;
        }

        try {
            return $this->salvaAvatar->ritaglio($originali->path($volto->sourceFile), SalvaAvatarPersonaAction::LATO, $volto->riquadro());
        } catch (RuntimeException) {
            return null;
        }
    }

    /**
     * The grey of each pixel of the image shrunk to LATO_IMPRONTA, null when it is not an image.
     *
     * @return list<int>|null
     */
    private function impronta(string $jpeg): ?array
    {
        $immagine = @imagecreatefromstring($jpeg);
        if (! $immagine instanceof GdImage) {
            return null;
        }

        $miniatura = imagecreatetruecolor(self::LATO_IMPRONTA, self::LATO_IMPRONTA);
        imagecopyresampled($miniatura, $immagine, 0, 0, 0, 0, self::LATO_IMPRONTA, self::LATO_IMPRONTA, imagesx($immagine), imagesy($immagine));
        $grigi = [];
        for ($y = 0; $y < self::LATO_IMPRONTA; $y++) {
            for ($x = 0; $x < self::LATO_IMPRONTA; $x++) {
                $colore = imagecolorat($miniatura, $x, $y);
                $grigi[] = intdiv(299 * (($colore >> 16) & 0xFF) + 587 * (($colore >> 8) & 0xFF) + 114 * ($colore & 0xFF), 1000);
            }
        }

        return $grigi;
    }

    /**
     * The mean difference of grey between two miniatures, from 0 (the same) to 255.
     *
     * @param  list<int>  $a
     * @param  list<int>  $b
     */
    private function differenza(array $a, array $b): float
    {
        $somma = 0;
        foreach ($a as $pixel => $grigio) {
            $somma += abs($grigio - $b[$pixel]);
        }

        return $somma / count($a);
    }
}
