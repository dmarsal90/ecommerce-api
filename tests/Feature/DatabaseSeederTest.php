<?php

namespace Tests\Feature;

use App\Models\Coupon;
use App\Models\Order;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class DatabaseSeederTest extends TestCase
{
    use RefreshDatabase;

    private function seedAsProduction(): void
    {
        Storage::fake('public');
        $this->app->detectEnvironment(fn () => 'production');
        $this->artisan('db:seed', ['--force' => true])->assertSuccessful();
    }

    public function test_a_deployment_gets_no_accounts_discounts_or_sample_activity(): void
    {
        config(['app.admin_email' => null, 'app.admin_password' => null]);

        $this->seedAsProduction();

        $this->assertSame(0, User::count());
        $this->assertSame(0, Coupon::count());
        $this->assertSame(0, Order::count());
        $this->assertSame(0, Review::count());
    }

    public function test_the_first_administrator_comes_from_the_environment(): void
    {
        // Generated on each run, so the repository never holds a password.
        $password = Str::random(32);
        config(['app.admin_email' => 'owner@shop.test', 'app.admin_password' => $password]);

        $this->seedAsProduction();

        $this->assertSame(['owner@shop.test'], User::pluck('email')->all());
        $this->assertTrue(User::sole()->hasRole('admin'));
        $this->assertTrue(Hash::check($password, User::sole()->password));
    }
}
