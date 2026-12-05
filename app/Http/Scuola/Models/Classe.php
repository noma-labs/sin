<?php

declare(strict_types=1);

namespace App\Scuola\Models;

use App\Anagrafe\Persona\Models\Persona;
use App\Nomadelfia\PopolazioneNomadelfia\Models\PopolazioneNomadelfia;
use App\Scuola\Exceptions\GeneralException;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Collection as SupportCollection;
use Illuminate\Support\Facades\DB;

/**
 * @property int $id
 * @property int $anno_id
 * @property int $ord
 * @property string|null $note
 * @property-read Collection<int, Persona> $alunni
 * @property-read Collection<int, Persona> $coordinatori
 * @property-read Anno $anno
 * @property-read ClasseTipo $tipo
 */
final class Classe extends Model
{
    public $timestamps = true;

    protected $connection = 'db_scuola';

    protected $table = 'classi';

    protected $primaryKey = 'id';

    protected $guarded = [];

    /**
     * The classi a persona attended as alunno, from the first anno scolastico: what the scheda studente and the
     * percorso of the profile show. A classe the alunno was added to again counts once, from their first day in it.
     *
     * @return SupportCollection<int, object{id: int, tipo_nome: string, tipo_ciclo: string, tipo_ord: int|null, anno_id: int, anno_scolastico: string, anno_data_inizio: string|null, data_inizio: string|null}>
     */
    public static function frequentateDa(int $personaId): SupportCollection
    {
        /** @var SupportCollection<int, object{id: int, tipo_nome: string, tipo_ciclo: string, tipo_ord: int|null, anno_id: int, anno_scolastico: string, anno_data_inizio: string|null, data_inizio: string|null}> */
        return DB::connection('db_scuola')->table('classi')
            ->join('tipo', 'classi.tipo_id', '=', 'tipo.id')
            ->join('anno', 'classi.anno_id', '=', 'anno.id')
            ->join('alunni_classi', 'classi.id', '=', 'alunni_classi.classe_id')
            ->where('alunni_classi.persona_id', $personaId)
            ->select([
                'classi.id',
                'tipo.nome as tipo_nome',
                'tipo.ciclo as tipo_ciclo',
                'tipo.ord as tipo_ord',
                'anno.id as anno_id',
                'anno.scolastico as anno_scolastico',
                'anno.data_inizio as anno_data_inizio',
            ])
            ->selectRaw('MIN(alunni_classi.data_inizio) as data_inizio')
            ->groupBy('classi.id', 'tipo.nome', 'tipo.ciclo', 'tipo.ord', 'anno.id', 'anno.scolastico', 'anno.data_inizio')
            ->orderBy('anno.scolastico')
            ->orderBy('tipo.ord')
            ->get();
    }

    public function alunni(string $orderby = 'sesso  DESC, nominativo ASC')
    {
        return $this->belongsToMany(Persona::class, 'db_scuola.alunni_classi', 'classe_id',
            'persona_id')->withPivot('data_inizio')->orderByRaw($orderby);
    }

    public function alunniAttuali()
    {
        return $this->alunni()->whereNull('data_fine');
    }

    public function coordinatori()
    {
        return $this->belongsToMany(Persona::class, 'db_scuola.coordinatori_classi', 'classe_id',
            'coordinatore_id')->whereNull('data_fine')->withPivot('data_inizio', 'tipo')->orderBy('nominativo');
    }

    public function anno(): BelongsTo
    {
        return $this->belongsTo(Anno::class, 'anno_id', 'id');
    }

    public function tipo(): BelongsTo
    {
        return $this->belongsTo(ClasseTipo::class, 'tipo_id', 'id');
    }

    public function aggiungiAlunno($alunno, $data_inizio): void
    {
        if (is_null($data_inizio)) {
            $a = $this->anno()->first();
            $data_inizio = $a->data_inizio;
        }
        if (is_string($data_inizio)) {
            $data_inizio = \Illuminate\Support\Facades\Date::parse($data_inizio);
        }
        if (is_int($alunno)) {
            $alunno = Persona::findOrFail($alunno);
        }
        if ($alunno instanceof Persona) {
            $this->alunni()->attach($alunno->id, [
                'data_inizio' => $data_inizio,
            ]);
        } else {
            throw new GeneralException('Alunno is not a valid id or model');
        }
    }

    public function importStudentsFromOtherClasse(self $classe_from, string $data_inizio): void
    {
        $a = $classe_from->alunni()->get();
        $this->alunni()->attach($a, ['data_inizio' => $data_inizio]);
    }

    public function nextClasseTipo()
    {
        return $this->tipo->classeSuccessiva()->first();
    }

