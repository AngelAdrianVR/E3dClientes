<?php

use App\Http\Controllers\CatalogProductCompanyController;
use App\Http\Controllers\CatalogProductController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DesignAuthorizationController;
use App\Http\Controllers\MediaController;
use App\Http\Controllers\QuoteController;
use App\Http\Controllers\SignatureController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', 'login');

Route::middleware([
    'auth:sanctum',
    config('jetstream.auth_session'),
    'verified',
])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Catálogo del cliente
    Route::get('catalog-product-company', [CatalogProductCompanyController::class, 'index'])->name('catalog-product-company.index');
    Route::get('catalog-product-company-get-suggested', [CatalogProductCompanyController::class, 'getSuggested'])->name('catalog-product-company.get-suggested');
    Route::get('catalog-product-company-fetch-all', [CatalogProductCompanyController::class, 'fetchAll'])->name('catalog-product-company.fetch-all');
    Route::get('catalog-product-company/{product}', [CatalogProductCompanyController::class, 'show'])->name('catalog-product-company.show');

    Route::get('catalog-products/{product}', [CatalogProductController::class, 'show'])->name('catalog-products.show');

    // Cotizaciones
    Route::get('quotes', [QuoteController::class, 'index'])->name('quotes.index');
    Route::post('quotes', [QuoteController::class, 'store'])->name('quotes.store');
    Route::get('quotes-fetch', [QuoteController::class, 'fetchQuotes'])->name('quotes.fetch');
    Route::get('quotes-fetch-all', [QuoteController::class, 'fetchAll'])->name('quotes.fetch-all');
    Route::get('quotes-fetch-in-process', [QuoteController::class, 'fetchInProcessQuotes'])->name('quotes.fetch-in-process');
    Route::get('quotes-get-by-page/{currentPage}', [QuoteController::class, 'getItemsByPage'])->name('quotes.get-by-page');
    Route::post('quotes-store-signature/{quote}', [QuoteController::class, 'storeSignature'])->name('quotes.store-signature');
    Route::put('quotes-mark-as-acepted/{quote}', [QuoteController::class, 'markAsAcepted'])->name('quotes.acepted');
    Route::put('quotes-reject/{quote}', [QuoteController::class, 'rejectQuote'])->name('quotes.reject');
    Route::get('quotes/{quote}', [QuoteController::class, 'show'])->name('quotes.show');

    // Autorizaciones de diseño
    Route::get('designs', [DesignAuthorizationController::class, 'index'])->name('designs.index');
    Route::get('designs-fetch', [DesignAuthorizationController::class, 'fetchDesigns'])->name('designs.fetch');
    Route::post('designs-store-signature/{design_authorization}', [DesignAuthorizationController::class, 'storeSignature'])->name('designs.store-signature');
    Route::put('designs-mark-as-acepted/{design_authorization}', [DesignAuthorizationController::class, 'markAsAcepted'])->name('designs.acepted');
    Route::put('designs-reject/{design_authorization}', [DesignAuthorizationController::class, 'rejectDesign'])->name('designs.reject');
    Route::get('designs/{design_authorization}', [DesignAuthorizationController::class, 'show'])->name('designs.show');

    // Firmas guardadas del cliente
    Route::get('signatures-get-signatures', [SignatureController::class, 'getSignatures'])->name('signatures.get-signatures');
    Route::post('signatures-guardar-firma', [SignatureController::class, 'saveSignInServer'])->name('signatures.save-sign');
    Route::delete('signatures/{media}', [SignatureController::class, 'destroy'])->name('signatures.delete-sign');

    // Archivos propios del portal (firmas)
    Route::get('media/{media}', [MediaController::class, 'show'])->name('media.show');
});
