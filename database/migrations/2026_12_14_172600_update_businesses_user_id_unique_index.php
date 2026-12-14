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
        Schema::table('businesses', function (Blueprint $table) {
            $table->dropUnique('businesses_user_id_unique');
        });

        DB::statement('CREATE UNIQUE INDEX businesses_user_id_unique ON businesses (user_id) WHERE deleted_at IS NULL AND user_id IS NOT NULL');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS businesses_user_id_unique');

        Schema::table('businesses', function (Blueprint $table) {
            $table->unique('user_id', 'businesses_user_id_unique');
        });
    }
};
