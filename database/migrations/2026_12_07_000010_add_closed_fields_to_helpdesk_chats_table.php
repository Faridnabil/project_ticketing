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
        if (Schema::hasTable('helpdesk_chats')) {
            Schema::table('helpdesk_chats', function (Blueprint $table) {
                if (!Schema::hasColumn('helpdesk_chats', 'status')) {
                    $table->string('status', 20)->default('open')->index()->after('shift_label');
                }
                if (!Schema::hasColumn('helpdesk_chats', 'closed_at')) {
                    $table->timestamp('closed_at')->nullable()->index()->after('last_message_at');
                }
                if (!Schema::hasColumn('helpdesk_chats', 'closed_by')) {
                    $table->unsignedBigInteger('closed_by')->nullable()->index()->after('closed_at');
                    $table->foreign('closed_by')->references('id')->on('users')->onDelete('set null');
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('helpdesk_chats')) {
            Schema::table('helpdesk_chats', function (Blueprint $table) {
                if (Schema::hasColumn('helpdesk_chats', 'closed_by')) {
                    $table->dropForeign(['closed_by']);
                    $table->dropColumn('closed_by');
                }
                if (Schema::hasColumn('helpdesk_chats', 'closed_at')) {
                    $table->dropColumn('closed_at');
                }
                if (Schema::hasColumn('helpdesk_chats', 'status')) {
                    $table->dropColumn('status');
                }
            });
        }
    }
};
