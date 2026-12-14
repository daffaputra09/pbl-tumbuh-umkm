<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('business_types', function (Blueprint $table) {
            $table->softDeletes();
            $table->dropUnique('business_types_slug_unique');
        });

        DB::statement('CREATE UNIQUE INDEX business_types_slug_unique ON business_types (slug) WHERE deleted_at IS NULL');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS business_types_slug_unique');

        Schema::table('business_types', function (Blueprint $table) {
            $table->unique('slug', 'business_types_slug_unique');
            $table->dropSoftDeletes();
        });
    }
};
