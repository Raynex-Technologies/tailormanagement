<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['order_lines', 'order_measurements'] as $table) {
            if (! Schema::hasColumn($table, 'customer_wearer_id')) {
                Schema::table($table, fn (Blueprint $blueprint) => $blueprint->foreignId('customer_wearer_id')->nullable());
            }
            if (! Schema::hasColumn($table, 'wearer_name_snapshot')) {
                Schema::table($table, fn (Blueprint $blueprint) => $blueprint->string('wearer_name_snapshot')->nullable());
            }
            if (! collect(Schema::getForeignKeys($table))->contains(fn (array $key): bool => $key['columns'] === ['customer_wearer_id'])) {
                Schema::table($table, fn (Blueprint $blueprint) => $blueprint->foreign('customer_wearer_id')
                    ->references('id')->on('customer_wearers')->restrictOnDelete());
            }
        }

        if (! Schema::hasColumn('order_measurements', 'wearer_reassigned_at')) {
            Schema::table('order_measurements', fn (Blueprint $table) => $table->timestamp('wearer_reassigned_at')->nullable());
        }
    }

    public function down(): void
    {
        if (DB::table('order_lines')->whereNotNull('customer_wearer_id')->exists()
            || DB::table('order_measurements')->whereNotNull('wearer_reassigned_at')->orWhereNotNull('customer_wearer_id')->exists()) {
            throw new RuntimeException('Garment wearer or measurement history exists. Preserve it and use a forward fix.');
        }

        Schema::table('order_measurements', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('customer_wearer_id');
            $table->dropColumn(['wearer_name_snapshot', 'wearer_reassigned_at']);
        });

        Schema::table('order_lines', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('customer_wearer_id');
            $table->dropColumn('wearer_name_snapshot');
        });
    }
};
