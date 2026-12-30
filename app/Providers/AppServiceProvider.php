<?php

namespace App\Providers;

use App\Http\Middleware\CekRole;
use App\Http\Middleware\PastikanAktif;
use Carbon\Carbon;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Livewire\Livewire;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Carbon::setLocale('id');

        Livewire::addPersistentMiddleware([
            PastikanAktif::class,
            CekRole::class,
        ]);

        Event::listen(PasswordReset::class, function (PasswordReset $event): void {
            DB::table(config('session.table', 'sessions'))
                ->where('user_id', $event->user->getAuthIdentifier())
                ->delete();
        });

        Str::macro('rupiah', function (int|float $nominal): string {
            return 'Rp '.number_format((int) round($nominal), 0, ',', '.');
        });

        RateLimiter::for('login', function (Request $request) {
            $email = (string) $request->input('email', '');

            return Limit::perMinute(5)->by(Str::lower($email).'|'.$request->ip());
        });

        RateLimiter::for('buat-invoice', function (Request $request) {
            return Limit::perMinute(20)->by((string) ($request->user()?->id ?? $request->ip()));
        });

        RateLimiter::for('daftar', function (Request $request) {
            return Limit::perMinute(5)->by($request->ip());
        });

        RateLimiter::for('lupa-password', function (Request $request) {
            return Limit::perMinute(5)->by($request->ip());
        });
    }
}
