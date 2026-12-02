<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Anagrafe\Persona\Actions\TrovaFotoAvatarAction;
use Illuminate\Console\Command;

final class PersoneAvatarTrovaFotoCommand extends Command
{
    protected $signature = 'persone:avatar-trova-foto
                            {--salva : Record the photo found in the avatar; without it nothing is saved}
                            {--soglia=1.5 : The mean difference of grey (0-255) under which the avatar is the same cut as a face}';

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

        $righe = [];
        $esiti = [];
        foreach ($action->daCercare()->get() as $avatar) {
            $esito = $action->cerca($avatar, (float) $soglia);
            $salvata = $salva && $action->salva($avatar, $esito);
            $esiti[$esito['esito']] = ($esiti[$esito['esito']] ?? 0) + 1;
            $righe[] = [
                $avatar->persona_id,
                $avatar->persona->nominativo,
                $esito['esito'].($salvata ? ' (salvata)' : ''),
                $esito['volto'] === null ? '' : "{$esito['volto']->photoId}/{$esito['volto']->indice}",
                $esito['differenza'] === null ? '' : number_format($esito['differenza'], 1),
                $esito['nota'],
            ];
        }
        if ($righe === []) {
            $this->info('No avatar to search: every avatar chosen in the app has its photo.');

            return self::SUCCESS;
        }

        $this->table(['Persona', 'Nominativo', 'Esito', 'Foto/volto', 'Differenza', 'Nota'], $righe);
        $this->table(['Esito', 'Avatar'], collect($esiti)->map(fn (int $quanti, string $esito): array => [$esito, $quanti])->values()->all());
        $this->info($salva ? 'The photos found have been recorded.' : 'Nothing has been saved: run again with --salva to record the photos found.');

        return self::SUCCESS;
    }
}
