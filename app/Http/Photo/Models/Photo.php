<?php

declare(strict_types=1);

namespace App\Photo\Models;

use App\Anagrafe\Persona\Models\Persona;
use Database\Factories\PhotoFactory;
use DateTime;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\DB;

/**
 * Class Photo
 *
 * Represents a photo entity with metadata extracted from the database schema.
 *
 * @method static \Illuminate\Database\Eloquent\Builder<self> withoutStrip()
 * @method \Illuminate\Database\Eloquent\Builder<self> withoutStrip()
 *
 * @property int $id Unique identifier for the photo.
 * @property string $sha Unique SHA hash of the photo file.
 * @property string $source_file Path to the source file of the photo.
 * @property int|null $dbf_id Foreign key to stripe (DbfAll) if present.
 * @property string|null $directory Directory where the photo is stored.
 * @property int|null $file_size Size of the photo file in bytes.
 * @property string|null $file_name Name of the photo file.
 * @property string|null $mime_type File mime type of the photo.
 * @property int|null $image_height Height of the photo in pixels.
 * @property int|null $image_width Width of the photo in pixels.
 * @property string|null $keywords Keywords associated with the photo.
 * @property RegionInfo|null $region_info region information (e.g., face detection data).
 * @property string|null $subjects Subjects of the photo.
 * @property bool|null $favorite Indicates if the photo is marked as a favorite.
 * @property string|null $description Description of the photo.
 * @property string|null $location Location where the photo was taken: the precise place, inside the city.
 * @property string|null $city City or village where the photo was taken.
 * @property string|null $state State or region where the photo was taken.
 * @property string|null $country Country where the photo was taken.
 * @property float|null $latitude Latitude in degrees, negative in the south.
 * @property float|null $longitude Longitude in degrees, negative in the west.
 * @property DateTime|null $taken_at Date and time when the photo was taken (set by the camera).
 * @property string|null $camera_make Maker of the camera (exif Make).
 * @property string|null $camera_model Model of the camera (exif Model).
 * @property string|null $lens_model Model of the lens (exif LensModel), null for the cameras with a fixed lens that don't write it.
 * @property float|null $focal_length Focal length of the lens, in mm.
 * @property float|null $f_number Aperture (f-number).
 * @property float|null $exposure_time Exposure time, in seconds.
 * @property int|null $iso ISO sensitivity.
 * @property DateTime|string $created_at Timestamp when the photo record was created.
 * @property DateTime|string $updated_at Timestamp when the photo record was last updated.
 * @property-read DbfAll|null $strip Loaded stripe relationship when eager loaded.
 * @property-read \Illuminate\Database\Eloquent\Collection<int, Album> $albums The albums the photo is in.
 */
final class Photo extends Model
{
    /** @use HasFactory<PhotoFactory> */
    use HasFactory;

    public $timestamps = true;

    protected $connection = 'db_foto';

    protected $table = 'photos';

    protected $primaryKey = 'id';

    protected $guarded = [];

    /**
     * The ids of the photos of the album.
     */
    public static function idsOfAlbum(int $albumId): QueryBuilder
    {
        return DB::connection('db_foto')
            ->table('albums_photos')
            ->select('photo_id')
            ->where('album_id', $albumId);
    }

    /**
     * The ids of the photos of the persona: the people recognised as the persona (photos_people.persona_id) and the
     * names not yet recognised that are equal to the name of the persona in the photos (FOTO of the file ALFA).
     */
    public static function idsOfPersona(int $personaId, ?string $nomeNelleFoto): QueryBuilder
    {
        return DB::connection('db_foto')
            ->table('photos_people')
            ->select('photo_id')
            ->where(fn (QueryBuilder $query) => $query
                ->where('persona_id', $personaId)
                ->when($nomeNelleFoto !== null, fn (QueryBuilder $query) => $query->orWhere(fn (QueryBuilder $query) => $query
                    ->whereNull('persona_id')
                    ->where('persona_nome', $nomeNelleFoto))));
    }

    /**
     * The ids of the photos with a face of this name (photos_people.persona_nome), all of the name and not a part of it:
     * ANNA is not MARIANNA.
     */
    public static function idsOfNomeDelVolto(string $nome): QueryBuilder
    {
        return DB::connection('db_foto')
            ->table('photos_people')
            ->select('photo_id')
            ->where('persona_nome', $nome);
    }

    /**
     * The people associated with the photo.
     *
     * @return BelongsToMany<Persona, covariant $this>
     */
    public function persone(): BelongsToMany
    {
        return $this->belongsToMany(Persona::class, 'db_foto.photos_people', 'photo_id', 'persona_id')->withPivot('persona_nome');
    }

    /**
     * The albums the photo has been added to.
     *
     * @return BelongsToMany<Album, covariant $this>
     */
    public function albums(): BelongsToMany
    {
        return $this->belongsToMany(Album::class, 'db_foto.albums_photos', 'photo_id', 'album_id')->withPivot('created_at');
    }

    /**
     * @return BelongsTo<DbfAll, covariant $this>
     */
    public function strip(): BelongsTo
    {
        return $this->belongsTo(DbfAll::class, 'dbf_id', 'id');
    }

    /**
     * The number of the striscia of the fotogramma, from the name of its file with the rule of the import that linked
     * the photos to the strisce: the first 5 characters when the name has a dash (00004-3.jpg), otherwise the first 6.
     */
    public function numeroStriscia(): string
    {
        $nome = (string) $this->file_name;

        return mb_substr($nome, 0, str_contains($nome, '-') ? 5 : 6);
    }

    /**
     * The place of the photo from the most precise to the country, each name once: Nomadelfia Mvimwa, Mvimwa, Tanzania.
     */
    public function luogo(): string
    {
        return implode(', ', array_unique(array_filter([$this->location, $this->city, $this->state, $this->country])));
    }

    protected static function newFactory(): PhotoFactory
    {
        return PhotoFactory::new();
    }

    /**
     * Scope: only photos without associated strip (dbf_id is NULL).
     *
     * @param  Builder<self>  $query
     */
    protected function scopeWithoutStrip(Builder $query): void
    {
        $query->whereNull('dbf_id');
    }

    protected function casts(): array
    {
        return [
            'taken_at' => 'datetime',
            'region_info' => RegionInfoCast::class,
            'focal_length' => 'float',
            'f_number' => 'float',
            'exposure_time' => 'float',
            'iso' => 'integer',
            'latitude' => 'float',
            'longitude' => 'float',
        ];
    }
}
