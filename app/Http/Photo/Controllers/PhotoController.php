<?php

declare(strict_types=1);

namespace App\Photo\Controllers;

use App\Anagrafe\Persona\Models\Persona;
use App\Photo\DataTransferObjects\AnniPersona;
use App\Photo\DataTransferObjects\DettagliScatto;
use App\Photo\DataTransferObjects\Timeline;
use App\Photo\Models\Album;
use App\Photo\Models\DbfAll;
use App\Photo\Models\Photo;
use App\Photo\Models\RegionInfoRegion;
use Carbon\CarbonInterface;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use stdClass;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpKernel\Exception\HttpException;

final class PhotoController
{
    /**
     * The photos of a page of the timeline: many, since a page is scrolled and not looked at photo by photo.
     */
    /**
     * The filters of the photos by the camera, the lens, the day they were taken and their keyword: the parameter and
     * its label.
     */
    private const FILTRI_FOTO = [
        'camera_make' => 'Produttore',
        'camera_model' => 'Modello',
        'lens_model' => 'Obiettivo',
        'giorno' => 'Giorno',
        'keyword' => 'Parola chiave',
    ];

    /** The filters of the photos that are columns of the table: the others need their own condition. */
    private const COLONNE_FOTOCAMERA = ['camera_make', 'camera_model', 'lens_model'];

    public function index(Request $request): View
    {
        $filterYear = $request->string('year');
        $filterPersonName = $request->string('name');
        $persona = $request->filled('persona') ? Persona::query()->findOrFail($request->integer('persona')) : null;
        $filtri = $this->filtriFoto($request);

        // the photos start from the newest, the undated last
        $q = $this->fotoDelSoggetto($persona, $filterPersonName->toString(), $filtri)
            ->orderByRaw('ISNULL(taken_at), taken_at DESC')
            ->orderBy('id', 'desc');

        if (! $filterYear->isEmpty()) {
            $q->whereRaw('YEAR(taken_at)= ?', [$filterYear]);
        }

        $years = $this->fotoDelSoggetto($persona, $filterPersonName->toString(), $filtri)
            ->toBase()
            ->selectRaw('YEAR(taken_at) as year, count(*) as `count` ')
            ->groupByRaw('YEAR(taken_at)')
            ->orderByRaw('YEAR(taken_at)')
            ->get();

        // filtered by a year, the timeline has only that year: its pages start from it
        $anniTimeline = $filterYear->isEmpty() ? $years : $years->where('year', $filterYear->toInteger())->values();

        return $this->timeline($q->paginate(Timeline::FOTO_PER_PAGINA)->withQueryString(), $anniTimeline, $persona, $filterPersonName->toString(), $filtri);
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $request->validate([
            'taken_at' => ['nullable', 'date'],
            'description' => ['nullable', 'string'],
            'location' => ['nullable', 'string'],
        ]);

        $photo = Photo::query()->findOrFail($id);

        if ($request->filled('taken_at')) {
            $photo->taken_at = Date::parse($request->string('taken_at')->toString());
        }

        if ($request->filled('description')) {
            $photo->description = $request->input('description');
        }

        if ($request->filled('location')) {
            $photo->location = $request->input('location');
        }

        $photo->save();

        return back()->with('success', 'Foto aggiornata correttamente');
    }

