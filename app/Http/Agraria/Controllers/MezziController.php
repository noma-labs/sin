<?php

declare(strict_types=1);

namespace App\Agraria\Controllers;

use App\Agraria\Models\Gomma;
use App\Agraria\Models\Manutenzione;
use App\Agraria\Models\MezzoAgricolo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

final class MezziController
{
    public function index()
    {
        $vehicles = MezzoAgricolo::with('gommeAnt', 'gommePos')->orderBy('nome', 'asc')->paginate(150);

        return view('agraria.mezzi.index', compact('vehicles'));
    }

    public function create()
    {
        return view('agraria.mezzi.create');
    }

    public function store(Request $request)
    {
        $rules = [
            'nome' => 'required',
            'telaio' => 'required|unique:db_agraria.mezzo_agricolo,numero_telaio',
            'ore' => 'required|gte:0',
        ];
        if ($request->filled('gomme_ant')) {
            $rules['gomme_ant'] = 'regex:/(\d+)\/(\d+)\s(\S+)/';
        }
        if ($request->filled('gomme_post')) {
            $rules['gomme_post'] = 'regex:/(\d+)\/(\d+)\s(\S+)/';
        }

        $msg = [
            'nome.required' => 'Il nome del mezzo è richiesto',
            'ore.gte' => 'Le ore lavorative del mezzo non possono essere minori di 0',
            'gomme_ant.regex' => 'La sigla delle gomme deve essere della forma: "larghezza/altezza diametro"',
            'gomme_post.regex' => 'La sigla delle gomme deve essere della forma: "larghezza/altezza diametro"',
            'telaio.required' => 'Il numero di telaio è richiesto',
            'telaio.unique' => 'Il numero di telaio inserito è già presente su un altro mezzo',
        ];

        Validator::make($request->all(), $rules, $msg)->validate();

        if ($request->filled('gomme_ant')) {
            $gomme_ant = Gomma::where('nome', mb_strtoupper((string) $request->input('gomme_ant')))->first();
            $gomme_ant ??= Gomma::create(['nome' => mb_strtoupper((string) $request->input('gomme_ant'))]);
        }

        if ($request->filled('gomme_post')) {
            $gomme_post = Gomma::where('nome', mb_strtoupper((string) $request->input('gomme_post')))->first();
            $gomme_post ??= Gomma::create(['nome' => mb_strtoupper((string) $request->input('gomme_post'))]);
        }

        $mezzo = new MezzoAgricolo;
        $mezzo->nome = mb_strtoupper((string) $request->input('nome'));
        $mezzo->numero_telaio = mb_strtoupper((string) $request->input('telaio'));
        $mezzo->tot_ore = $request->integer('ore');
        if ($request->filled('olio')) {
            $mezzo->filtro_olio = mb_strtoupper((string) $request->input('olio'));
        }
        if ($request->filled('gasolio')) {
            $mezzo->filtro_gasolio = mb_strtoupper((string) $request->input('gasolio'));
        }
        if ($request->filled('servizi')) {
            $mezzo->filtro_servizi = mb_strtoupper((string) $request->input('servizi'));
        }
        if ($request->filled('aria_int')) {
            $mezzo->filtro_aria_int = mb_strtoupper((string) $request->input('aria_int'));
        }
        if ($request->filled('aria_ext')) {
            $mezzo->filtro_aria_ext = mb_strtoupper((string) $request->input('aria_ext'));
        }
        if (isset($gomme_ant)) {
            $mezzo->gomme_ant = $gomme_ant->id;
        }
        if (isset($gomme_post)) {
            $mezzo->gomme_post = $gomme_post->id;
        }
        DB::connection('db_agraria')->transaction(function () use ($mezzo): void {
            $mezzo->save();
            $mezzo->registraLetturaOre($mezzo->tot_ore, Date::today());
        });

        return to_route('agraria.vehicle.show', ['id' => $mezzo->id])->withSuccess('Mezzo aggiunto con successo');
    }

    public function show($id)
    {
        $mezzo = MezzoAgricolo::find($id);
        $prossime = $mezzo->scadenzaManutenzioni()->sort();

        $historic = Manutenzione::with('programmate')
            ->where('mezzo_agricolo', $id)
            ->orderBy('data', 'desc')
            ->get();

        $letture = $mezzo->storicoLetture();

        return view('agraria.mezzi.show', compact('mezzo', 'prossime', 'historic', 'letture'));
    }