    public function aggiungiCoordinatore(Persona|int $persona, $data_inizio, $tipo = null): void
    {
        $data_inizio ??= $this->anno()->first()->data_inizio;
        if (is_string($data_inizio)) {
            $data_inizio = \Illuminate\Support\Facades\Date::parse($data_inizio);
        }
        if (is_int($persona)) {
            $persona = Persona::findOrFail($persona);
        }
        if ($persona instanceof Persona) {
            $attr = ['data_inizio' => $data_inizio];
            if (! is_null($tipo)) {
                $attr['tipo'] = $tipo;
            }
            $this->coordinatori()->attach($persona->id, $attr);
        } else {
            throw new GeneralException('Coordinatore is not a valid id or model');
        }
    }

    /**
     * The adults present in Nomadelfia at the start of the anno that are not coordinatori of the classe yet,
     * with their avatar; only those whose name matches `$cerca`, when given.
     */
    public function coordinatoriPossibili(?string $cerca = null)
    {
        $anno = $this->anno()->first();
        $as = $anno->annoSolareInizio();

        $q = PopolazioneNomadelfia::PresentAt(\Illuminate\Support\Facades\Date::parse($anno->data_inizio))
            ->select('persone.id', 'persone.data_nascita', 'persone.nome', 'persone.cognome', 'persone.nominativo', 'persone.sesso', 'popolazione.data_entrata', 'popolazione.data_uscita', 'persone_avatar.avatar_path', 'persone_avatar.updated_at as avatar_aggiornato_il')
            ->leftJoin('persone', 'persone.id', '=', 'popolazione.persona_id')
            ->leftJoin('persone_avatar', 'persone_avatar.persona_id', '=', 'persone.id')
            ->when($cerca !== null && mb_trim($cerca) !== '', fn ($query) => $query->where(Persona::cercaNomeCompleto((string) $cerca)));

        $date = \Illuminate\Support\Facades\Date::now()->setYear($as);

        $end = $date->copy()->subYears(18)->endOfYear();
        $start = $date->copy()->subYears(100)->startOfYear();

        $all = $q->where('persone.data_nascita', '<=', $end)
            ->where('persone.data_nascita', '>=', $start)
            ->orderByRaw('persone.nome ASC')
            ->get();

        $alreadyIn = $this->coordinatori()->pluck('id');

        return $all->whereNotIn('id', $alreadyIn);
    }

    public function rimuoviCoordinatore(
        $coord
    ): void {
        if (is_int($coord)) {
            $coord = Persona::findOrFail($coord);
        }
        if ($coord instanceof Persona) {
            $this->coordinatori()->detach($coord->id);
        } else {
            throw new GeneralException('Coordinatore  is not a valid id or model');
        }
    }

    public function rimuoviAlunno(
        $alunno
    ): void {
        if (is_int($alunno)) {
            $alunno = Persona::findOrFail($alunno);
        }
        if ($alunno instanceof Persona) {
            $this->alunni()->detach($alunno->id);
        } else {
            throw new GeneralException('Alunno is not a valid id or model');
        }
    }

    /**
     * The persone of the age of the classe that are not alunni of the anno yet, with their avatar.
     */
    public function alunniPossibili()
    {
        $anno = $this->anno()->first();
        $as = $anno->annoSolareInizio();
        $tipo = $this->tipo()->first();

        $date = \Illuminate\Support\Facades\Date::now()->setYear($as);

        if ($tipo->isPrescuola()) {
            $end = $date->copy()->subYears(2)->endOfYear();
            $start = $date->copy()->subYears(7)->startOfYear();
        } elseif ($tipo->isElementari()) {
            $end = $date->copy()->subYears(5)->endOfYear();
            $start = $date->copy()->subYears(13)->startOfYear();
        } elseif ($tipo->isMedie()) {
            $end = $date->copy()->subYears(10)->endOfYear();
            $start = $date->copy()->subYears(20)->startOfYear();
        } elseif ($tipo->IsUniversita()) {
            $end = $date->copy()->subYears(17)->endOfYear();
            $start = $date->copy()->subYears(26)->startOfYear();
        } else {
            $end = $date->copy()->subYears(5)->endOfYear();
            $start = $date->copy()->subYears(25)->startOfYear();

        }

        $all = Persona::query()->with('avatar')
            ->select('persone.id', 'persone.data_nascita', 'persone.nome', 'persone.cognome', 'persone.nominativo', 'persone.sesso', 'alfa_enrico_15_feb_23.famiglia as famigliaEnrico')
            ->leftJoin('alfa_enrico_15_feb_23', 'persone.id_alfa_enrico', '=', 'alfa_enrico_15_feb_23.id')
            ->where('persone.data_nascita', '<=', $end)
            ->where('persone.data_nascita', '>=', $start)
            ->orderByRaw('data_nascita ASC, nominativo ASC')
            ->get();

        $ids = Studente::InAnnoScolastico($this->anno)->pluck('persone.id');

        return $all->whereNotIn('id', $ids);
    }
}
