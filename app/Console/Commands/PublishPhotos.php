<?php

namespace App\Console\Commands;

use Database\Seeders\DemoPhoto;
use Illuminate\Console\Command;

class PublishPhotos extends Command
{
    protected $signature = 'photos:publish';

    protected $description = 'Copy the tracked demo and client photos to the public disk (existing files are kept)';

    public function handle(): int
    {
        $this->info(DemoPhoto::publish().' photo(s) copied to the public disk.');

        return self::SUCCESS;
    }
}
