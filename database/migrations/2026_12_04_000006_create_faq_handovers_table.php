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
        if (!Schema::hasTable('faq_handovers')) {
            Schema::create('faq_handovers', function (Blueprint $table) {
                $table->id();
                $table->string('reference_code', 32)->unique()->index();
                $table->string('session_id', 100)->index();
                $table->unsignedBigInteger('user_id')->nullable()->index();
                $table->text('last_question')->nullable();
                $table->integer('message_count')->default(0);
                $table->enum('status', ['belum', 'selesai'])->default('belum')->index();
                $table->timestamp('resolved_at')->nullable();
                $table->unsignedBigInteger('resolved_by')->nullable();
                $table->timestamps();

                $table->foreign('user_id')->references('id')->on('users')->onDelete('set null');
                $table->foreign('resolved_by')->references('id')->on('users')->onDelete('set null');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('faq_handovers');
    }
};

