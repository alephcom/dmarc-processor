<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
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
                DB::table('sso_exclusions')->insertOrIgnore(['tenant_id' => $m->tenant_id, 'email' => strtolower($email), 'created_at' => now()]);
            }
        });
        static::created(function (Membership $m) {
            if ($email = $m->user?->email) {
                DB::table('sso_exclusions')->where('tenant_id', $m->tenant_id)->where('email', strtolower($email))->delete();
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
