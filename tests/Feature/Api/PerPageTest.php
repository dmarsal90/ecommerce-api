<?php

namespace Tests\Feature\Api;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Collection;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PerPageTest extends TestCase
{
    use RefreshDatabase;

    /** @return array<string, array{string}> */
    public static function listings(): array
    {
        return [
            'brand products' => ['/api/brands/b/products'],
            'category products' => ['/api/categories/c/products'],
            'collection products' => ['/api/collections/k/products'],
        ];
    }

    #[DataProvider('listings')]
    public function test_a_bad_page_size_never_breaks_the_listing(string $url): void
    {
        $category = Category::factory()->create(['slug' => 'c', 'is_active' => true]);
        $brand = Brand::factory()->create(['slug' => 'b', 'is_active' => true]);
        $products = Product::factory()->count(3)->create(['category_id' => $category->id, 'brand_id' => $brand->id, 'is_active' => true]);
        Collection::factory()->create(['slug' => 'k', 'is_active' => true])->products()->attach($products->pluck('id'));

        foreach (['-1' => 20, '0' => 20, 'abc' => 20, '100000' => 100, '2' => 2] as $value => $expected) {
            $this->getJson($url.'?per_page='.$value)->assertOk()->assertJsonPath('meta.per_page', $expected);
        }
        $this->getJson($url.'?per_page[]=5')->assertOk();
    }

    public function test_orders_listing_survives_a_negative_page_size(): void
    {
        $user = User::factory()->create();
        Order::factory()->create(['user_id' => $user->id]);

        $this->actingAs($user)->getJson('/api/orders?per_page=-1')->assertOk()->assertJsonPath('meta.per_page', 20);
    }
}
