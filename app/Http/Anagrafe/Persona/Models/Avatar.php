<?php

declare(strict_types=1);

namespace App\Anagrafe\Persona\Models;

use Carbon\CarbonInterface;
use Database\Factories\AvatarFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Date;

/**
 * The avatar of a persona, one per persona: a square photo of the face on the media_previews disk, saved by
 * SalvaAvatarPersonaAction.
 *
 * @property int $id
 * @property int $persona_id
 * @property string $avatar_path the path of the photo on the media_previews disk
 * @property int|null $photo_id the photo of the archive (db_foto.photos) the face was cut from, null for an uploaded photo
 * @property array{x: float, y: float, w: float, h: float}|null $riquadro the square cut from the photo, normalized to the photo rotated by its EXIF orientation; null when the largest square was cut
 * @property CarbonInterface|null $scattata_il when the photo was taken, null when unknown
 * @property CarbonInterface|null $created_at
 * @property CarbonInterface|null $updated_at when the avatar was saved the last time, null when saved before this was recorded
 * @property-read Persona $persona
 */
final class Avatar extends Model
{
    /** @use HasFactory<AvatarFactory> */
    use HasFactory;

    protected $connection = 'db_nomadelfia';

    protected $table = 'persone_avatar';

    protected $guarded = [];

    /**
     * @return BelongsTo<Persona, $this>
     */
    public function persona(): BelongsTo
    {
        return $this->belongsTo(Persona::class, 'persona_id', 'id');
    }

    /**
     * How old the persona was in the photo, in whole years: null when the date of the photo or the data di nascita is
     * missing, or when the photo looks taken before the nascita.
     */
    public function etaInFoto(): ?int
    {
        $nascita = $this->persona->data_nascita;
        if (! $this->scattata_il instanceof CarbonInterface || empty($nascita)) {
            return null;
        }

        $anni = Date::parse($nascita)->diffInYears($this->scattata_il);

        return $anni < 0 ? null : (int) floor($anni);
    }

    protected static function newFactory(): AvatarFactory
    {
        return AvatarFactory::new();
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'photo_id' => 'integer',
            'riquadro' => 'array',
            'scattata_il' => 'datetime',
        ];
    }
}
