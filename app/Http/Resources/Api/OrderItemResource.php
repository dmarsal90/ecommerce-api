<?php

namespace App\Http\Resources\Api;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderItemResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'order_id' => $this->order_id,
            'product_id' => $this->product_id,
            'variant_id' => $this->variant_id,
            'quantity' => $this->quantity,
            'price' => $this->price,
            'compare_at_price' => $this->compare_at_price,
            'total' => $this->total,
            'product_name' => $this->product_name,
            'variant_name' => $this->variant_name,
            'sku' => $this->sku,
            'product' => $this->whenLoaded('product', function () {
                // The photos of the colour that was ordered come first, as in the cart.
                $product = (new ProductResource($this->product))->resolve();
                $images = $this->product->imagesFor($this->relationLoaded('variant') ? $this->variant : null);
                $product['images'] = ProductImageResource::collection($images)->resolve();

                return $product;
            }),
            'variant' => $this->whenLoaded('variant', fn () => new ProductVariantResource($this->variant)),
        ];
    }
}
