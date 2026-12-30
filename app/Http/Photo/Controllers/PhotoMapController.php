<?php

declare(strict_types=1);

namespace App\Photo\Controllers;

use App\Photo\Models\Photo;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;

final class PhotoMapController
{
    public function index(): View
    {
        $conCoordinate = $this->fotoConCoordinate()->count();

        return view('photo.map.index', [
            'conCoordinate' => $conCoordinate,
            'senzaCoordinate' => Photo::query()->count() - $conCoordinate,
        ]);
    }

    /**
     * The photos on the map as [id, latitude, longitude], from the newest: lists and not objects, since they are many.
     */
    public function points(): JsonResponse
    {
        $foto = $this->fotoConCoordinate();
        $foto->orderByRaw('ISNULL(taken_at), taken_at DESC')->orderByDesc('id');

        $punti = $foto->get(['id', 'latitude', 'longitude'])
            ->map(fn (Photo $photo): array => [$photo->id, $photo->latitude, $photo->longitude]);

        return response()->json($punti);
    }

    /**
     * @return Builder<Photo>
     */
    private function fotoConCoordinate(): Builder
    {
        $foto = Photo::query();
        $foto->whereNotNull('latitude')->whereNotNull('longitude');

        return $foto;
    }
}
