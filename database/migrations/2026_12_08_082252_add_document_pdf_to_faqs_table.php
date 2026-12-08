<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('faqs', function (Blueprint $table) {
            if (!Schema::hasColumn('faqs', 'document_path')) {
                $table->string('document_path', 500)->nullable()->after('answer');
            }
            if (!Schema::hasColumn('faqs', 'document_name')) {
                $table->string('document_name', 255)->nullable()->after('document_path');
            }
        });
    }

    public function down(): void
    {
        Schema::table('faqs', function (Blueprint $table) {
            $cols = [];
            if (Schema::hasColumn('faqs', 'document_path')) {
                $cols[] = 'document_path';
            }
            if (Schema::hasColumn('faqs', 'document_name')) {
                $cols[] = 'document_name';
            }
            if (!empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};
