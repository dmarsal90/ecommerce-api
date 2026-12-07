<?php

namespace Tests\Feature\Filament;

use App\Filament\Resources\ProductResource\Pages\EditProduct;
use App\Filament\Resources\ProductResource\RelationManagers\ImagesRelationManager;
use App\Models\Product;
use App\Models\ProductAttribute;
use App\Models\ProductAttributeValue;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ProductImagesRelationManagerTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_admin_can_add_a_photo_for_one_colour(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create();
        $admin->assignRole(Role::create(['name' => 'admin', 'guard_name' => 'web']));
        $this->actingAs($admin);

        $color = ProductAttribute::create(['name' => 'Color', 'slug' => 'color', 'type' => 'select', 'is_active' => true]);
        $blue = ProductAttributeValue::create(['attribute_id' => $color->id, 'value' => 'Blue', 'slug' => 'blue', 'is_active' => true]);
        $product = Product::factory()->create();

        Livewire::test(ImagesRelationManager::class, ['ownerRecord' => $product, 'pageClass' => EditProduct::class])
            ->callTableAction('create', data: [
                'path' => UploadedFile::fake()->image('blue.jpg'),
                'alt_text' => 'Blue hoodie',
                'color_value_id' => $blue->id,
                'sort_order' => 1,
            ])
            ->assertHasNoTableActionErrors();

        $image = $product->images()->first();
        $this->assertSame($blue->id, $image->color_value_id);
        $this->assertStringStartsWith('products/', $image->path);
        Storage::disk('public')->assertExists($image->path);
    }
}
