<?php

declare(strict_types=1);

namespace App\Agraria\Models;

use Carbon\CarbonInterface;
use Database\Factories\MezzoAgricoloFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Date;

/**
 * @property int $id
 * @property string $nome
 * @property int $tot_ore
 * @property string $numero_telaio
 * @property string $filtro_olio
 * @property string $filtro_gasolio
 * @property string $filtro_servizi
 * @property string $filtro_aria_int
 * @property string|null $filtro_aria_ext
 * @property int|null $gomme_ant
 * @property int|null $gomme_post
 */
final class MezzoAgricolo extends Model
{
    /** @use HasFactory<MezzoAgricoloFactory> */
    use HasFactory;

    /**
     * After this many days without an hours update the vehicle is reported as late.
     */
    public const GIORNI_AGGIORNAMENTO_ORE = 30;

    public $timestamps = false;

    protected $connection = 'db_agraria';

    protected $table = 'mezzo_agricolo';

    public function gommeAnt()
    {
        return $this->hasOne(Gomma::class, 'id', 'gomme_ant');
    }

    public function gommePos()
    {
        return $this->hasOne(Gomma::class, 'id', 'gomme_post');
    }

    /**
     * @return HasMany<Manutenzione, $this>
     */
    public function manutenzioni(): HasMany
    {
        return $this->hasMany(Manutenzione::class, 'mezzo_agricolo');
    }

    /**
     * @return HasMany<StoricoOre, $this>
     */
    public function storicoOre(): HasMany
    {
        return $this->hasMany(StoricoOre::class, 'mezzo_agricolo');
    }

    /**
     * The date of the last hours update. It uses the `storico_ore_max_data` aggregate
     * when the vehicle was loaded with `withMax('storicoOre', 'data')`.
     */
    public function ultimoAggiornamentoOre(): ?CarbonInterface
    {
        $data = array_key_exists('storico_ore_max_data', $this->attributes)
            ? $this->attributes['storico_ore_max_data']
            : $this->storicoOre()->max('data');

        return is_string($data) ? Date::parse($data) : null;
    }

    public function oreDaAggiornare(): bool
    {
        $ultimoAggiornamento = $this->ultimoAggiornamentoOre();

        return $ultimoAggiornamento === null
            || $ultimoAggiornamento->diffInDays(Date::today(), true) > self::GIORNI_AGGIORNAMENTO_ORE;
    }

    /**
     * Records a reading of the hour meter in the history and makes it the total hours of the vehicle.
     * The row keeps also the increment from the previous total hours (negative for a correction).
     */
    public function registraLetturaOre(int $totOre, CarbonInterface|string $data): void
    {
        $this->getConnection()->transaction(function () use ($totOre, $data): void {
            $this->storicoOre()->create([
                'data' => Date::parse($data)->toDateString(),
                'ore' => $totOre - $this->tot_ore,
                'tot_ore' => $totOre,
            ]);
            $this->tot_ore = $totOre;
            $this->save();
        });
    }

    public function scadenzaManutenzioni()
    {
        $prog = ManutenzioneProgrammata::where('ore', '>', 10)->get();
        $scadenze = [];
        foreach ($prog as $p) {
            $man = Manutenzione::whereHas('programmate', function (Builder $q) use ($p): void {
                $q->where('tipo', $p->id);
            })
                ->where('mezzo_agricolo', $this->id)
                ->orderBy('data', 'desc')
                ->first();

            if ($man === null) {
                $scadenze[$p->nome] = $p->ore - $this->tot_ore;
            } else {
                // it happens when there is a mistake and there is a maintanence with hour that are greater than the total hours of the vehicle.
                if ($man->ore > $this->tot_ore) {
                    $scadenze[$p->nome] = $p->ore - $this->tot_ore;
                } else {
                    $scadenze[$p->nome] = $p->ore - ($this->tot_ore - $man->ore);
                }
            }

        }

        return collect($scadenze);
    }

    protected static function newFactory(): MezzoAgricoloFactory
    {
        return MezzoAgricoloFactory::new();
    }
}
