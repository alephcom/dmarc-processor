<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/** A row of tenant_user, as a model so Filament can list and edit team members. */
class Membership extends Model
{
    protected $table = 'tenant_user';

    protected $fillable = ['tenant_id', 'user_id', 'role'];

    protected static function booted(): void
    {
        // Remember removals so single sign-on doesn't undo them; being added again clears it.
        static::deleted(function (Membership $m) {
            if ($email = $m->user?->email) {
                DB::table('sso_exclusions')->upsert(
                    ['tenant_id' => $m->tenant_id, 'email' => strtolower($email), 'sso_provider' => $m->user->sso_provider, 'sso_id' => $m->user->sso_id, 'created_at' => now()],
                    ['tenant_id', 'email'],
                    ['sso_provider', 'sso_id', 'created_at'],
                );
            }
        });
        static::created(function (Membership $m) {
            if ($user = $m->user) {
                DB::table('sso_exclusions')->where('tenant_id', $m->tenant_id)->where(function (Builder $q) use ($user) {
                    $q->where('email', strtolower($user->email));
                    if ($user->sso_id) {
                        $q->orWhere(fn (Builder $q) => $q->where('sso_provider', $user->sso_provider)->where('sso_id', $user->sso_id));
                    }
                })->delete();
            }
        });
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
