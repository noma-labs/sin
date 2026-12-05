<?php

declare(strict_types=1);

namespace App\Photo\Controllers;

use App\Photo\Actions\ParoleChiaveStrisceAction;
use App\Photo\DataTransferObjects\DiarioStrisce;
use App\Photo\Models\DbfAll;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

final class StripesController
{
    private const STRISCE_PER_PAGINA = 24;

    /** The keywords of the argomento and the località suggested while writing in their filters. */
    private const SUGGERIMENTI = 15;

    /** The fotogrammi shown on the film of a striscia in the list of the strisce. */
    private const FOTOGRAMMI_IN_PELLICOLA = 8;

    /** The formats of the strisce: the source and its label. */
    private const FORMATI = [
        'foto' => 'Foto analogiche',
        'slide' => 'Slide',
        'dia120' => 'Dia 120',
    ];

    /**
     * The strisce as a diary: each striscia with its first fotogrammi, grouped by its year (or by the hundreds of its
     * number), from the oldest.
     */
    public function index(Request $request): View
    {
        $perNumero = $request->string('order')->toString() === 'datnum';
        // the group of a striscia: its year, or the digits of its number without the last two (00001A and 00001 are both
        // in 000xx), null when the number does not start with digits
        $gruppo = $perNumero
            ? "LEFT(REGEXP_SUBSTR(datnum, '^[0-9]+'), GREATEST(CHAR_LENGTH(REGEXP_SUBSTR(datnum, '^[0-9]+')) - 2, 1))"
            : 'YEAR(data)';

        // withCount() selects the columns of the strisce with the count: the group is added after it
        $strisce = $this->strisceFiltrate($request)
            ->withCount('photos')
            ->with(['photos' => fn ($query) => $query->orderBy('file_name')->orderBy('id')->limit(self::FOTOGRAMMI_IN_PELLICOLA)]);
        $strisce->selectRaw("{$gruppo} AS gruppo");
        if ($perNumero) {
            $strisce->orderBy('datnum')->orderBy('source')->orderBy('id');
        } else {
            $strisce->orderByRaw('ISNULL(data), data')->orderBy('datnum')->orderBy('id');
        }
        $pagina = $strisce->paginate(self::STRISCE_PER_PAGINA)->withQueryString();

        $gruppi = $this->strisceFiltrate($request)
            ->toBase()
            ->selectRaw("{$gruppo} AS gruppo, COUNT(*) AS `count`")
            ->groupBy('gruppo')
            ->orderByRaw($perNumero ? 'MIN(datnum)' : 'ISNULL(gruppo), gruppo')
            ->get();

        $diario = DiarioStrisce::daPagina($pagina, $gruppi, $perNumero);

        return view('photo.stripe.index', [
            'pagina' => $pagina,
            'gruppi' => $diario->gruppi,
            'indice' => $diario->indice,
            'perNumero' => $perNumero,
            'formati' => self::FORMATI,
            'fotogrammiInPellicola' => self::FOTOGRAMMI_IN_PELLICOLA,
            'anni' => DbfAll::query()->toBase()->selectRaw('DISTINCT YEAR(data) AS anno')->whereNotNull('data')->orderBy('anno')->pluck('anno'),
            'paroleChiaveScelte' => $this->paroleChiaveScelte($request),
            'localitaScelta' => $this->localitaScelta($request),
            'filtriAttivi' => $this->filtriAttivi($request),
        ]);
    }

    /**
     * A striscia with all its fotogrammi in their order (the name of the file), and the strisce before and after it in
     * the order of the numbers, in the same format.
     */
    public function show(DbfAll $stripe): View
    {
        $stripe->load(['photos' => fn ($query) => $query->orderBy('file_name')->orderBy('id')]);

        return view('photo.stripe.show', [
            'striscia' => $stripe,
            'formato' => self::FORMATI[$stripe->source] ?? $stripe->source,
            'precedente' => DbfAll::query()
                ->where('source', $stripe->source)
                ->where(function (Builder $query) use ($stripe): void {
                    $query->where('datnum', '<', $stripe->datnum)
                        ->orWhere(function (Builder $query) use ($stripe): void {
                            $query->where('datnum', $stripe->datnum)->where('id', '<', $stripe->id);
                        });
                })
                ->orderByDesc('datnum')
                ->orderByDesc('id')
                ->first(),
            'successiva' => DbfAll::query()
                ->where('source', $stripe->source)
                ->where(function (Builder $query) use ($stripe): void {
                    $query->where('datnum', '>', $stripe->datnum)
                        ->orWhere(function (Builder $query) use ($stripe): void {
                            $query->where('datnum', $stripe->datnum)->where('id', '>', $stripe->id);
                        });
                })
                ->orderBy('datnum')
                ->orderBy('id')
                ->first(),
        ]);
    }

    /**
     * The keywords of the argomento or the località that contain the text written in their filter, each with how many
     * strisce have it: the ones that start with the text first, then the most frequent.
     */
    public function suggerimenti(Request $request, ParoleChiaveStrisceAction $paroleChiave): JsonResponse
    {
        /** @var array{campo: 'argomento'|'localita', q?: string|null} $richiesta */
        $richiesta = $request->validate([
            'campo' => ['required', Rule::in(['argomento', 'localita'])],
            'q' => ['nullable', 'string', 'max:100'],
        ]);
        $testo = mb_trim((string) ($richiesta['q'] ?? ''));

        $valori = $richiesta['campo'] === 'argomento'
            ? $paroleChiave->suggerimenti($testo, self::SUGGERIMENTI)
            : $this->localitaSuggerite($testo);

        return response()->json(array_map(
            fn (int|string $valore, int $conteggio): array => ['valore' => (string) $valore, 'conteggio' => $conteggio],
            array_keys($valori),
            array_values($valori),
        ));
    }

