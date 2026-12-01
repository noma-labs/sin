<?php

declare(strict_types=1);

namespace App\Agraria\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $data
 * @property int|null $ore The increment from the previous total hours, written only by the old rows: it is going to be dropped.
 * @property int|null $tot_ore The reading of the hour meter, empty for the old rows that could not be rebuilt.
 * @property int $mezzo_agricolo
 */
final class StoricoOre extends Model
{
    public $timestamps = false;

    protected $connection = 'db_agraria';

    protected $table = 'storico_ore';

    protected $guarded = [];
}
