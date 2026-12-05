<?php

declare(strict_types=1);

namespace App\Photo\Models;

use Carbon\CarbonInterface;
use Database\Factories\DbfAllFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Represents entries of the legacy DBF-mapped table holding stripe metadata.
 *
 * @property int $id
 * @property string|null $fingerprint
 * @property string $source
 * @property string $datnum
 * @property string $anum
 * @property string $cddvd
 * @property string $hdint
 * @property string $hdext
 * @property string $sc
 * @property string $fi
 * @property string $tp
 * @property int|null $nfo the fotogrammi of the striscia
 * @property CarbonInterface|null $data
 * @property string $localita
 * @property string $argomento
 * @property string $descrizione
 * @property-read \Illuminate\Database\Eloquent\Collection<int, Photo> $photos the photos of the fotogrammi
 * @property-read int|null $photos_count the photos of the fotogrammi, when counted with withCount()
 */
final class DbfAll extends Model
{
    /** @use HasFactory<DbfAllFactory> */
    use HasFactory;

    public $timestamps = false;

    protected $connection = 'db_foto';

    protected $table = 'dbf_all';

    protected $primaryKey = 'id';

    protected $guarded = [];

    /**
     * @return HasMany<Photo, covariant $this>
     */
    public function photos(): HasMany
    {
        return $this->hasMany(Photo::class, 'dbf_id', 'id');
    }

    /**
     * The number of the striscia, with the last one when it goes on more numbers: 03455, or 03455–03457.
     */
    public function numeroStriscia(): string
    {
        return $this->anum !== '' && $this->anum !== $this->datnum ? $this->datnum.'–'.$this->anum : $this->datnum;
    }

    /**
     * The title of the striscia: Striscia 03455, or Strisce 03455–03457 when the row catalogues more of them.
     */
    public function titoloStriscia(): string
    {
        return ($this->numeroStriscia() === $this->datnum ? 'Striscia ' : 'Strisce ').$this->numeroStriscia();
    }

    /**
     * The date of the striscia to read: 12 giu 1974, or only the year when it is the 1st of January, as the strisce
     * with only the year known are dated on that day; null when it has no date.
     */
    public function dataLeggibile(): ?string
    {
        $data = $this->data;
        if (! $data instanceof CarbonInterface) {
            return null;
        }

        return $data->format('m-d') === '01-01' ? $data->format('Y') : $data->translatedFormat('j M Y');
    }

    /**
     * The year of a fotogramma when it is not the year of the striscia: the fotogrammi of a striscia can be of
     * different years. Null when they are the same, or when one of them has no date.
     */
    public function annoDiversoDi(Photo $fotogramma): ?int
    {
        $anno = $fotogramma->taken_at === null ? null : (int) $fotogramma->taken_at->format('Y');

        return $anno !== null && $this->data instanceof CarbonInterface && $anno !== $this->data->year ? $anno : null;
    }

    protected static function newFactory(): DbfAllFactory
    {
        return DbfAllFactory::new();
    }

    protected static function booted(): void
    {
        // FIXME: currently only analog photos are present.
        self::addGlobalScope('only_analog', function (Builder $builder) {
            $builder->where('fi', '!=', 'DG');
        });
    }

    /**
     * Scope to find DbfAll records where the parsed_strip falls within the datnum-anum range.
     * For example: datnum="03455", anum="03457" will match parsed_strip="03456"
     *
     * @param  Builder<DbfAll>  $query
     */
    #[\Illuminate\Database\Eloquent\Attributes\Scope]
    protected function inRangeOf(Builder $query, string $numericPrefix): Builder
    {
        return $query
            ->whereRaw('CAST(datnum AS UNSIGNED) <= ?', [(int) $numericPrefix])
            ->whereRaw('CAST(anum AS UNSIGNED) >= ?', [(int) $numericPrefix]);
    }

    protected function casts(): array
    {
        return [
            'data' => 'datetime:Y-m-d',
        ];
    }
}
