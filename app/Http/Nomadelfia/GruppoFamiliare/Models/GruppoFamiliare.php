<?php

declare(strict_types=1);

namespace App\Nomadelfia\GruppoFamiliare\Models;

use App\Anagrafe\Persona\Models\Persona;
use App\Nomadelfia\Exceptions\CouldNotAssignCapogruppo;
use App\Nomadelfia\Exceptions\GruppoHaMultipleCapogruppi;
use App\Nomadelfia\GruppoFamiliare\QueryBuilders\GruppoFamiliareQueryBuilder;
use App\Nomadelfia\PopolazioneNomadelfia\Models\Posizione;
use Carbon\Carbon;
use Database\Factories\GruppoFamiliareFactory;
use Exception;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * @property string $nome
 * @property int $id
 */
final class GruppoFamiliare extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $connection = 'db_nomadelfia';

    protected $table = 'gruppi_familiari';

    protected $primaryKey = 'id';

    protected $guarded = [];

    public static function countComponenti()
    {
        $expression = DB::raw("SELECT gruppi_persone.gruppo_famigliare_id as id, max(gruppi_familiari.nome) as nome, count(*) as count
                            from gruppi_persone
                            left join gruppi_familiari on gruppi_familiari.id = gruppi_persone.gruppo_famigliare_id
                            where gruppi_persone.stato = '1'
                            group by gruppi_persone.gruppo_famigliare_id
                            order by gruppi_familiari.nome"
        );

        return DB::connection('db_nomadelfia')->select(
            $expression->getValue(DB::connection()->getQueryGrammar()),
        );
    }

    /**
     * Which of the persone live now in the centro di spirito (Roma), in one query instead of one for each persona.
     *
     * @param  iterable<int, int>  $personeIds
     * @return Collection<int, int> the ids of the persone that live there
     */
    public static function personeNelCentroDiSpirito(iterable $personeIds): Collection
    {
        $ids = collect($personeIds)->unique()->values();
        if ($ids->isEmpty()) {
            return collect();
        }

        return DB::connection('db_nomadelfia')->table('gruppi_persone')
            ->join('gruppi_familiari', 'gruppi_familiari.id', '=', 'gruppi_persone.gruppo_famigliare_id')
            ->where('gruppi_persone.stato', '1')
            ->whereRaw('LOWER(gruppi_familiari.nome) = ?', [Str::lower('GIOVANNI PAOLO II')])
            ->whereIn('gruppi_persone.persona_id', $ids)
            ->pluck('gruppi_persone.persona_id')
            ->map(fn (mixed $numero): int => is_numeric($numero) ? (int) $numero : 0)
            ->unique()
            ->values();
    }

    public function newEloquentBuilder($query): GruppoFamiliareQueryBuilder
    {
        return new GruppoFamiliareQueryBuilder($query);
    }

    public function capogruppi()
    {
        return $this->belongsToMany(Persona::class, 'gruppi_familiari_capogruppi', 'gruppo_familiare_id', 'persona_id');
    }

    public function capogruppoAttuale()
    {
        $cp = $this->capogruppi()->wherePivot('stato', 1)->get();
        if ($cp->count() === 1) {
            return $cp[0];
        }
        if ($cp->count() === 0) {
            return null;
        }
        throw GruppoHaMultipleCapogruppi::named($this->nome);
    }

    /**
     * Returns the people who can be group leader (males, effettivo??)
     */
    public function capogruppiPossibili()
    {
        $effetivo = Posizione::perNome('effettivo');
        $attuale = $this->capogruppoAttuale();
        $expression = DB::raw(
            "SELECT *
                FROM persone
                INNER JOIN gruppi_persone ON gruppi_persone.persona_id = persone.id
                INNER JOIN persone_posizioni ON persone_posizioni.persona_id = persone.id
                WHERE gruppi_persone.stato = '1' AND persone_posizioni.stato = '1'  AND persone_posizioni.posizione_id = :effe
                    AND gruppi_persone.gruppo_famigliare_id = :gr AND persone.sesso = 'M' AND gruppi_persone.persona_id != :capoatt
                ORDER BY persone.data_nascita ASC"
        );

        return DB::connection('db_nomadelfia')->select(
            $expression->getValue(DB::connection()->getQueryGrammar()),
            [
                'gr' => $this->id,
                'effe' => $effetivo->id,
                'capoatt' => $attuale ? $attuale->id : '',
            ]
        );
    }

    public function assegnaCapogruppo(Persona|int $persona, Carbon $data_inizio): void
    {
        // TODO: check that the person is male and an effective Nomadelfi
        if (is_int($persona)) {
            $persona = Persona::findOrFail($persona);
        }
        if ($persona instanceof Persona) {
            if (! $persona->isEffettivo()) {
                throw CouldNotAssignCapogruppo::isNotEffetivo($persona);
            }
            if (! $persona->isMaschio()) {
                throw CouldNotAssignCapogruppo::isNotAMan($persona);
            }
            DB::connection('db_nomadelfia')->beginTransaction();
            try {
                $attuale = $this->capogruppoAttuale();
                if ($attuale) {
                    $this->capogruppi()->updateExistingPivot($attuale->id, [
                        'stato' => '0',
                        'data_fine_incarico' => $data_inizio,
                    ]);
                }
                $this->capogruppi()->attach($persona->id, ['stato' => '1', 'data_inizio_incarico' => $data_inizio]);
                DB::connection('db_nomadelfia')->commit();
            } catch (Exception $e) {
                DB::connection('db_nomadelfia')->rollback();
                throw $e;
            }
        } else {
            throw new Exception('Bad Argument. Personae must be an id or a model.');
        }

    }

    public function persone()
    {
        return $this->belongsToMany(Persona::class, 'gruppi_persone', 'gruppo_famigliare_id', 'persona_id')
            ->withPivot('stato')
            ->orderBy('data_nascita', 'asc');
    }

    public function personeAttuale()
    {
        return $this->persone()->wherePivot('stato', '1');
    }

    public function componenti()
    {
        $expression = DB::raw("Select *
                from persone
                where persone.id IN (
                    SELECT gruppi_persone.persona_id
                    from gruppi_persone
                    where gruppi_persone.stato = '1'
                      AND gruppi_persone.gruppo_famigliare_id = 9
                )
                order by data_nascita");

        return DB::connection('db_nomadelfia')->select(
            $expression->getValue(DB::connection()->getQueryGrammar()),
        );
    }

    public function isCentroDiSpirito(): bool
    {
        return Str::lower($this->nome) === Str::lower('GIOVANNI PAOLO II');
    }

    protected static function newFactory()
    {
        return GruppoFamiliareFactory::new();
    }
}
