<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PublishPhotosTest extends TestCase
{
    public function test_it_copies_the_tracked_photos_once_and_skips_the_credits_file(): void
    {
        Storage::fake('public');

        $this->artisan('photos:publish')->assertSuccessful();

        Storage::disk('public')->assertExists('client/tee-black.png');
        Storage::disk('public')->assertExists('demo/brand-sennitwo.svg');
        Storage::disk('public')->assertMissing('demo/CREDITS.md');

        $this->artisan('photos:publish')->expectsOutput('0 photo(s) copied to the public disk.')->assertSuccessful();
    }
}
