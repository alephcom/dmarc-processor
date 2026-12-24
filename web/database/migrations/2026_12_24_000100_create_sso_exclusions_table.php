<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // People removed from a tenant: single sign-on must not add them again.
        Schema::create('sso_exclusions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('email');
            // The provider's stable subject ID, if the account was linked: still matches after an email change.
            $table->string('sso_provider')->nullable();
            $table->string('sso_id')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->unique(['tenant_id', 'email']);
            $table->index(['sso_provider', 'sso_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sso_exclusions');
    }
};
