<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Menambah kolom format "ChatBot-template.xlsx" pada tabel faqs:
 *   ID (faq_code) | Modul (sheet) | Kode Singkatan | Kategori | Pengguna Chatbot |
 *   Pertanyaan Utama | Variasi Pertanyaan | Jawaban Chatbot
 *
 * AMAN: hanya menambah kolom bila belum ada, data lama tidak diubah/dihapus.
 */
return new class extends Migration
{
    private const CATEGORY_CODES = [
        'IKD'  => 'IKD',
        'RGL'  => 'Regulasi',
        'DATA' => 'Data',
        'TTE'  => 'TTE/Layanan',
        'INFO' => 'Informasi',
        'KTPEL' => 'KTP Elektronik',
        'AST'  => 'Aplikasi SIAK Terpusat',
        'JKDT' => 'Jarkomdat',
    ];

    public function up(): void
    {
        if (!Schema::hasTable('faqs')) {
            return;
        }

        Schema::table('faqs', function (Blueprint $table) {
            if (!Schema::hasColumn('faqs', 'faq_code')) {
                $table->string('faq_code', 30)->nullable()->unique()->after('id');
            }
            if (!Schema::hasColumn('faqs', 'module')) {
                $table->string('module', 50)->nullable()->index()->after('faq_code');
            }
            if (!Schema::hasColumn('faqs', 'category_code')) {
                $table->string('category_code', 20)->nullable()->after('module');
            }
            if (!Schema::hasColumn('faqs', 'audience')) {
                $table->string('audience', 100)->default('ADB/Pegawai Dukcapil')->after('category');
            }
            if (!Schema::hasColumn('faqs', 'variations')) {
                $table->text('variations')->nullable()->after('question');
            }
        });

        // Backfill data lama (tanpa menghapus apa pun): beri modul, kode kategori & ID otomatis.
        $reverse = array_flip(self::CATEGORY_CODES);
        $counters = [];

        $rows = DB::table('faqs')->whereNull('faq_code')->orderBy('id')->get(['id', 'category', 'module']);
        foreach ($rows as $row) {
            $module = $row->module ?: ($row->category === 'IKD' ? 'IKD' : 'SIAK');

            if (!isset($counters[$module])) {
                $max = 0;
                foreach (DB::table('faqs')->where('faq_code', 'like', $module . '-%')->pluck('faq_code') as $code) {
                    $max = max($max, (int) substr($code, strlen($module) + 1));
                }
                $counters[$module] = $max;
            }
            $counters[$module]++;

            DB::table('faqs')->where('id', $row->id)->update([
                'faq_code'      => sprintf('%s-%03d', $module, $counters[$module]),
                'module'        => $module,
                'category_code' => $reverse[$row->category] ?? null,
            ]);
        }
    }

    public function down(): void
    {
        if (!Schema::hasTable('faqs')) {
            return;
        }

        Schema::table('faqs', function (Blueprint $table) {
            foreach (['faq_code', 'module', 'category_code', 'audience', 'variations'] as $col) {
                if (Schema::hasColumn('faqs', $col)) {
                    if ($col === 'faq_code') {
                        $table->dropUnique('faqs_faq_code_unique');
                    }
                    if ($col === 'module') {
                        $table->dropIndex('faqs_module_index');
                    }
                    $table->dropColumn($col);
                }
            }
        });
    }
};