    public function show(Request $request, int $id): View
    {
        $photo = Photo::query()->with('strip')->findOrFail($id);
        $persona = $request->filled('persona') ? Persona::query()->findOrFail($request->integer('persona')) : null;
        $nome = $request->string('name')->toString();
        $filtri = $this->filtriFoto($request);
        $album = $request->filled('album') ? Album::query()->findOrFail($request->integer('album')) : null;
        $striscia = $request->filled('striscia') ? DbfAll::query()->findOrFail($request->integer('striscia')) : null;

        if (! Storage::disk('photos')->exists($photo->source_file)) {
            abort(404, 'File not found.');
        }

        // the avatar of a persona is served only to who can see the persone: the others see the initials
        $people = DB::connection('db_foto')
            ->table('photos_people')
            ->select('p.id', 'p.nome', 'p.cognome', 'p.sesso', 'p.data_nascita', 'p.data_decesso', 'photos_people.persona_nome', 'photos_people.persona_nome as nominativo')
            ->leftJoin('db_nomadelfia.persone as p', 'p.id', '=', 'photos_people.persona_id')
            ->when(
                Gate::allows('popolazione.persona.visualizza'),
                fn (Builder $query): Builder => $query
                    ->leftJoin('db_nomadelfia.persone_avatar as pa', 'pa.persona_id', '=', 'p.id')
                    ->addSelect('pa.avatar_path', 'pa.updated_at as avatar_aggiornato_il'),
            )
            ->where('photos_people.photo_id', '=', $photo->id)
            ->orderby('photos_people.persona_nome')
            ->get();

        // each name of the photo gets a number, to join the person of the list to their face on the photo
        $numeriVolto = $people->map(fn (object $person): string => mb_strtolower((string) $person->persona_nome))->unique()->values()->flip();
        // the years of birth and death of each persona, to ring who cannot be in the photo: not their periods in
        // Nomadelfia, as out of it they can be in a photo taken outside
        $people->each(function (object $person) use ($numeriVolto): void {
            $person->volto = $numeriVolto[mb_strtolower((string) $person->persona_nome)];
            $person->anni = $person->id === null ? null : AnniPersona::daDate($person->data_nascita, $person->data_decesso, null);
        });
        // the faces without a name too, drawn with a question mark, to know who is still to be named in Lightroom
        $volti = collect($photo->region_info->RegionList ?? [])
            ->filter(fn (RegionInfoRegion $region): bool => $region->Area !== [] && ($region->Name !== '' || $region->eUnVolto()))
            ->map(fn (RegionInfoRegion $region): array => [
                'nome' => $region->Name !== '' ? $region->Name : null,
                'numero' => $numeriVolto[mb_strtolower($region->Name)] ?? null,
                'riquadro' => $region->riquadro(),
            ])
            ->values();

        $navigazione = $this->navigazione($photo, $persona, $nome, $filtri, $album, $striscia);
        // all the albums for the dialog that adds the photo to them, the last changed first, as in the photo apps
        $tuttiAlbum = Album::withCover()
            ->withCount('photos')
            ->withExists(['photos as contiene_foto' => fn (EloquentBuilder $query): EloquentBuilder => $query->whereKey($photo->id)])
            ->latest('updated_at')
            ->get();

        return view('photo.show', [
            'photo' => $photo,
            'stripe' => $photo->strip,
            'albums' => $tuttiAlbum->where('contiene_foto', true)->sortBy('title', SORT_NATURAL | SORT_FLAG_CASE)->values(),
            'tuttiAlbum' => $tuttiAlbum,
            'scatto' => DettagliScatto::daFoto($photo),
            'filtraPer' => $this->filtraPer($photo, [...match (true) {
                $persona instanceof Persona => ['persona' => $persona->id],
                $nome !== '' => ['name' => $nome],
                default => [],
            }, ...$filtri]),
            'people' => $people,
            'volti' => $volti,
            'navigazione' => $navigazione,
            'indietro' => $this->indietro($navigazione),
        ]);
    }

    public function preview(Request $request, int $id): Response|BinaryFileResponse
    {
        $drawFaces = $request->boolean('draw_faces', false);
        $highlightFace = $request->string('highlight_face')->trim();

        $photo = Photo::query()->findOrFail($id);

        $filePath = Storage::disk('photos')->path($photo->source_file);

        if (! $drawFaces) {
            return response()->file($filePath, ['Cache-Control' => 'private, max-age=604800']);
        }

        $fileContent = Storage::disk('photos')->get($photo->source_file);
        $mimeType = mime_content_type($filePath);

        if ($photo->region_info) {
            $regionInfo = $photo->region_info;
            $image = imagecreatefromjpeg($filePath);
            if (! $image) {
                exit('Failed to load image.');
            }

            $imageWidth = imagesx($image);
            $imageHeight = imagesy($image);

            $white = imagecolorallocate($image, 255, 255, 255);
            $red = imagecolorallocate($image, 255, 0, 0);

            foreach ($regionInfo->RegionList as $region) {
                $area = $region->Area;
                // Convert normalized values to pixel dimensions
                $centerX = $area['X'] * $imageWidth;
                $centerY = $area['Y'] * $imageHeight;
                $width = $area['W'] * $imageWidth;
                $height = $area['H'] * $imageHeight;
                // Calculate top-left and bottom-right corners
                $x1 = (int) ($centerX - $width / 2);
                $y1 = (int) ($centerY - $height / 2);
                $x2 = (int) ($centerX + $width / 2);
                $y2 = (int) ($centerY + $height / 2);

                // Determine color: red for highlighted person, white for others
                $isHighlighted = ! $highlightFace->isEmpty() && isset($region->Name) &&
                    mb_strtolower($region->Name) === mb_strtolower($highlightFace->toString());
                $color = $isHighlighted ? $red : $white;

                // Draw 3 rectangles to simulate a 3px thick border
                for ($i = 0; $i < 5; $i++) {
                    imagerectangle($image, $x1 - $i, $y1 - $i, $x2 + $i, $y2 + $i, $color);
                }

                // a face without a name gets a question mark, as in the viewer
                if ($region->Name !== '' || $region->eUnVolto()) {
                    $name = $region->Name !== '' ? $region->Name : '?';
                    $font = 5; // Built-in font size
                    $textWidth = imagefontwidth($font) * mb_strlen($name);
                    $textHeight = imagefontheight($font);
                    $textX = (int) max(0, $x1 + ($width - $textWidth) / 2);
                    $textY = (int) max(0, $y1 - $textHeight - 4); // 4px padding
                    imagestring($image, $font, $textX, $textY, $name, $color);
                }
            }

            ob_start();
            imagejpeg($image);
            $imageData = ob_get_clean();

            imagedestroy($image);

            return response()->make($imageData, 200)->header('Content-Type', $mimeType);
        }

        return response()->make($fileContent, 200)->header('Content-Type', $mimeType);

    }

