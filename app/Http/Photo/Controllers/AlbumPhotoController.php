<?php

declare(strict_types=1);

namespace App\Photo\Controllers;

use App\Photo\Models\Album;
use App\Photo\Models\Photo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

final class AlbumPhotoController
{
    /**
     * Adds the photo to the albums chosen in the dialog of the photo, or to a new album with the given title.
     */
    public function store(Request $request, int $id): RedirectResponse
    {
        $photo = Photo::query()->findOrFail($id);

        $request->validate([
            'title' => ['nullable', 'string', 'max:255'],
            'album_ids' => ['required_without:title', 'array'],
            'album_ids.*' => ['integer', 'exists:db_foto.albums,id'],
        ], [
            'album_ids.required_without' => "Scegli l'album in cui aggiungere la foto.",
            'album_ids.*.exists' => "L'album scelto non esiste.",
            'title.max' => "Il titolo dell'album può avere al massimo 255 caratteri.",
        ]);

        if ($request->filled('title')) {
            Gate::authorize('photo.store');
            $albums = collect([Album::query()->create(['title' => $request->string('title')->trim()->toString()])]);
        } else {
            $albums = Album::query()->findMany($request->array('album_ids'));
        }

        $albums->each(function (Album $album) use ($photo): void {
            $album->photos()->syncWithoutDetaching([$photo->id]);
            $album->touch();
        });

        $titoli = $albums->map(fn (Album $album): string => $album->title)->join(', ', ' e ');

        return back()->with('success', $albums->count() === 1 ? "Foto aggiunta all'album {$titoli}." : "Foto aggiunta agli album {$titoli}.");
    }

    public function destroy(Album $album, int $photo): RedirectResponse
    {
        $album->photos()->detach($photo);
        $album->touch();

        return back()->with('success', "Foto tolta dall'album {$album->title}.");
    }
}
