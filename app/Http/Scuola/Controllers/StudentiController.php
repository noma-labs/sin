<?php

declare(strict_types=1);

namespace App\Scuola\Controllers;

use App\Anagrafe\Persona\Models\Persona;
use App\Scuola\Models\Anno;
use App\Scuola\Models\ClasseTipo;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * All the studenti of the scuola, to find one without passing through the persone: who was alunno in a classe or
 * made an elaborato. Only the data of the scuola, each leading to their scheda studente.
 */
final class StudentiController
{
    private const PER_PAGINA = 50;

    /**
     * The studenti found by nome, filtered by the ciclo and the anno scolastico of a classe they were in (the same
     * classe, when both are chosen), by whether they are in a classe of the last anno, and by having elaborati.
     */
    public function index(Request $request): View
    {
        $cerca = $request->string('q')->trim()->toString();
        $ciclo = array_key_exists($request->string('ciclo')->toString(), ClasseTipo::CICLI) ? $request->string('ciclo')->toString() : null;
        $annoId = $request->filled('anno') ? $request->integer('anno') : null;
        $stato = in_array($request->query('stato'), ['attuali', 'passati'], true) ? $request->string('stato')->toString() : null;
        $conElaborati = $request->boolean('elaborati');
        $ultimoAnno = Anno::query()->orderByDesc('scolastico')->first();

        $query = Persona::query();
        $query->with('avatar')
            ->select('persone.id', 'persone.nominativo', 'persone.nome', 'persone.cognome', 'persone.data_nascita', 'persone.sesso')
            ->addSelect([
                'primo_anno' => $this->classiDelloStudente()->selectRaw('MIN(anno.scolastico)'),
                'ultimo_anno' => $this->classiDelloStudente()->selectRaw('MAX(anno.scolastico)'),
                'ultima_classe' => $this->classiDelloStudente()->select('tipo.nome')->orderByDesc('anno.scolastico')->orderByDesc('tipo.ord')->limit(1),
                'numero_elaborati' => DB::table('db_scuola.elaborati_studenti')->selectRaw('COUNT(*)')->whereColumn('elaborati_studenti.studente_id', 'persone.id'),
            ])
            ->whereIn('persone.id', DB::table('db_scuola.alunni_classi')->select('persona_id')
                ->union(DB::table('db_scuola.elaborati_studenti')->select('studente_id')))
            ->orderBy('persone.cognome')
            ->orderBy('persone.nome');

        if ($cerca !== '') {
            $query->where(Persona::cercaNomeCompleto($cerca, anywhere: true));
        }
        if ($ciclo !== null || $annoId !== null) {
            $query->whereIn('persone.id', DB::table('db_scuola.alunni_classi')
                ->join('db_scuola.classi', 'classi.id', '=', 'alunni_classi.classe_id')
                ->join('db_scuola.tipo', 'tipo.id', '=', 'classi.tipo_id')
                ->when($ciclo !== null, fn (QueryBuilder $classi): QueryBuilder => $classi->where('tipo.ciclo', $ciclo))
                ->when($annoId !== null, fn (QueryBuilder $classi): QueryBuilder => $classi->where('classi.anno_id', $annoId))
                ->select('alunni_classi.persona_id'));
        }
        if ($stato !== null) {
            $nellUltimoAnno = DB::table('db_scuola.alunni_classi')
                ->join('db_scuola.classi', 'classi.id', '=', 'alunni_classi.classe_id')
                ->where('classi.anno_id', $ultimoAnno->id ?? 0)
                ->select('alunni_classi.persona_id');
            $stato === 'attuali'
                ? $query->whereIn('persone.id', $nellUltimoAnno)
                : $query->whereNotIn('persone.id', $nellUltimoAnno);
        }
        if ($conElaborati) {
            $query->whereIn('persone.id', DB::table('db_scuola.elaborati_studenti')->select('studente_id'));
        }

        return view('scuola.studenti.index', [
            'studenti' => $query->paginate(self::PER_PAGINA)->withQueryString(),
            'anni' => Anno::query()->orderByDesc('scolastico')->get(['id', 'scolastico']),
            'cicli' => ClasseTipo::CICLI,
            'ultimoAnno' => $ultimoAnno,
            'filtri' => ['q' => $cerca, 'ciclo' => $ciclo, 'anno' => $annoId, 'stato' => $stato, 'elaborati' => $conElaborati],
        ]);
    }

    /**
     * The classi of the persona of the row, with their anno and tipo: the base of the columns about the classi.
     */
    private function classiDelloStudente(): QueryBuilder
    {
        return DB::table('db_scuola.alunni_classi')
            ->join('db_scuola.classi', 'classi.id', '=', 'alunni_classi.classe_id')
            ->join('db_scuola.anno', 'anno.id', '=', 'classi.anno_id')
            ->join('db_scuola.tipo', 'tipo.id', '=', 'classi.tipo_id')
            ->whereColumn('alunni_classi.persona_id', 'persone.id');
    }
}
