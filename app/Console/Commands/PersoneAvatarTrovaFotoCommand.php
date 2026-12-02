<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Anagrafe\Persona\Actions\TrovaFotoAvatarAction;
use Illuminate\Console\Command;

final class PersoneAvatarTrovaFotoCommand extends Command
{
    protected $signature = 'persone:avatar-trova-foto
                            {--salva : Record the photo found in the avatar; without it nothing is saved}
                            {--soglia=1.5 : The mean difference of grey (0-255) under which the avatar is the same cut as a face}
                            {--originali : Cut again from the original photos the faces never shown by the page of the faces (slow: seconds per photo)}';

    protected $description = 'Find the photo of the archive each avatar chosen in the app was cut from, and record it with the square cut and when the photo was taken';

    public function handle(TrovaFotoAvatarAction $action): int
    {
        if (! extension_loaded('gd')) {
            $this->error('The PHP extension gd is missing: enable `extension=gd` in php.ini.');

            return self::FAILURE;
        }
        $soglia = $this->option('soglia');
        if (! is_numeric($soglia) || (float) $soglia < 0) {
            $this->error('--soglia must be a number from 0 to 255.');

            return self::FAILURE;
        }
        $salva = (bool) $this->option('salva');
        $originali = (bool) $this->option('originali');

        $avatars = $action->daCercare()->get();
        if ($avatars->isEmpty()) {
            $this->info('No avatar to search: every avatar chosen in the app has its photo.');

            return self::SUCCESS;
        }

        $esiti = [];
        foreach ($avatars->values() as $posizione => $avatar) {
            $esito = $action->cerca($avatar, (float) $soglia, $originali);
            $salvata = $salva && $action->salva($avatar, $esito);
            $esiti[$esito['esito']] = ($esiti[$esito['esito']] ?? 0) + 1;
            // one line per avatar as soon as it is searched, the long searches are not silent
            $this->line(implode(' · ', array_filter([
                sprintf('[%d/%d] persona %d %s', $posizione + 1, $avatars->count(), $avatar->persona_id, $avatar->persona->nominativo),
                $esito['esito'].($salvata ? ' (salvata)' : ''),
                $esito['volto'] === null ? '' : "foto {$esito['volto']->photoId} volto {$esito['volto']->indice}",
                $esito['differenza'] === null ? '' : 'differenza '.number_format($esito['differenza'], 1),
                $esito['nota'],
            ])));
        }

        $this->table(['Esito', 'Avatar'], collect($esiti)->map(fn (int $quanti, string $esito): array => [$esito, $quanti])->values()->all());
        $this->info($salva ? 'The photos found have been recorded.' : 'Nothing has been saved: run again with --salva to record the photos found.');

        return self::SUCCESS;
    }
}
