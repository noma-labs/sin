<?php

declare(strict_types=1);

namespace App\Photo\Controllers;

use App\Anagrafe\Persona\Models\Persona;
use App\Photo\Models\Photo;
use App\Photo\Models\RegionInfoRegion;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

final class PhotoController
{
    public function index(Request $request): View
    {
        $filterYear = $request->string('year');
        $filterPersonName = $request->string('name');
        $persona = $request->filled('persona') ? Persona::query()->findOrFail($request->integer('persona')) : null;
        $view = $request->input('view', 'grid');

        $q = Photo::query()->orderByRaw('ISNULL(taken_at), YEAR(taken_at), taken_at ASC');

        if (! $filterYear->isEmpty()) {
            $q->whereRaw('YEAR(taken_at)= ?', [$filterYear]);
        }
        if (! $filterPersonName->isEmpty()) {
            $q->where('subjects', 'like', '%'.$filterPersonName->toString().'%');
        }
        if ($persona instanceof Persona) {
            $q->whereIn('id', Photo::idsOfPersona($persona->id, $persona->nomeNelleFoto()));
        }

        $photos = $q->paginate(50);
        $photos_count = $photos->total();

        $qYears = Photo::query()
            ->selectRaw('YEAR(taken_at) as year, count(*) as `count` ')
            ->groupByRaw('YEAR(taken_at)')
            ->orderByRaw('YEAR(taken_at)');
        if (! $filterPersonName->isEmpty()) {
            $qYears->where('subjects', 'like', '%'.$filterPersonName->toString().'%');
        }
        if ($persona instanceof Persona) {
            $qYears->whereIn('id', Photo::idsOfPersona($persona->id, $persona->nomeNelleFoto()));
        }
        $years = $qYears->get();

        return view('photo.index', [
            'photos' => $photos,
            'photos_count' => $photos_count,
            'years' => $years,
            'persona' => $persona,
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
            $photo->taken_at = \Illuminate\Support\Facades\Date::parse($request->string('taken_at')->toString());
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

    public function show(int $id): View
    {
        $photo = Photo::query()->with('strip')->findOrFail($id);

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
        $people->each(function (object $person) use ($numeriVolto): void {
            $person->volto = $numeriVolto[mb_strtolower((string) $person->persona_nome)];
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
}
