<?php

declare(strict_types=1);

namespace App\Photo\Controllers;

use App\Photo\DataTransferObjects\Timeline;
use App\Photo\Models\Album;
use App\Photo\Models\Photo;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class AlbumController
{
    private const ALBUM_PER_PAGINA = 24;

    public function index(): View
    {
        $albums = Album::withCover()
            ->withCount('photos')
            ->latest('updated_at')
            ->paginate(self::ALBUM_PER_PAGINA);

        return view('photo.albums.index', ['albums' => $albums]);
    }

    public function create(): View
    {
        return view('photo.albums.create', ['album' => new Album]);
    }

    public function store(Request $request): RedirectResponse
    {
        $album = Album::query()->create($this->validaAlbum($request));

        return to_route('photos.albums.show', $album)->with('success', "Album {$album->title} creato.");
    }

    /**
     * The photos of the album as the timeline: by day from the newest, with the years on the side.
     */
    public function show(Album $album): View
    {
        $foto = Photo::query();
        $foto->whereIn('id', Photo::idsOfAlbum($album->id));

        $photos = $foto->clone()
            ->orderByRaw('ISNULL(taken_at), taken_at DESC')
            ->orderBy('id', 'desc')
            ->paginate(Timeline::FOTO_PER_PAGINA);

        $years = $foto->toBase()
            ->selectRaw('YEAR(taken_at) as year, count(*) as `count`')
            ->groupByRaw('YEAR(taken_at)')
            ->orderByRaw('YEAR(taken_at)')
            ->get();

        $timeline = Timeline::daFoto($photos, $years);

        return view('photo.albums.show', [
            'album' => $album,
            'photos' => $photos,
            'giorni' => $timeline->giorni,
            'anni' => $timeline->anni,
        ]);
    }

    public function edit(Album $album): View
    {
        return view('photo.albums.edit', ['album' => $album]);
    }

    public function update(Request $request, Album $album): RedirectResponse
    {
        $album->update($this->validaAlbum($request));

        return to_route('photos.albums.show', $album)->with('success', "Album {$album->title} aggiornato.");
    }

    public function destroy(Album $album): RedirectResponse
    {
        $album->delete();

        return to_route('photos.albums.index')->with('success', "Album {$album->title} eliminato.");
    }

    /**
     * @return array{title: string, description: string|null}
     */
    private function validaAlbum(Request $request): array
    {
        /** @var array{title: string, description: string|null} */
        return $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
        ], [
            'title.required' => "Il titolo dell'album non può essere vuoto.",
            'title.max' => "Il titolo dell'album può avere al massimo 255 caratteri.",
        ]);
    }
}
