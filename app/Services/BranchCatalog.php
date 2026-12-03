<?php

namespace App\Services;

use App\Models\BranchPrice;
use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class BranchCatalog
{
    /**
     * Productos con precio vigente de la sucursal. Si el ERP aún no tiene
     * precios capturados, se usa el último precio cotizado como referencia.
     */
    public function products(int $branchId): Collection
    {
        $products = $this->currentPriceProductsQuery($branchId)
            ->with($this->relations($branchId))
            ->orderBy('name')
            ->get();

        if ($products->isNotEmpty()) {
            return $products->each(fn (Product $product) => $product->price_source = 'branch');
        }

        return $this->lastQuotedProducts($branchId);
    }

    public function count(int $branchId): int
    {
        $current = $this->currentPriceProductsQuery($branchId)->count();

        if ($current > 0) {
            return $current;
        }

        return DB::table('quote_products')
            ->join('quotes', 'quotes.id', '=', 'quote_products.quote_id')
            ->where('quotes.branch_id', $branchId)
            ->whereNotNull('quotes.authorized_at')
            ->whereNotNull('quote_products.product_id')
            ->distinct()
            ->count('quote_products.product_id');
    }

    public function suggestions(int $branchId, int $limit = 8): Collection
    {
        $suggested = auth()->user()
            ->suggestedProducts()
            ->with($this->relations($branchId))
            ->whereNull('archived_at')
            ->take($limit)
            ->get();

        if ($suggested->isNotEmpty()) {
            return $suggested->each(fn (Product $product) => $product->price_source = 'branch');
        }

        return $this->products($branchId)->take($limit)->values();
    }

    public function hasAccess(Product $product, int $branchId): bool
    {
        $hasPrice = $product->prices()
            ->where('branch_id', $branchId)
            ->whereNull('valid_to')
            ->exists();

        if ($hasPrice) {
            return true;
        }

        if (auth()->user()->suggestedProducts()->whereKey($product->id)->exists()) {
            return true;
        }

        return DB::table('quote_products')
            ->join('quotes', 'quotes.id', '=', 'quote_products.quote_id')
            ->where('quotes.branch_id', $branchId)
            ->whereNotNull('quotes.authorized_at')
            ->where('quote_products.product_id', $product->id)
            ->exists();
    }

    public function loadRelations(Product $product, int $branchId): Product
    {
        $product->load($this->relations($branchId));

        if ($product->prices->isEmpty()) {
            $quoted = DB::table('quote_products')
                ->join('quotes', 'quotes.id', '=', 'quote_products.quote_id')
                ->where('quotes.branch_id', $branchId)
                ->whereNotNull('quotes.authorized_at')
                ->where('quote_products.product_id', $product->id)
                ->orderByDesc('quotes.id')
                ->orderByDesc('quote_products.id')
                ->first(['quote_products.unit_price', 'quotes.currency']);

            if ($quoted) {
                $product->setRelation('prices', collect([
                    new BranchPrice(['price' => $quoted->unit_price, 'currency' => $quoted->currency ?: 'MXN']),
                ]));
                $product->price_source = 'quote';
            }
        } else {
            $product->price_source = 'branch';
        }

        return $product;
    }

    private function currentPriceProductsQuery(int $branchId): Builder
    {
        return Product::query()
            ->whereNull('archived_at')
            ->where('is_sellable', true)
            ->whereHas('prices', fn (Builder $query) => $query
                ->where('branch_id', $branchId)
                ->whereNull('valid_to'));
    }

    private function lastQuotedProducts(int $branchId): Collection
    {
        $quoted = DB::table('quote_products')
            ->join('quotes', 'quotes.id', '=', 'quote_products.quote_id')
            ->where('quotes.branch_id', $branchId)
            ->whereNotNull('quotes.authorized_at')
            ->whereNotNull('quote_products.product_id')
            ->orderByDesc('quotes.id')
            ->orderByDesc('quote_products.id')
            ->get(['quote_products.product_id', 'quote_products.unit_price', 'quotes.currency'])
            ->unique('product_id')
            ->keyBy('product_id');

        if ($quoted->isEmpty()) {
            return collect();
        }

        return Product::query()
            ->whereIn('id', $quoted->keys())
            ->whereNull('archived_at')
            ->with($this->relations($branchId, false))
            ->get()
            ->each(function (Product $product) use ($quoted) {
                $row = $quoted->get($product->id);

                $product->setRelation('prices', collect([
                    new BranchPrice(['price' => $row->unit_price, 'currency' => $row->currency ?: 'MXN']),
                ]));
                $product->price_source = 'quote';
            })
            ->sortBy('name')
            ->values();
    }

    private function relations(int $branchId, bool $withPrices = true): array
    {
        $relations = [
            'brand:id,name',
            'family:id,name',
            'media',
        ];

        if ($withPrices) {
            $relations['prices'] = fn ($query) => $query
                ->where('branch_id', $branchId)
                ->whereNull('valid_to')
                ->latest('valid_from');
        }

        return $relations;
    }
}
