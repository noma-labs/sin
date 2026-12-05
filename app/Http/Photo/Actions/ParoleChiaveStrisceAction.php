<?php

declare(strict_types=1);

namespace App\Photo\Actions;

use App\Photo\Models\DbfAll;
use Illuminate\Support\Facades\Cache;

/**
 * The keywords of the argomento of the strisce, with how many strisce have each one. The argomento of a striscia is a
 * list of keywords written one after the other (PROPAGANDA SERATE PRIMI PIANI), and some keywords are made of more
 * words (PRIMI PIANI, FOTO DI GRUPPO): two or three words are one keyword when, in the whole catalogue, their first
 * and their last word are almost always written together.
 *
 * Reading the argomento of all the strisce takes a while, and the catalogue changes only with a new import, so the
 * keywords are cached for CACHE_DURATA seconds.
 */
final class ParoleChiaveStrisceAction
{
    public const CACHE_CHIAVE = 'strisce.parole-chiave';

    public const CACHE_DURATA = 86400;

    /** Words written together in at least this share of the uses of their first and of their last word are one keyword. */
    private const QUOTA_INSIEME = 0.8;

    /** Words are one keyword only when they are written together at least these times. */
    private const MINIMO_INSIEME = 3;

    /** The words that join the others (ADULTI E BAMBINI): never a keyword alone, nor at the start or at the end of one. */
    private const PAROLE_DI_LEGAME = ['A', 'AL', 'ALLA', 'CON', 'DA', 'DEI', 'DEL', 'DELLA', 'DELLE', 'DI', 'E', 'GLI', 'I', 'IL', 'IN', 'LA', 'LE', 'LO', 'PER', 'SU'];

    /**
     * The keywords of the argomenti, each counted once for each argomento that has it.
     *
     * @param  array<string>  $argomenti
     * @return array<string, int> keyword => argomenti, the most frequent first, then in alphabetical order
     */
    public static function daArgomenti(array $argomenti): array
    {
        $righe = array_map(self::parole(...), $argomenti);

        $usi = [];
        $coppie = [];
        $terne = [];
        foreach ($righe as $parole) {
            foreach ($parole as $indice => $parola) {
                $usi[$parola] = ($usi[$parola] ?? 0) + 1;
                if (isset($parole[$indice + 1])) {
                    $coppia = $parola.' '.$parole[$indice + 1];
                    $coppie[$coppia] = ($coppie[$coppia] ?? 0) + 1;
                }
                if (isset($parole[$indice + 2])) {
                    $terna = $parola.' '.$parole[$indice + 1].' '.$parole[$indice + 2];
                    $terne[$terna] = ($terne[$terna] ?? 0) + 1;
                }
            }
        }

        $insieme = fn (int $volte, string $gruppo): bool => self::sonoInsieme($gruppo, $volte, $usi);
        $coppie = array_filter($coppie, $insieme, ARRAY_FILTER_USE_BOTH);
        $terne = array_filter($terne, $insieme, ARRAY_FILTER_USE_BOTH);

        $conteggi = [];
        foreach ($righe as $parole) {
            foreach (array_unique(self::paroleChiave($parole, $coppie, $terne)) as $parolaChiave) {
                $conteggi[$parolaChiave] = ($conteggi[$parolaChiave] ?? 0) + 1;
            }
        }
        // a keyword of only digits (1986) is an int key of the array
        uksort($conteggi, fn (int|string $prima, int|string $seconda): int => [-$conteggi[$prima], (string) $prima] <=> [-$conteggi[$seconda], (string) $seconda]);

        return $conteggi;
    }

