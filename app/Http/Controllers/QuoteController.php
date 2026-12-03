<?php

namespace App\Http\Controllers;

use App\Http\Resources\QuoteResource;
use App\Models\Product;
use App\Models\Quote;
use App\Models\QuoteProduct;
use App\Models\Sale;
use App\Models\User;
use App\Notifications\BasicNotification;
use App\Notifications\QuoteRequestNotification;
use App\Notifications\RejectNotification;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class QuoteController extends Controller
{
    public function index()
    {
        $branchId = auth()->id();

        $quotes = $this->quotesQuery($branchId)
            ->with([
                'user:id,name,email',
                'branch:id,name,business_name,client_number',
                'products.product:id,name,code,measure_unit',
            ])
            ->withCount('products')
            ->latest('authorized_at')
            ->get();

        return inertia('Quote/Index', [
            'quotes' => QuoteResource::collection($quotes)->resolve(),
            'summary' => [
                'pending' => (clone $this->quotesQuery($branchId))->where('status', config('portal.quote_pending_status'))->count(),
                'accepted' => (clone $this->quotesQuery($branchId))->where('status', config('portal.quote_accepted_status'))->count(),
                'rejected' => (clone $this->quotesQuery($branchId))->where('status', config('portal.quote_rejected_status'))->count(),
            ],
        ]);
    }

    public function show(Quote $quote)
    {
        $this->authorizeQuote($quote);

        $quote->load([
            'media',
            'user:id,name,email',
            'branch:id,name,business_name,client_number',
            'products' => fn ($query) => $query->orderBy('id'),
            'products.product.media',
            'products.media',
        ]);

        return inertia('Quote/SpanishTemplate', [
            'quote' => QuoteResource::make($quote)->resolve(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'notes' => 'nullable|string|max:500',
            'items' => 'required_without:selectedProducts|array|min:1',
            'items.*.product_id' => 'required_with:items|integer|exists:products,id',
            'items.*.quantity' => 'required_with:items|numeric|min:1',
            'selectedProducts' => 'required_without:items|array|min:1',
            'selectedProducts.*.id' => 'required_with:selectedProducts|integer|exists:products,id',
            'selectedProducts.*.quantity' => 'required_with:selectedProducts|numeric|min:1',
        ]);

        $items = $data['items'] ?? collect($data['selectedProducts'])
            ->map(fn ($item) => ['product_id' => $item['id'], 'quantity' => $item['quantity']])
            ->values()
            ->all();

        $branch = auth()->user();
        $contact = $branch->contacts()->with('details')->orderByDesc('is_primary')->first();

        $quote = DB::transaction(function () use ($branch, $contact, $items, $data) {
            $sellerId = $branch->account_manager_id
                && User::whereKey($branch->account_manager_id)->exists()
                    ? $branch->account_manager_id
                    : null;

            $quote = Quote::create([
                'status' => config('portal.quote_pending_status'),
                'branch_id' => $branch->id,
                'user_id' => $sellerId,
                'receiver' => $contact?->name,
                'department' => $contact?->charge,
                'currency' => 'MXN',
                'first_production_days' => 'Por confirmar',
                'freight_option' => 'Por cuenta del cliente',
                'tooling_cost' => '0.00',
                'notes' => $data['notes'] ?? null,
                'created_by_customer' => true,
                'is_active' => true,
                'version' => 1,
                'is_spanish_template' => true,
            ]);

            $quote->root_quote_id = $quote->id;
            $quote->save();

            $products = Product::query()
                ->whereIn('id', collect($items)->pluck('product_id'))
                ->with(['prices' => fn ($query) => $query
                    ->where('branch_id', $branch->id)
                    ->whereNull('valid_to')
                    ->latest('valid_from')])
                ->get()
                ->keyBy('id');

            $currency = $products
                ->map(fn (Product $product) => $product->prices->first()?->currency)
                ->filter()
                ->first() ?? 'MXN';

            if ($currency !== $quote->currency) {
                $quote->update(['currency' => $currency]);
            }

            foreach ($items as $item) {
                $product = $products->get($item['product_id']);

                if (! $product) {
                    continue;
                }

                $price = (float) ($product->prices->first()?->price ?? $product->base_price ?? 0);

                if ($price <= 0) {
                    $lastQuoted = DB::table('quote_products')
                        ->join('quotes', 'quotes.id', '=', 'quote_products.quote_id')
                        ->where('quotes.branch_id', $branch->id)
                        ->whereNotNull('quotes.authorized_at')
                        ->where('quote_products.product_id', $product->id)
                        ->orderByDesc('quotes.id')
                        ->orderByDesc('quote_products.id')
                        ->value('quote_products.unit_price');

                    $price = (float) ($lastQuoted ?? 0);
                }

                QuoteProduct::create([
                    'quote_id' => $quote->id,
                    'product_id' => $product->id,
                    'quantity' => $item['quantity'],
                    'unit_price' => $price,
                    'has_low_price' => $price <= 0,
                    'show_image' => true,
                    'customer_approval_status' => 'Pendiente',
                ]);
            }

            return $quote;
        });

        $this->notifyQuoteRequest($quote);

        return redirect()
            ->route('catalog-product-company.index')
            ->with('success', 'Tu solicitud de cotización fue enviada. Te contactaremos muy pronto.');
    }

    public function storeSignature(Request $request, Quote $quote)
    {
        return $this->acceptQuote($request, $quote);
    }

    public function markAsAcepted(Request $request, Quote $quote)
    {
        return $this->acceptQuote($request, $quote);
    }

    public function rejectQuote(Request $request, Quote $quote)
    {
        $this->authorizeQuote($quote);
        abort_unless($quote->isAwaitingCustomer(), 403);

        $validated = $request->validate([
            'rejection_reason' => 'required_without:rejected_razon|string|min:5|max:500',
            'rejected_razon' => 'required_without:rejection_reason|string|min:5|max:500',
        ]);

        $reason = $validated['rejection_reason'] ?? $validated['rejected_razon'];

        DB::transaction(function () use ($quote, $reason) {
            $quote->clearMediaCollection('signature');

            $quote->update([
                'status' => config('portal.quote_rejected_status'),
                'rejection_reason' => $reason,
                'customer_responded_at' => now(),
            ]);

            $quote->products()->update(['customer_approval_status' => 'Rechazado']);
        });

        $this->notifyQuoteResponse($quote, rejected: true);

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Cotización rechazada.']);
        }

        return back()->with('success', 'Registramos el rechazo de la cotización.');
    }

    public function fetchQuotes()
    {
        $quotes = $this->quotesQuery(auth()->id())
            ->with([
                'user:id,name,email',
                'branch:id,name,business_name,client_number',
                'products.product:id,name,code,measure_unit',
            ])
            ->withCount('products')
            ->latest('authorized_at')
            ->take(20)
            ->get();

        return response()->json(['items' => QuoteResource::collection($quotes)->resolve()]);
    }

    public function getItemsByPage($currentPage)
    {
        $offset = max(0, (int) $currentPage) * 20;

        $quotes = $this->quotesQuery(auth()->id())
            ->with('products.product:id,name,code,measure_unit')
            ->withCount('products')
            ->latest('authorized_at')
            ->skip($offset)
            ->take(20)
            ->get();

        return response()->json(['items' => QuoteResource::collection($quotes)->resolve()]);
    }

    public function fetchAll()
    {
        return response()->json(['items' => $this->quotesQuery(auth()->id())->count()]);
    }

    public function fetchInProcessQuotes()
    {
        $sales = Sale::query()
            ->where('branch_id', auth()->id())
            ->whereNotNull('quote_id')
            ->with(['quote:id,root_quote_id,version', 'saleProducts.product:id,name'])
            ->withCount([
                'productions as productions_total',
                'productions as productions_finished' => fn (Builder $query) => $query->whereNotNull('finished_at'),
            ])
            ->latest()
            ->paginate(10);

        return response()->json(['items' => $sales]);
    }

    private function acceptQuote(Request $request, Quote $quote)
    {
        $this->authorizeQuote($quote);
        abort_unless($quote->isAwaitingCustomer(), 403);

        $request->validate([
            'approved_products' => 'nullable',
            'signature' => 'nullable|image|max:4096',
            'signature_id' => 'nullable|integer',
        ]);

        $approvedIds = $this->parseApprovedProducts($request->input('approved_products'));

        if (empty($approvedIds)) {
            $approvedIds = $quote->products()->pluck('id')->all();
        }

        $validIds = $quote->products()->whereIn('id', $approvedIds)->pluck('id')->all();

        if (empty($validIds)) {
            return $this->validationError($request, 'Selecciona al menos un producto para aprobar.');
        }

        if ($request->hasFile('signature')) {
            $quote->addMediaFromRequest('signature')->toMediaCollection('signature');
        } elseif ($request->filled('signature_id')) {
            $saved = auth()->user()->getMedia('signature')->firstWhere('id', (int) $request->input('signature_id'));

            if (! $saved || ! is_file($saved->getPath())) {
                return $this->validationError($request, 'La firma seleccionada ya no está disponible. Dibuja o sube una nueva.');
            }

            $quote->addMedia($saved->getPath())
                ->preservingOriginal()
                ->toMediaCollection('signature');
        } elseif (! $this->hasUsableSignature($quote)) {
            return $this->validationError($request, 'Agrega tu firma para autorizar la cotización.');
        }

        DB::transaction(function () use ($quote, $validIds) {
            $quote->products()->update(['customer_approval_status' => 'Rechazado']);
            $quote->products()->whereIn('id', $validIds)->update(['customer_approval_status' => 'Aprobado']);

            $quote->update([
                'status' => config('portal.quote_accepted_status'),
                'rejection_reason' => null,
                'customer_responded_at' => now(),
            ]);
        });

        $this->notifyQuoteResponse($quote, rejected: false);

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Cotización aceptada.',
                'signature_url' => $quote->getFirstMedia('signature')?->getUrl(),
            ]);
        }

        return back()->with('success', '¡Gracias! Tu cotización fue aceptada.');
    }

    private function parseApprovedProducts($value): array
    {
        if (is_array($value)) {
            return array_values(array_filter(array_map('intval', $value)));
        }

        if (is_string($value) && $value !== '') {
            return array_values(array_filter(array_map('intval', explode(',', $value))));
        }

        return [];
    }

    private function validationError(Request $request, string $message)
    {
        if ($request->expectsJson()) {
            return response()->json(['errors' => ['signature' => [$message]], 'message' => $message], 422);
        }

        return back()->withErrors(['signature' => $message]);
    }

    private function quotesQuery(int $branchId): Builder
    {
        return Quote::query()
            ->where('branch_id', $branchId)
            ->where('is_active', true)
            ->whereNotNull('authorized_at');
    }

    private function authorizeQuote(Quote $quote): void
    {
        abort_unless((int) $quote->branch_id === (int) auth()->id(), 403);
        abort_unless($quote->authorized_at !== null, 403);
    }

    private function hasUsableSignature(Quote $quote): bool
    {
        $media = $quote->getFirstMedia('signature');

        return $media !== null && is_file($media->getPath());
    }

    private function notifyQuoteRequest(Quote $quote): void
    {
        $this->sendNotification(
            $quote,
            new QuoteRequestNotification(
                'Cotización solicitada por cliente',
                'Cotización',
                $quote->folio,
                'quote',
                $this->erpQuoteUrl()
            )
        );
    }

    private function notifyQuoteResponse(Quote $quote, bool $rejected): void
    {
        $notification = $rejected
            ? new RejectNotification(
                'Cotización rechazada por cliente',
                'Cotización',
                $quote->folio,
                'quote',
                $this->erpQuoteUrl()
            )
            : new BasicNotification(
                'Cotización aprobada por cliente',
                'Cotización',
                $quote->folio,
                'quote',
                $this->erpQuoteUrl()
            );

        $this->sendNotification($quote, $notification);
    }

    private function sendNotification(Quote $quote, $notification): void
    {
        try {
            $quote->user?->notify($notification);

            User::whereIn('id', config('portal.direction_user_ids'))
                ->get()
                ->each(fn (User $user) => $user->notify($notification));
        } catch (\Throwable $exception) {
            Log::warning('No se pudo enviar la notificación de cotización', [
                'quote_id' => $quote->id,
                'error' => $exception->getMessage(),
            ]);
        }
    }

    private function erpQuoteUrl(): string
    {
        return rtrim(config('portal.media_base_url'), '/') . '/quotes';
    }
}