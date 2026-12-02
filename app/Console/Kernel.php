<?php

declare(strict_types=1);

namespace App\Console;

use App\Console\Commands\CreateDatabaseCommand;
use App\Console\Commands\DetectPhotoIssuesCommand;
use App\Console\Commands\EmbeddingsTestCommand;
use App\Console\Commands\ExifCheckHashCommand;
use App\Console\Commands\ExifExtractCommand;
use App\Console\Commands\ExifJsonImportCommand;
use App\Console\Commands\FamiglieImportAlfaCommand;
use App\Console\Commands\PersoneAvatarTrovaFotoCommand;
use App\Console\Commands\PersoneImportAvatarDecessiCommand;
use App\Console\Commands\SynchPeopleOnPhotosCommand;
use App\Console\Commands\TranscriptsChunkCommand;
use App\Console\Commands\TranscriptsEmbeddingCommand;
use App\Console\Commands\TranscriptsImportDocxCommand;
use App\Console\Commands\TranscriptsImportExcelCommand;
use App\Console\Commands\TranscriptsImportMp3Command;
use App\Console\Commands\TranscriptsSearchCommand;
use App\Console\Commands\TranscriptsSyncCommand;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

final class Kernel extends ConsoleKernel
{
    /**
     * The Artisan commands provided by your application.
     *
     * @var array
     */
    protected $commands = [
        CreateDatabaseCommand::class,
        EmbeddingsTestCommand::class,
        ExifExtractCommand::class,
        ExifJsonImportCommand::class,
        ExifCheckHashCommand::class,
        SynchPeopleOnPhotosCommand::class,
        FamiglieImportAlfaCommand::class,
        PersoneImportAvatarDecessiCommand::class,
        PersoneAvatarTrovaFotoCommand::class,
        DetectPhotoIssuesCommand::class,
        TranscriptsImportDocxCommand::class,
        TranscriptsSyncCommand::class,
        TranscriptsImportExcelCommand::class,
        TranscriptsImportMp3Command::class,
        TranscriptsChunkCommand::class,
        TranscriptsEmbeddingCommand::class,
        TranscriptsSearchCommand::class,
    ];

    /**
     * Define the application's command schedule.
     */
    protected function schedule(Schedule $schedule): void {}

    /**
     * Register the Closure based commands for the application.
     */
    protected function commands(): void
    {
        require base_path('routes/console.php');
    }
}
