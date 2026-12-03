<?php

namespace App\Http\Resources;

use App\Support\MediaUrl;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DesignAuthorizationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $order = $this->whenLoaded('designOrder');
        $media = $this->relationLoaded('designOrder')
            ? $this->designOrder->getMedia('results')
                ->merge($this->designOrder->getMedia('logo'))
                ->merge($this->designOrder->getMedia('plano'))
                ->merge($this->designOrder->getMedia('design_order_files'))
            : collect();

        return [
            'id' => $this->id,
            'design_order_id' => $this->design_order_id,
            'version' => $this->version,
            'product_name' => $this->product_name,
            'product_type' => $this->product_type,
            'material' => $this->material,
            'color' => $this->color,
            'pantone' => $this->pantoneLabel(),
            'pantone_color' => $this->pantoneColor(),
            'dimensions' => $this->dimensions,
            'production_methods' => $this->production_methods ?? [],
            'specifications' => $this->specifications,
            'logistic_details' => $this->logistic_details,
            'delivery_time' => $this->delivery_time,
            'minimum_volume' => $this->minimum_volume,
            'printing_tooling_cost' => $this->printing_tooling_cost,
            'injection_tooling_cost' => $this->injection_tooling_cost,
            'unit_price' => $this->unit_price,
            'freight_cost' => $this->freight_cost,
            'authorized_at' => $this->authorized_at?->toIso8601String(),
            'responded_at' => $this->responded_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
            'is_accepted' => $this->is_accepted,
            'is_pending' => $this->isPending(),
            'rejection_reason' => $this->rejection_reason,
            'authorizer_name' => $this->authorizer_name,
            'status' => $this->statusPayload(),
            'can_respond' => $this->isPending(),
            'images' => MediaUrl::images($media),
            'documents' => MediaUrl::documents($media),
            'signature_url' => $this->relationLoaded('media')
                ? MediaUrl::url($this->getFirstMedia('signature'))
                : null,
            'order' => $this->whenLoaded('designOrder', fn () => [
                'id' => $this->designOrder->id,
                'title' => $this->designOrder->order_title,
                'status' => $this->designOrder->status,
                'specifications' => $this->designOrder->specifications,
                'created_at' => $this->designOrder->created_at?->toIso8601String(),
                'due_date' => $this->designOrder->due_date?->toIso8601String(),
                'category' => $this->designOrder->relationLoaded('category') ? $this->designOrder->category?->name : null,
            ]),
            'seller' => $this->whenLoaded('seller', fn () => [
                'id' => $this->seller->id,
                'name' => $this->seller->name,
                'email' => $this->seller->email,
            ]),
            'branch' => $this->whenLoaded('branch', fn () => [
                'id' => $this->branch->id,
                'name' => $this->branch->displayName(),
                'client_number' => $this->branch->client_number,
            ]),
            'contact' => $this->whenLoaded('contact', fn () => $this->contact ? [
                'id' => $this->contact->id,
                'name' => $this->contact->display_name,
                'charge' => $this->contact->charge,
                'email' => $this->contact->email,
                'phone' => $this->contact->phone,
            ] : null),
        ];
    }

    private function pantoneLabel(): ?string
    {
        if (! $this->pantone) {
            return null;
        }

        $decoded = json_decode($this->pantone, true);

        if (! is_array($decoded)) {
            return $this->pantone;
        }

        $labels = collect($decoded)
            ->map(fn ($item) => is_array($item) ? ($item['name'] ?? $item['color'] ?? null) : $item)
            ->filter()
            ->values();

        return $labels->isEmpty() ? null : $labels->implode(', ');
    }

    private function pantoneColor(): ?string
    {
        if ($this->pantone_color) {
            return $this->pantone_color;
        }

        $decoded = json_decode((string) $this->pantone, true);

        if (! is_array($decoded)) {
            return null;
        }

        return collect($decoded)
            ->pluck('color')
            ->filter(fn ($color) => is_string($color) && str_starts_with($color, '#'))
            ->first();
    }

    private function statusPayload(): array
    {
        if ($this->is_accepted === true) {
            return ['key' => 'accepted', 'label' => 'Autorizado', 'tone' => 'success'];
        }

        if ($this->is_accepted === false) {
            return ['key' => 'rejected', 'label' => 'Rechazado', 'tone' => 'danger'];
        }

        return ['key' => 'pending', 'label' => 'Por autorizar', 'tone' => 'warning'];
    }
}