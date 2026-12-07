<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (!Schema::hasTable('helpdesk_chats')) {
            Schema::create('helpdesk_chats', function (Blueprint $table) {
                $table->id();
                $table->string('chat_code', 32)->unique()->index();
                $table->unsignedBigInteger('user_id')->index();
                $table->unsignedBigInteger('helpdesk_user_id')->nullable()->index();
                $table->unsignedBigInteger('handover_id')->nullable()->index();
                $table->string('chatbot_session_id', 120)->nullable()->index();
                $table->text('initial_question')->nullable();
                $table->string('shift_label', 100)->nullable();
                $table->timestamp('last_message_at')->nullable()->index();
                $table->timestamps();

                $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
                $table->foreign('helpdesk_user_id')->references('id')->on('users')->onDelete('set null');
                $table->foreign('handover_id')->references('id')->on('faq_handovers')->onDelete('set null');
            });
        }

        if (!Schema::hasTable('helpdesk_chat_messages')) {
            Schema::create('helpdesk_chat_messages', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('helpdesk_chat_id')->index();
                $table->unsignedBigInteger('sender_id')->index();
                $table->text('message');
                $table->boolean('is_read')->default(false)->index();
                $table->timestamps();

                $table->foreign('helpdesk_chat_id')->references('id')->on('helpdesk_chats')->onDelete('cascade');
                $table->foreign('sender_id')->references('id')->on('users')->onDelete('cascade');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('helpdesk_chat_messages');
        Schema::dropIfExists('helpdesk_chats');
    }
};

