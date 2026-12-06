<?php

declare(strict_types=1);

namespace App\Scuola\Controllers;

use App\Nomadelfia\GruppoFamiliare\Models\GruppoFamiliare;
use App\Scuola\Models\Anno;
use App\Scuola\Models\Classe;
use App\Scuola\Models\ClasseTipo;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

final class AnnoScolasticoController
{
    /**
     * The alunni listed on the card of a classe, about a row on a wide screen: the others are on the page of the classe.
     */
    public const ALUNNI_NELLA_CARD = 15;

    /**
     * The anno scolastico with its classi grouped by ciclo: the alunni and the coordinatori of each classe.
     */
    public function show(int $id): View
    {
        $anno = Anno::query()->with('responsabile.avatar')->findOrFail($id);

        $classi = $anno->classi()
            ->with(['tipo', 'alunni.avatar', 'coordinatori.avatar'])
            ->get()
            ->sortBy('tipo.ord')
            ->values();

        $tipiDisponibili = ClasseTipo::query()
            ->whereNotIn('id', $classi->pluck('tipo_id'))
            ->orderBy('ord')
            ->orderBy('nome')
            ->get();

        $alunniIds = $classi->flatMap(fn (Classe $classe) => $classe->alunni->pluck('id'));

        return view('scuola.anno.show', [
            'anno' => $anno,
            'classiPerCiclo' => $classi->groupBy('tipo.ciclo'),
            'tipiPerCiclo' => $tipiDisponibili->groupBy('ciclo'),
            'tipiDisponibili' => $tipiDisponibili,
            'cicli' => ClasseTipo::CICLI,
            'alunniNellaCard' => self::ALUNNI_NELLA_CARD,
            'totaleAlunni' => $alunniIds->count(),
            'totaleClassi' => $classi->count(),
            'alunniARoma' => GruppoFamiliare::personeNelCentroDiSpirito($alunniIds),
        ]);
    }

    public function clone(Request $request, $id)
    {
        $request->validate([
            'anno_inizio' => ['required'],
        ], [
            'anno_inizio.date' => 'La data di inizio non è una data valida.',
            'anno_inizio.required' => 'La data di inizio anno è obbligatoria',
        ]);
        $anno = Anno::FindOrFail($id);
        $aNew = Anno::cloneAnnoScolastico($anno, $request->input('anno_inizio'));

        return to_route('scuola.anno.show', ['id' => $aNew->id])->withSuccess("Anno scolastico $aNew->scolastico aggiunto con successo.");
    }

    public function store(Request $request)
    {
        $request->validate([
            'data_inizio' => ['required'],
        ], [
            'data_inizio.required' => 'La data di inizio anno è obbligatoria',
        ]);
        $year = \Illuminate\Support\Facades\Date::parse($request->input('data_inizio'))->year;
        $anno = Anno::createAnno($year, $request->input('data_inizio'), true);

        return back()->withSuccess("Anno scolastico $anno->scolastico aggiunto con successo.");
    }
}
