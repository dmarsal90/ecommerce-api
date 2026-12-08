<?php

namespace Tests\Feature\Api;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** Every purchase path takes a variant of the ordered product and never sells more units than exist. */
class PurchaseGuardsTest extends TestCase
{
    use RefreshDatabase;

    private Product $expensive;

    private ProductVariant $cheapVariant;

    protected function setUp(): void
    {
        parent::setUp();

        $common = [
            'category_id' => Category::factory()->create()->id,
            'brand_id' => Brand::factory()->create()->id,
            'is_active' => true,
            'track_quantity' => true,
            'quantity' => 50,
        ];
        $this->expensive = Product::factory()->create([...$common, 'price' => 500]);
        $cheap = Product::factory()->create([...$common, 'price' => 1]);
        ProductVariant::factory()->create(['product_id' => $this->expensive->id, 'price' => 500, 'quantity' => 5, 'is_active' => true]);
        $this->cheapVariant = ProductVariant::factory()->create(['product_id' => $cheap->id, 'price' => 1, 'quantity' => 50, 'is_active' => true]);
    }

    /** @return array<string, array{string}> */
    public static function purchaseRoutes(): array
    {
        return [
            'cart' => ['/api/cart'],
            'order' => ['/api/orders'],
            'payment intent' => ['/api/checkout/payment-intent'],
        ];
    }

    #[DataProvider('purchaseRoutes')]
    public function test_another_products_variant_is_rejected(string $route): void
    {
        $this->actingAs(User::factory()->create())
            ->postJson($route, $this->payload($route, $this->cheapVariant->id))
            ->assertStatus(422)
            ->assertJsonPath('message', 'Product or variant is not available');

        $this->assertSame(0, Order::count());
    }

    #[DataProvider('purchaseRoutes')]
    public function test_a_product_sold_in_variants_cannot_be_bought_without_one(string $route): void
    {
        $this->actingAs(User::factory()->create())
            ->postJson($route, $this->payload($route, null))
            ->assertStatus(422)
            ->assertJsonPath('message', 'Product or variant is not available');

        $this->assertSame(0, Order::count());
    }

    #[DataProvider('orderRoutes')]
    public function test_repeating_a_line_cannot_sell_more_than_the_stock(string $route): void
    {
        $variant = ProductVariant::where('product_id', $this->expensive->id)->sole();
        $payload = $this->payload($route, $variant->id);
        $payload['items'] = array_fill(0, 2, [...$payload['items'][0], 'quantity' => $variant->quantity]);

        $this->actingAs(User::factory()->create())->postJson($route, $payload)->assertStatus(422);

        $this->assertSame(0, Order::count());
        $this->assertSame($variant->quantity, $variant->fresh()->quantity);
    }

    /** @return array<string, array{string}> */
    public static function orderRoutes(): array
    {
        return array_diff_key(self::purchaseRoutes(), ['cart' => true]);
    }

    /** @return array<string, mixed> */
    private function payload(string $route, ?int $variantId): array
    {
        $item = ['product_id' => $this->expensive->id, 'variant_id' => $variantId, 'quantity' => 1];

        $address = [
            'first_name' => 'A', 'last_name' => 'B', 'address_line_1' => 'C 1', 'city' => 'D',
            'state' => 'E', 'postal_code' => '1000', 'country' => 'US',
        ];

        return $route === '/api/cart' ? $item : [
            'items' => [$item],
            'payment_method' => 'bank_transfer',
            'shipping_address' => $address,
            'billing_address' => $address,
        ];
    }
}
