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
        $this->retargetForeignKeysThatReferenceBusinessUserId();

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

    /**
     * Basis data yang dibuat sebelum asesmen menunjuk ke businesses.id
     * masih menautkan business_id ke businesses.user_id. Indeks unik itu
     * tidak bisa diganti selama foreign key tersebut bergantung padanya.
     */
    private function retargetForeignKeysThatReferenceBusinessUserId(): void
    {
        foreach ($this->foreignKeysReferencingBusinessUserId() as $foreignKey) {
            Schema::table($foreignKey['table'], function (Blueprint $table) use ($foreignKey): void {
                $table->dropForeign([$foreignKey['column']]);
            });

            $this->rewriteBusinessIds($foreignKey['table'], $foreignKey['column']);

            Schema::table($foreignKey['table'], function (Blueprint $table) use ($foreignKey): void {
                $table->foreign($foreignKey['column'])
                    ->references('id')
                    ->on('businesses')
                    ->cascadeOnDelete();
            });
        }
    }

    /**
     * @return list<array{table: string, column: string}>
     */
    private function foreignKeysReferencingBusinessUserId(): array
    {
        $driver = Schema::getConnection()->getDriverName();

        if ($driver === 'pgsql') {
            $rows = DB::select(<<<'SQL'
                SELECT rel.relname AS table_name, att.attname AS column_name
                FROM pg_constraint con
                JOIN pg_class rel ON rel.oid = con.conrelid
                JOIN pg_namespace ns ON ns.oid = rel.relnamespace
                JOIN pg_attribute att ON att.attrelid = rel.oid AND att.attnum = con.conkey[1]
                JOIN pg_class refrel ON refrel.oid = con.confrelid
                JOIN pg_attribute refatt ON refatt.attrelid = refrel.oid AND refatt.attnum = con.confkey[1]
                WHERE con.contype = 'f'
                AND ns.nspname = 'public'
                AND refrel.relname = 'businesses'
                AND refatt.attname = 'user_id'
                SQL);

            return array_map(fn (object $row): array => [
                'table' => (string) $row->table_name,
                'column' => (string) $row->column_name,
            ], $rows);
        }

        if ($driver !== 'sqlite') {
            return [];
        }

        $keys = [];
        $tables = DB::select("SELECT name FROM sqlite_master WHERE type = 'table' AND name NOT LIKE 'sqlite_%'");

        foreach ($tables as $table) {
            $name = (string) $table->name;

            if (! preg_match('/^[A-Za-z0-9_]+$/', $name)) {
                continue;
            }

            foreach (DB::select('PRAGMA foreign_key_list('.$name.')') as $foreignKey) {
                if ($foreignKey->table === 'businesses' && $foreignKey->to === 'user_id') {
                    $keys[] = [
                        'table' => $name,
                        'column' => (string) $foreignKey->from,
                    ];
                }
            }
        }

        return $keys;
    }

    private function rewriteBusinessIds(string $table, string $column): void
    {
        $targets = [];

        foreach (DB::table('businesses')->whereNotNull('user_id')->pluck('id', 'user_id') as $userId => $businessId) {
            $targets[(int) $userId] = (int) $businessId;
        }

        $updates = [];

        foreach (DB::table($table)->select('id', $column)->orderBy('id')->get() as $row) {
            $current = (int) $row->{$column};
            $target = $targets[$current] ?? null;

            if ($target === null) {
                throw new RuntimeException($table.' '.$row->id.' tidak punya usaha yang cocok.');
            }

            if ($target !== $current) {
                $updates[(int) $row->id] = $target;
            }
        }

        foreach ($updates as $rowId => $businessId) {
            DB::table($table)->where('id', $rowId)->update([
                $column => $businessId,
            ]);
        }
    }
};
