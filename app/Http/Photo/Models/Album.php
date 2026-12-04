<?php

declare(strict_types=1);

namespace App\Photo\Models;

use Carbon\Carbon;
use Database\Factories\AlbumFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Facades\DB;

/**
 * A collection of photos picked by hand: a photo can be in many albums.
 *
 * @method static Builder<self> withCover()
 *
 * @property int $id
 * @property string $title
 * @property string|null $description
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property int|null $photos_count
 * @property int|null $cover_id The first photo by date, loaded by the withCover scope.
 * @property-read Collection<int, Photo> $photos
 */
final class Album extends Model
{
    /** @use HasFactory<AlbumFactory> */
    use HasFactory;

    protected $connection = 'db_foto';

    protected $table = 'albums';

    protected $fillable = [
        'title',
        'description',
    ];

    /**
     * @return BelongsToMany<Photo, covariant $this>
     */
    public function photos(): BelongsToMany
    {
        return $this->belongsToMany(Photo::class, 'db_foto.albums_photos', 'album_id', 'photo_id')->withPivot('created_at');
    }

    protected static function newFactory(): AlbumFactory
    {
        return AlbumFactory::new();
    }

    /**
     * Scope: adds the cover_id of the album, its first photo by date, those without a date last.
     *
     * @param  Builder<self>  $query
     */
    protected function scopeWithCover(Builder $query): void
    {
        $copertina = DB::connection('db_foto')
            ->table('albums_photos')
            ->join('photos', 'photos.id', '=', 'albums_photos.photo_id')
            ->select('photos.id')
            ->whereColumn('albums_photos.album_id', 'albums.id')
            ->orderByRaw('photos.taken_at IS NULL, photos.taken_at, photos.id')
            ->limit(1);

        if ($query->getQuery()->columns === null) {
            $query->select('albums.*');
        }
        $query->addSelect(['cover_id' => $copertina]);
    }
}
