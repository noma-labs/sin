<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The hours history saves the reading of the hour meter (tot_ore): the old increment is no longer written nor read.
 */
return new class extends Migration
{
    public $connection = 'db_agraria';

    public function up(): void
    {
        Schema::connection($this->connection)->table('storico_ore', function (Blueprint $table): void {
            $table->dropColumn('ore');
        });
    }
};
