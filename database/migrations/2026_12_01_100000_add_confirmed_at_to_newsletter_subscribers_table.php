<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Double opt-in: a subscriber only counts once they've clicked the
     * confirmation link (see Public\NewsletterController::confirm()).
     */
    public function up(): void
    {
        Schema::table('newsletter_subscribers', function (Blueprint $table) {
            $table->timestamp('confirmed_at')->nullable()->after('unsubscribe_token');
        });

        // Rows from before double opt-in existed signed up under the old
        // single opt-in flow and were already emailed as subscribed — kept
        // as confirmed (at their signup date) rather than silently dropped.
        DB::table('newsletter_subscribers')->whereNull('confirmed_at')->update([
            'confirmed_at' => DB::raw('created_at'),
        ]);
    }

    public function down(): void
    {
        Schema::table('newsletter_subscribers', function (Blueprint $table) {
            $table->dropColumn('confirmed_at');
        });
    }
};
