<?php

namespace App\Http\Resources;

use App\Support\MediaUrl;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class QuoteResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $items = $this->relationLoaded('products')
            ? $this->products->map(fn ($item) => $this->mapProduct($item))->values()->all()
            : [];

        $subtotal = collect($items)->sum('line_total');
        $approvedItems = collect($items)->where('approval_status', 'Aprobado');
        $approvedSubtotal = $approvedItems->sum('line_total');
        $freight = $this->freight_cost !== null ? (float) $this->freight_cost : 0.0;
        $tooling = is_numeric($this->tooling_cost) ? (float) $this->tooling_cost : 0.0;

        $status = $this->statusPayload();

        return [
            'id' => $this->id,
            'folio' => $this->folio,
            'version' => $this->version,
            'root_quote_id' => $this->root_quote_id,
            'status' => $status,
            'status_key' => $status['key'],
            'receiver' => $this->receiver,
            'department' => $this->department,
            'currency' => $this->currency,
            'notes' => $this->notes,
            'rejection_reason' => $this->rejection_reason,
            'tooling_cost' => $this->tooling_cost,
            'tooling_cost_stroked' => (bool) $this->is_tooling_cost_stroked,
            'freight_option' => $this->freight_option,
            'freight_cost' => $this->freight_cost,
            'freight_cost_stroked' => (bool) $this->is_freight_cost_stroked,
            'first_production_days' => $this->first_production_days,
            'validity' => $this->validity,
            'payment_terms_notice' => $this->payment_terms_notice,
            'show_breakdown' => (bool) $this->show_breakdown,
            'has_early_payment_discount' => (bool) $this->has_early_payment_discount,
            'discount_percent' => (float) $this->early_payment_discount_amount,
            'early_paid_at' => $this->early_paid_at?->toIso8601String(),
            'authorized_at' => $this->authorized_at?->toIso8601String(),
            'responded_at' => $this->customer_responded_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
            'can_respond' => $this->isAwaitingCustomer(),
            'is_accepted' => $this->isAccepted(),
            'is_rejected' => $this->isRejected(),
            'is_pending' => $this->isPending(),
            'products' => $items,
            'products_count' => $this->products_count ?? count($items),
            'approved_products' => $approvedItems->pluck('id')->values()->all(),
            'totals' => [
                'subtotal' => round($subtotal, 2),
                'approved_subtotal' => round($approvedSubtotal, 2),
                'freight' => $freight,
                'tooling' => $tooling,
                'total' => round($subtotal + $freight + $tooling, 2),
                'approved_total' => round($approvedSubtotal + $freight + $tooling, 2),
            ],
            'signature_url' => $this->relationLoaded('media')
                ? MediaUrl::url($this->getFirstMedia('signature'))
                : null,
            'seller' => $this->whenLoaded('user', fn () => [
                'id' => $this->user->id,
                'name' => $this->user->name,
                'email' => $this->user->email,
            ]),
            'branch' => $this->whenLoaded('branch', fn () => [
                'id' => $this->branch->id,
                'name' => $this->branch->displayName(),
                'client_number' => $this->branch->client_number,
            ]),
        ];
    }

    private function mapProduct($item): array
    {
        $product = $item->relationLoaded('product') ? $item->product : null;
        $media = $item->relationLoaded('media') ? $item->getMedia('custom_product_images') : collect();

        if ($media->isEmpty() && $product && $product->relationLoaded('media')) {
            $media = $product->getMedia('default')->merge($product->getMedia('images'));
        }

        $image = MediaUrl::images($media)[0] ?? null;

        return [
            'id' => $item->id,
            'product_id' => $item->product_id,
            'name' => $item->displayName(),
            'code' => $product?->code,
            'description' => $product?->description,
            'measure_unit' => $item->measureUnit(),
            'quantity' => (float) $item->quantity,
            'price' => (float) $item->unit_price,
            'line_total' => round((float) $item->quantity * (float) $item->unit_price, 2),
            'notes' => $item->notes,
            'show_image' => (bool) $item->show_image,
            'approval_status' => $item->customer_approval_status,
            'has_low_price' => (bool) $item->has_low_price,
            'low_price_reason' => $item->low_price_reason,
            'is_restock' => (bool) $item->is_restock,
            'customization_details' => $item->customization_details,
            'image' => $image['url'] ?? null,
            'images' => MediaUrl::images($media),
        ];
    }

    private function statusPayload(): array
    {
        if ($this->isAccepted()) {
            return ['key' => 'accepted', 'label' => 'Aceptada', 'tone' => 'success'];
        }

        if ($this->isRejected()) {
            return ['key' => 'rejected', 'label' => 'Rechazada', 'tone' => 'danger'];
        }

        return ['key' => 'pending', 'label' => 'Por responder', 'tone' => 'warning'];
    }
}