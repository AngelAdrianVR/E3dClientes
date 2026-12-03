<?php

namespace App\Http\Controllers;

use App\Http\Resources\ProductResource;
use App\Http\Resources\QuoteResource;
use App\Http\Resources\DesignAuthorizationResource;
use App\Models\DesignAuthorization;
use App\Models\Quote;
use App\Models\Sale;
use App\Services\BranchCatalog;
use Illuminate\Database\Eloquent\Builder;

class DashboardController extends Controller
{
    public function __construct(private BranchCatalog $catalog)
    {
    }

    public function index()
    {
        $branch = auth()->user();
        $branchId = $branch->id;

        $quotesBase = Quote::query()
            ->where('branch_id', $branchId)
            ->where('is_active', true)
            ->whereNotNull('authorized_at');

        $pendingQuotes = (clone $quotesBase)->where('status', config('portal.quote_pending_status'))->count();
        $acceptedQuotes = (clone $quotesBase)->where('status', config('portal.quote_accepted_status'))->count();

        $recentQuotes = (clone $quotesBase)
            ->with([
                'user:id,name,email',
                'branch:id,name,business_name,client_number',
                'products.product:id,name,code,measure_unit',
            ])
            ->withCount('products')
            ->latest('authorized_at')
            ->take(5)
            ->get();

        $authorizationsBase = $this->visibleAuthorizations($branchId);
        $pendingDesigns = (clone $authorizationsBase)->whereNull('is_accepted')->count();

        $recentAuthorizations = (clone $authorizationsBase)
            ->with(['designOrder:id,order_title,status,created_at', 'designOrder.media', 'seller:id,name'])
            ->latest('created_at')
            ->take(5)
            ->get();

        $totalProducts = $this->catalog->count($branchId);

        $suggestedProducts = ProductResource::collection(
            $this->catalog->suggestions($branchId, 8)
        )->resolve();

        $salesInProgress = $this->salesInProgress($branchId);

        return inertia('Dashboard/Index', [
            'summary' => [
                'pending_quotes' => $pendingQuotes,
                'accepted_quotes' => $acceptedQuotes,
                'pending_designs' => $pendingDesigns,
                'total_products' => $totalProducts,
            ],
            'recent_quotes' => QuoteResource::collection($recentQuotes)->resolve(),
            'recent_authorizations' => DesignAuthorizationResource::collection($recentAuthorizations)->resolve(),
            'sales_in_progress' => $salesInProgress,
            'suggested_products' => $suggestedProducts,
            'client' => [
                'id' => $branch->id,
                'name' => $branch->displayName(),
                'client_number' => $branch->client_number,
            ],
        ]);
    }

    private function visibleAuthorizations(int $branchId)
    {
        return DesignAuthorization::query()
            ->where('branch_id', $branchId)
            ->whereHas('designOrder', fn (Builder $query) => $query->whereIn('status', config('portal.design_visible_order_statuses')));
    }

    private function salesInProgress(int $branchId): array
    {
        $statuses = config('portal.sale_in_progress_statuses');

        $sales = Sale::query()
            ->where('branch_id', $branchId)
            ->whereNotNull('quote_id')
            ->where(function (Builder $query) use ($statuses) {
                $query->whereIn('status', $statuses)
                    ->orWhereHas('saleProducts.productions', fn (Builder $production) => $production->whereNull('finished_at'));
            })
            ->with(['quote:id,root_quote_id,version', 'saleProducts.product:id,name'])
            ->withCount([
                'productions as productions_total',
                'productions as productions_finished' => fn (Builder $query) => $query->whereNotNull('finished_at'),
            ])
            ->latest('updated_at')
            ->take(6)
            ->get();

        return $sales->map(function (Sale $sale) {
            $total = (int) $sale->productions_total;
            $finished = (int) $sale->productions_finished;
            $progress = $total > 0 ? round(($finished / $total) * 100, 1) : 0;

            return [
                'id' => $sale->id,
                'folio' => $sale->quote
                    ? 'COT-' . str_pad((string) $sale->quote->id, 4, '0', STR_PAD_LEFT)
                    : 'ORD-' . str_pad((string) $sale->id, 4, '0', STR_PAD_LEFT),
                'quote_id' => $sale->quote_id,
                'status' => $sale->status,
                'progress' => $progress,
                'products' => $sale->saleProducts->pluck('product.name')->filter()->take(3)->values()->all(),
                'authorized_at' => $sale->authorized_at?->toIso8601String(),
                'updated_at' => $sale->updated_at?->toIso8601String(),
            ];
        })->all();
    }
}
