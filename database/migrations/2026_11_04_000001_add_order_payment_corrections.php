<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('order_payments', 'correction_version')) {
            Schema::table('order_payments', function (Blueprint $table) {
                $table->unsignedInteger('correction_version')->default(0);
            });
        }

        if (Schema::hasTable('order_payment_corrections')) {
            return;
        }

        Schema::create('order_payment_corrections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('branch_id')->constrained()->restrictOnDelete();
            $table->foreignId('order_id')->constrained()->restrictOnDelete();
            $table->foreignId('order_payment_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('version');
            $table->string('action', 20);
            $table->decimal('old_amount', 14, 2);
            $table->decimal('new_amount', 14, 2)->nullable();
            $table->text('reason');
            $table->foreignId('corrected_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('corrected_by_name');
            $table->timestamp('created_at');
            $table->unique(['order_payment_id', 'version']);
            $table->index(['branch_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_payment_corrections');

        Schema::table('order_payments', function (Blueprint $table) {
            $table->dropColumn('correction_version');
        });
    }
};
