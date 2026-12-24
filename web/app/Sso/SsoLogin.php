<?php

namespace App\Sso;

use App\Audit\Audit;
use App\Models\Membership;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Contracts\Session\Session;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Decides who an SSO identity signs in as.
 *
 * An identity is accepted for a tenant only if the MSP has configured that tenant for it:
 *  - Google:    email verified by Google, Workspace hosted domain (hd) equals the email domain,
 *               and that domain is in the tenant's SSO domains.
 *  - Microsoft: the Entra directory ID (tid, from the signature-checked ID token) is in the
 *               tenant's allowed directories, and the email (UPN) domain is in its SSO domains.
 * Email addresses alone are never trusted: Entra's "mail" attribute is not verified, and
 * consumer Google accounts can use any domain.
 *
 * The same rules apply on every sign-in, including for accounts already linked: turning SSO off
 * for a tenant stops it, and someone removed from a tenant isn't added again.
 *
 * Super-admins can't use SSO: they must sign in with a password and two-factor code.
 */
class SsoLogin
{
    /** Session key: IDs of the tenants whose identity provider vouched for this sign-in. */
    public const SESSION_TENANTS = 'auth_via_sso_tenants';

    /** Whether this session's single sign-on counts as the second factor for $tenant. */
    public static function covers(Session $session, Tenant $tenant): bool
    {
        return filled($tenant->sso_domains) && in_array($tenant->id, $session->get(self::SESSION_TENANTS, []), true);
    }

    /** @return list<int> tenants that accept this identity and that $user belongs to */
    public function signInTenantIds(User $user, SsoIdentity $id): array
    {
        $member = Membership::where('user_id', $user->id)->pluck('tenant_id')->all();

        return $this->acceptingTenants($id)->pluck('id')->intersect($member)->values()->all();
    }

    public function resolve(SsoIdentity $id): User
    {
        $email = strtolower(trim($id->email));
        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new SsoRejected('Your identity provider did not return a usable email address.');
        }

        $linked = User::where('sso_provider', $id->provider)->where('sso_id', $id->id)->first();
        $accepting = $this->acceptingTenants($id);

        if ($linked) {
            $this->assertNotSuperAdmin($linked);
            $tenants = $this->open($accepting, $linked, $id, $email);
            if ($tenants->isEmpty()) {
                throw new SsoRejected('Single sign-on is no longer available for your account. Use your password, or "Forgot password?" to set one.');
            }
            $this->addMemberships($linked, $tenants);

            return $linked;
        }

        $tenants = $this->open($accepting, User::where('email', $email)->first(), $id, $email);
        if ($tenants->isEmpty()) {
            throw new SsoRejected('Single sign-on isn\'t set up for your organization. Sign in with your password, or ask your administrator for an invitation.');
        }

        return DB::transaction(function () use ($id, $email, $tenants) {
            $user = User::where('email', $email)->first();
            if ($user) {
                $this->assertNotSuperAdmin($user);
                if ($user->sso_provider && ($user->sso_provider !== $id->provider || $user->sso_id !== $id->id)) {
                    throw new SsoRejected('This account is linked to a different sign-in. Contact your administrator.');
                }
                $user->forceFill(['sso_provider' => $id->provider, 'sso_id' => $id->id])->save();
                Audit::log('user.sso_linked', "Linked {$email} to {$id->provider} sign-in", $user, $tenants->first()->id, actorId: $user->id);
            } else {
                $user = User::create(['name' => mb_substr($id->name ?: $email, 0, 255), 'email' => $email, 'password' => Str::random(64)]);
                $user->forceFill(['sso_provider' => $id->provider, 'sso_id' => $id->id, 'email_verified_at' => now()])->save();
                Audit::log('user.sso_created', "Created {$email} on first {$id->provider} sign-in", $user, $tenants->first()->id, actorId: $user->id);
            }
            $this->addMemberships($user, $tenants);

            return $user;
        });
    }

    /** @return Collection<int, Tenant> */
    public function acceptingTenants(SsoIdentity $id): Collection
    {
        $domain = $id->emailDomain();
        if ($domain === '') {
            return collect();
        }

        return Tenant::query()->whereNotNull('sso_domains')->get()->filter(function (Tenant $t) use ($id, $domain) {
            $domains = array_map('strtolower', $t->sso_domains ?? []);
            if (! in_array($domain, $domains, true)) {
                return false;
            }

            return match ($id->provider) {
                'google' => $id->emailVerified && $id->hostedDomain !== null && strtolower($id->hostedDomain) === $domain,
                'microsoft' => $id->microsoftTenantId !== null
                    && in_array(strtolower($id->microsoftTenantId), array_map('strtolower', $t->sso_microsoft_tenant_ids ?? []), true),
                default => false,
            };
        })->values();
    }

    /**
     * Drops tenants the person was removed from (unless they have since been added back).
     *
     * @param  Collection<int, Tenant>  $tenants
     * @return Collection<int, Tenant>
     */
    private function open(Collection $tenants, ?User $user, SsoIdentity $id, string $email): Collection
    {
        // By subject as well as address: the address can change at the provider after a user is deleted here.
        $excluded = DB::table('sso_exclusions')
            ->whereIn('email', array_filter([$email, strtolower($user?->email ?? '')]))
            ->orWhere(fn (Builder $q) => $q->where('sso_provider', $id->provider)->where('sso_id', $id->id))
            ->pluck('tenant_id')->all();
        $member = $user ? Membership::where('user_id', $user->id)->pluck('tenant_id')->all() : [];

        return $tenants->filter(fn (Tenant $t) => in_array($t->id, $member) || ! in_array($t->id, $excluded))->values();
    }

    /** @param Collection<int, Tenant> $tenants */
    private function addMemberships(User $user, Collection $tenants): void
    {
        foreach ($tenants as $t) {
            if (! Membership::where('tenant_id', $t->id)->where('user_id', $user->id)->exists()) {
                $role = in_array($t->sso_default_role, ['admin', 'viewer'], true) ? $t->sso_default_role : 'viewer';
                Membership::create(['tenant_id' => $t->id, 'user_id' => $user->id, 'role' => $role]);
                Audit::log('membership.sso_joined', "{$user->email} joined via single sign-on as {$role}", $user, $t->id, actorId: $user->id);
            }
        }
    }

    private function assertNotSuperAdmin(User $user): void
    {
        if ($user->is_super_admin) {
            throw new SsoRejected('MSP administrators must sign in with a password and two-factor code.');
        }
    }
}
