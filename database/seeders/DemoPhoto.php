<?php

namespace Database\Seeders;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

/**
 * Demo and client photos live in database/seeders/photos (see CREDITS.md there) and are copied to the public disk
 * by `php artisan photos:publish`, which the database seeder also runs. Records simply have no image without them.
 */
class DemoPhoto
{
    public static function path(string $name, string $ext = 'jpg'): ?string
    {
        return Storage::disk('public')->exists("demo/$name.$ext") ? "demo/$name.$ext" : null;
    }

    /** Copies the tracked photos that are not on the public disk yet and returns how many it copied. */
    public static function publish(): int
    {
        $disk = Storage::disk('public');
        $copied = 0;

        foreach (File::allFiles(database_path('seeders/photos')) as $file) {
            $target = str_replace('\\', '/', $file->getRelativePathname());

            if ($file->getExtension() === 'md' || $disk->exists($target)) {
                continue;
            }

            $disk->put($target, File::get($file->getPathname()));
            $copied++;
        }

        return $copied;
    }
}
