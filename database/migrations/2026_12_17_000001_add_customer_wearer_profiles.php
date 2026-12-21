<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('customer_wearers')) {
            Schema::create('customer_wearers', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
                $table->boolean('is_personal')->nullable();
                $table->string('name')->nullable();
                $table->string('relationship', 100)->nullable();
                $table->timestamp('archived_at')->nullable();
                $table->timestamps();
                $table->unique(['customer_id', 'is_personal'], 'customer_wearers_one_personal');
            });
        }

        if (! Schema::hasColumn('measurement_profiles', 'customer_wearer_id')) {
            Schema::table('measurement_profiles', function (Blueprint $table): void {
                $table->foreignId('customer_wearer_id')->nullable();
            });
        }

        if (! Schema::hasIndex('measurement_profiles', 'measurement_profiles_wearer_index')) {
            Schema::table('measurement_profiles', function (Blueprint $table): void {
                $table->index('customer_wearer_id', 'measurement_profiles_wearer_index');
            });
        }

        if (! collect(Schema::getForeignKeys('measurement_profiles'))->contains(
            fn (array $key): bool => $key['columns'] === ['customer_wearer_id'],
        )) {
            Schema::table('measurement_profiles', function (Blueprint $table): void {
                $table->foreign('customer_wearer_id')->references('id')->on('customer_wearers')->restrictOnDelete();
            });
        }

        DB::table('customers')->select('id')->chunkById(500, function (Collection $customers): void {
            DB::transaction(function () use ($customers): void {
                $customerIds = $customers->pluck('id');
                $now = now();
                DB::table('customer_wearers')->upsert(
                    $customerIds->map(fn (int $id): array => [
                        'customer_id' => $id,
                        'is_personal' => true,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ])->all(),
                    ['customer_id', 'is_personal'],
                    ['is_personal'],
                );

                $personalIds = DB::table('customer_wearers')->whereIn('customer_id', $customerIds)
                    ->where('is_personal', true)->pluck('id', 'customer_id');

                $defaultLineages = DB::table('measurement_profiles')->whereIn('customer_id', $customerIds)
                    ->where('is_current', true)->where('profile_name', 'Default')
                    ->get(['customer_id', 'profile_name', 'current_customer_profile_key', 'lineage_uuid']);

                foreach ($defaultLineages as $revision) {
                    $key = $revision->customer_id.':'.hash('sha256', 'default');
                    if ($revision->profile_name !== 'Default' || $revision->current_customer_profile_key !== $key) {
                        continue;
                    }

                    DB::table('measurement_profiles')
                        ->where('customer_id', $revision->customer_id)
                        ->where('lineage_uuid', $revision->lineage_uuid)
                        ->where('profile_name', 'Default')
                        ->whereNull('customer_wearer_id')
                        ->update(['customer_wearer_id' => $personalIds[$revision->customer_id]]);
                }
            }, 3);
        });
    }

    public function down(): void
    {
        if (DB::table('customer_wearers')->whereNull('is_personal')->exists()) {
            throw new RuntimeException('Additional measurement profiles exist. Preserve their identities and use a forward fix.');
        }

        Schema::table('measurement_profiles', function (Blueprint $table): void {
            $table->dropForeign(['customer_wearer_id']);
            $table->dropIndex('measurement_profiles_wearer_index');
            $table->dropColumn('customer_wearer_id');
        });
        Schema::dropIfExists('customer_wearers');
    }
};
