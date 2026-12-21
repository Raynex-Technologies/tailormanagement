<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach ([
            ['customer_wearers', 'name'],
            ['measurement_profiles', 'profile_name'],
            ['order_lines', 'wearer_name_snapshot'],
            ['order_measurements', 'wearer_name_snapshot'],
            ['order_measurements', 'source_profile_name'],
        ] as [$table, $name]) {
            $column = collect(Schema::getColumns($table))->firstWhere('name', $name);
            if (! $column) {
                throw new RuntimeException("Apply the Family Profiles migrations before widening $table.$name.");
            }

            if (preg_match('/^varchar\((\d+)\)$/i', $column['type'], $matches) && (int) $matches[1] < 255) {
                Schema::table($table, function (Blueprint $blueprint) use ($name, $column): void {
                    $definition = $blueprint->string($name, 255)
                        ->nullable($column['nullable'])
                        ->collation($column['collation']);
                    if ($name === 'profile_name') {
                        $definition->default('Default');
                    }
                    $definition->change();
                });
            }
        }
    }

    public function down(): void
    {
        // Keep the wider columns so reverting application code preserves recorded names.
    }
};
