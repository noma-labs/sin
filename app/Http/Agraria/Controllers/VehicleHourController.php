<?php

declare(strict_types=1);

namespace App\Agraria\Controllers;

use App\Agraria\Models\MezzoAgricolo;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

final class VehicleHourController
{
    public function create(): View
    {
        $mezzi = MezzoAgricolo::query()->withMax('storicoOre', 'data')->orderBy('nome')->get();

        return view('agraria.mezzi.hour.create', compact('mezzi'));
    }

    /**
     * Updates the hours of the vehicles whose field is filled in. An empty field leaves the vehicle as it is
     * and writes nothing in the hours history, so the vehicle stays reported as late.
     */
    public function store(Request $request): RedirectResponse
    {
        $mezzi = MezzoAgricolo::query()->get()->sortBy('nome');
        $rules = [];
        $msg = [];
        foreach ($mezzi as $m) {
            $rules['id'.$m->id] = ['nullable', 'integer', 'min:'.$m->tot_ore];
            $msg['id'.$m->id.'.integer'] = 'Le ore per il mezzo '.$m->nome.' devono essere un numero intero';
            $msg['id'.$m->id.'.min'] = 'Le ore per il mezzo '.$m->nome.' devono essere maggiori o uguali a '.$m->tot_ore;
        }

        Validator::make($request->all(), $rules, $msg)->validate();

        $mezziDaAggiornare = $mezzi->filter(fn (MezzoAgricolo $m): bool => $request->filled('id'.$m->id));
        if ($mezziDaAggiornare->isEmpty()) {
            return to_route('agraria.vehicle.hour.create')->withErrors(['ore' => 'Inserisci le nuove ore di almeno un mezzo']);
        }

        DB::connection('db_agraria')->transaction(function () use ($mezziDaAggiornare, $request): void {
            $oggi = Date::today()->toDateString();
            foreach ($mezziDaAggiornare as $m) {
                $nuoveOre = $request->integer('id'.$m->id);
                $m->storicoOre()->create([
                    'data' => $oggi,
                    'ore' => $nuoveOre - $m->tot_ore,
                ]);
                $m->tot_ore = $nuoveOre;
                $m->save();
            }
        });

        return to_route('agraria.index')->withSuccess('Ore aggiornate per '.$mezziDaAggiornare->count().' mezzi');
    }
}