    public function download(int $id): BinaryFileResponse
    {
        $photo = Photo::query()->findOrFail($id);

        if (! Storage::disk('photos')->exists($photo->source_file)) {
            abort(404, 'File not found.');
        }

        $filePath = Storage::disk('photos')->path($photo->source_file);

        return response()->download($filePath, $photo->file_name);

    }

    /**
     * The photos of a persona (the people recognised as them and their name in the file ALFA), or with a face of that
     * name, or of an album, or the fotogrammi of a striscia, or all the photos when none is given.
     *
     * @param  array<string, string>  $filtri  the filters by the camera, the lens, the day and the keyword, by parameter
     * @return EloquentBuilder<Photo>
     */
    private function fotoDelSoggetto(?Persona $persona, string $nome, array $filtri = [], ?Album $album = null, ?DbfAll $striscia = null): EloquentBuilder
    {
        $query = Photo::query();
        if ($album instanceof Album) {
            $query->whereIn('id', Photo::idsOfAlbum($album->id));
        }
        if ($striscia instanceof DbfAll) {
            $query->where('dbf_id', $striscia->id);
        }
        $colonne = array_intersect_key($filtri, array_flip(self::COLONNE_FOTOCAMERA));
        if ($colonne !== []) {
            $query->where($colonne);
        }
        if (isset($filtri['giorno'])) {
            $query->whereDate('taken_at', $filtri['giorno']);
        }
        if (isset($filtri['keyword'])) {
            $query->whereIn('id', DB::connection('db_foto')->table('photos_keywords')->select('photo_id')->where('keyword', $filtri['keyword']));
        }
        if ($nome !== '') {
            $query->whereIn('id', Photo::idsOfNomeDelVolto($nome));
        }
        if ($persona instanceof Persona) {
            $query->whereIn('id', Photo::idsOfPersona($persona->id, $persona->nomeNelleFoto()));
        }

        return $query;
    }

