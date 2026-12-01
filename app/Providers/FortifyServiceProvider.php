<?php

namespace App\Providers;

use App\Actions\Fortify\CreateNewUser;
use App\Actions\Fortify\ResetUserPassword;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Laravel\Fortify\Contracts\LoginResponse;
use Laravel\Fortify\Contracts\TwoFactorLoginResponse;
use Laravel\Fortify\Features;
use Laravel\Fortify\Fortify;
use Symfony\Component\HttpFoundation\Response;

class FortifyServiceProvider extends ServiceProvider
{
    /**
     * Prevent recursive invalidation while the guard rehashes the password.
     */
    private static bool $invalidatingOtherSessions = false;

    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureActions();
        $this->configureViews();
        $this->configureRateLimiting();
        $this->configureSessionSecurity();
        $this->configurePasswordResetSessionSecurity();
    }

    /**
     * Configure Fortify actions.
     */
    private function configureActions(): void
    {
        Fortify::resetUserPasswordsUsing(ResetUserPassword::class);
        Fortify::createUsersUsing(CreateNewUser::class);
        Fortify::authenticateUsing(function (Request $request): ?User {
            $email = $request->input('email');
            $password = $request->input('password');

            if (! is_string($email) || ! is_string($password)) {
                return null;
            }

            $user = User::query()->where('email', Str::lower(trim($email)))->first();

            return $user !== null
                && $user->is_admin
                && Hash::check($password, $user->password)
                    ? $user
                    : null;
        });

        $this->app->singleton(LoginResponse::class, \App\Http\Responses\LoginResponse::class);
        $this->app->singleton(TwoFactorLoginResponse::class, \App\Http\Responses\TwoFactorLoginResponse::class);
    }

    /**
     * Configure Fortify views.
     */
    private function configureViews(): void
    {
        Fortify::loginView(fn (Request $request) => view('auth.login', [
            'canResetPassword' => Features::enabled(Features::resetPasswords()),
            'status' => $request->session()->get('status'),
        ]));

        Fortify::resetPasswordView(fn (Request $request) => view('auth.reset-password', [
            'email' => $request->email,
            'token' => $request->route('token'),
            'passwordRules' => Password::defaults()->toPasswordRulesString(),
        ]));

        Fortify::requestPasswordResetLinkView(fn (Request $request) => view('auth.forgot-password', [
            'status' => $request->session()->get('status'),
        ]));

        Fortify::verifyEmailView(fn (Request $request) => view('auth.verify-email', [
            'status' => $request->session()->get('status'),
        ]));

        Fortify::twoFactorChallengeView(fn () => view('auth.two-factor-challenge'));

        Fortify::confirmPasswordView(fn () => view('auth.confirm-password'));
    }

    /**
     * Configure rate limiting.
     */
    private function configureRateLimiting(): void
    {
        RateLimiter::for('two-factor', function (Request $request) {
            return Limit::perMinute(5)->by($request->session()->get('login.id'));
        });

        RateLimiter::for('login', function (Request $request) {
            $username = $request->input(Fortify::username());
            $username = is_string($username) ? $username : '';
            $throttleKey = Str::transliterate(Str::lower($username).'|'.$request->ip());

            return Limit::perMinute(5)
                ->by($throttleKey)
                ->response(fn (Request $request, array $headers): Response => response()->view('auth.too-many-requests', [
                    'seconds' => (int) ($headers['Retry-After'] ?? 60),
                ], 429, $headers));
        });

        RateLimiter::for('passkeys', function (Request $request) {
            return Limit::perMinute(10)->by(
                ($request->input('credential.id') ?: $request->session()->getId()).'|'.$request->ip(),
            );
        });
    }

    /**
     * Revoke other sessions after a password reset or password update.
     *
     * The current session keeps its password hash in sync so AuthenticateSession
     * does not log out the device that performed the change.
     */
    private function configureSessionSecurity(): void
    {
        User::updated(function (User $user): void {
            if (self::$invalidatingOtherSessions || ! $user->wasChanged('password')) {
                return;
            }

            $password = request()->input('password');

            if (! is_string($password) || Auth::id() !== $user->id) {
                return;
            }

            self::$invalidatingOtherSessions = true;

            try {
                Auth::guard('web')->setUser($user);
                Auth::guard('web')->logoutOtherDevices($password);
            } finally {
                self::$invalidatingOtherSessions = false;
            }
        });
    }

    /**
     * Invalidate every remembered session after an unauthenticated password reset.
     */
    private function configurePasswordResetSessionSecurity(): void
    {
        Event::listen(PasswordReset::class, function (PasswordReset $event): void {
            $password = request()->input('password');

            if (! is_string($password) || $password === '') {
                return;
            }

            $event->user->forceFill([
                'password' => Hash::make($password),
            ])->saveQuietly();
        });
    }
}
