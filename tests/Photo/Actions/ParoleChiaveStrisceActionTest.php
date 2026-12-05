<?php

declare(strict_types=1);

use App\Photo\Actions\ParoleChiaveStrisceAction;

it('divides the argomenti into keywords, joining the words almost always written together, each counted once for each argomento', function (): void {
    $paroleChiave = ParoleChiaveStrisceAction::daArgomenti([
        'PROPAGANDA SERATE PRIMI PIANI',
        'PROPAGANDA PRIMI PIANI FOTO DI GRUPPO',
        'MATRIMONI FOTO DI GRUPPO SERATE',
        'PROPAGANDA SERATE',
        'ADULTI E BAMBINI FOTO DI GRUPPO',
        'BAMBINI PRIMI PIANI BAMBINI',
        'PROPAGANDA SERATE MUSICA',
        ' propaganda  gite ',
    ]);

    expect($paroleChiave)->toBe([
        'PROPAGANDA' => 5,
        'SERATE' => 4,
        'FOTO DI GRUPPO' => 3,
        'PRIMI PIANI' => 3,
        'BAMBINI' => 2,
        'ADULTI' => 1,
        'GITE' => 1,
        'MATRIMONI' => 1,
        'MUSICA' => 1,
    ]);
});