    /**
     * The keywords of the argomento of all the strisce (cached).
     *
     * @return array<string, int> keyword => strisce, the most frequent first
     */
    public function conteggi(): array
    {
        $inCache = Cache::remember(self::CACHE_CHIAVE, self::CACHE_DURATA, fn (): array => self::daArgomenti(
            DbfAll::query()
                ->toBase()
                ->where('argomento', '<>', '')
                ->pluck('argomento')
                ->map(fn (mixed $argomento): string => is_scalar($argomento) ? (string) $argomento : '')
                ->all(),
        ));

        // the cache gives back mixed: keep only keyword => strisce
        $conteggi = [];
        foreach (is_array($inCache) ? $inCache : [] as $parola => $strisce) {
            if (is_int($strisce)) {
                $conteggi[(string) $parola] = $strisce;
            }
        }

        return $conteggi;
    }

    /**
     * The keywords that contain the text (all of them when it is empty): the ones that start with it first, then the
     * most frequent.
     *
     * @return array<string, int> keyword => strisce
     */
    public function suggerimenti(string $testo, int $quanti): array
    {
        $testo = mb_strtoupper(mb_trim($testo));
        $trovate = array_filter(
            $this->conteggi(),
            fn (int|string $parola): bool => $testo === '' || str_contains((string) $parola, $testo),
            ARRAY_FILTER_USE_KEY,
        );
        // a keyword of only digits (1986) is an int key of the array
        uksort($trovate, fn (int|string $prima, int|string $seconda): int => [! str_starts_with((string) $prima, $testo), -$trovate[$prima], (string) $prima] <=> [! str_starts_with((string) $seconda, $testo), -$trovate[$seconda], (string) $seconda]);

        return array_slice($trovate, 0, $quanti, true);
    }

    /**
     * The words of an argomento, in capital letters.
     *
     * @return list<string>
     */
    private static function parole(string $argomento): array
    {
        return array_values(array_filter(
            preg_split('/\s+/u', mb_strtoupper(mb_trim($argomento))) ?: [],
            fn (string $parola): bool => $parola !== '',
        ));
    }

    /**
     * Whether a group of words is one keyword: written together enough times, and in almost all the uses of its first
     * and of its last word, which are not words that join the others.
     *
     * @param  array<string, int>  $usi  the uses of each word
     */
    private static function sonoInsieme(string $gruppo, int $volte, array $usi): bool
    {
        $parole = explode(' ', $gruppo);
        $prima = $parole[0];
        $ultima = $parole[count($parole) - 1];

        return $volte >= self::MINIMO_INSIEME
            && ! in_array($prima, self::PAROLE_DI_LEGAME, true)
            && ! in_array($ultima, self::PAROLE_DI_LEGAME, true)
            && $volte >= self::QUOTA_INSIEME * ($usi[$prima] ?? 0)
            && $volte >= self::QUOTA_INSIEME * ($usi[$ultima] ?? 0);
    }

    /**
     * The keywords of the words of an argomento, from the left: three words that are one keyword, else two, else one
     * word, without the words that join the others and the ones without a letter or a digit (-).
     *
     * @param  list<string>  $parole
     * @param  array<string, int>  $coppie  the two words that are one keyword
     * @param  array<string, int>  $terne  the three words that are one keyword
     * @return list<string>
     */
    private static function paroleChiave(array $parole, array $coppie, array $terne): array
    {
        $paroleChiave = [];
        $indice = 0;
        $quante = count($parole);
        while ($indice < $quante) {
            $terna = implode(' ', array_slice($parole, $indice, 3));
            $coppia = implode(' ', array_slice($parole, $indice, 2));
            if ($indice + 2 < $quante && isset($terne[$terna])) {
                $paroleChiave[] = $terna;
                $indice += 3;
            } elseif ($indice + 1 < $quante && isset($coppie[$coppia])) {
                $paroleChiave[] = $coppia;
                $indice += 2;
            } else {
                $parola = $parole[$indice];
                if (! in_array($parola, self::PAROLE_DI_LEGAME, true) && preg_match('/[\p{L}\p{N}]/u', $parola) === 1) {
                    $paroleChiave[] = $parola;
                }
                $indice++;
            }
        }

        return $paroleChiave;
    }
}
