<?php

declare(strict_types=1);

namespace App\Anagrafe\Famiglia\Controllers;

use App\Anagrafe\Famiglia\Actions\CreateFamigliaAction;
use App\Anagrafe\Famiglia\Models\Famiglia;
use App\Anagrafe\Famiglia\Models\TipoFamiglia;
use App\Anagrafe\Persona\Models\Persona;
use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Attributes\Controllers\Middleware;
use Illuminate\Validation\Rule;
use stdClass;

#[Middleware('auth')]
final class FamilyController
{
    #[Middleware('can:popolazione.persona.visualizza')]
    public function index(Request $request): View
    {
        $interni = Persona::idsInterni();
        $tutteLeFamiglie = $request->query('famiglie') === 'tutte';
        $tuttiIComponenti = $request->query('componenti') === 'tutti';
        $tuttiSingle = $request->query('single') === 'tutti';

        $famiglie = Famiglia::query()
            ->withCount([
                'componentiAttuali as componenti_nel_nucleo',
                ($tuttiIComponenti ? 'componenti' : 'componentiAttuali').' as numero_componenti',
            ])
            ->withExists(['componentiAttuali as in_nomadelfia' => function (Builder $query): void {
                $query->whereIn('persone.id', Persona::queryIdsInterni());
            }]);
        if (! $tutteLeFamiglie) {
            $famiglie->inNomadelfia();
        }
        $famiglie->orderBy('nome_famiglia');
        $famigliePerTipo = $famiglie->get()->groupBy(fn (Famiglia $famiglia): string => $famiglia->tipo->value ?? '');

        $colonne = collect(TipoFamiglia::cases())
            ->mapWithKeys(fn (TipoFamiglia $tipo): array => [$tipo->nome() => $famigliePerTipo->get($tipo->value, collect())]);
        if ($famigliePerTipo->has('')) {
            $colonne->put('Senza tipo', $famigliePerTipo->get(''));
        }

        $singleMaschio = Famiglia::single()->maschio()
            ->when(! $tuttiSingle, fn ($query) => $query->whereIn('persone.id', Persona::queryIdsInterni()));
        $singleFemmine = Famiglia::single()->femmina()
            ->when(! $tuttiSingle, fn ($query) => $query->whereIn('persone.id', Persona::queryIdsInterni()));

        $famigliaError = Famiglia::famigliaConErrore()->filter(fn (stdClass $errore): bool => $errore->results !== []);

        return view('anagrafe.famiglie.index',
            compact('colonne', 'singleMaschio', 'singleFemmine', 'famigliaError', 'interni', 'tutteLeFamiglie', 'tuttiIComponenti', 'tuttiSingle'));
    }

    #[Middleware('can:popolazione.persona.inserisci')]
    public function create(Request $request): View
    {
        $tipoScelto = $request->old('tipo', $request->query('tipo'));
        $tipo = (is_string($tipoScelto) ? TipoFamiglia::tryFrom($tipoScelto) : null) ?? TipoFamiglia::Coniugi;
        $persona = $request->filled('persona') ? Persona::query()->find($request->integer('persona')) : null;
        $isMoglie = $tipo === TipoFamiglia::Coniugi && $persona?->sesso === 'F';
        $capofamigliaId = $this->selectedPersone($request->old('capofamiglia') ?? ($isMoglie ? null : $persona?->id));
        $moglieId = $this->selectedPersone($request->old('moglie') ?? ($isMoglie ? $persona->id : null));
        $figliNatiId = $this->selectedPersone($request->old('figli_nati'));
        $figliAccoltiId = $this->selectedPersone($request->old('figli_accolti'));
        $aggregatiId = $this->selectedPersone($request->old('aggregati'));

        return view('anagrafe.famiglie.new', compact('tipo', 'capofamigliaId', 'moglieId', 'figliNatiId', 'figliAccoltiId', 'aggregatiId'));
    }

