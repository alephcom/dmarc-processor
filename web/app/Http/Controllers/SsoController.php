<?php

namespace App\Http\Controllers;

use App\Audit\Audit;
use App\Models\User;
use App\Sso\SsoIdentity;
use App\Sso\SsoLogin;
use App\Sso\SsoRejected;
use Filament\Auth\MultiFactor\App\AppAuthentication;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\View\View;
use Laravel\Socialite\Facades\Socialite;
use Throwable;

class SsoController
{
    public const PROVIDERS = ['google' => 'Google', 'microsoft' => 'Microsoft'];

    private const PENDING = 'sso_pending';

    public static function enabled(string $provider): bool
    {
        return array_key_exists($provider, self::PROVIDERS) && filled(config("services.{$provider}.client_id"));
    }

    public function redirect(string $provider): RedirectResponse
    {
        abort_unless(self::enabled($provider), 404);

        return Socialite::driver($provider)->scopes(['openid', 'email', 'profile'])->redirect();
    }

    public function callback(string $provider, SsoLogin $sso): RedirectResponse
    {
        abort_unless(self::enabled($provider), 404);

        try {
            $identity = $this->identity($provider);
            $user = $sso->resolve($identity);
        } catch (SsoRejected $e) {
            return redirect('/app/login')->with('sso_error', $e->getMessage());
        } catch (Throwable $e) {
            report($e);

            return redirect('/app/login')->with('sso_error', 'Sign-in with '.self::PROVIDERS[$provider].' failed. Please try again.');
        }

        $pending = ['user' => $user->id, 'provider' => $provider, 'tenants' => $sso->signInTenantIds($user, $identity), 'expires' => now()->addMinutes(10)->timestamp];

        // Someone who set up an authenticator is always asked for it, whichever way they sign in.
        if ($user->getAppAuthenticationSecret()) {
            session()->put(self::PENDING, $pending);

            return redirect()->route('sso.verify');
        }

        return $this->signIn($user, $pending);
    }

    public function challenge(): View|RedirectResponse
    {
        return $this->pendingUser() ? view('auth.sso-verify') : redirect('/app/login');
    }

    public function verify(Request $request): RedirectResponse
    {
        $user = $this->pendingUser();
        if (! $user) {
            return redirect('/app/login')->with('sso_error', 'That sign-in expired. Please try again.');
        }
        $code = trim((string) $request->validate(['code' => ['required', 'string', 'max:64']])['code']);

        $key = "sso-2fa:{$user->id}";
        if (RateLimiter::tooManyAttempts($key, 5)) {
            return back()->withErrors(['code' => 'Too many attempts. Wait a minute and try again.']);
        }
        RateLimiter::hit($key, 60);

        $totp = AppAuthentication::make();
        $ok = preg_match('/^\d{6}$/', $code)
            ? $totp->verifyCode($code, $user->getAppAuthenticationSecret(), shouldPreventCodeReuse: true)
            : $totp->verifyRecoveryCode($code, $user);
        if (! $ok) {
            Audit::log('user.sso_2fa_failed', "Wrong two-factor code for {$user->email} during single sign-on", $user, actorId: $user->id);

            return back()->withErrors(['code' => 'That code is not valid.']);
        }
        RateLimiter::clear($key);

        return $this->signIn($user, session()->pull(self::PENDING));
    }

    private function pendingUser(): ?User
    {
        $pending = session(self::PENDING);
        if (! $pending || $pending['expires'] < now()->timestamp) {
            return null;
        }
        $user = User::find($pending['user']);

        return $user && ! $user->is_super_admin && $user->getAppAuthenticationSecret() ? $user : null;
    }

    /** @param array{provider: string, tenants: list<int>} $pending */
    private function signIn(User $user, array $pending): RedirectResponse
    {
        Auth::login($user);
        session()->regenerate();
        // For these tenants the identity provider counts as the second factor; see EnforceTenantMfa.
        session()->put('auth_via_sso', $pending['provider']);
        session()->put(SsoLogin::SESSION_TENANTS, $pending['tenants']);

        return redirect()->intended('/app');
    }

    /** Map the provider's validated response to the fields we trust. */
    private function identity(string $provider): SsoIdentity
    {
        $driver = Socialite::driver($provider);
        $u = $driver->user();
        $raw = $u->getRaw();

        return match ($provider) {
            'google' => new SsoIdentity('google', (string) $u->getId(), (string) $u->getEmail(), (string) $u->getName(),
                emailVerified: filter_var($raw['email_verified'] ?? false, FILTER_VALIDATE_BOOL),
                hostedDomain: $raw['hd'] ?? null),
            'microsoft' => new SsoIdentity('microsoft', (string) $u->getId(), (string) ($raw['userPrincipalName'] ?? $u->getEmail()), (string) $u->getName(),
                // tid from the ID token, which the provider validated (signature, issuer, audience, expiry).
                microsoftTenantId: method_exists($driver, 'getClaims') ? ($driver->getClaims()?->tid ?? null) : null),
        };
    }
}
