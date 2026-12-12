<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * expires_at: an active post is archived automatically after this date (the author can renew it).
 * sold_at: a sold post stays reachable by its link for a while after this date.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('posts', function (Blueprint $table) {
            $table->timestamp('expires_at')->nullable()->after('published_at');
            $table->timestamp('sold_at')->nullable()->after('expires_at');
            $table->index(['status', 'expires_at']);
        });

        // Existing posts: active ones expire a period after publication, sold ones count as sold when last updated.
        $days = (int) config('posts.active_days', 60);

        DB::table('posts')->where('status', 'active')->orderBy('id')->each(function (object $post) use ($days) {
            DB::table('posts')->where('id', $post->id)->update([
                'expires_at' => Carbon::parse($post->published_at ?? $post->created_at)->addDays($days),
            ]);
        });

        DB::table('posts')->where('status', 'sold')->update(['sold_at' => DB::raw('updated_at')]);
    }

    public function down(): void
    {
        Schema::table('posts', function (Blueprint $table) {
            $table->dropIndex(['status', 'expires_at']);
            $table->dropColumn(['expires_at', 'sold_at']);
        });
    }
};
