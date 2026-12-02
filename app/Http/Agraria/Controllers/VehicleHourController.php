<?php

declare(strict_types=1);

namespace App\Agraria\Controllers;

use App\Agraria\Models\Manutenzione;
use App\Agraria\Models\MezzoAgricolo;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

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
            $oggi = Date::today();
            foreach ($mezziDaAggiornare as $m) {
                $m->registraLetturaOre($request->integer('id'.$m->id), $oggi);
            }
        });

        return to_route('agraria.index')->withSuccess('Ore aggiornate per '.$mezziDaAggiornare->count().' mezzi');
    }

    /**
     * Records a reading of the hour meter of one vehicle, from the "Aggiorna ore" window of the vehicle page.
     */
    public function update(Request $request, int $id): RedirectResponse
    {
        $mezzo = MezzoAgricolo::query()->findOrFail($id);
        $request->validate(['ore' => ['required', 'integer', 'min:0']], [
            'ore.required' => 'Le nuove ore del mezzo sono richieste',
            'ore.integer' => 'Le ore del mezzo devono essere un numero intero',
            'ore.min' => 'Le ore del mezzo non possono essere minori di 0',
        ]);
        $this->ensureHoursCoverMaintenanceHistory($mezzo, $request->integer('ore'));

        $mezzo->registraLetturaOre($request->integer('ore'), Date::today());

        return to_route('agraria.vehicle.show', ['id' => $mezzo->id])->with('success', 'Ore aggiornate: '.$mezzo->tot_ore.' ore');
    }

    /**
     * The total hours of a vehicle cannot go below the hours of a maintenance already recorded for it.
     *
     * @throws ValidationException
     */
    private function ensureHoursCoverMaintenanceHistory(MezzoAgricolo $mezzo, int $totOre): void
    {
        $manutenzioniOltre = Manutenzione::query()
            ->where('mezzo_agricolo', $mezzo->id)
            ->where('ore', '>', $totOre)
            ->get()
            ->sortByDesc('ore');

        if ($manutenzioniOltre->isEmpty()) {
            return;
        }

        $elenco = $manutenzioniOltre
            ->map(fn (Manutenzione $manutenzione): string => Date::parse($manutenzione->data)->format('d/m/Y').' ('.$manutenzione->ore.' ore)')
            ->implode(', ');

        throw ValidationException::withMessages([
            'ore' => 'Le ore totali non possono essere minori di quelle delle manutenzioni già registrate: '.$elenco.'. Correggi prima le manutenzioni.',
        ]);
    }
}
