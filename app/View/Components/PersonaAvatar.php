<?php

declare(strict_types=1);

namespace App\View\Components;

use App\Anagrafe\Persona\Models\Persona;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\Component;
use InvalidArgumentException;

/**
 * Shows the avatar of a persona: their photo when they have one, otherwise the initials on the color of the sesso.
 *
 * The persona can be a Persona model (its avatar relation) or any object exposing `id`, `nome`, `cognome`, `sesso`,
 * `avatar_path` and optionally `avatar_aggiornato_il` (a DTO or a raw query row joined with persone_avatar); without
 * an avatar, or for who cannot see the persone, the initials are shown. The avatar is decorative: the name is always
 * written next to it.
 */
final class PersonaAvatar extends Component
{
    /**
     * The sizes: xs 24px (autocomplete), sm 34px (cards, ricorrenze), md 56px (albero), lg 96px (header of the profile).
     */
    public const MISURE = ['xs', 'sm', 'md', 'lg'];

    public ?string $urlFoto;

    public string $iniziali;

    /**
     * m, f, or n when the sesso is missing: the color of the initials.
     */
    public string $sesso;

    public function __construct(public object $persona, public string $size = 'sm')
    {
        if (! in_array($size, self::MISURE, true)) {
            throw new InvalidArgumentException("The size of the avatar must be one of xs, sm, md, lg: `{$size}` given");
        }

        $this->urlFoto = self::urlFoto($persona);
        $this->iniziali = self::inizialiDi($persona);
        $this->sesso = match ($persona->sesso ?? null) {
            'M' => 'm',
            'F' => 'f',
            default => 'n',
        };
    }

    public function render(): View
    {
        return view('components.persona-avatar');
    }

    /**
     * The first letters of nome and cognome, or of the nominativo when both are missing.
     */
    private static function inizialiDi(object $persona): string
    {
        $iniziali = mb_substr(mb_trim((string) ($persona->nome ?? '')), 0, 1).mb_substr(mb_trim((string) ($persona->cognome ?? '')), 0, 1);
        if ($iniziali === '') {
            $iniziali = mb_substr(mb_trim((string) ($persona->nominativo ?? '')), 0, 1);
        }

        return mb_strtoupper($iniziali);
    }

    /**
     * The URL of the photo, served only to who can see the persone (PersonAvatarController): the others get the
     * initials, not an image the server refuses.
     */
    private static function urlFoto(object $persona): ?string
    {
        if (Gate::denies('popolazione.persona.visualizza')) {
            return null;
        }

        if ($persona instanceof Persona) {
            return $persona->avatarUrl();
        }

        if (empty($persona->avatar_path) || empty($persona->id)) {
            return null;
        }
        $aggiornato = empty($persona->avatar_aggiornato_il) ? false : strtotime((string) $persona->avatar_aggiornato_il);

        return route('nomadelfia.person.avatar', $aggiornato === false ? ['id' => $persona->id] : ['id' => $persona->id, 'v' => $aggiornato]);
    }
}
