<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('telegram_operation_drafts', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('chat_id', 24);
            $table->unsignedBigInteger('thread_id')->nullable();
            $table->unsignedBigInteger('message_id');
            $table->unsignedBigInteger('telegram_user_id');
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('operation', 16);
            $table->json('payload');
            $table->text('preview');
            $table->string('status', 12)->default('pending');
            $table->unsignedBigInteger('result_id')->nullable();
            $table->timestamp('expires_at');
            $table->timestamps();
            $table->unique(['chat_id', 'message_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('telegram_operation_drafts');
    }
};
