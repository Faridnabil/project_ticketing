<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('roles', 'can_use_chatbot')) {
            Schema::table('roles', function (Blueprint $table) {
                $table->boolean('can_use_chatbot')->default(true)->after('guard_name');
            });

            // Default: Helpdesk tidak menggunakan chatbot widget (fokus ke Live Chat), role lainnya aktif
            DB::table('roles')
                ->where('name', 'Helpdesk')
                ->update(['can_use_chatbot' => false]);
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('roles', 'can_use_chatbot')) {
            Schema::table('roles', function (Blueprint $table) {
                $table->dropColumn('can_use_chatbot');
            });
        }
    }
};
