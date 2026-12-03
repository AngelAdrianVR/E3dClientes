<?php

namespace App\Providers;

use App\Actions\Jetstream\DeleteUser;
use App\Models\Branch;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\ServiceProvider;
use Laravel\Fortify\Fortify;
use Laravel\Jetstream\Jetstream;

class JetstreamServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        $this->configurePermissions();

        Jetstream::deleteUsersUsing(DeleteUser::class);

        Fortify::authenticateUsing(function (Request $request) {
            $login = trim((string) $request->input('id'));

            if ($login === '') {
                return null;
            }

            $branch = Branch::where('client_number', $login)->first();

            if (! $branch && ctype_digit($login)) {
                $branch = Branch::find((int) $login);
            }

            if (! $branch || ! $branch->password) {
                return null;
            }

            if ($branch->status !== 'Cliente') {
                return null;
            }

            return Hash::check((string) $request->input('password'), $branch->password) ? $branch : null;
        });
    }

    protected function configurePermissions(): void
    {
        Jetstream::defaultApiTokenPermissions(['read']);

        Jetstream::permissions([
            'create',
            'read',
            'update',
            'delete',
        ]);
    }
}