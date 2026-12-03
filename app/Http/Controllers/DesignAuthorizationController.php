<?php

namespace App\Http\Controllers;

use App\Http\Resources\DesignAuthorizationResource;
use App\Models\DesignAuthorization;
use App\Models\User;
use App\Notifications\BasicNotification;
use App\Notifications\RejectNotification;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class DesignAuthorizationController extends Controller
{
    public function index()
    {
        $designs = $this->visibleQuery(auth()->id())
            ->with([
                'designOrder:id,order_title,status,created_at,due_date,design_category_id',
                'designOrder.media',
                'designOrder.category:id,name',
                'seller:id,name,email',
                'contact.details',
            ])
            ->latest('created_at')
            ->get();

        return inertia('Design/Index', [
            'designs' => DesignAuthorizationResource::collection($designs)->resolve(),
            'summary' => [
                'pending' => (clone $this->visibleQuery(auth()->id()))->whereNull('is_accepted')->count(),
                'accepted' => (clone $this->visibleQuery(auth()->id()))->where('is_accepted', true)->count(),
                'rejected' => (clone $this->visibleQuery(auth()->id()))->where('is_accepted', false)->count(),
            ],
        ]);
    }

    public function show(DesignAuthorization $design_authorization)
    {
        $this->authorizeDesign($design_authorization);

        $design_authorization->load([
            'media',
            'designOrder.media',
            'designOrder.category:id,name',
            'seller:id,name,email',
            'branch:id,name,business_name,client_number',
            'contact.details',
        ]);

        return inertia('Design/Show', [
            'design_authorization' => DesignAuthorizationResource::make($design_authorization)->resolve(),
        ]);
    }

    public function storeSignature(Request $request, DesignAuthorization $design_authorization)
    {
        return $this->acceptDesign($request, $design_authorization);
    }

    public function markAsAcepted(Request $request, DesignAuthorization $design_authorization)
    {
        return $this->acceptDesign($request, $design_authorization);
    }

    public function rejectDesign(Request $request, DesignAuthorization $design_authorization)
    {
        $this->authorizeDesign($design_authorization);
        abort_unless($design_authorization->isPending(), 403);

        $validated = $request->validate([
            'rejection_reason' => 'required_without:rejected_razon|string|min:5|max:500',
            'rejected_razon' => 'required_without:rejection_reason|string|min:5|max:500',
        ]);

        $reason = $validated['rejection_reason'] ?? $validated['rejected_razon'];

        $design_authorization->clearMediaCollection('signature');

        $design_authorization->update([
            'is_accepted' => false,
            'rejection_reason' => $reason,
            'responded_at' => now(),
        ]);

        $this->notifyDesignResponse($design_authorization, rejected: true);

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Diseño rechazado.']);
        }

        return back()->with('success', 'Registramos el rechazo del diseño.');
    }

    public function fetchDesigns()
    {
        $designs = $this->visibleQuery(auth()->id())
            ->with([
                'designOrder:id,order_title,status,created_at,due_date,design_category_id',
                'designOrder.media',
                'designOrder.category:id,name',
                'seller:id,name,email',
                'contact.details',
            ])
            ->latest('created_at')
            ->get();

        return response()->json(['items' => DesignAuthorizationResource::collection($designs)->resolve()]);
    }

    private function acceptDesign(Request $request, DesignAuthorization $design_authorization)
    {
        $this->authorizeDesign($design_authorization);
        abort_unless($design_authorization->isPending(), 403);

        $request->validate([
            'signature' => 'nullable|image|max:4096',
            'signature_id' => 'nullable|integer',
        ]);

        if ($request->hasFile('signature')) {
            $design_authorization->addMediaFromRequest('signature')->toMediaCollection('signature');
        } elseif ($request->filled('signature_id')) {
            $saved = auth()->user()->getMedia('signature')->firstWhere('id', (int) $request->input('signature_id'));

            if (! $saved || ! is_file($saved->getPath())) {
                if ($request->expectsJson()) {
                    return response()->json([
                        'errors' => ['signature' => ['La firma seleccionada ya no está disponible. Dibuja o sube una nueva.']],
                        'message' => 'La firma seleccionada ya no está disponible. Dibuja o sube una nueva.',
                    ], 422);
                }

                return back()->withErrors(['signature' => 'La firma seleccionada ya no está disponible. Dibuja o sube una nueva.']);
            }

            $design_authorization->addMedia($saved->getPath())
                ->preservingOriginal()
                ->toMediaCollection('signature');
        } elseif (! $this->hasUsableSignature($design_authorization)) {
            if ($request->expectsJson()) {
                return response()->json([
                    'errors' => ['signature' => ['Agrega tu firma para autorizar el diseño.']],
                    'message' => 'Agrega tu firma para autorizar el diseño.',
                ], 422);
            }

            return back()->withErrors(['signature' => 'Agrega tu firma para autorizar el diseño.']);
        }

        $contact = $design_authorization->contact;
        $authorizerName = $contact?->display_name
            ?: auth()->user()->displayName();

        DB::transaction(function () use ($design_authorization, $authorizerName) {
            $design_authorization->update([
                'is_accepted' => true,
                'rejection_reason' => null,
                'responded_at' => now(),
                'authorizer_name' => $authorizerName,
            ]);
        });

        $this->notifyDesignResponse($design_authorization, rejected: false);

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Diseño autorizado.']);
        }

        return back()->with('success', '¡Gracias! El diseño fue autorizado.');
    }

    private function visibleQuery(int $branchId): Builder
    {
        return DesignAuthorization::query()
            ->where('branch_id', $branchId)
            ->whereHas('designOrder', fn (Builder $query) => $query->whereIn('status', config('portal.design_visible_order_statuses')));
    }

    private function authorizeDesign(DesignAuthorization $design_authorization): void
    {
        abort_unless((int) $design_authorization->branch_id === (int) auth()->id(), 403);
        abort_unless(
            in_array($design_authorization->designOrder?->status, config('portal.design_visible_order_statuses'), true),
            403
        );
    }

    private function hasUsableSignature(DesignAuthorization $design_authorization): bool
    {
        $media = $design_authorization->getFirstMedia('signature');

        return $media !== null && is_file($media->getPath());
    }

    private function notifyDesignResponse(DesignAuthorization $design_authorization, bool $rejected): void
    {
        $folio = $design_authorization->product_name ?: ('DIS-' . $design_authorization->id);

        $notification = $rejected
            ? new RejectNotification(
                'Diseño rechazado por cliente',
                'Diseño',
                $folio,
                'design-authorization',
                $this->erpDesignUrl()
            )
            : new BasicNotification(
                'Diseño aprobado por cliente',
                'Diseño',
                $folio,
                'design-authorization',
                $this->erpDesignUrl()
            );

        try {
            $design_authorization->seller?->notify($notification);

            User::whereIn('id', config('portal.direction_user_ids'))
                ->get()
                ->each(fn (User $user) => $user->notify($notification));
        } catch (\Throwable $exception) {
            Log::warning('No se pudo enviar la notificación de diseño', [
                'design_authorization_id' => $design_authorization->id,
                'error' => $exception->getMessage(),
            ]);
        }
    }

    private function erpDesignUrl(): string
    {
        return rtrim(config('portal.media_base_url'), '/') . '/design-authorizations';
    }
}