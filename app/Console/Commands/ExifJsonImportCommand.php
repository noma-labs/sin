<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Photo\Actions\StoreExifIntoDBAction;
use Illuminate\Console\Command;

final class ExifJsonImportCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'exif:import
                                    {file : The path (sub folder of the base app path) where the json file}
                                    { --limit=10}
                                    { --remove-prefix= : Remove this prefix from source_file and directory }';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Extract the exif metadata from the photos and store them into the database';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $file = $this->argument('file');
        $removePrefix = $this->option('remove-prefix');

        $this->info("Reading $file");

        $result = (new StoreExifIntoDBAction)->execute($file, $removePrefix);

        $this->info("Inserted $result->inserted photos");
        if ($result->updated > 0) {
            $this->info("Updated $result->updated photos with a more tagged copy");
        }

        if ($result->duplicates !== []) {
            $this->warn(count($result->duplicates).' copies of a photo not imported, the more tagged file is kept:');
            foreach ($result->duplicates as $duplicate) {
                $this->line("  {$duplicate['skipped']} (copy of {$duplicate['kept']})");
            }
        }

        if ($result->withoutHash !== []) {
            $this->warn(count($result->withoutHash).' files without the hash of the image (not a JPEG) not imported:');
            foreach ($result->withoutHash as $fileWithoutHash) {
                $this->line("  $fileWithoutHash");
            }
        }

        return Command::SUCCESS;
    }
}
