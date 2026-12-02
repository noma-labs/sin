<?php

declare(strict_types=1);

namespace App\Nomadelfia\Persona\Controllers;

use App\Anagrafe\Persona\Actions\SalvaAvatarPersonaAction;
use App\Anagrafe\Persona\Models\Persona;
use App\Nomadelfia\PopolazioneNomadelfia\Models\PopolazioneNomadelfia;
use App\Photo\Actions\CodaAvatarAction;
use App\Photo\Actions\VoltiPersonaAction;
use App\Photo\DataTransferObjects\AnniPersona;
use App\Photo\DataTransferObjects\RiquadroVolto;
use DateTimeInterface;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Routing\Attributes\Controllers\Middleware;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Chooses the avatar of a persona from the photos of the archive: among their tagged faces, or drawing the box around
 * the persona on one of their photos. With coda=1 the page belongs to the queue of the persone without an avatar
 * (CodaAvatarAction): after the choice it shows the avatar of the same persona to check it, with the way to the next
 * persona. It needs the permission to modify the persona and to see the photos.
 */
#[Middleware('auth')]
#[Middleware('can:popolazione.persona.modifica')]
#[Middleware('can:photo.view')]
final class PersonAvatarVoltiController
{
    /**
     * The side of the thumbnail of a face in the page.
     */
    public const LATO_ANTEPRIMA = 160;

    /**
     * The side of the thumbnail of a photo without the tagged face, cut in a square.
     */
    public const LATO_ANTEPRIMA_FOTO = 240;

    /**
     * How many faces, and how many photos without a face, in a page.
     */
    public const PER_PAGINA = 24;

    /**
     * The faces of the persona and their photos without a face, each paginated on its own (volti, altre).
     */
    public function index(Request $request, string $id, VoltiPersonaAction $voltiPersona, CodaAvatarAction $coda): View
    {
        $persona = Persona::query()->findOrFail($id);
        $inCoda = $request->boolean('coda');

        $volti = $voltiPersona->execute($persona);
        $pagina = LengthAwarePaginator::resolveCurrentPage('volti');
        $voltiInPagina = new LengthAwarePaginator(
            array_slice($volti, ($pagina - 1) * self::PER_PAGINA, self::PER_PAGINA),
            count($volti),
            self::PER_PAGINA,
            $pagina,
            ['path' => $request->url(), 'pageName' => 'volti'],
        );

        // the years of the persona, to tell if a photo is of them without opening their profile
        $periodi = PopolazioneNomadelfia::query()
            ->where('persona_id', $persona->id)
            ->get(['data_entrata', 'data_uscita'])
            ->map(fn (PopolazioneNomadelfia $periodo): array => ['data_entrata' => $periodo->data_entrata, 'data_uscita' => $periodo->data_uscita])
            ->values()
            ->all();

        return view('nomadelfia.persone.avatar-volti', [
            'persona' => $persona,
            'anni' => AnniPersona::daDate($persona->data_nascita, $persona->data_decesso, $periodi),
            'volti' => $voltiInPagina->withQueryString(),
            'fotoSenzaVolto' => $voltiPersona->fotoSenzaVolto($persona, $volti)->paginate(self::PER_PAGINA, pageName: 'altre')->withQueryString(),
            'inCoda' => $inCoda,
            'prossima' => $inCoda ? $coda->prossima($persona) : null,
        ]);
    }

    /**
     * The thumbnail of a photo of the persona, cut in a square and kept on the media_previews disk, so the page does not
     * load the original photos.
     */
    public function anteprimaFoto(string $id, string $photo, VoltiPersonaAction $voltiPersona, SalvaAvatarPersonaAction $salvaAvatar): BinaryFileResponse
    {
        $persona = Persona::query()->findOrFail($id);
        $foto = $voltiPersona->foto($persona, (int) $photo);
        if ($foto === null) {
            abort(404);
        }

        $anteprime = Storage::disk('media_previews');
        $anteprima = "volti/foto-{$foto->id}.jpg";
        if (! $anteprime->exists($anteprima)) {
            $originali = Storage::disk('photos');
            if (! $originali->exists($foto->source_file)) {
                abort(404);
            }
            try {
                $anteprime->put($anteprima, $salvaAvatar->jpeg($originali->path($foto->source_file), self::LATO_ANTEPRIMA_FOTO));
            } catch (RuntimeException) {
                abort(404);
            }
        }

        return response()->file($anteprime->path($anteprima))->setPrivate()->setMaxAge(604800);
    }

    /**
     * The face cut from the original photo, kept on the media_previews disk so that each face is decoded only once.
     */
    public function show(string $id, string $photo, string $indice, VoltiPersonaAction $voltiPersona, SalvaAvatarPersonaAction $salvaAvatar): BinaryFileResponse
    {
        $persona = Persona::query()->findOrFail($id);
        $volto = $voltiPersona->volto($persona, (int) $photo, (int) $indice);
        if ($volto === null) {
            abort(404);
        }

        $anteprime = Storage::disk('media_previews');
        $anteprima = $volto->anteprima();
        if (! $anteprime->exists($anteprima)) {
            $originali = Storage::disk('photos');
            if (! $originali->exists($volto->sourceFile)) {
                abort(404);
            }
            try {
                $anteprime->put($anteprima, $salvaAvatar->jpeg($originali->path($volto->sourceFile), self::LATO_ANTEPRIMA, $volto->riquadro()));
            } catch (RuntimeException) {
                abort(404);
            }
        }

        return response()->file($anteprime->path($anteprima))->setPrivate()->setMaxAge(604800);
    }

