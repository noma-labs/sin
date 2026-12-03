<?php

declare(strict_types=1);

namespace App\Photo\Controllers;

use App\Anagrafe\Persona\Models\Persona;
use App\Photo\DataTransferObjects\AnniPersona;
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
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use stdClass;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

final class PhotoController
{
    /**
     * The photos of a page of the timeline of a person: many, since a page is scrolled and not looked at photo by photo.
     */
    private const FOTO_PER_PAGINA_TIMELINE = 200;

    public function index(Request $request): View
    {
        $filterYear = $request->string('year');
        $filterPersonName = $request->string('name');
        $persona = $request->filled('persona') ? Persona::query()->findOrFail($request->integer('persona')) : null;
        $isTimeline = $persona instanceof Persona || ! $filterPersonName->isEmpty();

        // the timeline of a person starts from the newest photo, all the photos from the oldest: the undated last in both
        $q = $this->fotoDelSoggetto($persona, $filterPersonName->toString())
            ->orderByRaw($isTimeline ? 'ISNULL(taken_at), taken_at DESC' : 'ISNULL(taken_at), taken_at')
            ->orderBy('id', $isTimeline ? 'desc' : 'asc');

        if (! $filterYear->isEmpty()) {
            $q->whereRaw('YEAR(taken_at)= ?', [$filterYear]);
        }

        $years = $this->fotoDelSoggetto($persona, $filterPersonName->toString())
            ->toBase()
            ->selectRaw('YEAR(taken_at) as year, count(*) as `count` ')
            ->groupByRaw('YEAR(taken_at)')
            ->orderByRaw('YEAR(taken_at)')
            ->get();

        if ($isTimeline) {
            // filtered by a year, the timeline has only that year: its pages start from it
            $anniTimeline = $filterYear->isEmpty() ? $years : $years->where('year', $filterYear->toInteger())->values();

            return $this->timeline($q->paginate(self::FOTO_PER_PAGINA_TIMELINE)->withQueryString(), $anniTimeline, $persona, $filterPersonName->toString());
        }

        $photos = $q->paginate(50);

        return view('photo.index', [
            'photos' => $photos,
            'photos_count' => $photos->total(),
            'years' => $years,
        ]);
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
        $volti = collect($photo->region_info->RegionList ?? [])
            ->filter(fn (RegionInfoRegion $region): bool => $region->Name !== '' && $region->Area !== [])
            ->map(fn (RegionInfoRegion $region): array => [
                'nome' => $region->Name,
                'numero' => $numeriVolto[mb_strtolower($region->Name)] ?? null,
                'riquadro' => $region->riquadro(),
            ])
            ->values();

        return view('photo.show', [
            'photo' => $photo,
            'stripe' => $photo->strip,
            'people' => $people,
            'volti' => $volti,
            'navigazione' => $persona instanceof Persona || $nome !== '' ? $this->navigazione($photo, $persona, $nome) : null,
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

                if (isset($region->Name)) {
                    $name = $region->Name;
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
     * The photos of a persona (the people recognised as them and their name in the file ALFA), or with the name in the
     * subjects, or all the photos when neither is given.
     *
     * @return EloquentBuilder<Photo>
     */
    private function fotoDelSoggetto(?Persona $persona, string $nome): EloquentBuilder
    {
        $query = Photo::query();
        if ($nome !== '') {
            $query->where('subjects', 'like', '%'.$nome.'%');
        }
        if ($persona instanceof Persona) {
            $query->whereIn('id', Photo::idsOfPersona($persona->id, $persona->nomeNelleFoto()));
        }

        return $query;
    }

    /**
     * The photo before and the one after among the photos of the person, in the order of their timeline (from the
     * newest, the undated last, the highest id first when taken at the same time), and where the photo is among them; null when the
     * photo is not one of them.
     *
     * @return array{nome: string, precedente: int|null, successiva: int|null, posizione: int, totale: int, contesto: array<string, int|string>, timeline: string}|null
     */
    private function navigazione(Photo $photo, ?Persona $persona, string $nome): ?array
    {
        $foto = $this->fotoDelSoggetto($persona, $nome);
        if (! $foto->clone()->whereKey($photo->id)->exists()) {
            return null;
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
        $contesto = $persona instanceof Persona ? ['persona' => $persona->id] : ['name' => $nome];
        $pagina = intdiv($posizione - 1, self::FOTO_PER_PAGINA_TIMELINE) + 1;

        return [
            'nome' => $persona instanceof Persona ? Str::title($persona->nome).' '.Str::title($persona->cognome) : $nome,
            'precedente' => $this->idOppureNull($prima->orderByRaw('ISNULL(taken_at) DESC, taken_at')->orderBy('id')->value('id')),
            'successiva' => $this->idOppureNull($dopo->orderByRaw('ISNULL(taken_at), taken_at DESC')->orderByDesc('id')->value('id')),
            'posizione' => $posizione,
            'totale' => $foto->clone()->count(),
            'contesto' => $contesto,
            'timeline' => route('photos.index', $pagina > 1 ? [...$contesto, 'page' => $pagina] : $contesto).'#foto-'.$photo->id,
        ];
    }

    private function idOppureNull(mixed $id): ?int
    {
        return is_numeric($id) ? (int) $id : null;
    }

    /**
     * The photos of a person as a timeline: grouped by the day they were taken, from the newest, with the years on the
     * side to jump to. Each year knows the page of its first photo, so it can be reached also when it is on another page.
     *
     * @param  LengthAwarePaginator<int, Photo>  $photos
     * @param  Collection<int, stdClass>  $years  the count of the photos of each year (`year` null for the undated ones)
     */
    private function timeline(LengthAwarePaginator $photos, Collection $years, ?Persona $persona, string $nome): View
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
            'giorni' => $giorni,
            'anni' => $anni,
            'persona' => $persona,
            'soggetto' => $soggetto,
            'nome' => $persona instanceof Persona ? Str::title($persona->nome).' '.Str::title($persona->cognome) : $nome,
            'contesto' => $persona instanceof Persona ? ['persona' => $persona->id] : ['name' => $nome],
            'anniPersona' => $persona instanceof Persona
                ? AnniPersona::daDate($persona->data_nascita, $persona->data_decesso, $this->periodiInNomadelfia(collect([$persona->id]))?->get($persona->id, []))
                : null,
        ]);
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
