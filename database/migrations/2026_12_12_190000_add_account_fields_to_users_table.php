<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * - pending_email: a new email waiting for confirmation; the current one keeps working until then.
 * - deleted_at: deleted accounts are kept (anonymized) for history; phone becomes null for them.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('pending_email')->nullable()->after('email');
            $table->string('phone', 20)->nullable()->change();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropSoftDeletes();
            $table->string('phone', 20)->nullable(false)->change();
            $table->dropColumn('pending_email');
        });
    }
};
