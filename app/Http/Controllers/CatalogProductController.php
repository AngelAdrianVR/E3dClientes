<?php

namespace App\Http\Controllers;

use App\Models\Product;

class CatalogProductController extends Controller
{
    public function show(Product $product)
    {
        return redirect()->route('catalog-product-company.show', $product->id);
    }
}