<?php

namespace App\Http\Controllers;

use App\Http\Resources\ProductResource;
use App\Models\Product;
use App\Services\BranchCatalog;

class CatalogProductCompanyController extends Controller
{
    public function __construct(private BranchCatalog $catalog)
    {
    }

    public function index()
    {
        $branchId = auth()->id();

        return inertia('CatalogProductCompany/Index', [
            'products' => ProductResource::collection($this->catalog->products($branchId))->resolve(),
            'suggested_products' => ProductResource::collection($this->catalog->suggestions($branchId, 8))->resolve(),
        ]);
    }

    public function show(Product $product)
    {
        $branchId = auth()->id();

        abort_unless($this->catalog->hasAccess($product, $branchId), 403);

        $this->catalog->loadRelations($product, $branchId);

        return inertia('CatalogProductCompany/Show', [
            'product' => ProductResource::make($product)->resolve(),
        ]);
    }

    public function getSuggested()
    {
        return response()->json([
            'suggested_products' => ProductResource::collection(
                $this->catalog->suggestions(auth()->id(), 20)
            )->resolve(),
        ]);
    }

    public function fetchAll()
    {
        return response()->json([
            'items' => $this->catalog->count(auth()->id()),
        ]);
    }
}