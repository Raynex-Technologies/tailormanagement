<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('whatsapp_integrations', function (Blueprint $table) {
            $table->json('notification_routes')->nullable();
        });

        Schema::create('whatsapp_consent_changes', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('branch_id');
            $table->unsignedBigInteger('customer_id')->index();
            $table->unsignedBigInteger('actor_id')->nullable();
            $table->boolean('service');
            $table->boolean('marketing');
            $table->timestamp('created_at');
        });

        Schema::create('order_due_date_notice_attempts', function (Blueprint $table) {
            $table->unsignedBigInteger('order_id');
            $table->date('due_date');
            $table->timestamp('started_at');
            $table->primary(['order_id', 'due_date']);
        });
    }

    public function down(): void
    {
        Schema::table('whatsapp_integrations', fn (Blueprint $table) => $table->dropColumn('notification_routes'));
        Schema::dropIfExists('order_due_date_notice_attempts');
        Schema::dropIfExists('whatsapp_consent_changes');
    }
};