    /**
     * The photo before and the one after among the photos of the person, or of the album, or among all the photos, in
     * the order of their timeline (from the newest, the undated last, the highest id first when taken at the same time),
     * or among the fotogrammi of a striscia in their order (the name of the file), and where the photo is among them;
     * null when the photo is not one of them.
     *
     * @param  array<string, string>  $filtri  the filters by the camera, the lens, the day and the keyword, by parameter
     * @return array{titolo: string, precedente: int|null, successiva: int|null, posizione: int, totale: int, contesto: array<string, int|string>, timeline: string}|null
     */
    private function navigazione(Photo $photo, ?Persona $persona, string $nome, array $filtri, ?Album $album = null, ?DbfAll $striscia = null): ?array
    {
        $foto = $this->fotoDelSoggetto($persona, $nome, $filtri, $album, $striscia);
        if (! $foto->clone()->whereKey($photo->id)->exists()) {
            return null;
        }

        if ($striscia instanceof DbfAll) {
            return $this->navigazioneNellaStriscia($photo, $foto, $striscia);
        }

        $scattata = $photo->getRawOriginal('taken_at');
        $prima = $foto->clone()->where(function (EloquentBuilder $query) use ($scattata, $photo): void {
            if ($scattata === null) {
                $query->whereNotNull('taken_at')->orWhere('id', '>', $photo->id);

                return;
            }
            $query->where('taken_at', '>', $scattata)
                ->orWhere(fn (EloquentBuilder $query) => $query->where('taken_at', $scattata)->where('id', '>', $photo->id));
        });
        $dopo = $foto->clone()->where(function (EloquentBuilder $query) use ($scattata, $photo): void {
            if ($scattata === null) {
                $query->whereNull('taken_at')->where('id', '<', $photo->id);

                return;
            }
            $query->where('taken_at', '<', $scattata)
                ->orWhere(fn (EloquentBuilder $query) => $query->where('taken_at', $scattata)->where('id', '<', $photo->id))
                ->orWhereNull('taken_at');
        });

        $posizione = $prima->clone()->count() + 1;
        $contesto = [...match (true) {
            $album instanceof Album => ['album' => $album->id],
            $persona instanceof Persona => ['persona' => $persona->id],
            $nome !== '' => ['name' => $nome],
            default => [],
        }, ...$filtri];
        $pagina = intdiv($posizione - 1, Timeline::FOTO_PER_PAGINA) + 1;
        $paginaTimeline = $pagina > 1 ? ['page' => $pagina] : [];

        return [
            'titolo' => match (true) {
                $album instanceof Album => 'Album '.$album->title,
                $persona instanceof Persona => 'Foto di '.Str::title($persona->nome).' '.Str::title($persona->cognome),
                $nome !== '' => 'Foto di '.$nome,
                default => 'Tutte le foto',
            },
            'precedente' => $this->idOppureNull($prima->orderByRaw('ISNULL(taken_at) DESC, taken_at')->orderBy('id')->value('id')),
            'successiva' => $this->idOppureNull($dopo->orderByRaw('ISNULL(taken_at), taken_at DESC')->orderByDesc('id')->value('id')),
            'posizione' => $posizione,
            'totale' => $foto->clone()->count(),
            'contesto' => $contesto,
            'timeline' => ($album instanceof Album
                ? route('photos.albums.show', [$album, ...$paginaTimeline])
                : route('photos.index', [...$contesto, ...$paginaTimeline])).'#foto-'.$photo->id,
        ];
    }

    /**
     * The fotogramma before and the one after among the fotogrammi of the striscia, in their order: the name of the
     * file, then the id.
     *
     * @param  EloquentBuilder<Photo>  $foto  the fotogrammi of the striscia
     * @return array{titolo: string, precedente: int|null, successiva: int|null, posizione: int, totale: int, contesto: array<string, int|string>, timeline: string}
     */
    private function navigazioneNellaStriscia(Photo $photo, EloquentBuilder $foto, DbfAll $striscia): array
    {
        $prima = $foto->clone()->where(fn (EloquentBuilder $query) => $query
            ->where('file_name', '<', $photo->file_name)
            ->orWhere(fn (EloquentBuilder $query) => $query->where('file_name', $photo->file_name)->where('id', '<', $photo->id)));
        $dopo = $foto->clone()->where(fn (EloquentBuilder $query) => $query
            ->where('file_name', '>', $photo->file_name)
            ->orWhere(fn (EloquentBuilder $query) => $query->where('file_name', $photo->file_name)->where('id', '>', $photo->id)));

        return [
            'titolo' => $striscia->titoloStriscia(),
            'precedente' => $this->idOppureNull($prima->clone()->orderByDesc('file_name')->orderByDesc('id')->value('id')),
            'successiva' => $this->idOppureNull($dopo->orderBy('file_name')->orderBy('id')->value('id')),
            'posizione' => $prima->count() + 1,
            'totale' => $foto->clone()->count(),
            'contesto' => ['striscia' => $striscia->id],
            'timeline' => route('photos.stripes.show', $striscia->id).'#foto-'.$photo->id,
        ];
    }

    /**
     * The filters by the camera, the lens, the day and the keyword chosen in the request, by parameter, without the
     * empty ones and the day that is not a date (Y-m-d).
     *
     * @return array<string, string>
     */
    private function filtriFoto(Request $request): array
    {
        return collect(self::FILTRI_FOTO)
            ->keys()
            ->mapWithKeys(fn (string $filtro): array => [$filtro => $request->string($filtro)->trim()->toString()])
            ->filter(fn (string $valore, string $filtro): bool => $valore !== '' && ($filtro !== 'giorno' || $this->eUnGiorno($valore)))
            ->all();
    }

