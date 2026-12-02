<?php

declare(strict_types=1);

namespace App\Agraria\Controllers;

use App\Agraria\Models\Manutenzione;
use App\Agraria\Models\MezzoAgricolo;

final class AgrariaController
{
    public function index()
    {
        $mezzi = MezzoAgricolo::query()->withMax('storicoOre', 'data')->get()->sortBy('nome')->values();
        $mezziCostosi = MezzoAgricolo::query()
            ->select('mezzo_agricolo.id', 'mezzo_agricolo.nome')
            ->join('manutenzione', 'mezzo_agricolo.id', '=', 'manutenzione.mezzo_agricolo')
            ->selectRaw('SUM(CASE WHEN manutenzione.spesa IS NULL OR manutenzione.spesa = "" THEN 0 ELSE manutenzione.spesa END) as totale_spesa')
            ->groupBy('mezzo_agricolo.id', 'mezzo_agricolo.nome')
            ->orderByDesc('totale_spesa')
            ->take(5)
            ->get();
        $done = Manutenzione::with('mezzo', 'programmate')->orderBy('data', 'desc')->take(3)->get();
        $prossime = $this->getProssimeManutenzioni($mezzi);

        // Calcola il costo totale delle manutenzioni dell'anno corrente (da gennaio)
        $startOfYear = \Illuminate\Support\Facades\Date::now()->startOfYear()->toDateString();
        $today = \Illuminate\Support\Facades\Date::now()->toDateString();
        $costCurrentYear = Manutenzione::whereBetween('data', [$startOfYear, $today])->sum('spesa');

        // Calcola il costo totale delle manutenzioni dell'anno precedente (da gennaio a dicembre)
        $startOfLastYear = \Illuminate\Support\Facades\Date::now()->subYear()->startOfYear()->toDateString();
        $todayLastYear = \Illuminate\Support\Facades\Date::now()->subYear()->toDateString();
        $costLastYear = Manutenzione::whereBetween('data', [$startOfLastYear, $todayLastYear])->sum('spesa');

        // Calcola la variazione percentuale YoY
        $yoyPerc = null;
        if ($costLastYear !== 0) {
            $yoyPerc = (($costCurrentYear - $costLastYear) / $costLastYear) * 100;
        }

        $mezziDaAggiornare = $mezzi->filter(fn (MezzoAgricolo $mezzo): bool => $mezzo->oreDaAggiornare());
        if ($mezziDaAggiornare->isNotEmpty()) {
            $errors = collect([
                'Le ore lavorative di questi mezzi non sono state aggiornate da più di '.MezzoAgricolo::GIORNI_AGGIORNAMENTO_ORE.' giorni: '
                .e($mezziDaAggiornare->pluck('nome')->implode(', '))
                .'. <a class="btn btn-sm btn-danger" href="'.route('agraria.vehicle.hour.create').'">Aggiorna ore</a>',
            ]);

            return view('agraria.home', compact('mezziCostosi', 'done', 'prossime', 'costCurrentYear', 'yoyPerc'))->with('errors', $errors);
        }

        return view('agraria.home', compact('mezziCostosi', 'done', 'prossime', 'costCurrentYear', 'yoyPerc'));
    }

    public function getProssimeManutenzioni($mezzi)
    {
        $res = collect([]);
        foreach ($mezzi as $m) {
            $man = $m->scadenzaManutenzioni()->reject(fn (?int $ore): bool => $ore === null)->all();
            foreach ($man as $k => $v) {
                $t = [
                    'id' => $m->id,
                    'nome' => $m->nome,
                    'manutenzione' => $k,
                    'ore' => $v,
                ];
                $res->push($t);
            }
        }

        return $res->sortBy('ore')->take(10);
    }
}
