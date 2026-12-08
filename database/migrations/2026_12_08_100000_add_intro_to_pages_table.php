<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Short lead paragraph shown under the page title, ahead of the rich
     * body — translatable like the other content columns.
     */
    public function up(): void
    {
        Schema::table('pages', function (Blueprint $table) {
            $table->json('intro')->nullable()->after('title');
        });
    }

    public function down(): void
    {
        Schema::table('pages', function (Blueprint $table) {
            $table->dropColumn('intro');
        });
    }
};
