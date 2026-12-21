<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customer_message_actions', function (Blueprint $table) {
            $table->id();
            $table->string('token_digest', 64)->unique();
            $table->unsignedBigInteger('branch_id');
            $table->unsignedBigInteger('customer_id');
            $table->string('phone', 20);
            $table->string('action', 32);
            $table->unsignedBigInteger('subject_id');
            $table->string('subject_version', 64);
            $table->timestamp('expires_at');
            $table->timestamp('revoked_at')->nullable();
            $table->timestamp('responded_at')->nullable();
            $table->json('response')->nullable();
            $table->timestamps();
            $table->index(['branch_id', 'action', 'subject_id', 'subject_version'], 'customer_message_action_subject');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_message_actions');
    }
};