    /**
     * Saves the chosen face as the avatar, cut from the original photo: only a face of the persona can be chosen.
     */
    public function store(Request $request, string $id, VoltiPersonaAction $voltiPersona, SalvaAvatarPersonaAction $salvaAvatar): RedirectResponse
    {
        $persona = Persona::query()->findOrFail($id);
        $dati = $request->validate([
            'photo_id' => ['required', 'integer'],
            'indice' => ['required', 'integer', 'min:0'],
        ]);

        $volto = $voltiPersona->volto($persona, (int) $dati['photo_id'], (int) $dati['indice']);
        if ($volto === null) {
            return back()->withErrors(['volto' => "Questo volto non è di {$persona->nome} {$persona->cognome}."]);
        }

        return $this->salva($request, $persona, $volto->sourceFile, $volto->riquadro(), $volto->photoId, $volto->data, $salvaAvatar, 'volto');
    }

    /**
     * The photo of the persona where to draw the box around them: around the face $indice of the photo when given,
     * otherwise, on the photo of their avatar, the square cut for it.
     */
    public function riquadro(Request $request, string $id, string $photo, VoltiPersonaAction $voltiPersona): View
    {
        $persona = Persona::query()->findOrFail($id);
        $foto = $voltiPersona->foto($persona, (int) $photo);
        if ($foto === null) {
            abort(404);
        }

        $iniziale = null;
        $volto = $request->filled('indice') ? $voltiPersona->volto($persona, $foto->id, $request->integer('indice')) : null;
        $larghezza = $foto->image_width ?? (int) ($foto->region_info->AppliedToDimensions['W'] ?? 0);
        $altezza = $foto->image_height ?? (int) ($foto->region_info->AppliedToDimensions['H'] ?? 0);
        if ($volto !== null && $larghezza > 0 && $altezza > 0) {
            $iniziale = $volto->riquadro()->normalizzato($larghezza, $altezza);
        } elseif ($volto === null && $persona->avatar?->photo_id === $foto->id) {
            $iniziale = $persona->avatar->riquadro;
        }

        return view('nomadelfia.persone.avatar-riquadro', [
            'persona' => $persona,
            'foto' => $foto,
            'iniziale' => $iniziale,
            'inCoda' => $request->boolean('coda'),
        ]);
    }

    /**
     * Saves the box drawn on a photo of the persona as the avatar. The box is normalized to the photo as the browser
     * shows it, rotated by its EXIF orientation, as SalvaAvatarPersonaAction cuts it.
     */
    public function storeRiquadro(Request $request, string $id, string $photo, VoltiPersonaAction $voltiPersona, SalvaAvatarPersonaAction $salvaAvatar): RedirectResponse
    {
        $persona = Persona::query()->findOrFail($id);
        $foto = $voltiPersona->foto($persona, (int) $photo);
        if ($foto === null) {
            abort(404);
        }

        $messaggio = 'Disegna il riquadro intorno alla persona.';
        $dati = $request->validate([
            'x' => ['required', 'numeric', 'min:0', 'max:1'],
            'y' => ['required', 'numeric', 'min:0', 'max:1'],
            'w' => ['required', 'numeric', 'gt:0', 'max:1'],
            'h' => ['required', 'numeric', 'gt:0', 'max:1'],
        ], [
            'required' => $messaggio,
            'numeric' => $messaggio,
            'min' => $messaggio,
            'max' => $messaggio,
            'gt' => $messaggio,
        ]);
        [$x, $y, $larghezza, $altezza] = [(float) $dati['x'], (float) $dati['y'], (float) $dati['w'], (float) $dati['h']];
        // a little tolerance for the rounding of the page
        if ($x + $larghezza > 1.001 || $y + $altezza > 1.001) {
            return back()->withErrors(['riquadro' => 'Il riquadro esce dalla foto.']);
        }

        return $this->salva($request, $persona, $foto->source_file, RiquadroVolto::disegnato($x, $y, $larghezza, $altezza), $foto->id, $foto->taken_at, $salvaAvatar, 'riquadro');
    }

    /**
     * Cuts the avatar from the original photo, then goes back to the profile or, in the queue, to the faces of the same
     * persona, to check the avatar before going on to the next one. The avatar keeps the photo it was cut from and when
     * that photo was taken, as the archive has it.
     *
     * @param  string  $campo  the field of the error when the photo can not be read
     */
    private function salva(Request $request, Persona $persona, string $sourceFile, RiquadroVolto $riquadro, int $photoId, ?DateTimeInterface $takenAt, SalvaAvatarPersonaAction $salvaAvatar, string $campo): RedirectResponse
    {
        $originali = Storage::disk('photos');
        try {
            if (! $originali->exists($sourceFile)) {
                throw new RuntimeException("Missing photo {$sourceFile}");
            }
            $salvaAvatar->execute($persona, $originali->path($sourceFile), $riquadro, $photoId, $takenAt === null ? null : Date::instance($takenAt));
        } catch (RuntimeException) {
            return back()->withErrors([$campo => 'La foto originale non si trova o non si può leggere.']);
        }

        $salvata = "Foto di {$persona->nome} {$persona->cognome} salvata.";
        if (! $request->boolean('coda')) {
            return to_route('nomadelfia.person.profile', $persona->id)->with('success', $salvata);
        }

        return to_route('nomadelfia.person.avatar.volti', ['id' => $persona->id, 'coda' => 1])
            ->with('success', "{$salvata} Controllala, poi passa alla prossima persona.");
    }
}