    #[Middleware('can:popolazione.persona.inserisci')]
    public function store(Request $request, CreateFamigliaAction $action): RedirectResponse
    {
        $tipo = $request->enum('tipo', TipoFamiglia::class);
        $isConiugi = $tipo === TipoFamiglia::Coniugi;
        $genitori = array_values(array_map(intval(...), array_filter([$request->input('capofamiglia'), $isConiugi ? $request->input('moglie') : null], is_numeric(...))));

        $validated = $request->validate([
            'tipo' => ['required', Rule::enum(TipoFamiglia::class)],
            'nome_famiglia' => ['nullable', 'string', Rule::unique('db_nomadelfia.famiglie', 'nome_famiglia')],
            'data_creazione' => ['nullable', 'date'],
            'capofamiglia' => ['bail', $isConiugi ? 'required_without:moglie' : 'required', 'nullable', 'integer', $this->hasSesso($tipo?->sessoCapofamiglia() ?? 'M',
                $tipo?->isMamma() === true ? 'La mamma deve essere una donna.' : 'Il capofamiglia deve essere un uomo.')],
            'moglie' => [Rule::excludeIf(! $isConiugi), 'bail', 'nullable', 'integer', $this->hasSesso('F', 'La moglie deve essere una donna.')],
            'figli_nati' => ['array'],
            'figli_nati.*' => ['bail', 'integer', 'distinct', $this->canBeFiglio($genitori)],
            'figli_accolti' => ['array'],
            'figli_accolti.*' => ['bail', 'integer', 'distinct', Rule::notIn((array) $request->input('figli_nati', [])), $this->canBeFiglio($genitori)],
            'aggregati' => ['array'],
            'aggregati.*' => ['bail', 'integer', 'distinct', Rule::notIn([...(array) $request->input('figli_nati', []), ...(array) $request->input('figli_accolti', [])]), $this->canBeFiglio($genitori)],
        ], [
            'tipo.required' => 'Il tipo della famiglia è obbligatorio.',
            'nome_famiglia.unique' => 'Esiste già una famiglia con questo nome.',
            'capofamiglia.required' => 'Il capofamiglia è obbligatorio.',
            'capofamiglia.required_without' => 'Indica almeno uno tra il marito e la moglie.',
            'figli_accolti.*.not_in' => 'Un figlio non può essere sia nato che accolto.',
            'aggregati.*.not_in' => 'Un aggregato non può essere anche figlio nato o accolto.',
        ]);

        $famiglia = $action->execute(
            TipoFamiglia::from($validated['tipo']),
            $request->filled('data_creazione') ? $request->date('data_creazione') : null,
            isset($validated['capofamiglia']) ? Persona::query()->whereKey($validated['capofamiglia'])->firstOrFail() : null,
            isset($validated['moglie']) ? Persona::query()->whereKey($validated['moglie'])->firstOrFail() : null,
            array_values(Persona::query()->findMany($validated['figli_nati'] ?? [])->all()),
            array_values(Persona::query()->findMany($validated['figli_accolti'] ?? [])->all()),
            $validated['nome_famiglia'] ?? null,
            array_values(Persona::query()->findMany($validated['aggregati'] ?? [])->all()),
        );

        return to_route('anagrafe.families.show', $famiglia->id)->with('success', "Famiglia $famiglia->nome_famiglia creata con successo");
    }

    #[Middleware('can:popolazione.persona.visualizza')]
    public function show(string $id): View
    {
        $famiglia = Famiglia::query()->findOrFail($id);

        return view('anagrafe.famiglie.show', [
            'famiglia' => $famiglia,
            'genitori' => $famiglia->componenti()
                ->wherePivotIn('posizione_famiglia', ['CAPO FAMIGLIA', 'MOGLIE'])
                ->reorder()
                ->orderByPivot('posizione_famiglia')
                ->with('avatar')
                ->get(),
            'figliNelNucleo' => $famiglia->figliAttuali()->with('avatar')->get(),
            'figliFuoriNucleo' => $famiglia->figli()->wherePivot('stato', '0')->with('avatar')->get(),
            'componentiNelNucleo' => $famiglia->componentiAttuali()->with('avatar')->get(),
            'inNomadelfia' => $famiglia->componentiAttuali()->whereIn('persone.id', Persona::queryIdsInterni())->exists(),
            'gruppoAttuale' => $famiglia->gruppoFamiliareAttuale(),
        ]);
    }

    /**
     * Corrects the nome, the tipo and the data_creazione of the famiglia. With torna_indietro the response goes back to
     * the page of the form (the percorso of the profile of a persona), otherwise to the page of the famiglia.
     */
    #[Middleware('can:popolazione.persona.modifica')]
    public function update(Request $request, $id)
    {
        $request->validate([
            'nome_famiglia' => ['required'],
            'tipo' => ['nullable', Rule::enum(TipoFamiglia::class)],
            'data_creazione' => ['nullable', 'date'],
        ], [
            'nome_famiglia.required' => 'Il nome della fmaiglia è obbligatorio.',
            'tipo.enum' => 'Il tipo della famiglia non esiste.',
        ]);
        $famiglia = Famiglia::findorfail($id);

        $famiglia->nome_famiglia = $request->nome_famiglia;
        $famiglia->tipo = $request->enum('tipo', TipoFamiglia::class);
        $famiglia->data_creazione = $request->data_creazione;
        $ritorno = $request->boolean('torna_indietro') ? back() : to_route('anagrafe.families.show', ['id' => $id]);
        if ($famiglia->save()) {
            return $ritorno->withSuccess("Famiglia $famiglia->nome_famiglia aggiornata con successo");
        }

        return $ritorno->withErrors("Errore. Famiglia $famiglia->nome_famiglia non aggioranta");

    }

    /**
     * Returns the persone to preselect in a search-persona: the ones submitted before a validation error, or the one the famiglia starts from.
     *
     * @return list<int>
     */
    private function selectedPersone(mixed $input): array
    {
        return array_values(array_map(intval(...), array_filter((array) $input, is_numeric(...))));
    }

    /**
     * Validates only the sex of the person: a genitore can be a minor, deceased or already capofamiglia or sposato in another famiglia, to record the storico.
     */
    private function hasSesso(string $sesso, string $message): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) use ($sesso, $message): void {
            if (Persona::query()->whereKey($value)->value('sesso') !== $sesso) {
                $fail($message);
            }
        };
    }

    /**
     * Validates that the figlio exists and is not one of the genitori. A figlio already in another famiglia attuale is allowed:
     * the new famiglia records him in the storico, outside the nucleo.
     *
     * @param  list<int>  $genitori
     */
    private function canBeFiglio(array $genitori): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) use ($genitori): void {
            $figlio = Persona::query()->whereKey($value)->first();
            if ($figlio === null) {
                $fail('Il figlio non esiste in anagrafe.');

                return;
            }
            if (in_array($figlio->id, $genitori, true)) {
                $fail("$figlio->nominativo non può essere sia genitore che figlio.");
            }
        };
    }
}