    private function eUnGiorno(string $valore): bool
    {
        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $valore, $parti) !== 1) {
            return false;
        }

        return checkdate((int) $parti[2], (int) $parti[3], (int) $parti[1]);
    }

    /**
     * The timeline of the photos the photo is opened from with one more filter: of the day of the photo (the year for
     * the photos dated only by the year), of its camera and of its lens; null when the photo has not that detail.
     *
     * @param  array<string, int|string>  $contesto  the person and the filters the photo is opened with
     * @return array{giorno: string|null, fotocamera: string|null, obiettivo: string|null}
     */
    private function filtraPer(Photo $photo, array $contesto): array
    {
        $timeline = fn (array $filtro): string => route('photos.index', [...$contesto, ...$filtro]).'#foto-'.$photo->id;
        $scattata = $photo->taken_at === null ? null : Date::instance($photo->taken_at);

        return [
            'giorno' => match (true) {
                ! $scattata instanceof CarbonInterface => null,
                $scattata->format('m-d H:i:s') === '01-01 00:00:00' => $timeline(['year' => $scattata->format('Y')]),
                default => $timeline(['giorno' => $scattata->format('Y-m-d')]),
            },
            'fotocamera' => $photo->camera_make === null && $photo->camera_model === null
                ? null
                : $timeline(array_filter(['camera_make' => $photo->camera_make, 'camera_model' => $photo->camera_model], is_string(...))),
            'obiettivo' => $photo->lens_model === null ? null : $timeline(['lens_model' => $photo->lens_model]),
        ];
    }

    /**
     * The makers, the models and the lenses of the photos with how many photos each, for the filters: a model knows
     * its maker and a lens the cameras it was used with, so the filters show only the models of the chosen maker
     * and the lenses of the chosen camera.
     *
     * @return array{produttori: list<array{valore: string, foto: int}>, modelli: list<array{valore: string, produttore: string, foto: int}>, obiettivi: list<array{valore: string, fotocamere: list<array{0: string, 1: string}>, foto: int}>}
     */
    private function opzioniFotocamera(): array
    {
        $righe = Photo::query()->toBase()
            ->selectRaw('camera_make, camera_model, lens_model, count(*) as foto')
            ->where(fn (Builder $query): Builder => $query->whereNotNull('camera_make')->orWhereNotNull('camera_model')->orWhereNotNull('lens_model'))
            ->groupBy('camera_make', 'camera_model', 'lens_model')
            ->get();

        $produttori = [];
        $modelli = [];
        $obiettivi = [];
        foreach ($righe as $riga) {
            $produttore = is_string($riga->camera_make) ? $riga->camera_make : '';
            $modello = is_string($riga->camera_model) ? $riga->camera_model : '';
            $obiettivo = is_string($riga->lens_model) ? $riga->lens_model : '';
            $foto = is_numeric($riga->foto) ? (int) $riga->foto : 0;

            if ($produttore !== '') {
                $produttori[$produttore] = ['valore' => $produttore, 'foto' => ($produttori[$produttore]['foto'] ?? 0) + $foto];
            }
            if ($modello !== '') {
                $filtri = $produttore."\0".$modello;
                $modelli[$filtri] = ['valore' => $modello, 'produttore' => $produttore, 'foto' => ($modelli[$filtri]['foto'] ?? 0) + $foto];
            }
            if ($obiettivo !== '') {
                $obiettivi[$obiettivo] ??= ['valore' => $obiettivo, 'fotocamere' => [], 'foto' => 0];
                $obiettivi[$obiettivo]['fotocamere'][$produttore."\0".$modello] = [$produttore, $modello];
                $obiettivi[$obiettivo]['foto'] += $foto;
            }
        }

        $perNome = fn (array $prima, array $dopo): int => strnatcasecmp($prima['valore'], $dopo['valore']);
        usort($produttori, $perNome);
        usort($modelli, $perNome);
        usort($obiettivi, $perNome);

        return [
            'produttori' => $produttori,
            'modelli' => $modelli,
            'obiettivi' => array_map(fn (array $obiettivo): array => [...$obiettivo, 'fotocamere' => array_values($obiettivo['fotocamere'])], $obiettivi),
        ];
    }

    /**
     * Where the photo goes back to: the page of this site it was opened from (a folder, the faces), or the timeline, the
     * album or the striscia it is among, at the photo, when it was opened from them or from another photo with the arrows.
     *
     * @param  array{titolo: string, timeline: string}|null  $navigazione
     * @return array{url: string, titolo: string}
     */
    private function indietro(?array $navigazione): array
    {
        // without a page before, the fallback is the timeline, as from the timeline
        $precedente = url()->previous(route('photos.index'));
        if (Str::startsWith($precedente, url('/').'/') && ! in_array($this->nomeDellaPagina($precedente), [null, 'photos.index', 'photos.show', 'photos.albums.show', 'photos.stripes.show'], true)) {
            return ['url' => $precedente, 'titolo' => 'Indietro'];
        }

        return $navigazione === null
            ? ['url' => route('photos.index'), 'titolo' => 'Tutte le foto']
            : ['url' => $navigazione['timeline'], 'titolo' => $navigazione['titolo']];
    }

    private function nomeDellaPagina(string $url): ?string
    {
        try {
            return Route::getRoutes()->match(Request::create($url))->getName();
        } catch (HttpException) {
            return null;
        }
    }

    private function idOppureNull(mixed $id): ?int
    {
        return is_numeric($id) ? (int) $id : null;
    }

    /**
     * The photos, of a person or all of them, as a timeline (see Timeline).
     *
     * @param  LengthAwarePaginator<int, Photo>  $photos
     * @param  Collection<int, stdClass>  $years  the count of the photos of each year (`year` null for the undated ones)
     * @param  array<string, string>  $filtri  the filters by the camera, the lens, the day and the keyword, by parameter
     */
    private function timeline(LengthAwarePaginator $photos, Collection $years, ?Persona $persona, string $nome, array $filtri): View
    {
        $timeline = Timeline::daFoto($photos, $years);

        // the avatar of a persona is shown only to who can see the persone: the others see the initials
        $soggetto = $persona instanceof Persona && Gate::allows('popolazione.persona.visualizza')
            ? $persona
            : (object) [
                'id' => $persona?->id,
                'nome' => $persona?->nome,
                'cognome' => $persona?->cognome,
                'sesso' => $persona?->sesso,
                'nominativo' => $nome,
                'avatar_path' => null,
            ];

        return view('photo.timeline', [
            'photos' => $photos,
            'giorni' => $timeline->giorni,
            'anni' => $timeline->anni,
            'persona' => $persona,
            'soggetto' => $soggetto,
            'nome' => $persona instanceof Persona ? Str::title($persona->nome).' '.Str::title($persona->cognome) : $nome,
            'contesto' => [...match (true) {
                $persona instanceof Persona => ['persona' => $persona->id],
                $nome !== '' => ['name' => $nome],
                default => [],
            }, ...$filtri],
            'filtri' => $filtri,
            'etichetteFiltri' => self::FILTRI_FOTO,
            'opzioniFotocamera' => $this->opzioniFotocamera(),
            'paroleChiave' => $this->paroleChiave(),
            'anniPersona' => $persona instanceof Persona
                ? AnniPersona::daDate($persona->data_nascita, $persona->data_decesso, $this->periodiInNomadelfia(collect([$persona->id]))?->get($persona->id, []))
                : null,
        ]);
    }

    /**
     * The keywords of the photos with how many photos each, for their filter: the most used first, then in alphabetical
     * order.
     *
     * @return list<array{valore: string, foto: int}>
     */
    private function paroleChiave(): array
    {
        return array_values(DB::connection('db_foto')
            ->table('photos_keywords')
            ->selectRaw('keyword, count(*) as foto')
            ->groupBy('keyword')
            ->orderByDesc('foto')
            ->orderBy('keyword')
            ->get()
            ->map(fn (stdClass $riga): array => ['valore' => (string) $riga->keyword, 'foto' => (int) $riga->foto])
            ->all());
    }

    /**
     * The periods in Nomadelfia of the persone, by persona: only to who can see the persone, null to the others.
     *
     * @param  Collection<int, int>  $ids
     * @return Collection<array-key, array<int, array{data_entrata: string, data_uscita: string|null}>>|null
     */
    private function periodiInNomadelfia(Collection $ids): ?Collection
    {
        if (! Gate::allows('popolazione.persona.visualizza')) {
            return null;
        }

        return DB::connection('db_nomadelfia')
            ->table('popolazione')
            ->select('persona_id', 'data_entrata', 'data_uscita')
            ->whereIn('persona_id', $ids)
            ->get()
            ->groupBy('persona_id')
            ->map(fn (Collection $periodi): array => $periodi
                ->map(fn (stdClass $periodo): array => ['data_entrata' => (string) $periodo->data_entrata, 'data_uscita' => $periodo->data_uscita === null ? null : (string) $periodo->data_uscita])
                ->values()
                ->all());
    }
}
