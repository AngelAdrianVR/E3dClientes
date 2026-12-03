<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    public function share(Request $request): array
    {
        $user = $request->user();

        return array_merge(parent::share($request), [
            'auth' => [
                'user' => $user ? [
                    'id' => $user->id,
                    'name' => $user->displayName(),
                    'client_number' => $user->client_number,
                    'business_name' => $user->business_name,
                    'status' => $user->status,
                    'initials' => $this->initials($user->displayName()),
                ] : null,
            ],
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
            ],
            'portal' => [
                'app_name' => config('app.name'),
                'media_base_url' => config('portal.media_base_url'),
            ],
        ]);
    }

    private function initials(string $name): string
    {
        $words = preg_split('/\s+/', trim($name)) ?: [];

        if (count($words) === 0) {
            return 'CL';
        }

        $initials = mb_substr($words[0], 0, 1);

        if (count($words) > 1) {
            $initials .= mb_substr($words[1], 0, 1);
        }

        return mb_strtoupper($initials);
    }
}