    public function edit(int $id)
    {
        $mezzo = MezzoAgricolo::query()->findOrFail($id);
        $manutenzioneOreMax = $mezzo->manutenzioni()->orderByDesc('ore')->first();

        return view('agraria.mezzi.edit', compact('mezzo', 'manutenzioneOreMax'));
    }

    public function update(Request $request)
    {
        $mezzo_old = MezzoAgricolo::query()->findOrFail($request->integer('id'));

        $rules = [
            'nome' => 'required',
            'telaio' => ['required', Rule::unique('db_agraria.mezzo_agricolo', 'numero_telaio')->ignore($mezzo_old->id)],
            'ore' => ['required', 'integer', 'min:0'],
        ];
        if ($request->input('gomme_ant')) {
            $rules['gomme_ant'] = 'regex:/(\d+)\/(\d+)\s(\S+)/';
        }
        if ($request->input('gomme_post')) {
            $rules['gomme_post'] = 'regex:/(\d+)\/(\d+)\s(\S+)/';
        }

        $msg = [
            'nome.required' => 'Il nome del mezzo è richiesto',
            'ore.required' => 'Le ore lavorative del mezzo sono richieste',
            'ore.integer' => 'Le ore lavorative del mezzo devono essere un numero intero',
            'ore.min' => 'Le ore lavorative del mezzo non possono essere minori di 0',
            'gomme_ant.regex' => 'La sigla delle gomme deve essere della forma: "larghezza/altezza diametro"',
            'gomme_post.regex' => 'La sigla delle gomme deve essere della forma: "larghezza/altezza diametro"',
            'telaio.required' => 'Il numero di telaio è richiesto',
            'telaio.unique' => 'Il numero di telaio inserito è già presente su un altro mezzo',
        ];

        Validator::make($request->all(), $rules, $msg)->validate();

        $this->ensureHoursCoverMaintenanceHistory($mezzo_old, $request->integer('ore'));

        $mezzo_old->nome = mb_strtoupper((string) $request->input('nome'));
        $mezzo_old->numero_telaio = mb_strtoupper((string) $request->input('telaio'));
        if ($request->filled('olio')) {
            $mezzo_old->filtro_olio = mb_strtoupper((string) $request->input('olio'));
        }
        if ($request->filled('gasolio')) {
            $mezzo_old->filtro_gasolio = mb_strtoupper((string) $request->input('gasolio'));
        }
        if ($request->filled('servizi')) {
            $mezzo_old->filtro_servizi = mb_strtoupper((string) $request->input('servizi'));
        }
        if ($request->filled('aria_int')) {
            $mezzo_old->filtro_aria_int = mb_strtoupper((string) $request->input('aria_int'));
        }
        if ($request->filled('aria_ext')) {
            $mezzo_old->filtro_aria_ext = mb_strtoupper((string) $request->input('aria_ext'));
        }
        if ($request->filled('gomme_ant')) {
            $gomme_ant = Gomma::where('nome', mb_strtoupper((string) $request->input('gomme_ant')))->first();
            $gomme_ant ??= Gomma::create(['nome' => mb_strtoupper((string) $request->input('gomme_ant'))]);
            $mezzo_old->gomme_ant = $gomme_ant->id;
        } else {
            $mezzo_old->gomme_ant = null;
        }

        if ($request->filled('gomme_post')) {
            $gomme_post = Gomma::where('nome', mb_strtoupper((string) $request->input('gomme_post')))->first();
            $gomme_post ??= Gomma::create(['nome' => mb_strtoupper((string) $request->input('gomme_post'))]);
            $mezzo_old->gomme_post = $gomme_post->id;
        } else {
            $mezzo_old->gomme_post = null;
        }

        $totOre = $request->integer('ore');
        if ($totOre === $mezzo_old->tot_ore) {
            $mezzo_old->save();
        } else {
            $mezzo_old->registraLetturaOre($totOre, Date::today());
        }

        return to_route('agraria.vehicle.show', ['id' => $mezzo_old->id])->withSuccess('Mezzo modificato con successo');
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
