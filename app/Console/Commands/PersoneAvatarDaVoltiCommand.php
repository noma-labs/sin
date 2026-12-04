<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Anagrafe\Persona\Actions\SalvaAvatarPersonaAction;
use App\Anagrafe\Persona\Models\Persona;
use App\Photo\Actions\CodaAvatarAction;
use App\Photo\Actions\VoltiPersonaAction;
use App\Photo\DataTransferObjects\Volto;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * Gives an avatar to the persone of the photos still without one, born before a year, from the face the page of the
 * faces suggests (VoltiPersonaAction): the most recent face large enough for a sharp avatar, or the largest one when
 * none is. A persona that already has an avatar is never touched.
 */
final class PersoneAvatarDaVoltiCommand extends Command
{
    protected $signature = 'persone:avatar-da-volti
                            {--salva : Save the avatars; without it nothing is saved}
                            {--nati-prima-del=1990 : Only the persone born before the 1st of January of this year}
                            {--lato-minimo=0 : Skip the persone whose suggested face is narrower than these pixels in the original photo}';

    protected $description = 'Give an avatar to the persone without one, from the face suggested among their tagged faces';

    public function handle(CodaAvatarAction $coda, VoltiPersonaAction $voltiPersona, SalvaAvatarPersonaAction $salvaAvatar): int
    {
        if (! extension_loaded('gd')) {
            $this->error('The PHP extension gd is missing: enable `extension=gd` in php.ini.');

            return self::FAILURE;
        }
        $anno = $this->option('nati-prima-del');
        if (! is_numeric($anno) || (int) $anno <= 1800) {
            $this->error('--nati-prima-del must be a year after 1800.');

            return self::FAILURE;
        }
        $latoMinimo = $this->option('lato-minimo');
        if (! is_numeric($latoMinimo) || (int) $latoMinimo < 0) {
            $this->error('--lato-minimo must be a number of pixels from 0.');

            return self::FAILURE;
        }
        $salva = (bool) $this->option('salva');

        $persone = $this->personeDaFare($coda, (int) $anno);
        if ($persone === []) {
            $this->info("No persona born before {$anno} in the photos is without an avatar.");

            return self::SUCCESS;
        }

        $esiti = [];
        foreach ($persone as $posizione => $persona) {
            $volto = $this->voltoConsigliato($voltiPersona->execute($persona));
            $esito = match (true) {
                ! $volto instanceof Volto => 'nessun volto',
                $volto->latoPx < (int) $latoMinimo => 'volto troppo piccolo',
                ! $salva => 'da salvare',
                default => $this->salva($persona, $volto, $salvaAvatar),
            };
            $esiti[$esito] = ($esiti[$esito] ?? 0) + 1;
            // one line per persona as soon as it is done, the long runs are not silent
            $this->line(implode(' · ', array_filter([
                sprintf('[%d/%d] persona %d %s', $posizione + 1, count($persone), $persona->id, $persona->nominativo),
                'nata il '.Date::parse($persona->data_nascita)->format('d/m/Y'),
                $esito,
                $volto === null ? '' : "foto {$volto->photoId} volto {$volto->indice}",
                $volto === null ? '' : "{$volto->latoPx} px",
                $volto === null ? '' : ($volto->data === null ? 'senza data' : 'del '.$volto->data->format('d/m/Y')),
            ])));
        }

        $this->table(['Esito', 'Persone'], collect($esiti)->map(fn (int $quante, string $esito): array => [$esito, $quante])->values()->all());
        $this->info($salva ? 'The avatars have been saved.' : 'Nothing has been saved: run again with --salva to save the avatars.');

        return self::SUCCESS;
    }

    /**
     * The persone of the photos without an avatar born before the 1st of January of $anno, by cognome and nome. A data
     * di nascita before 1800 is a placeholder, not a date, and is left out.
     *
     * @return list<Persona>
     */
    private function personeDaFare(CodaAvatarAction $coda, int $anno): array
    {
        $persone = Persona::query();
        $persone->whereKey($coda->idsDaFare())
            ->where('data_nascita', '>=', '1800-01-01')
            ->where('data_nascita', '<', sprintf('%04d-01-01', $anno))
            ->orderBy('cognome')
            ->orderBy('nome');

        return array_values($persone->get()->all());
    }

    /**
     * @param  list<Volto>  $volti
     */
    private function voltoConsigliato(array $volti): ?Volto
    {
        foreach ($volti as $volto) {
            if ($volto->consigliato) {
                return $volto;
            }
        }

        return null;
    }

    /**
     * Cuts the avatar around the face from the original photo, as the page of the faces saves it.
     *
     * @return string the esito
     */
    private function salva(Persona $persona, Volto $volto, SalvaAvatarPersonaAction $salvaAvatar): string
    {
        $originali = Storage::disk('photos');
        if (! $originali->exists($volto->sourceFile)) {
            return 'foto originale mancante';
        }

        try {
            $salvaAvatar->execute($persona, $originali->path($volto->sourceFile), $volto->riquadro(), $volto->photoId, $volto->data === null ? null : Date::instance($volto->data));
        } catch (RuntimeException) {
            return 'foto originale illeggibile';
        }

        return 'salvato';
    }
}