    /**
     * The strisce chosen by the filters: the year, the format, the keywords of the argomento (all of them), the
     * località, the search and the checks of their fotogrammi.
     *
     * @return Builder<DbfAll>
     */
    private function strisceFiltrate(Request $request): Builder
    {
        $anno = $request->string('year')->trim()->toString();
        $formato = $request->string('source')->trim()->toString();
        $cerca = $request->string('q')->trim()->toString();
        $localita = $this->localitaScelta($request);

        $strisce = DbfAll::query();
        if ($anno !== '') {
            $strisce->whereYear('data', $anno);
        }
        if ($formato !== '') {
            $strisce->where('source', $formato);
        }
        // a whole keyword among the ones of the argomento, written one after the other with spaces: MESSE is not PROMESSE
        foreach ($this->paroleChiaveScelte($request) as $parolaChiave) {
            $strisce->whereRaw("CONCAT(' ', REPLACE(argomento, '  ', ' '), ' ') LIKE ?", ['% '.addcslashes($parolaChiave, '%_\\').' %']);
        }
        if ($localita !== '') {
            $strisce->whereRaw('TRIM(localita) = ?', [$localita]);
        }
        if ($request->boolean('no_photos')) {
            $strisce->doesntHave('photos');
        }
        if ($request->boolean('mismatch')) {
            $strisce->whereRaw('nfo IS NOT NULL AND nfo <> (SELECT COUNT(*) FROM photos p WHERE p.dbf_id = dbf_all.id)');
        }
        if ($cerca !== '') {
            $strisce->where(function (Builder $query) use ($cerca): void {
                foreach (['datnum', 'anum', 'localita', 'argomento', 'descrizione'] as $colonna) {
                    $query->orWhere($colonna, 'like', "%{$cerca}%");
                }
            });
        }

        return $strisce;
    }

    /**
     * The località that contain the text, each with how many strisce have it.
     *
     * @return array<string, int> località => strisce
     */
    private function localitaSuggerite(string $testo): array
    {
        $localita = [];
        $righe = DbfAll::query()
            ->toBase()
            ->selectRaw('TRIM(localita) AS valore, COUNT(*) AS conteggio')
            ->where('localita', '<>', '')
            ->when($testo !== '', fn ($query) => $query->where('localita', 'like', '%'.addcslashes($testo, '%_\\').'%'))
            ->groupByRaw('TRIM(localita)')
            ->orderByRaw('TRIM(localita) LIKE ? DESC', [addcslashes($testo, '%_\\').'%'])
            ->orderByDesc('conteggio')
            ->orderBy('valore')
            ->limit(self::SUGGERIMENTI)
            ->get();
        foreach ($righe as $riga) {
            $localita[(string) $riga->valore] = (int) $riga->conteggio;
        }

        return $localita;
    }

    /**
     * The keywords of the argomento chosen in the filter, in capital letters as in the catalogue.
     *
     * @return list<string>
     */
    private function paroleChiaveScelte(Request $request): array
    {
        $scelte = $request->query('argomento', []);

        return array_values(array_unique(array_filter(
            array_map(fn (mixed $parola): string => is_string($parola) ? mb_strtoupper(mb_trim($parola)) : '', is_array($scelte) ? $scelte : [$scelte]),
            fn (string $parola): bool => $parola !== '',
        )));
    }

    private function localitaScelta(Request $request): string
    {
        return $request->string('localita')->trim()->toString();
    }

    /**
     * The filters chosen, each with the address of the page without it.
     *
     * @return list<array{etichetta: string, url: string}>
     */
    private function filtriAttivi(Request $request): array
    {
        $senza = fn (string $parametro): string => $request->fullUrlWithoutQuery([$parametro, 'page']);
        $filtri = [];

        $cerca = $request->string('q')->trim()->toString();
        if ($cerca !== '') {
            $filtri[] = ['etichetta' => '«'.$cerca.'»', 'url' => $senza('q')];
        }
        $paroleChiave = $this->paroleChiaveScelte($request);
        foreach ($paroleChiave as $parolaChiave) {
            $filtri[] = [
                'etichetta' => 'Argomento: '.$parolaChiave,
                'url' => $request->fullUrlWithQuery(['argomento' => array_values(array_diff($paroleChiave, [$parolaChiave])), 'page' => null]),
            ];
        }
        if ($this->localitaScelta($request) !== '') {
            $filtri[] = ['etichetta' => 'Località: '.$this->localitaScelta($request), 'url' => $senza('localita')];
        }
        $formato = self::FORMATI[$request->string('source')->toString()] ?? null;
        if ($formato !== null) {
            $filtri[] = ['etichetta' => $formato, 'url' => $senza('source')];
        }
        $anno = $request->string('year')->trim()->toString();
        if ($anno !== '') {
            $filtri[] = ['etichetta' => $anno, 'url' => $senza('year')];
        }
        if ($request->boolean('no_photos')) {
            $filtri[] = ['etichetta' => 'Senza fotogrammi', 'url' => $senza('no_photos')];
        }
        if ($request->boolean('mismatch')) {
            $filtri[] = ['etichetta' => 'Fotogrammi mancanti o in più', 'url' => $senza('mismatch')];
        }

        return $filtri;
    }
}
