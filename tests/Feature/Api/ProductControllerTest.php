<?php

namespace Tests\Feature\Api;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductAttribute;
use App\Models\ProductAttributeValue;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_list_products(): void
    {
        $category = Category::factory()->create(['is_active' => true]);
        $brand = Brand::factory()->create(['is_active' => true]);

        Product::factory()->count(5)->create([
            'category_id' => $category->id,
            'brand_id' => $brand->id,
            'is_active' => true,
        ]);

        $response = $this->getJson('/api/products');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    '*' => ['id', 'name', 'slug', 'sku', 'price', 'category', 'brand', 'images'],
                ],
                'meta' => ['current_page', 'last_page', 'per_page', 'total'],
                'links' => ['first', 'last', 'prev', 'next'],
            ]);
    }

    public function test_can_filter_products_by_category(): void
    {
        $category1 = Category::factory()->create(['slug' => 'category-1', 'is_active' => true]);
        $category2 = Category::factory()->create(['slug' => 'category-2', 'is_active' => true]);
        $brand = Brand::factory()->create(['is_active' => true]);

        Product::factory()->create(['category_id' => $category1->id, 'brand_id' => $brand->id, 'is_active' => true]);
        Product::factory()->create(['category_id' => $category2->id, 'brand_id' => $brand->id, 'is_active' => true]);

        $response = $this->getJson('/api/products?category=category-1');

        $response->assertStatus(200);
        $data = $response->json('data');
        $this->assertCount(1, $data);
        $this->assertEquals($category1->id, $data[0]['category']['id']);
    }

    public function test_can_filter_products_by_brand(): void
    {
        $category = Category::factory()->create(['is_active' => true]);
        $brand1 = Brand::factory()->create(['slug' => 'brand-1', 'is_active' => true]);
        $brand2 = Brand::factory()->create(['slug' => 'brand-2', 'is_active' => true]);

        Product::factory()->create(['category_id' => $category->id, 'brand_id' => $brand1->id, 'is_active' => true]);
        Product::factory()->create(['category_id' => $category->id, 'brand_id' => $brand2->id, 'is_active' => true]);

        $response = $this->getJson('/api/products?brand=brand-1');

        $response->assertStatus(200);
        $data = $response->json('data');
        $this->assertCount(1, $data);
        $this->assertEquals($brand1->id, $data[0]['brand']['id']);
    }

    public function test_can_filter_products_by_price_range(): void
    {
        $category = Category::factory()->create(['is_active' => true]);
        $brand = Brand::factory()->create(['is_active' => true]);

        Product::factory()->create(['category_id' => $category->id, 'brand_id' => $brand->id, 'price' => 10, 'is_active' => true]);
        Product::factory()->create(['category_id' => $category->id, 'brand_id' => $brand->id, 'price' => 50, 'is_active' => true]);
        Product::factory()->create(['category_id' => $category->id, 'brand_id' => $brand->id, 'price' => 100, 'is_active' => true]);

        $response = $this->getJson('/api/products?min_price=20&max_price=80');

        $response->assertStatus(200);
        $data = $response->json('data');
        $this->assertCount(1, $data);
        $this->assertEquals(50, $data[0]['price']);
    }

    public function test_can_search_products(): void
    {
        $category = Category::factory()->create(['is_active' => true]);
        $brand = Brand::factory()->create(['is_active' => true]);

        Product::factory()->create(['category_id' => $category->id, 'brand_id' => $brand->id, 'name' => 'Red T-Shirt', 'is_active' => true]);
        Product::factory()->create(['category_id' => $category->id, 'brand_id' => $brand->id, 'name' => 'Blue Jeans', 'is_active' => true]);
        Product::factory()->create(['category_id' => $category->id, 'brand_id' => $brand->id, 'name' => 'Green Hat', 'is_active' => true]);

        $response = $this->getJson('/api/products?search=Red');

        $response->assertStatus(200);
        $data = $response->json('data');
        $this->assertCount(1, $data);
        $this->assertStringContainsString('Red', $data[0]['name']);
    }

    public function test_can_sort_products(): void
    {
        $category = Category::factory()->create(['is_active' => true]);
        $brand = Brand::factory()->create(['is_active' => true]);

        Product::factory()->create(['category_id' => $category->id, 'brand_id' => $brand->id, 'price' => 50, 'is_active' => true]);
        Product::factory()->create(['category_id' => $category->id, 'brand_id' => $brand->id, 'price' => 10, 'is_active' => true]);
        Product::factory()->create(['category_id' => $category->id, 'brand_id' => $brand->id, 'price' => 100, 'is_active' => true]);

        $response = $this->getJson('/api/products?sort=price_asc');

        $response->assertStatus(200);
        $data = $response->json('data');
        $this->assertEquals(10, $data[0]['price']);
        $this->assertEquals(50, $data[1]['price']);
        $this->assertEquals(100, $data[2]['price']);
    }

    public function test_can_get_featured_products(): void
    {
        $category = Category::factory()->create(['is_active' => true]);
        $brand = Brand::factory()->create(['is_active' => true]);

        Product::factory()->create(['category_id' => $category->id, 'brand_id' => $brand->id, 'is_featured' => true, 'is_active' => true]);
        Product::factory()->create(['category_id' => $category->id, 'brand_id' => $brand->id, 'is_featured' => false, 'is_active' => true]);

        $response = $this->getJson('/api/products/featured');

        $response->assertStatus(200);
        $data = $response->json('data');
        $this->assertCount(1, $data);
        $this->assertTrue($data[0]['is_featured']);
    }

    public function test_can_get_new_arrivals(): void
    {
        $category = Category::factory()->create(['is_active' => true]);
        $brand = Brand::factory()->create(['is_active' => true]);

        Product::factory()->count(10)->create(['category_id' => $category->id, 'brand_id' => $brand->id, 'is_active' => true]);

        $response = $this->getJson('/api/products/new-arrivals');

        $response->assertStatus(200);
        $data = $response->json('data');
        $this->assertCount(8, $data);
    }

    public function test_can_get_on_sale_products(): void
    {
        $category = Category::factory()->create(['is_active' => true]);
        $brand = Brand::factory()->create(['is_active' => true]);

        Product::factory()->create([
            'category_id' => $category->id,
            'brand_id' => $brand->id,
            'price' => 50,
            'compare_at_price' => 100,
            'is_active' => true,
        ]);
        Product::factory()->create([
            'category_id' => $category->id,
            'brand_id' => $brand->id,
            'price' => 50,
            'compare_at_price' => null,
            'is_active' => true,
        ]);

        $response = $this->getJson('/api/products/on-sale');

        $response->assertStatus(200);
        $data = $response->json('data');
        $this->assertCount(1, $data);
        $this->assertNotNull($data[0]['compare_at_price']);
        $this->assertLessThan($data[0]['compare_at_price'], $data[0]['price']);
    }

    public function test_product_photos_expose_the_colour_they_belong_to(): void
    {
        $category = Category::factory()->create(['is_active' => true]);
        $brand = Brand::factory()->create(['is_active' => true]);
        $color = ProductAttribute::create(['name' => 'Color', 'slug' => 'color', 'type' => 'select', 'is_active' => true]);
        $blue = ProductAttributeValue::create(['attribute_id' => $color->id, 'value' => 'Blue', 'slug' => 'blue', 'is_active' => true]);
        $product = Product::factory()->create(['category_id' => $category->id, 'brand_id' => $brand->id, 'slug' => 'hoodie', 'is_active' => true]);
        $product->images()->create(['path' => 'products/blue.jpg', 'sort_order' => 1, 'color_value_id' => $blue->id]);
        $product->images()->create(['path' => 'products/all.jpg', 'sort_order' => 2]);

        $images = $this->getJson('/api/products/hoodie')->assertOk()->json('data.images');

        $this->assertSame(['blue', null], array_column($images, 'color'));
    }

    public function test_product_exposes_its_material(): void
    {
        $category = Category::factory()->create(['is_active' => true]);
        $brand = Brand::factory()->create(['is_active' => true]);
        Product::factory()->create([
            'category_id' => $category->id,
            'brand_id' => $brand->id,
            'slug' => 'cotton-tee',
            'material' => '100% Cotton',
            'is_active' => true,
        ]);

        $this->getJson('/api/products/cotton-tee')->assertOk()->assertJsonPath('data.material', '100% Cotton');
    }

    public function test_can_get_product_by_slug(): void
    {
        $category = Category::factory()->create(['is_active' => true]);
        $brand = Brand::factory()->create(['is_active' => true]);
        $product = Product::factory()->create([
            'category_id' => $category->id,
            'brand_id' => $brand->id,
            'slug' => 'test-product',
            'is_active' => true,
        ]);
        ProductImage::factory()->create(['product_id' => $product->id]);

        $response = $this->getJson('/api/products/test-product');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => ['id', 'name', 'slug', 'sku', 'description', 'price', 'category', 'brand', 'images', 'variants'],
            ]);
        $this->assertEquals('test-product', $response->json('data.slug'));
    }

    public function test_cannot_get_inactive_product(): void
    {
        $category = Category::factory()->create(['is_active' => true]);
        $brand = Brand::factory()->create(['is_active' => true]);
        $product = Product::factory()->create([
            'category_id' => $category->id,
            'brand_id' => $brand->id,
            'slug' => 'inactive-product',
            'is_active' => false,
        ]);

        $response = $this->getJson('/api/products/inactive-product');

        $response->assertStatus(404);
    }

    public function test_can_get_related_products(): void
    {
        $category = Category::factory()->create(['is_active' => true]);
        $brand = Brand::factory()->create(['is_active' => true]);

        $product = Product::factory()->create(['category_id' => $category->id, 'brand_id' => $brand->id, 'is_active' => true]);
        Product::factory()->count(5)->create(['category_id' => $category->id, 'brand_id' => $brand->id, 'is_active' => true]);

        $response = $this->getJson("/api/products/{$product->slug}/related");

        $response->assertStatus(200);
        $data = $response->json('data');
        $this->assertCount(4, $data);
        foreach ($data as $related) {
            $this->assertNotEquals($product->id, $related['id']);
        }
    }

    public function test_can_filter_products_by_color_and_size_on_the_same_variant(): void
    {
        $color = ProductAttribute::create(['name' => 'Color', 'slug' => 'color']);
        $size = ProductAttribute::create(['name' => 'Size', 'slug' => 'size']);
        $black = ProductAttributeValue::create(['attribute_id' => $color->id, 'value' => 'Black', 'slug' => 'black']);
        $large = ProductAttributeValue::create(['attribute_id' => $size->id, 'value' => 'L', 'slug' => 'l']);
        $small = ProductAttributeValue::create(['attribute_id' => $size->id, 'value' => 'S', 'slug' => 's']);

        $match = Product::factory()->create(['is_active' => true]);
        $other = Product::factory()->create(['is_active' => true]);
        $this->variantWith($match, [$black, $large]);
        $this->variantWith($other, [$black, $small]);

        $this->getJson('/api/products?color[]=black&size[]=l')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $match->id);

        $this->getJson('/api/products?color[]=nope')->assertUnprocessable();
    }

    public function test_lists_color_and_size_options(): void
    {
        $color = ProductAttribute::create(['name' => 'Color', 'slug' => 'color']);
        ProductAttributeValue::create(['attribute_id' => $color->id, 'value' => 'Black', 'slug' => 'black', 'color_code' => '#000000']);

        $this->getJson('/api/products/filters')
            ->assertOk()
            ->assertJsonPath('colors.0.slug', 'black')
            ->assertJsonPath('sizes', []);
    }

    private function variantWith(Product $product, array $values): void
    {
        $variant = ProductVariant::factory()->create(['product_id' => $product->id, 'is_active' => true]);
        $variant->attributeValues()->attach(collect($values)->pluck('id'));
    }

    public function test_product_images_are_returned_as_loadable_urls_in_order(): void
    {
        $product = Product::factory()->create(['is_active' => true]);
        $product->images()->create(['path' => 'demo/second.jpg', 'alt_text' => null, 'sort_order' => 2]);
        $product->images()->create(['path' => 'demo/first.jpg', 'alt_text' => 'Front', 'sort_order' => 1]);
        $product->images()->create(['path' => 'https://cdn.example/remote.jpg', 'sort_order' => 3]);

        $images = $this->getJson("/api/products/{$product->slug}")->assertOk()->json('data.images');

        $this->assertSame(['Front', null, null], array_column($images, 'alt'));
        $this->assertStringEndsWith('/storage/demo/first.jpg', $images[0]['url']);
        $this->assertSame([1, 2, 3], array_column($images, 'position'));
        $this->assertSame('https://cdn.example/remote.jpg', $images[2]['url']);
    }

    public function test_size_options_follow_their_sort_order_not_the_alphabet(): void
    {
        $size = ProductAttribute::create(['name' => 'Size', 'slug' => 'size']);
        foreach (['XL' => 4, 'S' => 2, 'M' => 3, 'XS' => 1] as $value => $order) {
            ProductAttributeValue::create(['attribute_id' => $size->id, 'value' => $value, 'slug' => strtolower($value), 'sort_order' => $order]);
        }

        $this->getJson('/api/products/filters')->assertOk()
            ->assertJsonPath('sizes.*.value', ['XS', 'S', 'M', 'XL']);
    }
}
