<?php

declare(strict_types=1);

namespace App\Agraria\Models;

use Database\Factories\ManutenzioneFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $data
 * @property int $ore
 * @property float $spesa
 * @property string $persona
 * @property string|null $lavori_extra
 * @property int $mezzo_agricolo
 */
final class Manutenzione extends Model
{
    /** @use HasFactory<ManutenzioneFactory> */
    use HasFactory;

    public $timestamps = false;

    protected $connection = 'db_agraria';

    protected $table = 'manutenzione';

    protected $guarded = [];

    public function programmate()
    {
        return $this->belongsToMany(ManutenzioneProgrammata::class, 'manutenzione_tipo', 'manutenzione', 'tipo');
    }

    public function mezzo()
    {
        return $this->hasOne(MezzoAgricolo::class, 'id', 'mezzo_agricolo');
    }

    protected static function booted(): void
    {
        // a new maintenance with more hours than the vehicle is a reading of the hour meter at the date of the maintenance
        self::created(function (Manutenzione $manutenzione): void {
            $mezzo = MezzoAgricolo::query()->findOrFail($manutenzione->mezzo_agricolo);
            if ($manutenzione->ore > $mezzo->tot_ore) {
                $mezzo->registraLetturaOre($manutenzione->ore, $manutenzione->data);
            }
        });
    }

    protected static function newFactory(): ManutenzioneFactory
    {
        return ManutenzioneFactory::new();
    }
}
