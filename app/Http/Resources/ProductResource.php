<?php

namespace App\Http\Resources;

use App\Support\MediaUrl;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProductResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $price = $this->whenLoaded('prices', fn () => $this->prices->first());
        $media = $this->getMedia('default')->merge($this->getMedia('images'));
        $images = MediaUrl::images($media);

        return [
            'id' => $this->id,
            'name' => $this->name,
            'code' => $this->code,
            'description' => $this->description,
            'product_type' => $this->product_type,
            'material' => $this->material,
            'measure_unit' => $this->measure_unit,
            'currency' => $price?->currency ?: $this->currency,
            'price' => $price?->price,
            'price_source' => $this->price_source ?? ($price ? 'branch' : null),
            'base_price' => $this->base_price,
            'brand' => $this->whenLoaded('brand', fn () => $this->brand?->name),
            'family' => $this->whenLoaded('family', fn () => $this->family?->name),
            'dimensions' => [
                'large' => $this->large,
                'height' => $this->height,
                'width' => $this->width,
                'diameter' => $this->diameter,
            ],
            'min_quantity' => $this->min_quantity > 0 ? $this->min_quantity : null,
            'max_quantity' => $this->max_quantity > 0 ? $this->max_quantity : null,
            'main_image' => $images[0]['url'] ?? null,
            'images' => $images,
        ];
    }
}
