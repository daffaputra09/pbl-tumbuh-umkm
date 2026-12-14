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
        Schema::table('obstacle_categories', function (Blueprint $table): void {
            $table->softDeletes();
            $table->dropUnique(['slug']);
        });

        DB::statement('CREATE UNIQUE INDEX obstacle_categories_slug_unique ON obstacle_categories (slug) WHERE deleted_at IS NULL');

        Schema::table('assessment_questions', function (Blueprint $table): void {
            $table->softDeletes();
        });

        Schema::table('question_options', function (Blueprint $table): void {
            $table->softDeletes();
        });

        Schema::table('assistance_programs', function (Blueprint $table): void {
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS obstacle_categories_slug_unique');

        Schema::table('obstacle_categories', function (Blueprint $table): void {
            $table->unique('slug');
            $table->dropSoftDeletes();
        });

        Schema::table('assessment_questions', function (Blueprint $table): void {
            $table->dropSoftDeletes();
        });

        Schema::table('question_options', function (Blueprint $table): void {
            $table->dropSoftDeletes();
        });

        Schema::table('assistance_programs', function (Blueprint $table): void {
            $table->dropSoftDeletes();
        });
    }
};
